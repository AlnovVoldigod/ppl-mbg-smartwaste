<?php

namespace App\Services;

use App\Models\Distribution;
use App\Models\FoodWaste;
use App\Models\PackagingWaste;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MbgAiAdvisorService
{
    /**
     * Analyze live role-scoped MBG SmartWaste operations using Google AI Studio (Gemini API),
     * with automatic deterministic operational analytics fallback when GEMINI_API_KEY is empty or unavailable.
     */
    public function analyze(User $user, string $focus = 'all', string $range = '7days'): array
    {
        $snapshot = $this->buildOperationalSnapshot($user, $range);
        $apiKey = trim((string) config('maps.gemini.api_key', ''));
        $model = trim((string) config('maps.gemini.model', 'gemini-3.5-flash-lite')) ?: 'gemini-3.5-flash-lite';

        if ($apiKey !== '') {
            $candidates = array_values(array_unique(array_filter([
                $model,
                'gemini-flash-lite-latest',
                'gemini-3.5-flash',
                'gemini-2.5-flash-lite',
                'gemini-flash-latest',
            ])));

            foreach ($candidates as $candidateModel) {
                $geminiResult = $this->queryGemini($apiKey, $candidateModel, $user, $focus, $snapshot);
                if ($geminiResult !== null) {
                    return [
                        'provider' => 'google_ai_studio',
                        'provider_label' => 'Google AI Studio · ' . $candidateModel,
                        'gemini_configured' => true,
                        'focus' => $focus,
                        'generated_at' => now()->format('H:i') . ' WIB',
                        'snapshot' => $snapshot['public_metrics'],
                        'analysis' => $geminiResult,
                    ];
                }
            }
        }

        return [
            'provider' => 'local_heuristic',
            'provider_label' => $apiKey !== '' ? 'Fallback Analitik Lokal (Gemini Sibuk)' : 'Analitik Lokal · Siap GEMINI_API_KEY',
            'gemini_configured' => $apiKey !== '',
            'focus' => $focus,
            'generated_at' => now()->format('H:i') . ' WIB',
            'snapshot' => $snapshot['public_metrics'],
            'analysis' => $this->buildDeterministicAnalysis($user, $focus, $snapshot),
        ];
    }

    private function buildOperationalSnapshot(User $user, string $range): array
    {
        $today = Carbon::today();
        $start = match ($range) {
            'today' => $today->copy(),
            '30days' => $today->copy()->subDays(29),
            'all' => Carbon::create(2020, 1, 1)->startOfDay(),
            default => $today->copy()->subDays(6),
        };

        $distQuery = Distribution::with(['production.sppg', 'production.menu', 'school'])
            ->whereHas('production', fn ($q) => $q->whereBetween('production_date', [$start->toDateString(), $today->toDateString()]));

        $wasteQuery = FoodWaste::with(['distribution.school', 'distribution.production.menu', 'distribution.production.sppg', 'production.sppg'])
            ->whereBetween('waste_date', [$start->toDateString(), $today->toDateString()]);

        $packQuery = PackagingWaste::with(['distribution.school'])
            ->whereBetween('recorded_date', [$start->toDateString(), $today->toDateString()]);

        if ($user->isSppg() && $user->sppg_id) {
            $distQuery->whereHas('production', fn ($q) => $q->where('sppg_id', $user->sppg_id));
            $wasteQuery->where(function ($q) use ($user) {
                $q->whereHas('distribution.production', fn ($sub) => $sub->where('sppg_id', $user->sppg_id))
                    ->orWhereHas('production', fn ($sub) => $sub->where('sppg_id', $user->sppg_id));
            });
            $packQuery->whereHas('distribution.production', fn ($q) => $q->where('sppg_id', $user->sppg_id));
        } elseif ($user->isSekolah() && $user->school_id) {
            $distQuery->where('school_id', $user->school_id);
            $wasteQuery->whereHas('distribution', fn ($q) => $q->where('school_id', $user->school_id));
            $packQuery->whereHas('distribution', fn ($q) => $q->where('school_id', $user->school_id));
        }

        $distributions = $distQuery->latest('id')->limit(80)->get();
        $wastes = $wasteQuery->get();
        $packagings = $packQuery->get();

        $totalDistributed = (int) $distributions->sum('sent_portions');
        $inTransitCount = $distributions->where('status', 'Dalam Perjalanan')->count();
        $packedCount = $distributions->where('status', 'Dikemas')->count();
        $receivedCount = $distributions->where('status', 'Diterima')->count();

        $discrepancies = $distributions
            ->filter(fn ($d) => $d->status === 'Diterima' && $d->received_portions !== null && (int) $d->received_portions !== (int) $d->sent_portions)
            ->map(fn ($d) => [
                'school' => $d->school?->name ?? '-',
                'sent' => (int) $d->sent_portions,
                'received' => (int) $d->received_portions,
                'diff' => (int) $d->received_portions - (int) $d->sent_portions,
                'note' => (string) ($d->discrepancy_notes ?? ''),
            ])
            ->values()
            ->take(5)
            ->all();

        $totalWastePortions = (int) $wastes->sum('wasted_portions');
        $totalWasteKg = round((float) $wastes->sum('wasted_weight_kg'), 1);
        $wasteRatio = $totalDistributed > 0 ? round(($totalWastePortions / $totalDistributed) * 100, 1) : 0.0;

        $topWasteSchools = $wastes
            ->groupBy(fn ($w) => $w->distribution?->school?->name ?? 'Dapur SPPG')
            ->map(fn ($items, $schoolName) => [
                'school' => $schoolName,
                'waste_portions' => (int) $items->sum('wasted_portions'),
                'waste_kg' => round((float) $items->sum('wasted_weight_kg'), 1),
            ])
            ->sortByDesc('waste_portions')
            ->values()
            ->take(3)
            ->all();

        $unverifiedContainers = $packagings
            ->filter(fn ($p) => (int) $p->reusable_containers_sent > 0 && !$p->verified_by_sppg)
            ->count();

        $containersSent = (int) $packagings->sum('reusable_containers_sent');
        $containersReturned = (int) $packagings->sum('reusable_containers_returned');
        $containerReturnRate = $containersSent > 0 ? round(($containersReturned / $containersSent) * 100, 1) : 100.0;

        // Straight-line route span estimate across active SPPG -> School pairs in Surabaya-Sidoarjo
        $routePairs = $distributions
            ->filter(fn ($d) => $d->production?->sppg?->latitude && $d->school?->latitude)
            ->map(function ($d) {
                $km = $this->haversineKm(
                    (float) $d->production->sppg->latitude,
                    (float) $d->production->sppg->longitude,
                    (float) $d->school->latitude,
                    (float) $d->school->longitude
                );
                return [
                    'sppg' => $d->production->sppg->name,
                    'school' => $d->school->name,
                    'approx_road_km' => round($km * 1.28, 1),
                    'status' => $d->status,
                ];
            })
            ->unique(fn ($p) => $p['sppg'] . '|' . $p['school'])
            ->values()
            ->take(6)
            ->all();

        return [
            'role' => $user->role,
            'range' => $range,
            'discrepancies' => $discrepancies,
            'top_waste_schools' => $topWasteSchools,
            'route_pairs' => $routePairs,
            'public_metrics' => [
                'total_distributed' => $totalDistributed,
                'packed_count' => $packedCount,
                'in_transit_count' => $inTransitCount,
                'received_count' => $receivedCount,
                'discrepancy_count' => count($discrepancies),
                'total_waste_portions' => $totalWastePortions,
                'total_waste_kg' => $totalWasteKg,
                'waste_ratio' => $wasteRatio,
                'container_return_rate' => $containerReturnRate,
                'unverified_containers' => $unverifiedContainers,
            ],
        ];
    }

    private function queryGemini(string $apiKey, string $model, User $user, string $focus, array $snapshot): ?array
    {
        $roleLabel = match ($user->role) {
            'petugas_sppg' => 'Petugas Dapur SPPG',
            'petugas_sekolah' => 'Petugas Sekolah',
            default => 'Admin Sistem MBG',
        };

        $focusLabel = match ($focus) {
            'route' => 'Fokus utama pada optimasi rute distribusi Surabaya-Sidoarjo, kemacetan, dan SLA Mutu Pangan (<= 30 menit Aman, 31-45 menit Pantau, > 45 menit Risiko Mutu).',
            'waste' => 'Fokus utama pada mitigasi sisa pangan (food waste SDG 12), selisih penerimaan porsi, sirkulasi wadah ompreng, dan penyesuaian Smart Quota.',
            default => 'Berikan analisis menyeluruh mencakup rute distribusi/SLA pangan, sisa pangan, selisih porsi, dan sirkulasi wadah ompreng.',
        };

        $payloadJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE);

        $prompt = <<<PROMPT
Anda adalah Analis Operasional Logistik & Keamanan Pangan untuk sistem "MBG SmartWaste" wilayah Surabaya-Sidoarjo.
Peran pengguna saat ini: {$roleLabel}.
Instruksi fokus: {$focusLabel}

Data operasional nyata dari database:
{$payloadJson}

Jawab HANYA dalam format JSON valid (tanpa markdown code fence) dengan skema tepat berikut:
{
  "ringkasan": "1-2 kalimat ringkasan eksekutif yang padat dan berbasis angka nyata",
  "analisis_rute": "2 kalimat analisis kondisi rute distribusi Surabaya-Sidoarjo, jam berangkat, dan SLA mutu pangan",
  "analisis_waste": "2 kalimat analisis rasio sisa pangan, selisih porsi sekolah, dan tingkat kembali wadah ompreng",
  "rekomendasi_aksi": [
    "Tindakan konkret 1 sesuai peran pengguna",
    "Tindakan konkret 2 sesuai peran pengguna",
    "Tindakan konkret 3 sesuai peran pengguna"
  ]
}
Gunakan Bahasa Indonesia formal yang ringkas, operasional, tanpa emoji, dan sebutkan angka aktual dari data.
PROMPT;

        try {
            $endpoint = sprintf(
                'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
                rawurlencode($model)
            );

            $response = Http::timeout(15)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $apiKey,
                ])
                ->post($endpoint, [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [['text' => $prompt]],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.3,
                        'responseMimeType' => 'application/json',
                    ],
                ]);

            if (!$response->successful()) {
                Log::warning('Gemini API returned non-2xx status', [
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 300),
                ]);
                return null;
            }

            $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
            if (!is_string($text) || trim($text) === '') {
                return null;
            }

            // Strip accidental markdown fences if any
            $clean = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($text));
            $decoded = json_decode((string) $clean, true);

            if (!is_array($decoded) || empty($decoded['ringkasan'])) {
                return null;
            }

            return [
                'ringkasan' => (string) $decoded['ringkasan'],
                'analisis_rute' => (string) ($decoded['analisis_rute'] ?? ''),
                'analisis_waste' => (string) ($decoded['analisis_waste'] ?? ''),
                'rekomendasi_aksi' => array_values(array_slice(
                    array_filter(array_map('strval', (array) ($decoded['rekomendasi_aksi'] ?? []))),
                    0,
                    4
                )),
            ];
        } catch (\Throwable $e) {
            Log::warning('Gemini API request failed: ' . $e->getMessage());
            return null;
        }
    }

    private function buildDeterministicAnalysis(User $user, string $focus, array $snapshot): array
    {
        $m = $snapshot['public_metrics'];
        $topSchool = $snapshot['top_waste_schools'][0] ?? null;
        $firstRoute = $snapshot['route_pairs'][0] ?? null;

        $ringkasan = sprintf(
            'Terdistribusi %s porsi dengan rasio sisa pangan %s%% (%s kg) dan sirkulasi wadah kembali %s%%. Saat ini terdapat %d pengiriman dalam perjalanan serta %d catatan selisih porsi.',
            number_format($m['total_distributed'], 0, ',', '.'),
            number_format($m['waste_ratio'], 1, ',', '.'),
            number_format($m['total_waste_kg'], 1, ',', '.'),
            number_format($m['container_return_rate'], 1, ',', '.'),
            $m['in_transit_count'],
            $m['discrepancy_count']
        );

        $routeDetail = $firstRoute
            ? sprintf(
                'Koridor aktif %s menuju %s (estimasi jarak jalan ~%s km) direkomendasikan berangkat sebelum jam sibuk agar tetap dalam SLA Mutu Pangan <= 30 menit.',
                $firstRoute['sppg'],
                $firstRoute['school'],
                number_format($firstRoute['approx_road_km'], 1, ',', '.')
            )
            : 'Koridor distribusi Surabaya-Sidoarjo dalam kondisi terkendali; pantau SLA Mutu Pangan <= 30 menit melalui peta 3D dan fitur uji alih rute macet.';

        if ($m['packed_count'] > 0) {
            $routeDetail .= sprintf(' Masih terdapat %d batch berstatus Dikemas yang siap diberangkatkan.', $m['packed_count']);
        }

        $wasteDetail = $topSchool
            ? sprintf(
                'Kontributor sisa pangan tertinggi adalah %s (%d porsi / %s kg).',
                $topSchool['school'],
                $topSchool['waste_portions'],
                number_format($topSchool['waste_kg'], 1, ',', '.')
            )
            : 'Belum ditemukan lonjakan sisa pangan signifikan pada periode terpilih.';

        if ($m['unverified_containers'] > 0) {
            $wasteDetail .= sprintf(' Terdapat %d pencatatan wadah guna ulang (ompreng) yang masih menunggu penjemputan/pengesahan Petugas SPPG.', $m['unverified_containers']);
        } else {
            $wasteDetail .= ' Seluruh sirkulasi wadah guna ulang terpantau sah dan terkendali.';
        }

        $actions = [];
        if ($user->isSppg()) {
            if ($m['packed_count'] > 0) {
                $actions[] = "Segera berangkatkan {$m['packed_count']} pengiriman berstatus Dikemas agar tiba sesuai jendela SLA <= 30 menit.";
            }
            if ($m['unverified_containers'] > 0) {
                $actions[] = "Jadwalkan penjemputan & pengesahan fisik {$m['unverified_containers']} lot wadah ompreng di halaman Wadah & Kemasan.";
            }
            $actions[] = 'Pantau berita acara selisih penerimaan sekolah pada Log Distribusi sebelum menjadwalkan batch masak berikutnya.';
        } elseif ($user->isSekolah()) {
            if ($m['in_transit_count'] > 0) {
                $actions[] = "Siapkan verifikasi fisik untuk {$m['in_transit_count']} pengiriman yang sedang Dalam Perjalanan dan wajib isi berita acara bila jumlah porsi kurang/lebih.";
            }
            $actions[] = 'Catat sisa makanan harian beserta foto bukti segera setelah jam makan siswa selesai.';
            $actions[] = 'Kumpulkan seluruh wadah ompreng di titik serah terima agar siap dijemput dan disahkan Petugas SPPG.';
        } else {
            if ($m['waste_ratio'] > 5.0 && $topSchool) {
                $actions[] = "Tinjau Rekomendasi Smart Quota untuk {$topSchool['school']} guna menekan rasio waste ({$m['waste_ratio']}%).";
            }
            if ($m['discrepancy_count'] > 0) {
                $actions[] = "Audit {$m['discrepancy_count']} berita acara selisih porsi antara pengiriman SPPG dan konfirmasi sekolah.";
            }
            if ($m['unverified_containers'] > 0) {
                $actions[] = "Tindak lanjuti {$m['unverified_containers']} penjemputan wadah ompreng yang belum disahkan SPPG.";
            }
            $actions[] = 'Gunakan peta 3D operasional untuk memantau koridor padat Surabaya-Sidoarjo dan ekspor laporan berkala.';
        }

        if ($focus === 'route') {
            $ringkasan = $routeDetail;
        } elseif ($focus === 'waste') {
            $ringkasan = $wasteDetail;
        }

        return [
            'ringkasan' => $ringkasan,
            'analisis_rute' => $routeDetail,
            'analisis_waste' => $wasteDetail,
            'rekomendasi_aksi' => array_slice($actions, 0, 3),
        ];
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));
    }
}
