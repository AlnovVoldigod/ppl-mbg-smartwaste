<?php

namespace Tests\Feature;

use App\Models\Distribution;
use App\Models\FoodWaste;
use App\Models\Menu;
use App\Models\PackagingWaste;
use App\Models\Production;
use App\Models\School;
use App\Models\Sppg;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MbgSmartWasteTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;
    protected $sppgUser;
    protected $schoolUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('email', 'admin@mbg.test')->first();
        $this->sppgUser = User::where('email', 'sppg@mbg.test')->first();
        $this->schoolUser = User::where('email', 'sekolah@mbg.test')->first();
    }

    public function test_login_page_renders_successfully()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('MBG');
        $response->assertSee('SmartWaste');
    }

    public function test_admin_can_login_and_access_dashboard()
    {
        $response = $this->post('/login', [
            'email' => 'admin@mbg.test',
            'password' => 'password',
        ]);
        $response->assertRedirect('/dashboard');

        $dashResponse = $this->actingAs($this->admin)->get('/dashboard');
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('Total Produksi');
        $dashResponse->assertSee('Sisa Pangan');
    }

    public function test_sppg_user_can_access_dashboard_and_productions()
    {
        $response = $this->actingAs($this->sppgUser)->get('/dashboard');
        $response->assertStatus(200);

        $prodResponse = $this->actingAs($this->sppgUser)->get('/productions');
        $prodResponse->assertStatus(200);
    }

    public function test_distribution_index_renders_for_each_role()
    {
        $school = School::first();

        foreach ([$this->admin, $this->sppgUser, $this->schoolUser] as $user) {
            $response = $this->actingAs($user)->get('/distributions?school_id='.$school->id);
            $response->assertOk();
            $response->assertSee('Pelacakan Logistik Pengiriman Makanan');
        }
    }

    public function test_school_user_can_access_school_receipts()
    {
        $response = $this->actingAs($this->schoolUser)->get('/school-receipts');
        $response->assertStatus(200);
        $response->assertSee('Konfirmasi Penerimaan');
    }

    public function test_master_data_sppg_crud()
    {
        $response = $this->actingAs($this->admin)->get('/sppgs');
        $response->assertStatus(200);

        $sppg = Sppg::first();
        $showResponse = $this->actingAs($this->admin)->get("/sppgs/{$sppg->id}");
        $showResponse->assertStatus(200);
    }

    public function test_master_data_schools_crud()
    {
        $response = $this->actingAs($this->admin)->get('/schools');
        $response->assertStatus(200);

        $school = School::first();
        $showResponse = $this->actingAs($this->admin)->get("/schools/{$school->id}");
        $showResponse->assertStatus(200);
    }

    public function test_master_data_menus()
    {
        $response = $this->actingAs($this->admin)->get('/menus');
        $response->assertStatus(200);
    }

    public function test_users_management_page_accessible_by_admin_only()
    {
        $response = $this->actingAs($this->admin)->get('/users');
        $response->assertStatus(200);

        // School user must be forbidden
        $forbiddenResponse = $this->actingAs($this->schoolUser)->get('/users');
        $forbiddenResponse->assertStatus(403);
    }

    public function test_food_wastes_page()
    {
        $response = $this->actingAs($this->admin)->get('/food-wastes');
        $response->assertStatus(200);
        $response->assertSee('Penyebab');
    }

    public function test_packaging_wastes_page()
    {
        $response = $this->actingAs($this->admin)->get('/packaging-wastes');
        $response->assertStatus(200);
        $response->assertSee('Wadah Kembali');
    }

    public function test_recommendations_page_and_apply_flow()
    {
        $response = $this->actingAs($this->admin)->get('/recommendations');
        $response->assertStatus(200);
        $response->assertSee('Smart Quota');

        $school = School::first();
        $applyResponse = $this->actingAs($this->admin)->post("/recommendations/{$school->id}/apply", [
            'new_quota' => 420,
        ]);
        $applyResponse->assertSessionHas('success');
        $this->assertEquals(420, $school->fresh()->student_quota);
    }

    public function test_reports_page_and_export_pdf_and_excel()
    {
        $response = $this->actingAs($this->admin)->get('/reports');
        $response->assertStatus(200);

        // PDF export
        $pdfResponse = $this->actingAs($this->admin)->get('/reports/export-pdf');
        $pdfResponse->assertStatus(200);
        $this->assertTrue(str_contains($pdfResponse->headers->get('content-type'), 'application/pdf'));

        // Excel export
        $excelResponse = $this->actingAs($this->admin)->get('/reports/export-excel');
        $excelResponse->assertStatus(200);
    }

    public function test_routing_api_requires_auth()
    {
        $response = $this->getJson('/api/route?from_lat=-7.3160&from_lng=112.7480&to_lat=-7.3200&to_lng=112.7500');
        $response->assertStatus(401);
    }

    public function test_routing_api_returns_route_data()
    {
        $response = $this->actingAs($this->admin)->getJson('/api/route?from_lat=-7.3160&from_lng=112.7480&to_lat=-7.3200&to_lng=112.7500');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'provider',
            'primary' => [
                'name',
                'distance_km',
                'duration_minutes',
                'coordinates',
                'lat_lngs',
            ],
            'alternatives',
            'updated_at',
        ]);
    }

    public function test_distribution_location_store_requires_auth()
    {
        $distribution = Distribution::first();
        $response = $this->postJson("/api/distributions/{$distribution->id}/location", [
            'latitude' => -7.3160,
            'longitude' => 112.7480,
            'speed' => 35.5,
            'recorded_at' => now()->toIso8601String(),
        ]);
        $response->assertStatus(401);
    }

    public function test_distribution_location_store_endpoint()
    {
        $distribution = Distribution::first();
        $response = $this->actingAs($this->admin)->postJson("/api/distributions/{$distribution->id}/location", [
            'latitude' => -7.3160,
            'longitude' => 112.7480,
            'speed' => 42.0,
            'bearing' => 180.5,
            'recorded_at' => now()->toIso8601String(),
        ]);
        $response->assertStatus(201);
        $response->assertJsonPath('data.latitude', -7.3160);
        $this->assertDatabaseHas('distribution_locations', [
            'distribution_id' => $distribution->id,
            'latitude' => -7.3160,
            'longitude' => 112.7480,
        ]);
    }

    public function test_distribution_location_validation()
    {
        $distribution = Distribution::first();
        $response = $this->actingAs($this->admin)->postJson("/api/distributions/{$distribution->id}/location", [
            'latitude' => 999.0, // Invalid latitude
            'longitude' => 112.7480,
        ]);
        $response->assertStatus(422);
    }

    public function test_map_config_endpoint_hides_routes_key()
    {
        config(['maps.google.routes_key' => 'SECRET_INTERNAL_ROUTES_KEY_XYZ']);
        config(['maps.ors.api_key' => 'SECRET_ORS_KEY_ABC']);
        config(['maps.google.browser_key' => 'PUBLIC_BROWSER_KEY_123']);

        $response = $this->actingAs($this->admin)->getJson('/api/map-config');
        $response->assertStatus(200);
        $response->assertJsonPath('google_browser_key', 'PUBLIC_BROWSER_KEY_123');
        $response->assertJsonPath('ors_enabled', true);
        $response->assertDontSee('SECRET_INTERNAL_ROUTES_KEY_XYZ');
        $response->assertDontSee('SECRET_ORS_KEY_ABC');
    }

    public function test_dashboard_renders_with_map_config()
    {
        config(['maps.ors.api_key' => 'SECRET_DASH_ORS_KEY']);
        $response = $this->actingAs($this->admin)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertViewHas('mapConfig');
        $response->assertViewHas('mapData');
        $response->assertDontSee('SECRET_DASH_ORS_KEY');
    }

    public function test_command_search_requires_auth_and_scopes_by_role()
    {
        $this->getJson('/api/command-search?q=Surabaya')->assertStatus(401);

        $adminRes = $this->actingAs($this->admin)->getJson('/api/command-search?q=Surabaya');
        $adminRes->assertStatus(200)
            ->assertJsonStructure(['query', 'groups'])
            ->assertSee('SPPG Surabaya Pusat (Demo)');

        $schoolRes = $this->actingAs($this->schoolUser)->getJson('/api/command-search?q=User');
        $schoolRes->assertStatus(200)
            ->assertDontSee('Manajemen User & Role');
    }

    public function test_distribution_detail_returns_timeline_and_enforces_scope()
    {
        $distribution = Distribution::with('school')->first();

        $response = $this->actingAs($this->admin)->getJson("/api/distributions/{$distribution->id}/detail");
        $response->assertStatus(200)
            ->assertJsonStructure([
                'id',
                'code',
                'status',
                'sent_portions',
                'timeline' => [
                    ['step', 'title', 'status', 'timestamp', 'actor', 'detail'],
                ],
                'map_focus_url',
            ]);

        // Unassigned school user must get 403
        $otherSchool = School::whereKeyNot($this->schoolUser->school_id)->first();
        $otherDist = Distribution::where('school_id', $otherSchool->id)->first();
        if ($otherDist) {
            $this->actingAs($this->schoolUser)
                ->getJson("/api/distributions/{$otherDist->id}/detail")
                ->assertStatus(403);
        }
    }

    public function test_food_waste_high_waste_filter_and_sorting()
    {
        $response = $this->actingAs($this->admin)
            ->get('/food-wastes?high_waste=1&sort=wasted_portions&direction=desc');
        $response->assertStatus(200);
        $response->assertSee('Waste Tinggi');
    }

    public function test_isochrone_api_returns_geojson_fallback_when_ors_key_empty()
    {
        config(['maps.ors.api_key' => null]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/isochrone?lat=-7.2650&lng=112.7420&minutes=15');

        $response->assertStatus(200)
            ->assertJsonPath('provider', 'estimated')
            ->assertJsonPath('minutes', 15)
            ->assertJsonStructure([
                'provider',
                'minutes',
                'geojson' => ['type', 'features'],
            ]);
    }

    public function test_routing_api_uses_ors_avoid_polygon_and_falls_back_gracefully()
    {
        config(['maps.google.routes_key' => null]);
        config(['maps.ors.api_key' => 'TEST_ORS_KEY']);

        \Illuminate\Support\Facades\Http::fake([
            'api.openrouteservice.org/*' => \Illuminate\Support\Facades\Http::response([
                'type' => 'FeatureCollection',
                'features' => [
                    [
                        'type' => 'Feature',
                        'geometry' => [
                            'type' => 'LineString',
                            'coordinates' => [
                                [112.7420, -7.2650],
                                [112.7480, -7.2680],
                                [112.7520, -7.2700],
                            ],
                        ],
                        'properties' => [
                            'summary' => ['distance' => 2400, 'duration' => 360],
                            'segments' => [[
                                'steps' => [
                                    ['instruction' => 'Belok kanan ke Jl. Pemuda', 'name' => 'Jl. Pemuda', 'distance' => 600, 'duration' => 90, 'type' => 1, 'way_points' => [0, 1]],
                                ],
                            ]],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $poly = urlencode(json_encode([
            [112.744, -7.267], [112.746, -7.267], [112.746, -7.265], [112.744, -7.265], [112.744, -7.267],
        ]));

        $res = $this->actingAs($this->admin)
            ->getJson("/api/route?from_lat=-7.2650&from_lng=112.7420&to_lat=-7.2700&to_lng=112.7520&avoid_polygon={$poly}");

        $res->assertStatus(200)
            ->assertJsonPath('provider', 'ors')
            ->assertJsonPath('primary.distance_km', 2.4);
    }

    public function test_smart_quota_apply_requires_admin_role()
    {
        $school = School::first();
        $this->actingAs($this->sppgUser)
            ->post("/recommendations/{$school->id}/apply", ['new_quota' => 300])
            ->assertStatus(403);
    }

    public function test_dashboard_kpi_cache_invalidates_when_new_production_created()
    {
        $sppg = Sppg::first();
        $menu = Menu::first();

        $res1 = $this->actingAs($this->admin)->get('/dashboard?range=all');
        $res1->assertOk();
        $initialProduced = $res1->viewData('totalProduced');

        Production::create([
            'sppg_id' => $sppg->id,
            'menu_id' => $menu->id,
            'production_date' => now()->toDateString(),
            'planned_portions' => 150,
            'actual_portions' => 150,
            'created_by' => $this->admin->id,
        ]);

        $res2 = $this->actingAs($this->admin)->get('/dashboard?range=all');
        $res2->assertOk();
        $this->assertEquals($initialProduced + 150, $res2->viewData('totalProduced'));
    }

    public function test_live_gps_endpoint_returns_etag_and_304_when_idle()
    {
        $res1 = $this->actingAs($this->admin)->getJson('/api/distributions/live-locations');
        $res1->assertOk()->assertJsonStructure(['count', 'distributions', 'timestamp']);

        $etag = $res1->headers->get('ETag');
        $this->assertNotEmpty($etag);

        $res304 = $this->actingAs($this->admin)
            ->withHeaders(['If-None-Match' => $etag])
            ->getJson('/api/distributions/live-locations');
        $res304->assertStatus(304);
    }

    public function test_static_glb_model_serves_with_week_cache_header()
    {
        $res = $this->get('/models/mbg-van.glb');
        $res->assertOk();
        $cacheControl = (string) $res->headers->get('Cache-Control');
        $this->assertStringContainsString('public', $cacheControl);
        $this->assertStringContainsString('max-age=604800', $cacheControl);
    }

    public function test_school_receipt_confirmation_enforces_state_machine_and_discrepancy_notes()
    {
        $prod = Production::where('sppg_id', $this->sppgUser->sppg_id)->firstOrFail();

        // 1. Newly packed distribution cannot be confirmed by school until SPPG dispatches it
        $packed = Distribution::create([
            'production_id' => $prod->id,
            'school_id' => $this->schoolUser->school_id,
            'sent_portions' => 250,
            'status' => 'Dikemas',
        ]);

        $this->actingAs($this->schoolUser)
            ->post("/school-receipts/{$packed->id}/confirm", [
                'received_portions' => 250,
            ])
            ->assertStatus(409);

        // 2. SPPG dispatches (Dikemas -> Dalam Perjalanan), and SPPG cannot confirm receipt on school's behalf
        $this->actingAs($this->sppgUser)
            ->patch("/distributions/{$packed->id}/status", ['status' => 'Dalam Perjalanan'])
            ->assertRedirect();
        $this->assertEquals('Dalam Perjalanan', $packed->fresh()->status);

        $this->actingAs($this->sppgUser)
            ->post("/school-receipts/{$packed->id}/confirm", ['received_portions' => 250])
            ->assertStatus(403);

        // 3. School reports SHORT delivery without notes -> validation error
        $this->actingAs($this->schoolUser)
            ->post("/school-receipts/{$packed->id}/confirm", [
                'received_portions' => 245,
                'discrepancy_notes' => '',
            ])
            ->assertSessionHasErrors('discrepancy_notes');

        // 4. School reports SHORT delivery WITH mandatory notes -> succeeds
        $this->actingAs($this->schoolUser)
            ->post("/school-receipts/{$packed->id}/confirm", [
                'received_portions' => 245,
                'discrepancy_notes' => '5 porsi kurang saat penghitungan fisik di gerbang sekolah.',
            ])
            ->assertSessionHas('success');

        $packed->refresh();
        $this->assertEquals('Diterima', $packed->status);
        $this->assertEquals(245, $packed->received_portions);
        $this->assertEquals(-5, $packed->discrepancy);
        $this->assertEquals($this->schoolUser->id, $packed->confirmed_by);

        // 5. School can also report EXCESS (lebih) delivery WITH notes
        $excess = Distribution::create([
            'production_id' => $prod->id,
            'school_id' => $this->schoolUser->school_id,
            'sent_portions' => 250,
            'status' => 'Dalam Perjalanan',
        ]);

        $this->actingAs($this->schoolUser)
            ->post("/school-receipts/{$excess->id}/confirm", [
                'received_portions' => 255,
                'discrepancy_notes' => 'Terdapat 5 porsi cadangan tambahan dari dapur SPPG.',
            ])
            ->assertSessionHas('success');

        $excess->refresh();
        $this->assertEquals('Diterima', $excess->status);
        $this->assertEquals(255, $excess->received_portions);
        $this->assertEquals(5, $excess->discrepancy);
    }

    public function test_container_return_is_exclusive_to_sppg_and_readonly_for_school()
    {
        $pw = PackagingWaste::whereHas('distribution', function ($q) {
            $q->where('school_id', $this->schoolUser->school_id)
                ->where('status', 'Diterima');
        })->where('reusable_containers_sent', '>', 0)->firstOrFail();

        $pw->update([
            'reusable_containers_returned' => 0,
            'return_status' => 'Belum Dikembalikan',
            'verified_by_sppg' => false,
        ]);

        // School can view status read-only on index, but MUST be blocked (403) from creating/editing/verifying container return
        $this->actingAs($this->schoolUser)->get('/packaging-wastes')->assertOk();
        $this->actingAs($this->schoolUser)->get('/packaging-wastes/create')->assertStatus(403);
        $this->actingAs($this->schoolUser)->get("/packaging-wastes/{$pw->id}/edit")->assertStatus(403);
        $this->actingAs($this->schoolUser)->put("/packaging-wastes/{$pw->id}", [
            'single_use_waste_count' => 0,
            'single_use_waste_kg' => 0,
            'reusable_containers_returned' => $pw->reusable_containers_sent,
        ])->assertStatus(403);
        $this->actingAs($this->schoolUser)->post("/packaging-wastes/{$pw->id}/verify")->assertStatus(403);

        // SPPG CAN edit/record picked-up containers and confirm physical verification
        $this->actingAs($this->sppgUser)->get("/packaging-wastes/{$pw->id}/edit")->assertOk();
        $this->actingAs($this->sppgUser)->put("/packaging-wastes/{$pw->id}", [
            'single_use_waste_count' => 0,
            'single_use_waste_kg' => 0,
            'reusable_containers_returned' => $pw->reusable_containers_sent - 2,
            'verify_now' => 1,
        ])->assertRedirect(route('packaging-wastes.index'));

        $pw->refresh();
        $this->assertEquals($pw->reusable_containers_sent - 2, $pw->reusable_containers_returned);
        $this->assertEquals('Dikembalikan Sebagian', $pw->return_status);
        $this->assertTrue((bool) $pw->verified_by_sppg);
    }
}
