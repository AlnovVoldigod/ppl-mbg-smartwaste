<?php

namespace App\Http\Controllers;

use App\Models\Distribution;
use App\Services\DashboardMetricsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SchoolReceiptController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id) || ($user->isSekolah() && $user->school_id)), 403);
        $query = Distribution::with(['production.sppg', 'production.menu', 'school', 'confirmedByUser', 'foodWaste', 'packagingWaste']);

        abort_unless($user->isAdmin() || $user->isSekolah(), 403);
        if ($user->isSekolah()) {
            $query->where('school_id', $user->school_id);
        }

        // Default or filter status
        if ($request->filled('filter') && $request->filter === 'pending') {
            $query->whereIn('status', ['Dikemas', 'Dalam Perjalanan']);
        } elseif ($request->filled('filter') && $request->filter === 'received') {
            $query->where('status', 'Diterima');
        }

        $distributions = $query->latest('created_at')->paginate(10)->withQueryString();

        return view('school_receipts.index', compact('distributions'));
    }

    public function confirm(Request $request, Distribution $distribution)
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id) || ($user->isSekolah() && $user->school_id)), 403);

        if (!$user->isAdmin() && !($user->isSekolah() && $user->school_id && (string) $user->school_id === (string) $distribution->school_id)) {
            abort(403, 'Anda hanya dapat mengonfirmasi penerimaan untuk sekolah yang ditugaskan kepada Anda.');
        }

        $validated = $request->validate([
            'received_portions' => ['required', 'integer', 'min:0', 'max:' . $distribution->sent_portions],
            'discrepancy_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = Distribution::whereKey($distribution->id)->where('status', 'Dalam Perjalanan')->update([
            'received_portions' => $validated['received_portions'],
            'status' => 'Diterima',
            'discrepancy_notes' => $validated['discrepancy_notes'] ?? null,
            'confirmed_by' => $user->id,
            'confirmed_at' => now(),
        ]);

        abort_unless($updated, 409, 'Distribusi tidak sedang dalam perjalanan atau sudah dikonfirmasi.');
        DashboardMetricsService::invalidate();

        return back()
            ->with('success', 'Konfirmasi penerimaan makanan berhasil dicatat! Status pengiriman kini telah berstatus [Diterima].')
            ->with('highlighted_distribution_id', $distribution->id);
    }
}
