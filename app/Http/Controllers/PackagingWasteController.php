<?php

namespace App\Http\Controllers;

use App\Models\Distribution;
use App\Models\PackagingWaste;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PackagingWasteController extends Controller
{
    private function authorizeDistribution(Distribution $distribution, bool $verify = false): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin()
            || ($verify && $user->isSppg() && $user->sppg_id && $distribution->production && (string) $user->sppg_id === (string) $distribution->production->sppg_id)
            || (!$verify && $user->isSekolah() && $user->school_id && (string) $user->school_id === (string) $distribution->school_id)), 403);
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
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id) || ($user->isSekolah() && $user->school_id)), 403);
        abort_unless($user->isAdmin() || $user->isSekolah(), 403);
        $distQuery = Distribution::with(['school', 'production.menu'])->where('status', 'Diterima')->whereDoesntHave('packagingWaste');

        if ($user->isSekolah() && $user->school_id) {
            $distQuery->where('school_id', $user->school_id);
        }

        $distributions = $distQuery->latest('created_at')->get();

        return view('packaging_wastes.create', compact('distributions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'distribution_id' => ['required', 'exists:distributions,id', 'unique:packaging_wastes,distribution_id'],
            'recorded_date' => ['required', 'date'],
            'single_use_waste_count' => ['required', 'integer', 'min:0'],
            'single_use_waste_kg' => ['required', 'numeric', 'min:0'],
            'reusable_containers_sent' => ['required', 'integer', 'min:0'],
            'reusable_containers_returned' => ['required', 'integer', 'min:0'],
        ]);

        $distribution = Distribution::with('production.menu')->findOrFail($validated['distribution_id']);
        $this->authorizeDistribution($distribution);
        abort_unless($distribution->status === 'Diterima', 409);
        $expectedSent = $distribution->production->menu->packaging_type === 'Wadah Guna Ulang' ? $distribution->sent_portions : 0;
        if ((int) $validated['reusable_containers_sent'] !== (int) $expectedSent || $validated['reusable_containers_returned'] > $expectedSent) {
            throw \Illuminate\Validation\ValidationException::withMessages(['reusable_containers_sent' => 'Jumlah wadah tidak sesuai dengan pengiriman.']);
        }
        $sent = $validated['reusable_containers_sent'];
        $returned = $validated['reusable_containers_returned'];

        if ($sent > 0) {
            if ($returned >= $sent) {
                $returnStatus = 'Lengkap';
            } elseif ($returned > 0) {
                $returnStatus = 'Dikembalikan Sebagian';
            } else {
                $returnStatus = 'Belum Dikembalikan';
            }
        } else {
            $returnStatus = 'Lengkap';
        }

        PackagingWaste::create(array_merge($validated, [
            'return_status' => $returnStatus,
            'verified_by_sppg' => false,
        ]));

        return redirect()->route('packaging-wastes.index')->with('success', 'Pencatatan sampah kemasan dan wadah berhasil disimpan.');
    }

    public function edit(PackagingWaste $packagingWaste)
    {
        $this->authorizeDistribution($packagingWaste->distribution);
        $packagingWaste->load(['distribution.school', 'distribution.production.menu']);
        return view('packaging_wastes.edit', compact('packagingWaste'));
    }

    public function update(Request $request, PackagingWaste $packagingWaste)
    {
        $this->authorizeDistribution($packagingWaste->distribution);
        abort_unless($packagingWaste->distribution->status === 'Diterima', 409);
        $validated = $request->validate([
            'single_use_waste_count' => ['required', 'integer', 'min:0'],
            'single_use_waste_kg' => ['required', 'numeric', 'min:0'],
            'reusable_containers_returned' => ['required', 'integer', 'min:0', 'max:' . $packagingWaste->reusable_containers_sent],
        ], [
            'reusable_containers_returned.max' => 'Jumlah wadah kembali tidak boleh melebihi jumlah wadah yang terkirim (' . $packagingWaste->reusable_containers_sent . ').',
        ]);

        $sent = $packagingWaste->reusable_containers_sent;
        $returned = $validated['reusable_containers_returned'];

        if ($sent > 0) {
            if ($returned >= $sent) {
                $returnStatus = 'Lengkap';
            } elseif ($returned > 0) {
                $returnStatus = 'Dikembalikan Sebagian';
            } else {
                $returnStatus = 'Belum Dikembalikan';
            }
        } else {
            $returnStatus = 'Lengkap';
        }

        $packagingWaste->update([
            'single_use_waste_count' => $validated['single_use_waste_count'],
            'single_use_waste_kg' => $validated['single_use_waste_kg'],
            'reusable_containers_returned' => $returned,
            'return_status' => $returnStatus,
            'verified_by_sppg' => false,
        ]);

        return redirect()->route('packaging-wastes.index')
            ->with('success', 'Data timbulan kemasan dan status pengembalian wadah berhasil diperbarui.')
            ->with('highlighted_packaging_id', $packagingWaste->id);
    }

    public function verifyReturn(PackagingWaste $packagingWaste)
    {
        $this->authorizeDistribution($packagingWaste->distribution, true);
        abort_unless($packagingWaste->distribution->status === 'Diterima' && $packagingWaste->reusable_containers_sent > 0 && $packagingWaste->reusable_containers_returned > 0, 409);

        $packagingWaste->update([
            'verified_by_sppg' => true,
        ]);

        return back()
            ->with('success', 'Verifikasi fisik penerimaan wadah guna ulang di dapur SPPG berhasil disahkan!')
            ->with('highlighted_packaging_id', $packagingWaste->id);
    }
}
