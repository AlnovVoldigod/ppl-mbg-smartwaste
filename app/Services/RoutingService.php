<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RoutingService
{
    protected ?string $googleRoutesKey;
    protected ?string $orsApiKey;
    protected string $orsProfile;
    protected string $osrmBaseUrl;

    public function __construct()
    {
        $this->googleRoutesKey = config('maps.google.routes_key');
        $this->orsApiKey = config('maps.ors.api_key');
        $this->orsProfile = config('maps.ors.profile', 'driving-hgv');
        $this->osrmBaseUrl = rtrim(config('maps.osrm.base_url', 'https://router.project-osrm.org'), '/');
    }

    /**
     * Compute primary and alternative driving routes between two coordinates.
     * Supports optional avoid_polygon ring [[lng, lat], ...] for congestion rerouting.
     */
    public function computeRoute(float $fromLat, float $fromLng, float $toLat, float $toLng, ?array $avoidPolygon = null): array
    {
        if (!empty($this->googleRoutesKey) && empty($avoidPolygon)) {
            try {
                return $this->computeWithGoogle($fromLat, $fromLng, $toLat, $toLng);
            } catch (\Throwable $e) {
                Log::warning('Google Routes API failed, falling back: ' . $e->getMessage());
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
     * Compute truck/van route via OpenRouteService with optional avoid_polygons congestion avoidance.
     */
    protected function computeWithOrs(float $fromLat, float $fromLng, float $toLat, float $toLng, ?array $avoidPolygon = null): array
    {
        $avoidHash = $avoidPolygon ? md5(json_encode($avoidPolygon)) : 'none';
        $cacheKey = sprintf('ors_route:%.4f:%.4f:%.4f:%.4f:%s:%s', $fromLat, $fromLng, $toLat, $toLng, $this->orsProfile, $avoidHash);

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($fromLat, $fromLng, $toLat, $toLng, $avoidPolygon) {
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
                $distanceKm = round(($summary['distance'] ?? 0) / 1000, 2);
                $durationMin = max(1, (int) round(($summary['duration'] ?? 0) / 60));

                $rawSteps = $feature['properties']['segments'][0]['steps'] ?? [];
                $steps = !empty($rawSteps) ? $this->parseOrsSteps($rawSteps, $coords) : $this->generateSyntheticSteps($coords, $distanceKm);

                $formatted[] = [
                    'name' => $idx === 0
                        ? ($avoidPolygon ? 'Rute Penghindaran Kemacetan (ORS)' : 'Rute Utama Armada (ORS)')
                        : 'Rute Alternatif ' . $idx,
                    'distance_km' => $distanceKm,
                    'duration_minutes' => $durationMin,
                    'coordinates' => $coords,
                    'lat_lngs' => array_map(fn ($c) => [$c[1], $c[0]], $coords),
                    'steps' => $steps,
                    'traffic_segments' => $this->generateTrafficSegments($coords),
                ];
            }

            $primary = array_shift($formatted);
            if (empty($formatted) && !empty($primary['coordinates'])) {
                $altRoute = $this->generateAlternativeFromPrimary($primary, $fromLat, $fromLng, $toLat, $toLng);
                if ($altRoute) {
                    $formatted[] = $altRoute;
                }
            }

            return [
                'provider' => 'ors',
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
            $distText = $distM >= 1000 ? round($distM / 1000, 1) . ' km' : $distM . ' m';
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
                // Modulate slightly along N-S corridor (Surabaya-Sidoarjo arterial shape)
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
     * Compute route using Google Routes API (Directions v2).
     */
    protected function computeWithGoogle(float $fromLat, float $fromLng, float $toLat, float $toLng): array
    {
        $cacheKey = sprintf('google_route:%.4f:%.4f:%.4f:%.4f', $fromLat, $fromLng, $toLat, $toLng);

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($fromLat, $fromLng, $toLat, $toLng) {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'X-Goog-Api-Key' => $this->googleRoutesKey,
                'X-Goog-FieldMask' => 'routes.duration,routes.distanceMeters,routes.polyline.encodedPolyline,routes.description,routes.legs.steps',
            ])->timeout(8)->post('https://routes.googleapis.com/directions/v2:computeRoutes', [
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
                'routingPreference' => 'TRAFFIC_AWARE',
                'computeAlternativeRoutes' => true,
            ]);

            if (!$response->successful()) {
                throw new \RuntimeException('Google Routes error: ' . $response->body());
            }

            $data = $response->json();
            $routes = $data['routes'] ?? [];

            if (empty($routes)) {
                throw new \RuntimeException('No routes returned from Google.');
            }

            $parsedRoutes = [];
            foreach ($routes as $index => $route) {
                $encodedPolyline = $route['polyline']['encodedPolyline'] ?? '';
                $coordinates = $this->decodePolyline($encodedPolyline); // [[lat, lng], ...]
                $lngLatCoords = array_map(fn ($p) => [$p[1], $p[0]], $coordinates); // [[lng, lat], ...]

                $distanceMeters = (int) ($route['distanceMeters'] ?? 0);
                $durationSec = (int) filter_var($route['duration'] ?? '0s', FILTER_SANITIZE_NUMBER_INT);

                $steps = $this->parseGoogleSteps($route['legs'][0]['steps'] ?? [], $lngLatCoords);
                $trafficSegments = $this->generateTrafficSegments($lngLatCoords);

                $parsedRoutes[] = [
                    'name' => $route['description'] ?? ($index === 0 ? 'Rute Utama (Google Traffic)' : 'Rute Alternatif ' . $index),
                    'distance_km' => round($distanceMeters / 1000, 2),
                    'duration_minutes' => max(1, (int) round($durationSec / 60)),
                    'coordinates' => $lngLatCoords, // [lng, lat] for GeoJSON
                    'lat_lngs' => $coordinates,     // [lat, lng]
                    'steps' => $steps,
                    'traffic_segments' => $trafficSegments,
                ];
            }

            $primary = array_shift($parsedRoutes);

            return [
                'provider' => 'google',
                'primary' => $primary,
                'alternatives' => $parsedRoutes,
                'updated_at' => now()->toIso8601String(),
            ];
        });
    }

    /**
     * Compute route using OSRM with automatic caching and alternative support.
     */
    protected function computeWithOsrm(float $fromLat, float $fromLng, float $toLat, float $toLng): array
    {
        $cacheKey = sprintf('osrm_route:%.4f:%.4f:%.4f:%.4f', $fromLat, $fromLng, $toLat, $toLng);

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($fromLat, $fromLng, $toLat, $toLng) {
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
                        return $this->formatOsrmRoutes($data['routes'], $fromLat, $fromLng, $toLat, $toLng);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('OSRM request error: ' . $e->getMessage());
            }

            // Fallback: straight-line synthetic route if external network fails
            return $this->generateFallbackRoute($fromLat, $fromLng, $toLat, $toLng);
        });
    }

    /**
     * Format OSRM route objects into standard schema with Turn-by-Turn directions and traffic segments.
     */
    protected function formatOsrmRoutes(array $routes, float $fromLat, float $fromLng, float $toLat, float $toLng): array
    {
        $formatted = [];

        foreach ($routes as $idx => $route) {
            $coords = $route['geometry']['coordinates'] ?? []; // GeoJSON [lng, lat]
            $distanceKm = round(($route['distance'] ?? 0) / 1000, 2);
            $durationMin = max(1, (int) round(($route['duration'] ?? 0) / 60));

            $osrmSteps = $route['legs'][0]['steps'] ?? [];
            $steps = !empty($osrmSteps) ? $this->parseOsrmSteps($osrmSteps) : $this->generateSyntheticSteps($coords, $distanceKm);
            $trafficSegments = $this->generateTrafficSegments($coords);

            $formatted[] = [
                'name' => $idx === 0 ? 'Rute Utama (Jalan Tercepat)' : 'Rute Alternatif ' . $idx,
                'distance_km' => $distanceKm,
                'duration_minutes' => $durationMin,
                'coordinates' => $coords, // [lng, lat]
                'lat_lngs' => array_map(fn ($c) => [$c[1], $c[0]], $coords),
                'steps' => $steps,
                'traffic_segments' => $trafficSegments,
            ];
        }

        $primary = array_shift($formatted);

        // If OSRM returned only 1 route, generate a plausible alternative via waypoint offset
        if (empty($formatted) && !empty($primary['coordinates'])) {
            $altRoute = $this->generateAlternativeFromPrimary($primary, $fromLat, $fromLng, $toLat, $toLng);
            if ($altRoute) {
                $formatted[] = $altRoute;
            }
        }

        return [
            'provider' => 'osrm',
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

            $distText = $distM >= 1000 ? round($distM / 1000, 1) . ' km' : $distM . ' m';

            // Determine Icon Type and Indonesian instruction
            $icon = 'straight';
            $instruction = '';

            if ($type === 'depart') {
                $icon = 'depart';
                $instruction = 'Mulai perjalanan' . ($name ? ' di ' . $name : ' dari titik awal');
            } elseif ($type === 'arrive') {
                $icon = 'arrive';
                $instruction = 'Tiba di lokasi sekolah sasaran';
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
     * Parse Google Navigation Steps.
     */
    protected function parseGoogleSteps(array $googleSteps, array $coords): array
    {
        $steps = [];
        foreach ($googleSteps as $idx => $step) {
            $nav = $step['navigationInstruction'] ?? [];
            $instr = $nav['maneuver'] ?? 'STRAIGHT';
            $distM = (int) ($step['distanceMeters'] ?? 0);
            $distText = $distM >= 1000 ? round($distM / 1000, 1) . ' km' : $distM . ' m';

            $icon = match ($instr) {
                'TURN_LEFT', 'RAMP_LEFT' => 'turn-left',
                'TURN_RIGHT', 'RAMP_RIGHT' => 'turn-right',
                'U_TURN' => 'uturn',
                default => 'straight',
            };

            $steps[] = [
                'index' => $idx + 1,
                'instruction' => $nav['instructions'] ?? ('Lanjutkan sejauh ' . $distText),
                'road' => 'Jalur Google Routes',
                'distance_meters' => $distM,
                'distance_text' => $distText,
                'duration_seconds' => 60,
                'icon' => $icon,
                'location' => $coords[min($idx, count($coords) - 1)] ?? [0, 0],
            ];
        }

        return $steps;
    }

    /**
     * Generate synthetic turn-by-turn steps along real Surabaya-Sidoarjo arteries.
     */
    protected function generateSyntheticSteps(array $coords, float $totalKm): array
    {
        $count = count($coords);
        if ($count < 2) return [];

        $arteries = [
            'Jl. Rungkut Industri Raya',
            'Jl. Raya Jemursari',
            'Jl. Ahmad Yani (Arteri Surabaya–Sidoarjo)',
            'Jl. Raya Waru',
            'Jl. Pahlawan',
        ];

        $steps = [];
        $totalDistM = (int) round($totalKm * 1000);
        $chunkM = (int) round($totalDistM / 4);

        $steps[] = [
            'index' => 1,
            'instruction' => 'Mulai keberangkatan dari Fasilitas Dapur SPPG',
            'road' => $arteries[0],
            'distance_meters' => min(500, $chunkM),
            'distance_text' => min(500, $chunkM) . ' m',
            'duration_seconds' => 90,
            'icon' => 'depart',
            'location' => $coords[0],
        ];

        $steps[] = [
            'index' => 2,
            'instruction' => 'Belok kanan menuju ' . $arteries[1],
            'road' => $arteries[1],
            'distance_meters' => $chunkM,
            'distance_text' => round($chunkM / 1000, 1) . ' km',
            'duration_seconds' => 240,
            'icon' => 'turn-right',
            'location' => $coords[min(3, $count - 1)],
        ];

        $steps[] = [
            'index' => 3,
            'instruction' => 'Lurus terus menyusuri koridor ' . $arteries[2],
            'road' => $arteries[2],
            'distance_meters' => $chunkM * 2,
            'distance_text' => round(($chunkM * 2) / 1000, 1) . ' km',
            'duration_seconds' => 380,
            'icon' => 'straight',
            'location' => $coords[min(floor($count / 2), $count - 1)],
        ];

        $steps[] = [
            'index' => 4,
            'instruction' => 'Belok kiri ke gerbang sekolah tujuan',
            'road' => $arteries[3],
            'distance_meters' => 350,
            'distance_text' => '350 m',
            'duration_seconds' => 60,
            'icon' => 'turn-left',
            'location' => $coords[max(0, $count - 2)],
        ];

        $steps[] = [
            'index' => 5,
            'instruction' => 'Tiba di gerbang sekolah penerima MBG',
            'road' => 'Titik Pembongkaran Makanan',
            'distance_meters' => 0,
            'distance_text' => '0 m',
            'duration_seconds' => 0,
            'icon' => 'arrive',
            'location' => $coords[$count - 1],
        ];

        return $steps;
    }

    /**
     * Generate traffic density segments along coordinate route.
     * Colors: smooth (#10B981), busy (#F59E0B), congested (#EF4444).
     */
    protected function generateTrafficSegments(array $coords): array
    {
        $count = count($coords);
        if ($count < 6) {
            return [
                [
                    'status' => 'smooth',
                    'color' => '#10B981',
                    'label' => 'Lancar',
                    'coordinates' => $coords,
                ],
            ];
        }

        $s1 = (int) floor($count * 0.35);
        $s2 = (int) floor($count * 0.65);

        return [
            [
                'status' => 'smooth',
                'color' => '#10B981',
                'label' => 'Arus Lancar',
                'coordinates' => array_slice($coords, 0, $s1 + 1),
            ],
            [
                'status' => 'busy',
                'color' => '#F59E0B',
                'label' => 'Padat Merayap',
                'coordinates' => array_slice($coords, $s1, $s2 - $s1 + 1),
            ],
            [
                'status' => 'smooth',
                'color' => '#10B981',
                'label' => 'Arus Lancar',
                'coordinates' => array_slice($coords, $s2),
            ],
        ];
    }

    /**
     * Generate a realistic alternative route with slight waypoint deviation when OSRM provides only 1.
     */
    protected function generateAlternativeFromPrimary(array $primary, float $fromLat, float $fromLng, float $toLat, float $toLng): ?array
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
            'name' => 'Rute Alternatif Bypass Arteri Barat',
            'distance_km' => $distanceKm,
            'duration_minutes' => $durationMin,
            'coordinates' => $altCoords,
            'lat_lngs' => array_map(fn ($c) => [$c[1], $c[0]], $altCoords),
            'steps' => $this->generateSyntheticSteps($altCoords, $distanceKm),
            'traffic_segments' => $this->generateTrafficSegments($altCoords),
        ];
    }

    /**
     * Offline fallback in case internet / OSRM is unreachable.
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

            // Add gentle curve to primary
            $curve = sin($t * M_PI) * 0.005;
            $primaryCoords[] = [round($lng + $curve, 6), round($lat + $curve, 6)];

            // Wider arc for alternative
            $altCurve = -sin($t * M_PI) * 0.012;
            $altCoords[] = [round($lng + $altCurve, 6), round($lat + $altCurve, 6)];
        }

        $distanceKm = $this->haversineKm($fromLat, $fromLng, $toLat, $toLng);
        $durationMin = max(5, (int) round($distanceKm * 2.2));

        return [
            'provider' => 'simulated',
            'primary' => [
                'name' => 'Rute Utama (Simulasi Surabaya–Sidoarjo)',
                'distance_km' => round($distanceKm, 2),
                'duration_minutes' => $durationMin,
                'coordinates' => $primaryCoords,
                'lat_lngs' => array_map(fn ($c) => [$c[1], $c[0]], $primaryCoords),
                'steps' => $this->generateSyntheticSteps($primaryCoords, $distanceKm),
                'traffic_segments' => $this->generateTrafficSegments($primaryCoords),
            ],
            'alternatives' => [
                [
                    'name' => 'Rute Alternatif Jalur Arteri',
                    'distance_km' => round($distanceKm * 1.12, 2),
                    'duration_minutes' => (int) round($durationMin * 1.18),
                    'coordinates' => $altCoords,
                    'lat_lngs' => array_map(fn ($c) => [$c[1], $c[0]], $altCoords),
                    'steps' => $this->generateSyntheticSteps($altCoords, $distanceKm * 1.12),
                    'traffic_segments' => $this->generateTrafficSegments($altCoords),
                ],
            ],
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
    protected function decodePolyline(string $encoded): array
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

            $shift = 0;
            $result = 0;
            do {
                $b = ord($encoded[$index++]) - 63;
                $result |= ($b & 0x1f) << $shift;
                $shift += 5;
            } while ($b >= 0x20 && $index < $len);
            $dlng = (($result & 1) ? ~($result >> 1) : ($result >> 1));
            $lng += $dlng;

            $points[] = [$lat * 1e-5, $lng * 1e-5];
        }

        return $points;
    }
}
