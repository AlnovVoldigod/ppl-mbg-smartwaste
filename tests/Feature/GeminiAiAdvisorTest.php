<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiAiAdvisorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_ai_advisor_requires_authentication(): void
    {
        $this->postJson('/api/ai/analyze')->assertStatus(401);
    }

    public function test_ai_advisor_uses_google_ai_studio_gemini_when_key_configured(): void
    {
        config([
            'maps.gemini.api_key' => 'AIzaFakeGeminiStudioKeyForTestOnly',
            'maps.gemini.model' => 'gemini-3.5-flash-lite',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'ringkasan' => 'Distribusi Surabaya-Sidoarjo terpantau stabil dengan SLA rata-rata aman.',
                                        'analisis_rute' => 'Koridor SPPG Pusat menuju SD Surabaya Pusat lancar di bawah 30 menit.',
                                        'analisis_waste' => 'Rasio sisa pangan perlu perhatian pada menu ikan fillet dan wadah ompreng tertunda.',
                                        'rekomendasi_aksi' => [
                                            'Pertahankan jadwal berangkat armada sebelum pukul 07:00 WIB.',
                                            'Audit berita acara selisih porsi dari petugas sekolah.',
                                            'Sahkan penjemputan wadah ompreng oleh petugas SPPG.',
                                        ],
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $admin = User::where('email', 'admin@mbg.test')->firstOrFail();

        $res = $this->actingAs($admin)->postJson('/api/ai/analyze', [
            'focus' => 'all',
            'range' => '7days',
        ]);

        $res->assertOk()
            ->assertJsonPath('provider', 'google_ai_studio')
            ->assertJsonPath('gemini_configured', true)
            ->assertJsonPath('analysis.ringkasan', 'Distribusi Surabaya-Sidoarjo terpantau stabil dengan SLA rata-rata aman.')
            ->assertJsonCount(3, 'analysis.rekomendasi_aksi');

        // Ensure secret GEMINI_API_KEY is NEVER exposed in /api/map-config or /dashboard HTML
        $configRes = $this->actingAs($admin)->getJson('/api/map-config');
        $configRes->assertOk()->assertJsonPath('gemini_enabled', true);
        $this->assertStringNotContainsString('AIzaFakeGeminiStudioKeyForTestOnly', $configRes->getContent());

        $dashRes = $this->actingAs($admin)->get('/dashboard');
        $dashRes->assertOk();
        $this->assertStringNotContainsString('AIzaFakeGeminiStudioKeyForTestOnly', $dashRes->getContent());
    }

    public function test_ai_advisor_falls_back_gracefully_when_key_empty_or_gemini_unavailable(): void
    {
        config(['maps.gemini.api_key' => '']);

        $sppgUser = User::where('email', 'sppg@mbg.test')->firstOrFail();
        $res = $this->actingAs($sppgUser)->postJson('/api/ai/analyze', [
            'focus' => 'route',
            'range' => '7days',
        ]);

        $res->assertOk()
            ->assertJsonPath('provider', 'local_heuristic')
            ->assertJsonPath('gemini_configured', false)
            ->assertJsonStructure([
                'provider',
                'provider_label',
                'generated_at',
                'snapshot' => ['total_distributed', 'waste_ratio', 'container_return_rate'],
                'analysis' => ['ringkasan', 'analisis_rute', 'analisis_waste', 'rekomendasi_aksi'],
            ]);

        $this->assertGreaterThan(0, $res->json('snapshot.total_distributed'));

        // Also verify fallback when Gemini API returns 429 quota exceeded
        config(['maps.gemini.api_key' => 'AIzaFakeQuotaKey']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Quota exceeded']], 429),
        ]);

        $schoolUser = User::where('email', 'sekolah@mbg.test')->firstOrFail();
        $this->actingAs($schoolUser)
            ->postJson('/api/ai/analyze', ['focus' => 'waste', 'range' => '30days'])
            ->assertOk()
            ->assertJsonPath('provider', 'local_heuristic')
            ->assertJsonPath('gemini_configured', true);
    }
}
