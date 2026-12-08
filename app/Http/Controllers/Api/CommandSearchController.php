<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Distribution;
use App\Models\Menu;
use App\Models\School;
use App\Models\Sppg;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommandSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';

        // 1. Authorized quick navigation items
        $allModules = [
            ['title' => 'Dashboard Metrik', 'subtitle' => 'Ringkasan KPI, grafik & peta operasional', 'url' => route('dashboard'), 'badge' => 'Halaman', 'roles' => ['admin', 'petugas_sppg', 'petugas_sekolah']],
            ['title' => 'Pelacakan Distribusi', 'subtitle' => 'Peta logistik & pengiriman makanan', 'url' => route('distributions.index'), 'badge' => 'Logistik', 'roles' => ['admin', 'petugas_sppg', 'petugas_sekolah']],
            ['title' => 'Log Sisa Pangan (Food Waste)', 'subtitle' => 'Pencatatan sisa dapur & sekolah', 'url' => route('food-wastes.index'), 'badge' => 'Mitigasi', 'roles' => ['admin', 'petugas_sppg', 'petugas_sekolah']],
            ['title' => 'Kemasan & Wadah Guna Ulang', 'subtitle' => 'Siklus pengembalian ompreng', 'url' => route('packaging-wastes.index'), 'badge' => 'Kemasan', 'roles' => ['admin', 'petugas_sppg', 'petugas_sekolah']],
            ['title' => 'Rekomendasi Smart Quota', 'subtitle' => 'Penyesuaian kuota porsi sekolah', 'url' => route('recommendations.index'), 'badge' => 'Analitik', 'roles' => ['admin', 'petugas_sppg', 'petugas_sekolah']],
            ['title' => 'Laporan & Audit Ekspor', 'subtitle' => 'Unduh laporan formal PDF & Excel', 'url' => route('reports.index'), 'badge' => 'Laporan', 'roles' => ['admin', 'petugas_sppg', 'petugas_sekolah']],
            ['title' => 'Produksi Harian SPPG', 'subtitle' => 'Input batch masak & realisasi porsi', 'url' => route('productions.index'), 'badge' => 'Produksi', 'roles' => ['admin', 'petugas_sppg']],
            ['title' => 'Konfirmasi Penerimaan Sekolah', 'subtitle' => 'Verifikasi kedatangan porsi di sekolah', 'url' => route('school-receipts.index'), 'badge' => 'Penerimaan', 'roles' => ['admin', 'petugas_sekolah']],
            ['title' => 'Master Fasilitas SPPG', 'subtitle' => 'Kelola dapur & kapasitas harian', 'url' => route('sppgs.index'), 'badge' => 'Master Data', 'roles' => ['admin']],
            ['title' => 'Master Sekolah Penerima', 'subtitle' => 'Kelola daftar sekolah & kuota siswa', 'url' => route('schools.index'), 'badge' => 'Master Data', 'roles' => ['admin']],
            ['title' => 'Master Menu & Kemasan', 'subtitle' => 'Katalog hidangan bergizi MBG', 'url' => route('menus.index'), 'badge' => 'Master Data', 'roles' => ['admin']],
            ['title' => 'Manajemen User & Role', 'subtitle' => 'Hak akses Admin, SPPG & Sekolah', 'url' => route('users.index'), 'badge' => 'Sistem', 'roles' => ['admin']],
        ];

        $modules = collect($allModules)
            ->filter(fn ($m) => in_array($user->role, $m['roles'], true))
            ->when($q !== '', fn ($c) => $c->filter(fn ($m) => stripos($m['title'], $q) !== false || stripos($m['subtitle'], $q) !== false))
            ->take(5)
            ->map(fn ($m) => [
                'type' => 'module',
                'title' => $m['title'],
                'subtitle' => $m['subtitle'],
                'url' => $m['url'],
                'badge' => $m['badge'],
            ])
            ->values();

        // 2. SPPG Facilities (role-scoped)
        $sppgsQuery = Sppg::query()
            ->when($user->isSppg(), fn ($query) => $query->whereKey($user->sppg_id))
            ->when($user->isSekolah(), fn ($query) => $query->whereHas('productions.distributions', fn ($d) => $d->where('school_id', $user->school_id)))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($like) {
                $sub->where('name', 'like', $like)
                    ->orWhere('code', 'like', $like)
                    ->orWhere('address', 'like', $like);
            }));

        $sppgs = $sppgsQuery->limit(5)->get(['id', 'name', 'code', 'address', 'daily_capacity'])->map(fn ($s) => [
            'type' => 'sppg',
            'title' => $s->name,
            'subtitle' => "{$s->code} · {$s->address}",
            'url' => $user->isAdmin() ? route('sppgs.show', $s) : route('distributions.index'),
            'badge' => number_format($s->daily_capacity, 0, ',', '.') . ' porsi/hr',
        ]);

        // 3. Schools (role-scoped)
        $schoolsQuery = School::query()
            ->when($user->isSekolah(), fn ($query) => $query->whereKey($user->school_id))
            ->when($user->isSppg(), fn ($query) => $query->whereHas('distributions.production', fn ($p) => $p->where('sppg_id', $user->sppg_id)))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($like) {
                $sub->where('name', 'like', $like)
                    ->orWhere('npsn', 'like', $like)
                    ->orWhere('address', 'like', $like);
            }));

        $schools = $schoolsQuery->limit(5)->get(['id', 'name', 'npsn', 'address', 'student_quota'])->map(fn ($sch) => [
            'type' => 'school',
            'title' => $sch->name,
            'subtitle' => "NPSN {$sch->npsn} · {$sch->address}",
            'url' => $user->isAdmin() ? route('schools.show', $sch) : route('distributions.index', ['school_id' => $sch->id]),
            'badge' => number_format($sch->student_quota, 0, ',', '.') . ' siswa',
        ]);

        // 4. Menus
        $menus = collect();
        if ($user->isAdmin() || $user->isSppg()) {
            $menus = Menu::query()
                ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($like) {
                    $sub->where('name', 'like', $like)->orWhere('category', 'like', $like);
                }))
                ->limit(4)
                ->get(['id', 'name', 'category', 'packaging_type'])
                ->map(fn ($menu) => [
                    'type' => 'menu',
                    'title' => $menu->name,
                    'subtitle' => "{$menu->category} · {$menu->packaging_type}",
                    'url' => route('menus.index', ['search' => $menu->name]),
                    'badge' => 'Menu',
                ]);
        }

        // 5. Recent Distributions
        $distQuery = Distribution::with(['school:id,name', 'production.sppg:id,name', 'production.menu:id,name'])
            ->when($user->isSppg(), fn ($query) => $query->whereHas('production', fn ($p) => $p->where('sppg_id', $user->sppg_id)))
            ->when($user->isSekolah(), fn ($query) => $query->where('school_id', $user->school_id))
            ->when($q !== '', function ($query) use ($like, $q) {
                $cleanId = ltrim(str_ireplace('#DIST-', '', $q), '0');
                $query->where(function ($sub) use ($like, $cleanId) {
                    $sub->whereHas('school', fn ($s) => $s->where('name', 'like', $like))
                        ->orWhereHas('production.sppg', fn ($s) => $s->where('name', 'like', $like));
                    if (is_numeric($cleanId) && (int) $cleanId > 0) {
                        $sub->orWhere('id', (int) $cleanId);
                    }
                });
            })
            ->latest('id')
            ->limit(4)
            ->get();

        $distributions = $distQuery->map(fn ($d) => [
            'type' => 'distribution',
            'title' => '#DIST-' . str_pad((string) $d->id, 5, '0', STR_PAD_LEFT) . ' · ' . ($d->school->name ?? '-'),
            'subtitle' => ($d->production->sppg->name ?? '-') . ' · ' . number_format($d->sent_portions, 0, ',', '.') . ' porsi',
            'url' => route('distributions.index', ['school_id' => $d->school_id, 'focus_distribution' => $d->id]),
            'badge' => $d->status,
            'distribution_id' => $d->id,
        ]);

        return response()->json([
            'query' => $q,
            'groups' => [
                ['label' => 'Navigasi Cepat', 'items' => $modules],
                ['label' => 'Dapur SPPG', 'items' => $sppgs],
                ['label' => 'Sekolah Penerima', 'items' => $schools],
                ['label' => 'Menu & Kemasan', 'items' => $menus],
                ['label' => 'Pengiriman Terkait', 'items' => $distributions],
            ],
        ]);
    }
}
