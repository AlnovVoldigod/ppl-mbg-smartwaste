<?php

namespace App\Http\Controllers;

use App\Models\Distribution;
use App\Models\PackagingWaste;
use App\Services\DashboardMetricsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PackagingWasteController extends Controller
{
    /**
     * Penjemputan dan konfirmasi pengembalian wadah guna ulang (ompreng)
     * adalah kewenangan eksklusif Petugas SPPG (unit terkait) dan Admin Sistem.
     * Petugas Sekolah hanya berwenang memantau status pengembalian (read-only).
     */
    private function authorizeSppgOrAdmin(Distribution $distribution): void
    {
        $user = Auth::user();
        abort_unless(
            $user && (
                $user->isAdmin() ||
                ($user->isSppg() && $user->sppg_id && $distribution->production && (string) $user->sppg_id === (string) $distribution->production->sppg_id)
            ),
            403,
            'Penjemputan dan konfirmasi pengembalian wadah hanya dapat dilakukan oleh Petugas SPPG.'
        );
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id) || ($user->isSekolah() && $user->school_id)), 403);

        $query = PackagingWaste::with(['distribution.school', 'distribution.production.sppg', 'distribution.production.menu']);

        if ($user->isSppg() && $user->sppg_id) {
            $query->whereHas('distribution.production', function ($q) use ($user) {
                $q->where('sppg_id', $user->sppg_id);
            });
        } elseif ($user->isSekolah() && $user->school_id) {
            $query->whereHas('distribution', function ($q) use ($user) {
                $q->where('school_id', $user->school_id);
            });
        }

        if ($request->filled('return_status')) {
            $query->where('return_status', $request->return_status);
        }

        if ($request->filled('verified')) {
            $query->where('verified_by_sppg', $request->verified === '1');
        }

        $packagingWastes = $query->latest('recorded_date')->paginate(10)->withQueryString();

        return view('packaging_wastes.index', compact('packagingWastes'));
    }

    public function create()
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id)), 403, 'Hanya Petugas SPPG dan Admin yang dapat mencatat penjemputan wadah.');

        $distQuery = Distribution::with(['school', 'production.menu'])
            ->where('status', 'Diterima')
            ->whereDoesntHave('packagingWaste');

        if ($user->isSppg() && $user->sppg_id) {
            $distQuery->whereHas('production', function ($q) use ($user) {
                $q->where('sppg_id', $user->sppg_id);
            });
        }

        $distributions = $distQuery->latest('created_at')->get();

        return view('packaging_wastes.create', compact('distributions'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id)), 403, 'Hanya Petugas SPPG dan Admin yang dapat mencatat penjemputan wadah.');

        $validated = $request->validate([
            'distribution_id' => ['required', 'exists:distributions,id', 'unique:packaging_wastes,distribution_id'],
            'recorded_date' => ['required', 'date'],
            'single_use_waste_count' => ['required', 'integer', 'min:0'],
            'single_use_waste_kg' => ['required', 'numeric', 'min:0'],
            'reusable_containers_sent' => ['required', 'integer', 'min:0'],
            'reusable_containers_returned' => ['required', 'integer', 'min:0'],
            'verify_now' => ['nullable', 'boolean'],
        ]);

        $distribution = Distribution::with('production.menu')->findOrFail($validated['distribution_id']);
        $this->authorizeSppgOrAdmin($distribution);
        abort_unless($distribution->status === 'Diterima', 409, 'Makanan harus dikonfirmasi diterima sekolah terlebih dahulu sebelum pencatatan pengembalian wadah.');

        $expectedSent = $distribution->production->menu->packaging_type === 'Wadah Guna Ulang' ? $distribution->sent_portions : 0;
        if ((int) $validated['reusable_containers_sent'] !== (int) $expectedSent || $validated['reusable_containers_returned'] > $expectedSent) {
            throw ValidationException::withMessages(['reusable_containers_sent' => 'Jumlah wadah tidak sesuai dengan pengiriman.']);
        }

        $sent = (int) $validated['reusable_containers_sent'];
        $returned = (int) $validated['reusable_containers_returned'];
        $returnStatus = $this->resolveReturnStatus($sent, $returned);
        $shouldVerify = $returned > 0 && ($request->has('verify_now') ? $request->boolean('verify_now') : true);

        $pw = PackagingWaste::create([
            'distribution_id' => $validated['distribution_id'],
            'recorded_date' => $validated['recorded_date'],
            'single_use_waste_count' => $validated['single_use_waste_count'],
            'single_use_waste_kg' => $validated['single_use_waste_kg'],
            'reusable_containers_sent' => $sent,
            'reusable_containers_returned' => $returned,
            'return_status' => $returnStatus,
            'verified_by_sppg' => $shouldVerify,
        ]);

        DashboardMetricsService::invalidate();

        return redirect()->route('packaging-wastes.index')
            ->with('success', 'Pencatatan penjemputan wadah & kemasan oleh SPPG berhasil disimpan.')
            ->with('highlighted_packaging_id', $pw->id);
    }

    public function edit(PackagingWaste $packagingWaste)
    {
        $packagingWaste->load(['distribution.school', 'distribution.production.menu', 'distribution.production.sppg']);
        $this->authorizeSppgOrAdmin($packagingWaste->distribution);

        return view('packaging_wastes.edit', compact('packagingWaste'));
    }

    public function update(Request $request, PackagingWaste $packagingWaste)
    {
        $packagingWaste->load(['distribution.production']);
        $this->authorizeSppgOrAdmin($packagingWaste->distribution);
        abort_unless($packagingWaste->distribution->status === 'Diterima', 409, 'Wadah hanya dapat dikonfirmasi kembali setelah pengiriman diterima oleh sekolah.');

        $validated = $request->validate([
            'single_use_waste_count' => ['required', 'integer', 'min:0'],
            'single_use_waste_kg' => ['required', 'numeric', 'min:0'],
            'reusable_containers_returned' => ['required', 'integer', 'min:0', 'max:' . $packagingWaste->reusable_containers_sent],
            'verify_now' => ['nullable', 'boolean'],
        ], [
            'reusable_containers_returned.max' => 'Jumlah wadah kembali tidak boleh melebihi jumlah wadah yang terkirim (' . $packagingWaste->reusable_containers_sent . ').',
        ]);

        $sent = (int) $packagingWaste->reusable_containers_sent;
        $returned = (int) $validated['reusable_containers_returned'];
        $returnStatus = $this->resolveReturnStatus($sent, $returned);
        $shouldVerify = $returned > 0 && ($request->has('verify_now') ? $request->boolean('verify_now') : true);

        $packagingWaste->update([
            'single_use_waste_count' => $validated['single_use_waste_count'],
            'single_use_waste_kg' => $validated['single_use_waste_kg'],
            'reusable_containers_returned' => $returned,
            'return_status' => $returnStatus,
            'verified_by_sppg' => $shouldVerify,
        ]);

        DashboardMetricsService::invalidate();

        $statusNote = $shouldVerify
            ? "Pengembalian wadah ({$returned}/{$sent}) berhasil dikonfirmasi dan disahkan oleh SPPG."
            : "Data penjemputan wadah ({$returned}/{$sent}) berhasil diperbarui.";

        return redirect()->route('packaging-wastes.index')
            ->with('success', $statusNote)
            ->with('highlighted_packaging_id', $packagingWaste->id);
    }

    public function verifyReturn(Request $request, PackagingWaste $packagingWaste)
    {
        $packagingWaste->load(['distribution.production']);
        $this->authorizeSppgOrAdmin($packagingWaste->distribution);
        abort_unless($packagingWaste->distribution->status === 'Diterima' && $packagingWaste->reusable_containers_sent > 0, 409, 'Distribusi belum diterima sekolah atau tidak menggunakan wadah guna ulang.');

        $sent = (int) $packagingWaste->reusable_containers_sent;
        $returned = (int) $packagingWaste->reusable_containers_returned;

        if ($returned <= 0 && $request->boolean('mark_full_returned')) {
            $returned = $sent;
        }

        abort_unless($returned > 0, 409, 'Masukkan jumlah wadah yang berhasil dijemput terlebih dahulu atau gunakan konfirmasi kembali lengkap.');

        $packagingWaste->update([
            'reusable_containers_returned' => $returned,
            'return_status' => $this->resolveReturnStatus($sent, $returned),
            'verified_by_sppg' => true,
        ]);

        DashboardMetricsService::invalidate();

        return back()
            ->with('success', "Penjemputan & verifikasi fisik wadah ({$returned}/{$sent} ompreng) berhasil disahkan oleh Petugas SPPG!")
            ->with('highlighted_packaging_id', $packagingWaste->id);
    }

    private function resolveReturnStatus(int $sent, int $returned): string
    {
        if ($sent <= 0) {
            return 'Lengkap';
        }

        if ($returned >= $sent) {
            return 'Lengkap';
        }

        return $returned > 0 ? 'Dikembalikan Sebagian' : 'Belum Dikembalikan';
    }
}
