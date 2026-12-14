<?php

namespace App\Http\Controllers;

use App\Services\DashboardMetricsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    private const RANGES = ['today', '7days', '30days', 'all'];

    public function index(Request $request, DashboardMetricsService $metrics)
    {
        $user = Auth::user();
        $range = $this->normalizeRange($request->query('range', '7days'));

        $today = Carbon::today();
        $start = match ($range) {
            'today' => $today->copy(),
            '30days' => $today->copy()->subDays(29),
            'all' => Carbon::create(1000, 1, 1)->startOfDay(),
            default => $today->copy()->subDays(6),
        };
        $end = $today->copy();

        $summary = $metrics->getSummary($user, $range);
        $recentDistributions = $metrics->getRecentDistributions($user, $start, $end);
        $dailyOps = $metrics->getDailyOperations($user);

        $mapConfig = [
            'provider' => config('maps.provider', 'google'),
            'google_browser_key' => config('maps.google.browser_key'),
            'google_map_id' => config('maps.google.map_id'),
            'openfreemap' => config('maps.openfreemap'),
            'photon_base_url' => config('maps.photon.base_url'),
            'tomtom_key' => config('maps.tomtom.api_key'),
            'maptiler_key' => config('maps.maptiler.api_key'),
            'ors_enabled' => !empty(config('maps.ors.api_key')),
            'available_models' => [
                'van' => file_exists(public_path('models/mbg-van.glb')),
            ],
            'bounds' => config('maps.bounds.surabaya_sidoarjo'),
        ];

        $geminiEnabled = !empty(config('maps.gemini.api_key'));

        return view('dashboard', array_merge($summary, compact('range', 'recentDistributions', 'dailyOps', 'mapConfig', 'geminiEnabled')));
    }

    private function normalizeRange($range): string
    {
        $range = match ($range) {
            '7d' => '7days',
            '30d' => '30days',
            default => $range,
        };

        return in_array($range, self::RANGES, true) ? $range : '7days';
    }
}
