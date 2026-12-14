<?php

namespace Tests\Feature;

use App\Models\Distribution;
use App\Models\School;
use App\Models\Sppg;
use App\Models\User;
use App\Services\RoutingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleMapsRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $sppgUser;
    protected User $schoolUser;

    /**
     * Valid Google Encoded Polyline with 7 coordinate points along Surabaya–Sidoarjo corridor.
     */
    private const SAMPLE_ENCODED_POLYLINE = 'z_nk@k~qoTjBcEtBcEvBcExBcE|BcEzBcE';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->seed();
        $this->admin = User::where('email', 'admin@mbg.test')->firstOrFail();
        $this->sppgUser = User::where('email', 'sppg@mbg.test')->firstOrFail();
        $this->schoolUser = User::where('email', 'sekolah@mbg.test')->firstOrFail();
    }

    public function test_google_routes_v2_success_decodes_polyline_traffic_segments_and_strict_field_mask(): void
    {
        config([
            'maps.provider' => 'google',
            'maps.google.routes_key' => 'TEST_GOOGLE_ROUTES_SECRET_KEY',
            'maps.ors.api_key' => null,
        ]);

        Http::fake([
            'https://routes.googleapis.com/directions/v2:computeRoutes' => Http::response([
                'routes' => [
                    [
                        'routeLabels' => ['DEFAULT_ROUTE'],
                        'distanceMeters' => 8450,
                        'duration' => '1320s',        // 22 min (with live traffic)
                        'staticDuration' => '1020s',  // 17 min (free flow) => +5 min delay
                        'polyline' => [
                            'encodedPolyline' => self::SAMPLE_ENCODED_POLYLINE,
                        ],
                        'travelAdvisory' => [
                            'speedReadingIntervals' => [
                                ['startPolylinePointIndex' => 0, 'endPolylinePointIndex' => 2, 'speed' => 'NORMAL'],
                                ['startPolylinePointIndex' => 2, 'endPolylinePointIndex' => 4, 'speed' => 'SLOW'],
                                ['startPolylinePointIndex' => 4, 'endPolylinePointIndex' => 6, 'speed' => 'NORMAL'],
                            ],
                        ],
                        'legs' => [
                            [
                                'steps' => [
                                    [
                                        'distanceMeters' => 1200,
                                        'staticDuration' => '180s',
                                        'navigationInstruction' => [
                                            'maneuver' => 'DEPART',
                                            'instructions' => 'Mulai perjalanan ke selatan di Jl. Ahmad Yani',
                                        ],
                                    ],
                                    [
                                        'distanceMeters' => 7250,
                                        'staticDuration' => '840s',
                                        'navigationInstruction' => [
                                            'maneuver' => 'TURN_RIGHT',
                                            'instructions' => 'Belok kanan menuju gerbang sekolah tujuan',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'routeLabels' => ['FUEL_EFFICIENT'],
                        'distanceMeters' => 9100,
                        'duration' => '1560s',
                        'staticDuration' => '1380s',
                        'polyline' => [
                            'encodedPolyline' => self::SAMPLE_ENCODED_POLYLINE,
                        ],
                        'travelAdvisory' => [
                            'speedReadingIntervals' => [
                                ['startPolylinePointIndex' => 0, 'endPolylinePointIndex' => 6, 'speed' => 'NORMAL'],
                            ],
                        ],
                        'legs' => [['steps' => []]],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/route?from_lat=-7.2892&from_lng=112.7344&to_lat=-7.3450&to_lng=112.7280');

        $response->assertOk()
            ->assertJsonPath('provider', 'google')
            ->assertJsonPath('routing_source', 'google_routes')
            ->assertJsonPath('cached', false)
            ->assertJsonPath('primary.distance_km', 8.45)
            ->assertJsonPath('primary.duration_minutes', 22)
            ->assertJsonPath('primary.static_duration_minutes', 17)
            ->assertJsonPath('primary.traffic_delay_minutes', 5)
            ->assertJsonPath('primary.food_safety_sla.level', 'safe')
            ->assertJsonPath('primary.food_safety_sla.tone', 'emerald')
            ->assertJsonPath('primary.food_safety_sla.label', 'Aman — Mutu Terjaga')
            ->assertJsonPath('primary.traffic_segments.0.color', '#059669')
            ->assertJsonPath('primary.traffic_segments.1.color', '#F59E0B')
            ->assertJsonPath('primary.steps.0.icon', 'depart')
            ->assertJsonPath('primary.steps.1.icon', 'turn-right')
            ->assertJsonCount(1, 'alternatives');

        Http::assertSent(function ($request) {
            return $request->url() === RoutingService::GOOGLE_ROUTES_ENDPOINT
                && $request->hasHeader('X-Goog-Api-Key', 'TEST_GOOGLE_ROUTES_SECRET_KEY')
                && $request->hasHeader('X-Goog-FieldMask', RoutingService::GOOGLE_ROUTES_FIELD_MASK)
                && ($request['travelMode'] ?? null) === 'DRIVE'
                && ($request['routingPreference'] ?? null) === 'TRAFFIC_AWARE_OPTIMAL'
                && ($request['computeAlternativeRoutes'] ?? false) === true
                && ($request['extraComputations'] ?? []) === ['TRAFFIC_ON_POLYLINE']
                && ($request['languageCode'] ?? null) === 'id'
                && ($request['units'] ?? null) === 'METRIC';
        });

        // Second identical request hits 3-minute cache without extra Google API call
        $cachedResponse = $this->actingAs($this->admin)
            ->getJson('/api/route?from_lat=-7.2892&from_lng=112.7344&to_lat=-7.3450&to_lng=112.7280');

        $cachedResponse->assertOk()->assertJsonPath('cached', true);
        Http::assertSentCount(1);
    }

    public function test_google_routes_v2_traffic_jam_triggers_food_safety_risk_and_recommends_alternative(): void
    {
        config([
            'maps.provider' => 'google',
            'maps.google.routes_key' => 'TEST_GOOGLE_ROUTES_SECRET_KEY',
            'maps.ors.api_key' => null,
        ]);

        Http::fake([
            'https://routes.googleapis.com/directions/v2:computeRoutes' => Http::response([
                'routes' => [
                    [
                        'routeLabels' => ['DEFAULT_ROUTE'],
                        'distanceMeters' => 11200,
                        'duration' => '2940s',       // 49 min (> 45 min)
                        'staticDuration' => '1680s', // 28 min => +21 min delay
                        'polyline' => ['encodedPolyline' => self::SAMPLE_ENCODED_POLYLINE],
                        'travelAdvisory' => [
                            'speedReadingIntervals' => [
                                ['startPolylinePointIndex' => 0, 'endPolylinePointIndex' => 1, 'speed' => 'NORMAL'],
                                ['startPolylinePointIndex' => 1, 'endPolylinePointIndex' => 5, 'speed' => 'TRAFFIC_JAM'],
                                ['startPolylinePointIndex' => 5, 'endPolylinePointIndex' => 6, 'speed' => 'SLOW'],
                            ],
                        ],
                        'legs' => [['steps' => []]],
                    ],
                    [
                        'routeLabels' => ['ALTERNATE_ROUTE'],
                        'distanceMeters' => 12400,
                        'duration' => '1920s', // 32 min (17 min faster)
                        'staticDuration' => '1740s',
                        'polyline' => ['encodedPolyline' => self::SAMPLE_ENCODED_POLYLINE],
                        'travelAdvisory' => [
                            'speedReadingIntervals' => [
                                ['startPolylinePointIndex' => 0, 'endPolylinePointIndex' => 6, 'speed' => 'NORMAL'],
                            ],
                        ],
                        'legs' => [['steps' => []]],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->sppgUser)
            ->getJson('/api/route?from_lat=-7.2700&from_lng=112.7300&to_lat=-7.4200&to_lng=112.7150');

        $response->assertOk()
            ->assertJsonPath('routing_source', 'google_routes')
            ->assertJsonPath('primary.traffic_delay_minutes', 21)
            ->assertJsonPath('primary.has_long_traffic_jam', true)
            ->assertJsonPath('primary.traffic_segments.1.speed', 'TRAFFIC_JAM')
            ->assertJsonPath('primary.traffic_segments.1.color', '#DC2626')
            ->assertJsonPath('primary.food_safety_sla.level', 'risk')
            ->assertJsonPath('primary.food_safety_sla.tone', 'rose')
            ->assertJsonPath('primary.food_safety_sla.label', 'Risiko Penurunan Mutu/Suhu')
            ->assertJsonPath('primary.food_safety_sla.recommend_alternative', true)
            ->assertJsonPath('primary.food_safety_sla.recommended_alternative_index', 0);
    }

    public function test_food_safety_sla_monitor_level_between_31_and_45_minutes(): void
    {
        $service = app(RoutingService::class);

        $safe = $service->evaluateFoodSafetySla(28, false);
        $this->assertSame('safe', $safe['level']);
        $this->assertSame('emerald', $safe['tone']);

        $monitor = $service->evaluateFoodSafetySla(38, false);
        $this->assertSame('monitor', $monitor['level']);
        $this->assertSame('amber', $monitor['tone']);
        $this->assertSame('Pantau — Lalu Lintas Padat', $monitor['label']);

        $riskByJam = $service->evaluateFoodSafetySla(25, true, [
            ['duration_minutes' => 24, 'has_long_traffic_jam' => false],
        ]);
        $this->assertSame('risk', $riskByJam['level']);
        $this->assertTrue($riskByJam['recommend_alternative']);
    }

    public function test_automatic_fallback_to_osrm_when_google_routes_fails_or_quota_exceeded(): void
    {
        config([
            'maps.provider' => 'google',
            'maps.google.routes_key' => 'TEST_QUOTA_EXCEEDED_KEY',
            'maps.ors.api_key' => null,
            'maps.osrm.base_url' => 'https://router.project-osrm.org',
        ]);

        Http::fake([
            'https://routes.googleapis.com/directions/v2:computeRoutes' => Http::response([
                'error' => ['code' => 429, 'status' => 'RESOURCE_EXHAUSTED'],
            ], 429),
            'https://router.project-osrm.org/*' => Http::response([
                'code' => 'Ok',
                'routes' => [
                    [
                        'distance' => 6200,
                        'duration' => 960,
                        'geometry' => [
                            'coordinates' => [
                                [112.7344, -7.2892],
                                [112.7380, -7.3050],
                                [112.7420, -7.3210],
                            ],
                        ],
                        'legs' => [['steps' => []]],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/route?from_lat=-7.2892&from_lng=112.7344&to_lat=-7.3210&to_lng=112.7420');

        $response->assertOk()
            ->assertJsonPath('provider', 'osrm')
            ->assertJsonPath('routing_source', 'fallback_osrm')
            ->assertJsonPath('primary.distance_km', 6.2)
            ->assertJsonPath('primary.duration_minutes', 16)
            ->assertJsonPath('primary.food_safety_sla.level', 'safe');
    }

    public function test_rbac_and_key_isolation_for_maps_and_live_gps_endpoints(): void
    {
        config([
            'maps.google.browser_key' => 'PUBLIC_REFERRER_KEY',
            'maps.google.routes_key' => 'PRIVATE_SERVER_ROUTES_KEY',
        ]);

        // Guest blocked from all map endpoints
        $this->getJson('/api/route?from_lat=-7.2892&from_lng=112.7344&to_lat=-7.3210&to_lng=112.7420')->assertStatus(401);
        $this->getJson('/api/distributions/live-locations')->assertStatus(401);
        $this->getJson('/api/map-config')->assertStatus(401);

        // Routes key must never leak in /api/map-config or /dashboard
        $this->actingAs($this->admin)
            ->getJson('/api/map-config')
            ->assertOk()
            ->assertJsonPath('provider', 'google')
            ->assertJsonPath('google_browser_key', 'PUBLIC_REFERRER_KEY')
            ->assertDontSee('PRIVATE_SERVER_ROUTES_KEY');

        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('PRIVATE_SERVER_ROUTES_KEY');

        // School user cannot broadcast GPS location for a distribution
        $distribution = Distribution::firstOrFail();
        $this->actingAs($this->schoolUser)
            ->postJson("/api/distributions/{$distribution->id}/location", [
                'latitude' => -7.2892,
                'longitude' => 112.7344,
                'speed' => 30.0,
                'bearing' => 120.0,
                'recorded_at' => now()->toIso8601String(),
            ])
            ->assertStatus(403);

        // Live locations strictly scoped by role
        $schoolLive = $this->actingAs($this->schoolUser)->getJson('/api/distributions/live-locations');
        $schoolLive->assertOk();
        foreach ($schoolLive->json('distributions') ?? [] as $item) {
            $this->assertEquals((string) $this->schoolUser->school_id, (string) ($item['school']['id'] ?? ''));
        }
    }
}
