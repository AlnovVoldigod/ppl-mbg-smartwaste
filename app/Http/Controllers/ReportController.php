<?php

namespace App\Http\Controllers;

use App\Exports\MbgReportExport;
use App\Models\Distribution;
use App\Models\School;
use App\Models\Sppg;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    private function getFilteredDistributions(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || ($user->isSppg() && $user->sppg_id) || ($user->isSekolah() && $user->school_id)), 403);
        $request->validate(['start_date' => ['nullable', 'date'], 'end_date' => ['nullable', 'date', 'after_or_equal:start_date']]);
        $startDate = $request->filled('start_date') ? Carbon::parse($request->start_date)->startOfDay() : Carbon::now()->subDays(30)->startOfDay();
        $endDate = $request->filled('end_date') ? Carbon::parse($request->end_date)->endOfDay() : Carbon::now()->endOfDay();

        $query = Distribution::with(['production.sppg', 'production.menu', 'school', 'confirmedByUser', 'foodWaste', 'packagingWaste'])
            ->whereHas('production', function ($q) use ($startDate, $endDate) {
                $q->whereBetween('production_date', [$startDate, $endDate]);
            });

        if ($user->isSppg() && $user->sppg_id) {
            $query->whereHas('production', fn($q) => $q->where('sppg_id', $user->sppg_id));
        } elseif ($request->filled('sppg_id')) {
            $query->whereHas('production', fn($q) => $q->where('sppg_id', $request->sppg_id));
        }

        if ($user->isSekolah() && $user->school_id) {
            $query->where('school_id', $user->school_id);
        } elseif ($request->filled('school_id')) {
            $query->where('school_id', $request->school_id);
        }

        return $query->latest('created_at')->get();
    }

    public function index(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->format('Y-m-d'));

        $distributions = $this->getFilteredDistributions($request);

        $sppgs = Sppg::orderBy('name')->get(['id', 'name']);
        $schools = School::orderBy('name')->get(['id', 'name']);

        // Summary counts
        $totalSent = $distributions->sum('sent_portions');
        $totalReceived = $distributions->sum('received_portions');
        $totalWastedPortions = $distributions->sum(fn($d) => $d->foodWaste ? $d->foodWaste->wasted_portions : 0);
        $totalWastedKg = $distributions->sum(fn($d) => $d->foodWaste ? $d->foodWaste->wasted_weight_kg : 0);
        $wasteRate = $totalSent > 0 ? round(($totalWastedPortions / $totalSent) * 100, 1) : 0;

        return view('reports.index', compact(
            'distributions',
            'sppgs',
            'schools',
            'startDate',
            'endDate',
            'totalSent',
            'totalReceived',
            'totalWastedPortions',
            'totalWastedKg',
            'wasteRate'
        ));
    }

    public function exportPdf(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->format('Y-m-d'));
        $distributions = $this->getFilteredDistributions($request);

        $totalSent = $distributions->sum('sent_portions');
        $totalReceived = $distributions->sum('received_portions');
        $totalWastedPortions = $distributions->sum(fn($d) => $d->foodWaste ? $d->foodWaste->wasted_portions : 0);
        $totalWastedKg = $distributions->sum(fn($d) => $d->foodWaste ? $d->foodWaste->wasted_weight_kg : 0);
        $wasteRate = $totalSent > 0 ? round(($totalWastedPortions / $totalSent) * 100, 1) : 0;

        $pdf = Pdf::loadView('reports.pdf', compact(
            'distributions',
            'startDate',
            'endDate',
            'totalSent',
            'totalReceived',
            'totalWastedPortions',
            'totalWastedKg',
            'wasteRate'
        ))->setPaper('a4', 'landscape');

        $fileName = 'Laporan_MBG_SmartWaste_' . Carbon::now()->format('Ymd_His') . '.pdf';

        return $pdf->download($fileName);
    }

    public function exportExcel(Request $request)
    {
        $distributions = $this->getFilteredDistributions($request);
        $fileName = 'Laporan_MBG_SmartWaste_' . Carbon::now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new MbgReportExport($distributions), $fileName);
    }
}
