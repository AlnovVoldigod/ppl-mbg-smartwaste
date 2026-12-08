<?php

namespace App\Http\Controllers;

use App\Models\Distribution;
use App\Models\PackagingWaste;
use App\Models\Production;
use App\Models\School;
use App\Services\DashboardMetricsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DistributionController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id) || ($user->isSekolah() && $user->school_id)), 403);
        $query = Distribution::with([
            'production:id,sppg_id,menu_id,production_date',
            'production.sppg:id,name,address,latitude,longitude,daily_capacity',
            'production.menu:id,name,packaging_type',
            'school:id,name,npsn,address,latitude,longitude,student_quota',
            'confirmedByUser:id,name',
            'packagingWaste:id,distribution_id,return_status',
            'foodWaste:id,distribution_id,wasted_portions',
        ]);

        if ($user->isSppg() && $user->sppg_id) {
            $query->whereHas('production', function ($q) use ($user) {
                $q->where('sppg_id', $user->sppg_id);
            });
        } elseif ($user->isSekolah() && $user->school_id) {
            $query->where('school_id', $user->school_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('school_id')) {
            $query->where('school_id', $request->school_id);
        }

        if ($request->filled('date')) {
            $query->whereHas('production', function ($q) use ($request) {
                $q->whereDate('production_date', $request->date);
            });
        }

        $distributions = $query->latest('created_at')->paginate(10)->withQueryString();
        $schools = School::orderBy('name')->get(['id', 'name']);

        return view('distributions.index', compact('distributions', 'schools'));
    }

    public function create()
    {
        $actor = Auth::user();
        abort_unless($actor && ($actor->isAdmin() || ($actor->isSppg() && $actor->sppg_id)), 403);
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id) || ($user->isSekolah() && $user->school_id)), 403);
        $query = Production::with(['sppg:id,name', 'menu:id,name'])
            ->withSum('distributions', 'sent_portions')
            ->where('production_date', '>=', now()->subDays(3));

        if ($user->isSppg() && $user->sppg_id) {
            $query->where('sppg_id', $user->sppg_id);
        }

        $productions = $query->latest('production_date')->get()->filter(function ($prod) {
            return $prod->remaining_portions > 0;
        });

        $schools = School::orderBy('name')->get(['id', 'name', 'student_quota']);

        return view('distributions.create', compact('productions', 'schools'));
    }

    public function store(Request $request)
    {
        $actor = Auth::user();
        abort_unless($actor && ($actor->isAdmin() || ($actor->isSppg() && $actor->sppg_id)), 403);
        $validated = $request->validate([
            'production_id' => ['required', 'exists:productions,id'],
            'school_id' => ['required', 'exists:schools,id'],
            'sent_portions' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($validated) {
        $production = Production::whereKey($validated['production_id'])->lockForUpdate()->firstOrFail();
        $actor = Auth::user();
        abort_unless($actor->isAdmin() || ($actor->isSppg() && $actor->sppg_id && (string) $actor->sppg_id === (string) $production->sppg_id), 403);

        if ($validated['sent_portions'] > $production->remaining_portions) {
            throw ValidationException::withMessages(['sent_portions' => "Porsi melebihi sisa produksi yang tersedia ({$production->remaining_portions} porsi)."]);
        }

        $distribution = Distribution::create([
            'production_id' => $production->id,
            'school_id' => $validated['school_id'],
            'sent_portions' => $validated['sent_portions'],
            'status' => 'Dikemas',
        ]);

        // Auto-initialize packaging waste tracking for this distribution
        $isReusable = ($production->menu->packaging_type === 'Wadah Guna Ulang');
        PackagingWaste::create([
            'distribution_id' => $distribution->id,
            'recorded_date' => $production->production_date,
            'single_use_waste_count' => $isReusable ? 0 : $validated['sent_portions'],
            'single_use_waste_kg' => $isReusable ? 0.00 : round($validated['sent_portions'] * 0.015, 2),
            'reusable_containers_sent' => $isReusable ? $validated['sent_portions'] : 0,
            'reusable_containers_returned' => 0,
            'return_status' => 'Belum Dikembalikan',
            'verified_by_sppg' => false,
        ]);
        });

        return redirect()->route('distributions.index')->with('success', 'Pengiriman ke sekolah berhasil dialokasikan dan berstatus [Dikemas].');
    }

    public function updateStatus(Request $request, Distribution $distribution)
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id && (string) $user->sppg_id === (string) $distribution->production->sppg_id)), 403);
        $request->validate(['status' => ['required', 'in:Dalam Perjalanan']]);
        $updated = Distribution::whereKey($distribution->id)->where('status', 'Dikemas')->update(['status' => 'Dalam Perjalanan']);
        abort_unless($updated, 409, 'Status distribusi tidak dapat diubah.');
        DashboardMetricsService::invalidate();
        $validated = ['status' => 'Dalam Perjalanan'];

        return back()
            ->with('success', "Status pengiriman berhasil diubah menjadi [{$validated['status']}].")
            ->with('highlighted_distribution_id', $distribution->id);
    }

    public function destroy(Distribution $distribution)
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id && (string) $user->sppg_id === (string) $distribution->production->sppg_id)), 403);
        if ($distribution->status !== 'Dikemas') {
            return back()->with('error', 'Distribusi yang telah diterima sekolah tidak dapat dibatalkan.');
        }

        $deleted = Distribution::whereKey($distribution->id)->where('status', 'Dikemas')->delete();
        abort_unless($deleted, 409, 'Distribusi tidak dapat dibatalkan.');
        DashboardMetricsService::invalidate();

        return back()->with('success', 'Alokasi distribusi berhasil dibatalkan.');
    }

    /**
     * JSON endpoint for Slide-Over Distribution Detail & Operational Timeline Drawer.
     */
    public function detail(Distribution $distribution)
    {
        $user = Auth::user();
        abort_unless($user && (
            $user->isAdmin() ||
            ($user->isSppg() && $user->sppg_id && (string) $user->sppg_id === (string) $distribution->production?->sppg_id) ||
            ($user->isSekolah() && $user->school_id && (string) $user->school_id === (string) $distribution->school_id)
        ), 403);

        $distribution->load([
            'production:id,sppg_id,menu_id,created_by,actual_portions,created_at',
            'production.sppg:id,name,address,pic_name,latitude,longitude',
            'production.menu:id,name,category,packaging_type',
            'production.creator:id,name',
            'school:id,name,npsn,address,pic_name,latitude,longitude',
            'confirmedByUser:id,name',
            'packagingWaste:id,distribution_id,reusable_containers_sent,reusable_containers_returned,return_status,verified_by_sppg',
            'foodWaste:id,distribution_id,wasted_portions,wasted_weight_kg,cause_category',
            'latestLocation',
        ]);

        $prod = $distribution->production;
        $sppg = $prod?->sppg;
        $school = $distribution->school;
        $latestGps = $distribution->latestLocation;

        $inTransitState = match ($distribution->status) {
            'Diterima' => 'completed',
            'Dalam Perjalanan' => 'current',
            default => 'pending',
        };

        $receivedState = $distribution->status === 'Diterima' ? 'completed' : 'pending';

        $timeline = [
            [
                'step' => 1,
                'title' => 'Jadwal & Realisasi Produksi',
                'status' => 'completed',
                'timestamp' => $prod?->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB',
                'actor' => $prod?->creator?->name ?? 'Petugas Dapur SPPG',
                'detail' => $prod ? number_format($prod->actual_portions, 0, ',', '.') . ' porsi selesai dimasak (' . ($prod->menu->name ?? 'Menu MBG') . ')' : '-',
            ],
            [
                'step' => 2,
                'title' => 'Dikemas & Dialokasikan',
                'status' => 'completed',
                'timestamp' => $distribution->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB',
                'actor' => $sppg?->pic_name ?? 'Koordinator Logistik SPPG',
                'detail' => number_format($distribution->sent_portions, 0, ',', '.') . ' porsi disiapkan untuk ' . ($school?->name ?? 'Sekolah'),
            ],
            [
                'step' => 3,
                'title' => 'Dalam Perjalanan ke Sekolah',
                'status' => $inTransitState,
                'timestamp' => $latestGps?->recorded_at
                    ? $latestGps->recorded_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                    : ($distribution->status !== 'Dikemas' ? $distribution->updated_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB' : 'Menunggu keberangkatan'),
                'actor' => $latestGps ? 'Telemetri Armada (' . round($latestGps->speed ?? 0) . ' km/j)' : 'Armada Pengantar MBG',
                'detail' => $distribution->distance_km
                    ? 'Jarak tempuh ' . $distribution->distance_km . ' km · Estimasi ' . ($distribution->eta_minutes ?? '-') . ' menit'
                    : 'Rute distribusi Surabaya–Sidoarjo',
            ],
            [
                'step' => 4,
                'title' => 'Diterima di Sekolah',
                'status' => $receivedState,
                'timestamp' => $distribution->confirmed_at
                    ? $distribution->confirmed_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                    : 'Belum dikonfirmasi',
                'actor' => $distribution->confirmedByUser?->name ?? ($school?->pic_name ?? 'Petugas Sekolah'),
                'detail' => $distribution->received_portions !== null
                    ? number_format($distribution->received_portions, 0, ',', '.') . ' porsi diterima fisik' . ($distribution->discrepancy !== 0 ? ' (selisih ' . $distribution->discrepancy . ' porsi)' : ' — lengkap sesuai kiriman')
                    : 'Menunggu konfirmasi fisik petugas sekolah',
            ],
        ];

        return response()->json([
            'id' => $distribution->id,
            'code' => '#DIST-' . str_pad((string) $distribution->id, 5, '0', STR_PAD_LEFT),
            'production_id' => $distribution->production_id,
            'status' => $distribution->status,
            'sent_portions' => (int) $distribution->sent_portions,
            'received_portions' => $distribution->received_portions !== null ? (int) $distribution->received_portions : null,
            'discrepancy' => $distribution->discrepancy,
            'discrepancy_notes' => $distribution->discrepancy_notes,
            'distance_km' => $distribution->distance_km,
            'eta_minutes' => $distribution->eta_minutes,
            'menu' => [
                'name' => $prod?->menu?->name ?? 'Menu MBG',
                'category' => $prod?->menu?->category ?? '-',
                'packaging_type' => $prod?->menu?->packaging_type ?? '-',
            ],
            'sppg' => $sppg ? [
                'id' => $sppg->id,
                'name' => $sppg->name,
                'address' => $sppg->address,
                'latitude' => $sppg->latitude,
                'longitude' => $sppg->longitude,
            ] : null,
            'school' => $school ? [
                'id' => $school->id,
                'name' => $school->name,
                'npsn' => $school->npsn,
                'address' => $school->address,
                'latitude' => $school->latitude,
                'longitude' => $school->longitude,
            ] : null,
            'packaging' => $distribution->packagingWaste ? [
                'reusable_sent' => (int) $distribution->packagingWaste->reusable_containers_sent,
                'reusable_returned' => (int) $distribution->packagingWaste->reusable_containers_returned,
                'return_status' => $distribution->packagingWaste->return_status,
                'verified_by_sppg' => (bool) $distribution->packagingWaste->verified_by_sppg,
            ] : null,
            'food_waste' => $distribution->foodWaste ? [
                'wasted_portions' => (int) $distribution->foodWaste->wasted_portions,
                'wasted_weight_kg' => (float) $distribution->foodWaste->wasted_weight_kg,
                'cause_category' => $distribution->foodWaste->cause_category,
            ] : null,
            'timeline' => $timeline,
            'map_focus_url' => route('distributions.index', [
                'school_id' => $distribution->school_id,
                'focus_distribution' => $distribution->id,
            ]),
            'production_url' => $distribution->production_id ? route('productions.show', $distribution->production_id) : null,
        ]);
    }
}
