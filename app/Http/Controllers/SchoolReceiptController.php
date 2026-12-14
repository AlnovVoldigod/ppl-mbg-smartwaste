<?php

namespace App\Http\Controllers;

use App\Models\Distribution;
use App\Services\DashboardMetricsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SchoolReceiptController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSekolah() && $user->school_id)), 403);

        $query = Distribution::with([
            'production.sppg',
            'production.menu',
            'school',
            'confirmedByUser',
            'foodWaste',
            'packagingWaste',
        ]);

        if ($user->isSekolah()) {
            $query->where('school_id', $user->school_id);
        }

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
        abort_unless($user && ($user->isAdmin() || ($user->isSekolah() && $user->school_id)), 403);

        if (!$user->isAdmin() && !($user->isSekolah() && $user->school_id && (string) $user->school_id === (string) $distribution->school_id)) {
            abort(403, 'Anda hanya dapat mengonfirmasi penerimaan untuk sekolah yang ditugaskan kepada Anda.');
        }

        $maxAllowed = (int) $distribution->sent_portions + 500;
        $validated = $request->validate([
            'received_portions' => ['required', 'integer', 'min:0', 'max:' . $maxAllowed],
            'discrepancy_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'received_portions.max' => "Jumlah porsi diterima melebihi batas wajar rekonsiliasi ({$maxAllowed} porsi).",
        ]);

        $received = (int) $validated['received_portions'];
        $sent = (int) $distribution->sent_portions;
        $diff = $received - $sent;
        $notes = trim((string) ($validated['discrepancy_notes'] ?? ''));

        // Wajib mengisi catatan/berita acara jika porsi diterima kurang atau lebih dari yang dikirim SPPG
        if ($diff !== 0 && mb_strlen($notes) < 5) {
            throw ValidationException::withMessages([
                'discrepancy_notes' => $diff < 0
                    ? 'Wajib mengisi catatan/alasan selisih (minimal 5 karakter) karena jumlah porsi diterima KURANG ' . abs($diff) . ' porsi.'
                    : 'Wajib mengisi catatan/alasan selisih (minimal 5 karakter) karena jumlah porsi diterima LEBIH +' . $diff . ' porsi.',
            ]);
        }

        $updated = Distribution::whereKey($distribution->id)
            ->where('status', 'Dalam Perjalanan')
            ->update([
                'received_portions' => $received,
                'status' => 'Diterima',
                'discrepancy_notes' => $notes !== '' ? $notes : null,
                'confirmed_by' => $user->id,
                'confirmed_at' => now(),
            ]);

        abort_unless($updated, 409, 'Distribusi belum diberangkatkan oleh SPPG atau sudah dikonfirmasi sebelumnya.');
        DashboardMetricsService::invalidate();

        if ($diff === 0) {
            $message = "Konfirmasi penerimaan lengkap ({$received}/{$sent} porsi) berhasil dicatat oleh {$user->name}. Status kini [Diterima] dan langsung tersinkron ke SPPG & Admin.";
        } elseif ($diff < 0) {
            $short = abs($diff);
            $message = "Konfirmasi penerimaan dengan selisih KURANG ({$received}/{$sent} porsi, kurang {$short} porsi) berhasil dicatat beserta berita acara selisih untuk tindak lanjut SPPG.";
        } else {
            $message = "Konfirmasi penerimaan dengan selisih LEBIH ({$received}/{$sent} porsi, lebih +{$diff} porsi) berhasil dicatat untuk rekonsiliasi SPPG.";
        }

        return back()
            ->with('success', $message)
            ->with('highlighted_distribution_id', $distribution->id);
    }
}
