<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RoutingService
{
    public const GOOGLE_ROUTES_ENDPOINT = 'https://routes.googleapis.com/directions/v2:computeRoutes';

    public const GOOGLE_ROUTES_FIELD_MASK =
        'routes.duration,routes.staticDuration,routes.distanceMeters,routes.polyline.encodedPolyline,routes.legs.steps.navigationInstruction,routes.legs.steps.distanceMeters,routes.legs.steps.staticDuration,routes.travelAdvisory.speedReadingIntervals,routes.routeLabels';

    protected ?string $googleRoutesKey;
    protected ?string $orsApiKey;
    protected string $orsProfile;
    protected string $osrmBaseUrl;
    protected int $cacheTtlSeconds;

    public function __construct()
    {
        $this->googleRoutesKey = config('maps.google.routes_key');
        $this->orsApiKey = config('maps.ors.api_key');
        $this->orsProfile = config('maps.ors.profile', 'driving-hgv');
        $this->osrmBaseUrl = rtrim((string) config('maps.osrm.base_url', 'https://router.project-osrm.org'), '/');
        $this->cacheTtlSeconds = max(30, (int) config('maps.routing.cache_ttl_seconds', 180));
    }

    /**
     * Compute primary and alternative driving routes between two coordinates.
     * Primary engine: Google Routes API v2 (TRAFFIC_AWARE_OPTIMAL + TRAFFIC_ON_POLYLINE).
     * Automatic fallback: ORS (when avoid_polygon + ORS key set) or OSRM.
     */
    public function computeRoute(
        float $fromLat,
        float $fromLng,
        float $toLat,
        float $toLng,
        ?array $avoidPolygon = null,
        ?string $departureTime = null
    ): array {
        if (!empty($this->googleRoutesKey) && empty($avoidPolygon)) {
            try {
                return $this->computeWithGoogle($fromLat, $fromLng, $toLat, $toLng, $departureTime);
            } catch (\Throwable $e) {
                Log::warning('Google Routes API v2 failed, falling back to OSRM: ' . $e->getMessage());
            }
        }

        if (!empty($this->orsApiKey)) {
            try {
                return $this->computeWithOrs($fromLat, $fromLng, $toLat, $toLng, $avoidPolygon);
            } catch (\Throwable $e) {
                Log::warning('OpenRouteService routing failed, falling back to OSRM: ' . $e->getMessage());
            }
        }

        return $this->computeWithOsrm($fromLat, $fromLng, $toLat, $toLng);
    }

    /**
     * Compute route using official Google Routes API v2 with traffic intelligence & strict FieldMask.
     * Cached for 3 minutes by rounded 5-decimal coordinates + departure_bucket.
     */
    protected function computeWithGoogle(
        float $fromLat,
        float $fromLng,
        float $toLat,
        float $toLng,
        ?string $departureTime = null
    ): array {
        $bucket = $this->resolveDepartureBucket($departureTime);
        $cacheKey = sprintf(
            'google_routes_v2:%.5f:%.5f:%.5f:%.5f:%s',
            round($fromLat, 5),
            round($fromLng, 5),
            round($toLat, 5),
            round($toLng, 5),
            $bucket
        );

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            $cached['cached'] = true;
            return $cached;
        }

        $payload = [
            'origin' => [
                'location' => [
                    'latLng' => [
                        'latitude' => $fromLat,
                        'longitude' => $fromLng,
                    ],
                ],
            ],
            'destination' => [
                'location' => [
                    'latLng' => [
                        'latitude' => $toLat,
                        'longitude' => $toLng,
                    ],
                ],
            ],
            'travelMode' => 'DRIVE',
            'routingPreference' => 'TRAFFIC_AWARE_OPTIMAL',
            'computeAlternativeRoutes' => true,
            'extraComputations' => ['TRAFFIC_ON_POLYLINE'],
            'languageCode' => 'id',
            'units' => 'METRIC',
        ];

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'X-Goog-Api-Key' => $this->googleRoutesKey,
            'X-Goog-FieldMask' => self::GOOGLE_ROUTES_FIELD_MASK,
        ])->timeout(8)->post(self::GOOGLE_ROUTES_ENDPOINT, $payload);

        if (!$response->successful()) {
            throw new \RuntimeException('Google Routes API v2 error (' . $response->status() . '): ' . $response->body());
        }

        $data = $response->json();
        $routes = $data['routes'] ?? [];

        if (empty($routes)) {
            throw new \RuntimeException('No routes returned from Google Routes API v2.');
        }

        $parsedRoutes = [];
        foreach ($routes as $index => $route) {
            $encodedPolyline = (string) ($route['polyline']['encodedPolyline'] ?? '');
            $latLngs = $this->decodePolyline($encodedPolyline); // [[lat, lng], ...]
            $lngLatCoords = array_map(fn ($p) => [$p[1], $p[0]], $latLngs); // [[lng, lat], ...]

            $distanceMeters = (int) ($route['distanceMeters'] ?? 0);
            $durationSec = $this->parseDurationSeconds($route['duration'] ?? '0s');
            $staticDurationSec = $this->parseDurationSeconds($route['staticDuration'] ?? ($route['duration'] ?? '0s'));
            if ($staticDurationSec <= 0) {
                $staticDurationSec = $durationSec;
            }

            $durationMinutes = max(1, (int) round($durationSec / 60));
            $staticDurationMinutes = max(1, (int) round($staticDurationSec / 60));
            $trafficDelayMinutes = max(0, (int) round(($durationSec - $staticDurationSec) / 60));

            $rawIntervals = $route['travelAdvisory']['speedReadingIntervals']
                ?? $route['legs'][0]['travelAdvisory']['speedReadingIntervals']
                ?? [];

            $trafficInfo = $this->mapSpeedReadingIntervals($rawIntervals, $lngLatCoords);
            $steps = $this->parseGoogleSteps($route['legs'][0]['steps'] ?? [], $lngLatCoords);
            $routeLabels = $route['routeLabels'] ?? [];

            $routeName = $index === 0
                ? 'Rute Utama (Google Traffic)'
                : 'Rute Alternatif ' . $index;

            if (in_array('FUEL_EFFICIENT', $routeLabels, true) && $index > 0) {
                $routeName = 'Rute Hemat Bahan Bakar';
            }

            $parsedRoutes[] = [
                'name' => $routeName,
                'route_labels' => $routeLabels,
                'distance_meters' => $distanceMeters,
                'distance_km' => round($distanceMeters / 1000, 2),
                'duration_seconds' => $durationSec,
                'duration_minutes' => $durationMinutes,
                'static_duration_seconds' => $staticDurationSec,
                'static_duration_minutes' => $staticDurationMinutes,
                'traffic_delay_minutes' => $trafficDelayMinutes,
                'coordinates' => $lngLatCoords, // [lng, lat]
                'lat_lngs' => $latLngs,         // [lat, lng]
                'steps' => $steps,
                'speed_reading_intervals' => $rawIntervals,
                'traffic_segments' => $trafficInfo['segments'],
                'traffic_jam_ratio' => $trafficInfo['jam_ratio'],
                'has_long_traffic_jam' => $trafficInfo['has_long_jam'],
                'food_safety_sla' => $this->evaluateFoodSafetySla($durationMinutes, $trafficInfo['has_long_jam']),
            ];
        }

        $primary = array_shift($parsedRoutes);
        $primary['food_safety_sla'] = $this->evaluateFoodSafetySla(
            $primary['duration_minutes'],
            $primary['has_long_traffic_jam'],
            $parsedRoutes
        );

        $result = [
            'provider' => 'google',
            'routing_source' => 'google_routes',
            'cached' => false,
            'primary' => $primary,
            'alternatives' => $parsedRoutes,
            'updated_at' => now()->toIso8601String(),
        ];

        Cache::put($cacheKey, $result, now()->addSeconds($this->cacheTtlSeconds));

        return $result;
    }

    /**
     * Evaluate Food-Safety SLA for MBG meals based on ETA and traffic jam severity.
     * - ETA <= 30 min (no long jam): Aman — Mutu Terjaga (emerald)
     * - ETA 31-45 min (no long jam): Pantau — Lalu Lintas Padat (amber)
     * - ETA > 45 min OR long TRAFFIC_JAM segment: Risiko Penurunan Mutu/Suhu (rose) + alternative recommendation
     */
    public function evaluateFoodSafetySla(
        int $durationMinutes,
        bool $hasLongTrafficJam = false,
        array $alternatives = []
    ): array {
        $safeMax = (int) config('maps.routing.sla.safe_max_minutes', 30);
        $monitorMax = (int) config('maps.routing.sla.monitor_max_minutes', 45);

        $bestAltIndex = null;
        $bestAltSavings = 0;
        foreach ($alternatives as $idx => $alt) {
            $altDur = (int) ($alt['duration_minutes'] ?? 999);
            $altLongJam = (bool) ($alt['has_long_traffic_jam'] ?? false);
            $diff = $durationMinutes - $altDur;
            if ($diff > $bestAltSavings || ($hasLongTrafficJam && !$altLongJam && $bestAltIndex === null)) {
                $bestAltSavings = max(0, $diff);
                $bestAltIndex = $idx;
            }
        }

        if ($durationMinutes > $monitorMax || $hasLongTrafficJam) {
            return [
                'level' => 'risk',
                'status' => 'risk',
                'label' => 'Risiko Penurunan Mutu/Suhu',
                'tone' => 'rose',
                'recommend_alternative' => $bestAltIndex !== null,
                'recommended_alternative_index' => $bestAltIndex,
                'potential_savings_minutes' => $bestAltSavings,
                'message' => $hasLongTrafficJam
                    ? 'Terdeteksi kemacetan panjang di jalur utama. Disarankan memilih rute alternatif tercepat agar suhu pangan MBG terjaga.'
                    : 'Durasi tempuh melebihi 45 menit. Evaluasi rute alternatif untuk menjaga kualitas dan suhu makanan.',
            ];
        }

        if ($durationMinutes > $safeMax) {
            return [
                'level' => 'monitor',
                'status' => 'monitor',
                'label' => 'Pantau — Lalu Lintas Padat',
                'tone' => 'amber',
                'recommend_alternative' => $bestAltIndex !== null && $bestAltSavings >= 3,
                'recommended_alternative_index' => $bestAltSavings >= 3 ? $bestAltIndex : null,
                'potential_savings_minutes' => $bestAltSavings,
                'message' => 'Lalu lintas cukup padat (31–45 menit). Pantau pergerakan armada secara berkala.',
            ];
        }

        return [
            'level' => 'safe',
            'status' => 'safe',
            'label' => 'Aman — Mutu Terjaga',
            'tone' => 'emerald',
            'recommend_alternative' => false,
            'recommended_alternative_index' => null,
            'potential_savings_minutes' => 0,
            'message' => 'Estimasi tiba <= 30 menit. Mutu dan kehangatan makanan MBG terjaga optimal.',
        ];
    }

    /**
     * Map Google Routes API v2 speedReadingIntervals to colored polyline segments.
     * NORMAL -> #059669, SLOW -> #F59E0B, TRAFFIC_JAM -> #DC2626.
     */
    protected function mapSpeedReadingIntervals(array $intervals, array $lngLatCoords): array
    {
        $pointCount = count($lngLatCoords);
        if ($pointCount < 2) {
            return [
                'segments' => [],
                'jam_ratio' => 0.0,
                'has_long_jam' => false,
            ];
        }

        if (empty($intervals)) {
            return [
                'segments' => [
                    [
                        'speed' => 'NORMAL',
                        'status' => 'smooth',
                        'color' => '#059669',
                        'label' => 'Arus Lancar',
                        'start_index' => 0,
                        'end_index' => $pointCount - 1,
                        'coordinates' => $lngLatCoords,
                        'lat_lngs' => array_map(fn ($c) => [$c[1], $c[0]], $lngLatCoords),
                    ],
                ],
                'jam_ratio' => 0.0,
                'has_long_jam' => false,
            ];
        }

        $segments = [];
        $jamPoints = 0;
        $maxConsecutiveJamPoints = 0;
        $jamDistanceMeters = 0.0;

        foreach ($intervals as $interval) {
            $start = max(0, (int) ($interval['startPolylinePointIndex'] ?? 0));
            $end = min($pointCount - 1, (int) ($interval['endPolylinePointIndex'] ?? ($pointCount - 1)));
            if ($end <= $start) {
                continue;
            }

            $speed = strtoupper((string) ($interval['speed'] ?? 'NORMAL'));
            [$status, $color, $label] = match ($speed) {
                'TRAFFIC_JAM' => ['congested', '#DC2626', 'Macet Parah'],
                'SLOW' => ['busy', '#F59E0B', 'Lalu Lintas Padat'],
                default => ['smooth', '#059669', 'Arus Lancar'],
            };

            $slice = array_slice($lngLatCoords, $start, ($end - $start) + 1);
            if (count($slice) < 2) {
                continue;
            }

            if ($speed === 'TRAFFIC_JAM') {
                $span = $end - $start;
                $jamPoints += $span;
                $maxConsecutiveJamPoints = max($maxConsecutiveJamPoints, $span);
                for ($i = 1; $i < count($slice); $i++) {
                    $jamDistanceMeters += $this->haversineKm(
                        $slice[$i - 1][1],
                        $slice[$i - 1][0],
                        $slice[$i][1],
                        $slice[$i][0]
                    ) * 1000;
                }
            }

            $segments[] = [
                'speed' => $speed,
                'status' => $status,
                'color' => $color,
                'label' => $label,
                'start_index' => $start,
                'end_index' => $end,
                'coordinates' => $slice,
                'lat_lngs' => array_map(fn ($c) => [$c[1], $c[0]], $slice),
            ];
        }

        if (empty($segments)) {
            $segments[] = [
                'speed' => 'NORMAL',
                'status' => 'smooth',
                'color' => '#059669',
                'label' => 'Arus Lancar',
                'start_index' => 0,
                'end_index' => $pointCount - 1,
                'coordinates' => $lngLatCoords,
                'lat_lngs' => array_map(fn ($c) => [$c[1], $c[0]], $lngLatCoords),
            ];
        }

        $totalSpans = max(1, $pointCount - 1);
        $jamRatio = round($jamPoints / $totalSpans, 3);
        $jamRiskRatio = (float) config('maps.routing.sla.jam_risk_ratio', 0.15);
        $hasLongJam = $jamRatio >= $jamRiskRatio || $jamDistanceMeters >= 600.0 || $maxConsecutiveJamPoints >= 4;

        return [
            'segments' => $segments,
            'jam_ratio' => $jamRatio,
            'has_long_jam' => $hasLongJam,
        ];
    }

    /**
     * Parse Google Routes API v2 duration strings (e.g. "1420s", "45.2s") into integer seconds.
     */
    protected function parseDurationSeconds(mixed $value): int
    {
        if (is_numeric($value)) {
            return max(0, (int) round((float) $value));
        }

        $raw = trim((string) $value);
        if (preg_match('/^(\d+(?:\.\d+)?)s$/i', $raw, $matches)) {
            return max(0, (int) round((float) $matches[1]));
        }

        return max(0, (int) filter_var($raw, FILTER_SANITIZE_NUMBER_INT));
    }

    /**
     * Build a 3-minute departure bucket key for cost-efficient caching.
     */
    protected function resolveDepartureBucket(?string $departureTime): string
    {
        if ($departureTime && preg_match('/^\d{2}:\d{2}$/', $departureTime)) {
            return 'dep_' . str_replace(':', '', $departureTime) . '_' . (int) floor(time() / $this->cacheTtlSeconds);
        }

        return 'live_' . (int) floor(time() / $this->cacheTtlSeconds);
    }

    /**
     * Parse Google Routes API v2 navigation steps into Indonesian turn-by-turn items.
     */
    protected function parseGoogleSteps(array $googleSteps, array $coords): array
    {
        $steps = [];
        $totalSteps = max(1, count($googleSteps));
        $coordCount = count($coords);

        foreach ($googleSteps as $idx => $step) {
            $nav = $step['navigationInstruction'] ?? [];
            $maneuver = strtoupper((string) ($nav['maneuver'] ?? 'STRAIGHT'));
            $distM = (int) ($step['distanceMeters'] ?? 0);
            $durSec = $this->parseDurationSeconds($step['staticDuration'] ?? '0s');
            $distText = $distM >= 1000 ? number_format($distM / 1000, 1, ',', '.') . ' km' : $distM . ' m';

            $icon = match ($maneuver) {
                'TURN_LEFT', 'TURN_SLIGHT_LEFT', 'TURN_SHARP_LEFT', 'RAMP_LEFT', 'FORK_LEFT', 'KEEP_LEFT' => 'turn-left',
                'TURN_RIGHT', 'TURN_SLIGHT_RIGHT', 'TURN_SHARP_RIGHT', 'RAMP_RIGHT', 'FORK_RIGHT', 'KEEP_RIGHT' => 'turn-right',
                'ROUNDABOUT_LEFT', 'ROUNDABOUT_RIGHT' => 'roundabout',
                'UTURN_LEFT', 'UTURN_RIGHT', 'U_TURN' => 'uturn',
                'DEPART' => 'depart',
                'ARRIVE' => 'arrive',
                default => 'straight',
            };

            $coordIdx = $coordCount > 1
                ? min($coordCount - 1, (int) floor(($idx / $totalSteps) * ($coordCount - 1)))
                : 0;

            $instruction = trim((string) ($nav['instructions'] ?? ''));
            if ($instruction === '') {
                $instruction = match ($icon) {
                    'turn-left' => 'Belok kiri dan lanjutkan sejauh ' . $distText,
                    'turn-right' => 'Belok kanan dan lanjutkan sejauh ' . $distText,
                    'roundabout' => 'Masuk bundaran lalu lanjutkan sejauh ' . $distText,
                    'uturn' => 'Putar balik di jalur depan',
                    'arrive' => 'Tiba di lokasi sekolah penerima MBG',
                    'depart' => 'Mulai keberangkatan dari Dapur SPPG',
                    default => 'Lurus terus sejauh ' . $distText,
                };
            }

            $steps[] = [
                'index' => $idx + 1,
                'maneuver' => $maneuver,
                'instruction' => $instruction,
                'road' => 'Jalur Google Routes',
                'distance_meters' => $distM,
                'distance_text' => $distText,
                'duration_seconds' => $durSec,
                'icon' => $icon,
                'location' => $coords[$coordIdx] ?? [0, 0],
            ];
        }

        return $steps;
    }

    /**
     * Compute truck/van route via OpenRouteService with optional avoid_polygons congestion avoidance.
     */
    protected function computeWithOrs(float $fromLat, float $fromLng, float $toLat, float $toLng, ?array $avoidPolygon = null): array
    {
        $avoidHash = $avoidPolygon ? md5(json_encode($avoidPolygon)) : 'none';
        $cacheKey = sprintf('ors_route:%.5f:%.5f:%.5f:%.5f:%s:%s', $fromLat, $fromLng, $toLat, $toLng, $this->orsProfile, $avoidHash);

        return Cache::remember($cacheKey, now()->addSeconds($this->cacheTtlSeconds), function () use ($fromLat, $fromLng, $toLat, $toLng, $avoidPolygon) {
            $payload = [
                'coordinates' => [
                    [$fromLng, $fromLat],
                    [$toLng, $toLat],
                ],
                'instructions' => true,
                'language' => 'id',
                'units' => 'm',
            ];

            if (!empty($avoidPolygon) && count($avoidPolygon) >= 4) {
                $payload['options'] = [
                    'avoid_polygons' => [
                        'type' => 'Polygon',
                        'coordinates' => [$avoidPolygon],
                    ],
                ];
            } else {
                $payload['alternative_routes'] = [
                    'target_count' => 2,
                    'weight_factor' => 1.4,
                    'share_factor' => 0.6,
                ];
            }

            $response = Http::withHeaders([
                'Authorization' => $this->orsApiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json, application/geo+json',
            ])->timeout(8)->post("https://api.openrouteservice.org/v2/directions/{$this->orsProfile}/geojson", $payload);

            if (!$response->successful()) {
                throw new \RuntimeException('ORS directions error: ' . $response->body());
            }

            $data = $response->json();
            $features = $data['features'] ?? [];
            if (empty($features)) {
                throw new \RuntimeException('No routes returned from ORS.');
            }

            $formatted = [];
            foreach ($features as $idx => $feature) {
                $coords = $feature['geometry']['coordinates'] ?? [];
                $summary = $feature['properties']['summary'] ?? [];
                $distanceMeters = (int) round($summary['distance'] ?? 0);
                $distanceKm = round($distanceMeters / 1000, 2);
                $durationSec = (int) round($summary['duration'] ?? 0);
                $durationMin = max(1, (int) round($durationSec / 60));

                $rawSteps = $feature['properties']['segments'][0]['steps'] ?? [];
                $steps = !empty($rawSteps) ? $this->parseOrsSteps($rawSteps, $coords) : $this->generateSyntheticSteps($coords, $distanceKm);

                $formatted[] = [
                    'name' => $idx === 0
                        ? ($avoidPolygon ? 'Rute Penghindaran Kemacetan (ORS)' : 'Rute Utama Armada (ORS)')
                        : 'Rute Alternatif ' . $idx,
                    'distance_meters' => $distanceMeters,
                    'distance_km' => $distanceKm,
                    'duration_seconds' => $durationSec,
                    'duration_minutes' => $durationMin,
                    'static_duration_seconds' => $durationSec,
                    'static_duration_minutes' => $durationMin,
                    'traffic_delay_minutes' => 0,
                    'coordinates' => $coords,
                    'lat_lngs' => array_map(fn ($c) => [$c[1], $c[0]], $coords),
                    'steps' => $steps,
                    'traffic_segments' => $this->generateFallbackTrafficSegments($coords),
                    'traffic_jam_ratio' => 0.0,
                    'has_long_traffic_jam' => false,
                    'food_safety_sla' => $this->evaluateFoodSafetySla($durationMin, false),
                ];
            }

            $primary = array_shift($formatted);
            if (empty($formatted) && !empty($primary['coordinates'])) {
                $altRoute = $this->generateAlternativeFromPrimary($primary);
                if ($altRoute) {
                    $formatted[] = $altRoute;
                }
            }
            $primary['food_safety_sla'] = $this->evaluateFoodSafetySla($primary['duration_minutes'], false, $formatted);

            return [
                'provider' => 'ors',
                'routing_source' => 'fallback_ors',
                'cached' => false,
                'primary' => $primary,
                'alternatives' => $formatted,
                'updated_at' => now()->toIso8601String(),
            ];
        });
    }

    /**
     * Parse OpenRouteService step instructions.
     */
    protected function parseOrsSteps(array $rawSteps, array $coords): array
    {
        $steps = [];
        foreach ($rawSteps as $idx => $step) {
            $distM = (int) round($step['distance'] ?? 0);
            $distText = $distM >= 1000 ? number_format($distM / 1000, 1, ',', '.') . ' km' : $distM . ' m';
            $type = (int) ($step['type'] ?? 0);
            $icon = match ($type) {
                0, 2, 4 => 'turn-left',
                1, 3, 5 => 'turn-right',
                7, 8 => 'roundabout',
                10 => 'arrive',
                11 => 'depart',
                default => 'straight',
            };
            $wayPointIdx = (int) ($step['way_points'][0] ?? 0);

            $steps[] = [
                'index' => $idx + 1,
                'instruction' => $step['instruction'] ?? ('Lanjutkan perjalanan sejauh ' . $distText),
                'road' => trim($step['name'] ?? '') ?: 'Jalur Distribusi',
                'distance_meters' => $distM,
                'distance_text' => $distText,
                'duration_seconds' => (int) round($step['duration'] ?? 0),
                'icon' => $icon,
                'location' => $coords[$wayPointIdx] ?? ($coords[0] ?? [0, 0]),
            ];
        }

        return $steps;
    }

    /**
     * Compute drive-time isochrone polygon (default 15 minutes from SPPG).
     */
    public function computeIsochrone(float $lat, float $lng, int $minutes = 15): array
    {
        $minutes = max(5, min(45, $minutes));
        $cacheKey = sprintf('isochrone:%.4f:%.4f:%d', $lat, $lng, $minutes);

        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($lat, $lng, $minutes) {
            if (!empty($this->orsApiKey)) {
                try {
                    $response = Http::withHeaders([
                        'Authorization' => $this->orsApiKey,
                        'Content-Type' => 'application/json',
                    ])->timeout(8)->post("https://api.openrouteservice.org/v2/isochrones/{$this->orsProfile}", [
                        'locations' => [[$lng, $lat]],
                        'range' => [$minutes * 60],
                        'smoothing' => 15,
                    ]);

                    if ($response->successful()) {
                        $json = $response->json();
                        if (!empty($json['features'])) {
                            return [
                                'provider' => 'ors',
                                'minutes' => $minutes,
                                'geojson' => $json,
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('ORS isochrone fallback triggered: ' . $e->getMessage());
                }
            }

            // Realistic urban Surabaya–Sidoarjo fallback polygon (~26 km/h average urban van speed)
            $radiusKm = ($minutes / 60) * 26.0;
            $points = [];
            $segments = 24;
            $earthLatDeg = $radiusKm / 111.32;
            $earthLngDeg = $radiusKm / (111.32 * cos(deg2rad($lat)));

            for ($i = 0; $i <= $segments; $i++) {
                $angle = ($i / $segments) * 2 * M_PI;
                $nudge = 1.0 + (0.14 * cos(2 * $angle)) + (0.06 * sin(3 * $angle));
                $pLng = round($lng + cos($angle) * $earthLngDeg * $nudge, 6);
                $pLat = round($lat + sin($angle) * $earthLatDeg * $nudge, 6);
                $points[] = [$pLng, $pLat];
            }

            return [
                'provider' => 'estimated',
                'minutes' => $minutes,
                'geojson' => [
                    'type' => 'FeatureCollection',
                    'features' => [
                        [
                            'type' => 'Feature',
                            'properties' => [
                                'value' => $minutes * 60,
                                'minutes' => $minutes,
                            ],
                            'geometry' => [
                                'type' => 'Polygon',
                                'coordinates' => [$points],
                            ],
                        ],
                    ],
                ],
            ];
        });
    }

    /**
     * Compute route using OSRM as automatic fallback when Google Routes API v2 is unavailable or unconfigured.
     */
    protected function computeWithOsrm(float $fromLat, float $fromLng, float $toLat, float $toLng): array
    {
        $cacheKey = sprintf('osrm_route_v2:%.5f:%.5f:%.5f:%.5f', round($fromLat, 5), round($fromLng, 5), round($toLat, 5), round($toLng, 5));

        return Cache::remember($cacheKey, now()->addSeconds($this->cacheTtlSeconds), function () use ($fromLat, $fromLng, $toLat, $toLng) {
            $url = sprintf(
                '%s/route/v1/driving/%.6f,%.6f;%.6f,%.6f?overview=full&geometries=geojson&alternatives=true&steps=true',
                $this->osrmBaseUrl,
                $fromLng,
                $fromLat,
                $toLng,
                $toLat
            );

            try {
                $response = Http::timeout(6)->get($url);
                if ($response->successful()) {
                    $data = $response->json();
                    if (($data['code'] ?? '') === 'Ok' && !empty($data['routes'])) {
                        return $this->formatOsrmRoutes($data['routes']);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('OSRM fallback request error: ' . $e->getMessage());
            }

            return $this->generateFallbackRoute($fromLat, $fromLng, $toLat, $toLng);
        });
    }

    /**
     * Format OSRM route objects into unified schema matching Google Routes v2 contract.
     */
    protected function formatOsrmRoutes(array $routes): array
    {
        $formatted = [];

        foreach ($routes as $idx => $route) {
            $coords = $route['geometry']['coordinates'] ?? []; // GeoJSON [lng, lat]
            $distanceMeters = (int) round($route['distance'] ?? 0);
            $distanceKm = round($distanceMeters / 1000, 2);
            $durationSec = (int) round($route['duration'] ?? 0);
            $durationMin = max(1, (int) round($durationSec / 60));

            $osrmSteps = $route['legs'][0]['steps'] ?? [];
            $steps = !empty($osrmSteps) ? $this->parseOsrmSteps($osrmSteps) : $this->generateSyntheticSteps($coords, $distanceKm);
            $trafficSegments = $this->generateFallbackTrafficSegments($coords);

            $formatted[] = [
                'name' => $idx === 0 ? 'Rute Utama (Fallback OSRM)' : 'Rute Alternatif ' . $idx,
                'route_labels' => $idx === 0 ? ['DEFAULT_ROUTE'] : ['ALTERNATE_ROUTE'],
                'distance_meters' => $distanceMeters,
                'distance_km' => $distanceKm,
                'duration_seconds' => $durationSec,
                'duration_minutes' => $durationMin,
                'static_duration_seconds' => $durationSec,
                'static_duration_minutes' => $durationMin,
                'traffic_delay_minutes' => 0,
                'coordinates' => $coords, // [lng, lat]
                'lat_lngs' => array_map(fn ($c) => [$c[1], $c[0]], $coords),
                'steps' => $steps,
                'speed_reading_intervals' => [],
                'traffic_segments' => $trafficSegments,
                'traffic_jam_ratio' => 0.0,
                'has_long_traffic_jam' => false,
                'food_safety_sla' => $this->evaluateFoodSafetySla($durationMin, false),
            ];
        }

        $primary = array_shift($formatted);

        if (empty($formatted) && !empty($primary['coordinates'])) {
            $altRoute = $this->generateAlternativeFromPrimary($primary);
            if ($altRoute) {
                $formatted[] = $altRoute;
            }
        }

        $primary['food_safety_sla'] = $this->evaluateFoodSafetySla($primary['duration_minutes'], false, $formatted);

        return [
            'provider' => 'osrm',
            'routing_source' => 'fallback_osrm',
            'cached' => false,
            'primary' => $primary,
            'alternatives' => $formatted,
            'updated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Parse OSRM steps into user-friendly Indonesian directions with arrow types.
     */
    protected function parseOsrmSteps(array $rawSteps): array
    {
        $steps = [];

        foreach ($rawSteps as $i => $step) {
            $maneuver = $step['maneuver'] ?? [];
            $type = $maneuver['type'] ?? 'continue';
            $modifier = $maneuver['modifier'] ?? '';
            $name = trim($step['name'] ?? '');
            $distM = (int) round($step['distance'] ?? 0);
            $durSec = (int) round($step['duration'] ?? 0);
            $location = $maneuver['location'] ?? [0, 0];

            $distText = $distM >= 1000 ? number_format($distM / 1000, 1, ',', '.') . ' km' : $distM . ' m';

            $icon = 'straight';
            $instruction = '';

            if ($type === 'depart') {
                $icon = 'depart';
                $instruction = 'Mulai perjalanan' . ($name ? ' di ' . $name : ' dari Dapur SPPG');
            } elseif ($type === 'arrive') {
                $icon = 'arrive';
                $instruction = 'Tiba di lokasi sekolah penerima MBG';
            } elseif ($type === 'turn') {
                if (str_contains($modifier, 'left')) {
                    $icon = 'turn-left';
                    $instruction = 'Belok kiri' . ($name ? ' ke ' . $name : '');
                } elseif (str_contains($modifier, 'right')) {
                    $icon = 'turn-right';
                    $instruction = 'Belok kanan' . ($name ? ' ke ' . $name : '');
                } elseif ($modifier === 'u-turn') {
                    $icon = 'uturn';
                    $instruction = 'Putar balik di ' . ($name ?: 'depan');
                } else {
                    $icon = 'straight';
                    $instruction = 'Lurus terus di ' . ($name ?: 'jalan utama');
                }
            } elseif ($type === 'new name' || $type === 'continue') {
                $icon = 'straight';
                $instruction = 'Lurus terus mengikuti ' . ($name ?: 'jalan utama');
            } elseif ($type === 'roundabout') {
                $icon = 'roundabout';
                $instruction = 'Masuk bundaran' . ($name ? ' menuju ' . $name : '');
            } else {
                $icon = 'straight';
                $instruction = 'Lanjutkan perjalanan' . ($name ? ' di ' . $name : '');
            }

            $steps[] = [
                'index' => $i + 1,
                'instruction' => $instruction,
                'road' => $name ?: 'Jalur Arteri',
                'distance_meters' => $distM,
                'distance_text' => $distText,
                'duration_seconds' => $durSec,
                'icon' => $icon,
                'location' => $location,
            ];
        }

        return $steps;
    }

    /**
     * Generate synthetic turn-by-turn steps along real Surabaya-Sidoarjo arteries for offline fallback.
     */
    protected function generateSyntheticSteps(array $coords, float $totalKm): array
    {
        $count = count($coords);
        if ($count < 2) {
            return [];
        }

        $arteries = [
            'Jl. Rungkut Industri Raya',
            'Jl. Raya Jemursari',
            'Jl. Ahmad Yani (Arteri Surabaya–Sidoarjo)',
            'Jl. Raya Waru',
        ];

        $totalDistM = max(400, (int) round($totalKm * 1000));
        $chunkM = (int) round($totalDistM / 4);

        return [
            [
                'index' => 1,
                'instruction' => 'Mulai keberangkatan dari Fasilitas Dapur SPPG',
                'road' => $arteries[0],
                'distance_meters' => min(500, $chunkM),
                'distance_text' => min(500, $chunkM) . ' m',
                'duration_seconds' => 90,
                'icon' => 'depart',
                'location' => $coords[0],
            ],
            [
                'index' => 2,
                'instruction' => 'Belok kanan menuju ' . $arteries[1],
                'road' => $arteries[1],
                'distance_meters' => $chunkM,
                'distance_text' => number_format($chunkM / 1000, 1, ',', '.') . ' km',
                'duration_seconds' => 240,
                'icon' => 'turn-right',
                'location' => $coords[min(3, $count - 1)],
            ],
            [
                'index' => 3,
                'instruction' => 'Lurus terus menyusuri koridor ' . $arteries[2],
                'road' => $arteries[2],
                'distance_meters' => $chunkM * 2,
                'distance_text' => number_format(($chunkM * 2) / 1000, 1, ',', '.') . ' km',
                'duration_seconds' => 380,
                'icon' => 'straight',
                'location' => $coords[min((int) floor($count / 2), $count - 1)],
            ],
            [
                'index' => 4,
                'instruction' => 'Belok kiri ke gerbang sekolah tujuan',
                'road' => $arteries[3],
                'distance_meters' => 350,
                'distance_text' => '350 m',
                'duration_seconds' => 60,
                'icon' => 'turn-left',
                'location' => $coords[max(0, $count - 2)],
            ],
            [
                'index' => 5,
                'instruction' => 'Tiba di gerbang sekolah penerima MBG',
                'road' => 'Titik Pembongkaran Makanan',
                'distance_meters' => 0,
                'distance_text' => '0 m',
                'duration_seconds' => 0,
                'icon' => 'arrive',
                'location' => $coords[$count - 1],
            ],
        ];
    }

    /**
     * Fallback traffic segments when speedReadingIntervals are unavailable (OSRM / offline fallback).
     */
    protected function generateFallbackTrafficSegments(array $coords): array
    {
        if (count($coords) < 2) {
            return [];
        }

        return [
            [
                'speed' => 'NORMAL',
                'status' => 'smooth',
                'color' => '#059669',
                'label' => 'Estimasi Lancar',
                'start_index' => 0,
                'end_index' => count($coords) - 1,
                'coordinates' => $coords,
                'lat_lngs' => array_map(fn ($c) => [$c[1], $c[0]], $coords),
            ],
        ];
    }

    /**
     * Generate a realistic alternative route with slight waypoint deviation when OSRM provides only 1.
     */
    protected function generateAlternativeFromPrimary(array $primary): ?array
    {
        $origCoords = $primary['coordinates'];
        $count = count($origCoords);
        if ($count < 6) {
            return null;
        }

        $altCoords = [];
        foreach ($origCoords as $i => $point) {
            $ratio = $i / $count;
            if ($ratio > 0.25 && $ratio < 0.75) {
                $factor = sin(($ratio - 0.25) / 0.5 * M_PI);
                $altLng = $point[0] + (0.012 * $factor);
                $altLat = $point[1] - (0.008 * $factor);
                $altCoords[] = [round($altLng, 6), round($altLat, 6)];
            } else {
                $altCoords[] = $point;
            }
        }

        $distanceKm = round($primary['distance_km'] * 1.08, 2);
        $durationMin = max(1, (int) round($primary['duration_minutes'] * 1.15));

        return [
            'name' => 'Rute Alternatif Arteri Sekunder',
            'route_labels' => ['ALTERNATE_ROUTE'],
            'distance_meters' => (int) round($distanceKm * 1000),
            'distance_km' => $distanceKm,
            'duration_seconds' => $durationMin * 60,
            'duration_minutes' => $durationMin,
            'static_duration_seconds' => $durationMin * 60,
            'static_duration_minutes' => $durationMin,
            'traffic_delay_minutes' => 0,
            'coordinates' => $altCoords,
            'lat_lngs' => array_map(fn ($c) => [$c[1], $c[0]], $altCoords),
            'steps' => $this->generateSyntheticSteps($altCoords, $distanceKm),
            'speed_reading_intervals' => [],
            'traffic_segments' => $this->generateFallbackTrafficSegments($altCoords),
            'traffic_jam_ratio' => 0.0,
            'has_long_traffic_jam' => false,
            'food_safety_sla' => $this->evaluateFoodSafetySla($durationMin, false),
        ];
    }

    /**
     * Offline fallback in case both Google Routes API v2 and OSRM are unreachable.
     */
    protected function generateFallbackRoute(float $fromLat, float $fromLng, float $toLat, float $toLng): array
    {
        $steps = 24;
        $primaryCoords = [];
        $altCoords = [];

        for ($i = 0; $i <= $steps; $i++) {
            $t = $i / $steps;
            $lat = $fromLat + ($toLat - $fromLat) * $t;
            $lng = $fromLng + ($toLng - $fromLng) * $t;

            $curve = sin($t * M_PI) * 0.005;
            $primaryCoords[] = [round($lng + $curve, 6), round($lat + $curve, 6)];

            $altCurve = -sin($t * M_PI) * 0.012;
            $altCoords[] = [round($lng + $altCurve, 6), round($lat + $altCurve, 6)];
        }

        $distanceKm = max(0.5, $this->haversineKm($fromLat, $fromLng, $toLat, $toLng));
        $durationMin = max(5, (int) round($distanceKm * 2.2));
        $altDistanceKm = round($distanceKm * 1.12, 2);
        $altDurationMin = (int) round($durationMin * 1.18);

        $alternatives = [
            [
                'name' => 'Rute Alternatif Jalur Arteri',
                'route_labels' => ['ALTERNATE_ROUTE'],
                'distance_meters' => (int) round($altDistanceKm * 1000),
                'distance_km' => $altDistanceKm,
                'duration_seconds' => $altDurationMin * 60,
                'duration_minutes' => $altDurationMin,
                'static_duration_seconds' => $altDurationMin * 60,
                'static_duration_minutes' => $altDurationMin,
                'traffic_delay_minutes' => 0,
                'coordinates' => $altCoords,
                'lat_lngs' => array_map(fn ($c) => [$c[1], $c[0]], $altCoords),
                'steps' => $this->generateSyntheticSteps($altCoords, $altDistanceKm),
                'speed_reading_intervals' => [],
                'traffic_segments' => $this->generateFallbackTrafficSegments($altCoords),
                'traffic_jam_ratio' => 0.0,
                'has_long_traffic_jam' => false,
                'food_safety_sla' => $this->evaluateFoodSafetySla($altDurationMin, false),
            ],
        ];

        return [
            'provider' => 'simulated',
            'routing_source' => 'fallback_osrm',
            'cached' => false,
            'primary' => [
                'name' => 'Rute Utama (Estimasi Cadangan Surabaya–Sidoarjo)',
                'route_labels' => ['DEFAULT_ROUTE'],
                'distance_meters' => (int) round($distanceKm * 1000),
                'distance_km' => round($distanceKm, 2),
                'duration_seconds' => $durationMin * 60,
                'duration_minutes' => $durationMin,
                'static_duration_seconds' => $durationMin * 60,
                'static_duration_minutes' => $durationMin,
                'traffic_delay_minutes' => 0,
                'coordinates' => $primaryCoords,
                'lat_lngs' => array_map(fn ($c) => [$c[1], $c[0]], $primaryCoords),
                'steps' => $this->generateSyntheticSteps($primaryCoords, $distanceKm),
                'speed_reading_intervals' => [],
                'traffic_segments' => $this->generateFallbackTrafficSegments($primaryCoords),
                'traffic_jam_ratio' => 0.0,
                'has_long_traffic_jam' => false,
                'food_safety_sla' => $this->evaluateFoodSafetySla($durationMin, false, $alternatives),
            ],
            'alternatives' => $alternatives,
            'updated_at' => now()->toIso8601String(),
        ];
    }

    protected function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }

    /**
     * Decode Google Encoded Polyline into [[lat, lng], ...].
     */
    public function decodePolyline(string $encoded): array
    {
        $points = [];
        $index = 0;
        $len = strlen($encoded);
        $lat = 0;
        $lng = 0;

        while ($index < $len) {
            $shift = 0;
            $result = 0;
            do {
                $b = ord($encoded[$index++]) - 63;
                $result |= ($b & 0x1f) << $shift;
                $shift += 5;
            } while ($b >= 0x20 && $index < $len);
            $dlat = (($result & 1) ? ~($result >> 1) : ($result >> 1));
            $lat += $dlat;

            if ($index >= $len) {
                break;
            }

            $shift = 0;
            $result = 0;
            do {
                $b = ord($encoded[$index++]) - 63;
                $result |= ($b & 0x1f) << $shift;
                $shift += 5;
            } while ($b >= 0x20 && $index < $len);
            $dlng = (($result & 1) ? ~($result >> 1) : ($result >> 1));
            $lng += $dlng;

            $points[] = [round($lat * 1e-5, 6), round($lng * 1e-5, 6)];
        }

        return $points;
    }
}
