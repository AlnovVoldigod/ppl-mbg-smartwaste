<?php

namespace App\Services;

use App\Models\Distribution;
use App\Models\FoodWaste;
use App\Models\PackagingWaste;
use App\Models\Production;
use App\Models\School;
use App\Models\Sppg;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardMetricsService
{
    private const CAUSES = ['Porsi Berlebih', 'Kurang Diminati Siswa', 'Terlambat Distribusi', 'Kualitas/Basi', 'Lainnya'];
    private const VERSION_KEY = 'mbg:dashboard:version';
    private const GPS_VERSION_KEY = 'mbg:gps:version';

    public static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }

    public static function gpsVersion(): int
    {
        return (int) Cache::get(self::GPS_VERSION_KEY, 1);
    }

    public static function invalidate(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
        self::invalidateGps();
    }

    public static function invalidateGps(): void
    {
        Cache::forever(self::GPS_VERSION_KEY, self::gpsVersion() + 1);
    }

    public function getSummary(User $user, string $range): array
    {
        $today = Carbon::today();
        $version = self::version();
        $cacheKey = sprintf(
            'mbg:dashboard:v%d:%s:%s:%s:%s:%s',
            $version,
            $today->toDateString(),
            $user->role,
            $user->sppg_id ?? '0',
            $user->school_id ?? '0',
            $range
        );

        return Cache::remember($cacheKey, now()->addMinutes(2), function () use ($user, $range, $today) {
            $start = match ($range) {
                'today' => $today->copy(),
                '30days' => $today->copy()->subDays(29),
                'all' => Carbon::create(1000, 1, 1)->startOfDay(),
                default => $today->copy()->subDays(6),
            };
            $end = $today->copy();

            $chartStart = match ($range) {
                'today' => $today->copy()->subDays(6),
                'all' => $today->copy()->subDays(29),
                default => $start->copy(),
            };

            // ---- SQL Aggregate KPIs ----
            $totalProduced = (int) $this->productionsQuery($user, $start, $end)->sum('actual_portions');
            $totalDistributed = (int) $this->distributionsQuery($user, $start, $end)->sum('distributions.sent_portions');

            $wasteAgg = $this->foodWastesQuery($user, $start, $end)
                ->selectRaw('COALESCE(SUM(wasted_portions), 0) as total_portions, COALESCE(SUM(wasted_weight_kg), 0) as total_kg')
                ->first();
            $totalWastedPortions = (int) ($wasteAgg->total_portions ?? 0);
            $totalWastedKg = (float) ($wasteAgg->total_kg ?? 0);

            $denominator = $user->isSekolah() ? $totalDistributed : $totalProduced;
            $wastePercentage = $denominator > 0
                ? round($totalWastedPortions / $denominator * 100, 1)
                : null;

            $pkgAgg = $this->packagingWastesQuery($user, $start, $end)
                ->selectRaw('COALESCE(SUM(reusable_containers_sent), 0) as total_sent, COALESCE(SUM(reusable_containers_returned), 0) as total_returned, COALESCE(SUM(single_use_waste_kg), 0) as total_single_use_kg')
                ->first();
            $totalSentContainers = (int) ($pkgAgg->total_sent ?? 0);
            $totalReturnedContainers = (int) ($pkgAgg->total_returned ?? 0);
            $containerReturnRate = $totalSentContainers > 0
                ? min(100, round($totalReturnedContainers / $totalSentContainers * 100, 1))
                : null;
            $totalSingleUseKg = (float) ($pkgAgg->total_single_use_kg ?? 0);

            // ---- SQL Daily Chart Series ----
            $producedByDay = $this->productionsQuery($user, $chartStart, $end)
                ->selectRaw('DATE(production_date) as d, SUM(actual_portions) as total')
                ->groupBy('d')
                ->pluck('total', 'd');

            $distributedByDay = Distribution::query()
                ->join('productions', 'productions.id', '=', 'distributions.production_id')
                ->whereBetween('productions.production_date', [$chartStart->toDateString(), $end->toDateString() . ' 23:59:59'])
                ->when($user->isSppg(), fn ($q) => $q->where('productions.sppg_id', $user->sppg_id))
                ->when($user->isSekolah(), fn ($q) => $q->where('distributions.school_id', $user->school_id))
                ->selectRaw('DATE(productions.production_date) as d, SUM(distributions.sent_portions) as total')
                ->groupBy('d')
                ->pluck('total', 'd');

            $wastedByDay = $this->foodWastesQuery($user, $chartStart, $end)
                ->selectRaw('DATE(waste_date) as d, SUM(wasted_portions) as total')
                ->groupBy('d')
                ->pluck('total', 'd');

            $chartLabels = $chartProduced = $chartDistributed = $chartWasted = [];
            for ($d = $chartStart->copy(); $d->lte($end); $d->addDay()) {
                $key = $d->toDateString();
                $chartLabels[] = $d->translatedFormat('d M');
                $chartProduced[] = (int) ($producedByDay[$key] ?? 0);
                $chartDistributed[] = (int) ($distributedByDay[$key] ?? 0);
                $chartWasted[] = (int) ($wastedByDay[$key] ?? 0);
            }

            // ---- Cause Breakdown ----
            $causeRaw = $this->foodWastesQuery($user, $start, $end)
                ->selectRaw('cause_category, SUM(wasted_portions) as total_portions')
                ->groupBy('cause_category')
                ->pluck('total_portions', 'cause_category');

            $causeLabels = self::CAUSES;
            $causeValues = array_map(fn ($c) => (int) ($causeRaw[$c] ?? 0), self::CAUSES);

            // ---- Pending Count ----
            $pendingConfirmCount = $this->distributionsAllQuery($user)
                ->whereIn('status', ['Dikemas', 'Dalam Perjalanan'])
                ->count();

            // ---- Slim Map Data Payload ----
            $activeDistributions = $this->distributionsAllQuery($user)
                ->select(['id', 'production_id', 'school_id', 'sent_portions', 'status', 'distance_km', 'eta_minutes'])
                ->whereIn('status', ['Dikemas', 'Dalam Perjalanan'])
                ->with([
                    'school:id,name,address,latitude,longitude',
                    'production:id,sppg_id,menu_id',
                    'production.sppg:id,name,address,latitude,longitude',
                    'production.menu:id,name',
                ])
                ->get();

            $sppgList = Sppg::whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->when($user->isSppg(), fn ($q) => $q->where('id', $user->sppg_id))
                ->when($user->isSekolah(), fn ($q) => $q->whereHas('productions.distributions', fn ($d) => $d->where('school_id', $user->school_id)))
                ->get(['id', 'name', 'address', 'latitude', 'longitude', 'daily_capacity'])
                ->map(fn ($s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'address' => $s->address,
                    'latitude' => (float) $s->latitude,
                    'longitude' => (float) $s->longitude,
                    'daily_capacity' => (int) $s->daily_capacity,
                ])
                ->values()
                ->all();

            $schoolList = School::whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->when($user->isSekolah(), fn ($q) => $q->where('id', $user->school_id))
                ->when($user->isSppg(), fn ($q) => $q->whereHas('distributions.production', fn ($p) => $p->where('sppg_id', $user->sppg_id)))
                ->get(['id', 'name', 'address', 'latitude', 'longitude', 'student_quota'])
                ->map(fn ($sch) => [
                    'id' => $sch->id,
                    'name' => $sch->name,
                    'address' => $sch->address,
                    'latitude' => (float) $sch->latitude,
                    'longitude' => (float) $sch->longitude,
                    'student_quota' => (int) $sch->student_quota,
                ])
                ->values()
                ->all();

            $mapData = [
                'sppgs' => $sppgList,
                'schools' => $schoolList,
                'deliveries' => $activeDistributions->map(fn ($d) => [
                    'id' => $d->id,
                    'status' => $d->status,
                    'portions' => (int) $d->sent_portions,
                    'distance_km' => $d->distance_km,
                    'eta_minutes' => $d->eta_minutes,
                    'school' => $d->school?->only(['id', 'name', 'address', 'latitude', 'longitude']),
                    'sppg' => $d->production?->sppg?->only(['id', 'name', 'address', 'latitude', 'longitude']),
                    'menu' => $d->production?->menu?->name ?? 'Menu MBG',
                ])->values()->all(),
            ];

            $weatherPoint = !empty($sppgList) ? (object) $sppgList[0] : null;

            return compact(
                'totalProduced',
                'totalDistributed',
                'totalWastedPortions',
                'totalWastedKg',
                'wastePercentage',
                'totalSentContainers',
                'totalReturnedContainers',
                'containerReturnRate',
                'totalSingleUseKg',
                'chartLabels',
                'chartProduced',
                'chartDistributed',
                'chartWasted',
                'causeLabels',
                'causeValues',
                'pendingConfirmCount',
                'mapData',
                'weatherPoint'
            );
        });
    }

    public function getRecentDistributions(User $user, Carbon $start, Carbon $end)
    {
        return Distribution::query()
            ->select(['id', 'production_id', 'school_id', 'sent_portions', 'received_portions', 'discrepancy_notes', 'confirmed_by', 'confirmed_at', 'status', 'created_at'])
            ->when($user->isSppg(), fn ($q) => $q->whereHas('production', fn ($p) => $p->where('sppg_id', $user->sppg_id)))
            ->when($user->isSekolah(), fn ($q) => $q->where('school_id', $user->school_id))
            ->whereHas('production', fn ($q) => $q->whereBetween('production_date', [$start->toDateString(), $end->toDateString() . ' 23:59:59']))
            ->with([
                'school:id,name',
                'confirmedByUser:id,name',
                'production:id,sppg_id,menu_id,production_date',
                'production.menu:id,name',
                'production.sppg:id,name',
            ])
            ->orderByDesc(
                Production::select('production_date')
                    ->whereColumn('productions.id', 'distributions.production_id')
                    ->limit(1)
            )
            ->latest('id')
            ->take(5)
            ->get();
    }

    /**
     * Real-time operational stepper metrics & role-tailored priority task queue for Dashboard.
     */
    public function getDailyOperations(User $user): array
    {
        $today = Carbon::today();
        $todayStart = $today->copy()->startOfDay();
        $todayEnd = $today->copy()->endOfDay();

        // 1. Produksi Dapur hari ini
        if ($user->isSekolah()) {
            $todayProducedPortions = (int) $this->distributionsQuery($user, $today, $today)->sum('distributions.sent_portions');
            $todayProductionBatches = (int) $this->distributionsQuery($user, $today, $today)->count();
        } else {
            $todayProducedPortions = (int) $this->productionsQuery($user, $today, $today)->sum('actual_portions');
            $todayProductionBatches = (int) $this->productionsQuery($user, $today, $today)->count();
        }

        // 2. Pengiriman Armada (active queue: Dikemas + Dalam Perjalanan)
        $dikemasCount = (int) $this->distributionsAllQuery($user)->where('status', 'Dikemas')->count();
        $inTransitCount = (int) $this->distributionsAllQuery($user)->where('status', 'Dalam Perjalanan')->count();
        $activeShippingCount = $dikemasCount + $inTransitCount;

        // 3. Konfirmasi Sekolah
        $receivedTodayCount = (int) $this->distributionsAllQuery($user)
            ->where('status', 'Diterima')
            ->where(function ($q) use ($todayStart, $todayEnd) {
                $q->whereBetween('confirmed_at', [$todayStart, $todayEnd])
                  ->orWhereBetween('updated_at', [$todayStart, $todayEnd]);
            })
            ->count();

        // 4. Sisa Pangan & Penjemputan/Verifikasi Wadah oleh SPPG
        $todayWastePortions = (int) $this->foodWastesQuery($user, $today, $today)->sum('wasted_portions');
        $unverifiedPackagingQuery = PackagingWaste::query()
            ->where('verified_by_sppg', false)
            ->where('reusable_containers_sent', '>', 0)
            ->whereHas('distribution', fn ($d) => $d->where('status', 'Diterima'))
            ->when($user->isSppg(), fn ($q) => $q->whereHas('distribution.production', fn ($p) => $p->where('sppg_id', $user->sppg_id)))
            ->when($user->isSekolah(), fn ($q) => $q->whereHas('distribution', fn ($d) => $d->where('school_id', $user->school_id)));
        $unverifiedPackagingCount = (int) (clone $unverifiedPackagingQuery)->count();

        $verifiedPackagingToday = (int) $this->packagingWastesQuery($user, $today, $today)
            ->where('verified_by_sppg', true)
            ->count();

        // Role-specific actionable queues
        $packedDistributions = collect();
        $unverifiedPackagings = collect();
        $incomingSchoolDistributions = collect();
        $latestReceivedForWaste = null;
        $latestPackagingForUpdate = null;
        $adminAlerts = [
            'pending_distributions' => $activeShippingCount,
            'high_waste_schools' => 0,
            'quota_adjustments' => 0,
            'unverified_packaging' => $unverifiedPackagingCount,
        ];

        if ($user->isSppg()) {
            $packedDistributions = $this->distributionsAllQuery($user)
                ->where('status', 'Dikemas')
                ->with(['school:id,name', 'production:id,sppg_id,menu_id,production_date', 'production.menu:id,name'])
                ->latest('id')
                ->take(4)
                ->get();

            $unverifiedPackagings = (clone $unverifiedPackagingQuery)
                ->with(['distribution:id,school_id,production_id', 'distribution.school:id,name', 'distribution.production.menu:id,name'])
                ->latest('id')
                ->take(3)
                ->get();
        } elseif ($user->isSekolah()) {
            $incomingSchoolDistributions = $this->distributionsAllQuery($user)
                ->whereIn('status', ['Dalam Perjalanan', 'Dikemas'])
                ->with(['production:id,sppg_id,menu_id,production_date', 'production.sppg:id,name', 'production.menu:id,name'])
                ->orderByRaw("CASE WHEN status = 'Dalam Perjalanan' THEN 0 ELSE 1 END")
                ->latest('id')
                ->take(4)
                ->get();

            $latestReceivedForWaste = $this->distributionsAllQuery($user)
                ->where('status', 'Diterima')
                ->doesntHave('foodWaste')
                ->latest('id')
                ->first(['id', 'school_id']);

            $latestPackagingForUpdate = PackagingWaste::query()
                ->whereHas('distribution', fn ($d) => $d->where('school_id', $user->school_id)->where('status', 'Diterima'))
                ->where('verified_by_sppg', false)
                ->latest('id')
                ->first(['id', 'distribution_id', 'reusable_containers_sent', 'reusable_containers_returned']);
        } elseif ($user->isAdmin()) {
            $since30 = $today->copy()->subDays(29)->toDateString();
            $schoolWasteStats = DB::table('schools')
                ->leftJoin('distributions', function ($join) use ($since30) {
                    $join->on('schools.id', '=', 'distributions.school_id')
                         ->where('distributions.status', '=', 'Diterima')
                         ->where('distributions.created_at', '>=', $since30);
                })
                ->leftJoin('food_wastes', 'distributions.id', '=', 'food_wastes.distribution_id')
                ->groupBy('schools.id')
                ->selectRaw('schools.id, COALESCE(SUM(distributions.received_portions), 0) as rec, COALESCE(SUM(food_wastes.wasted_portions), 0) as wst')
                ->get();

            $highWaste = 0;
            $adjustments = 0;
            foreach ($schoolWasteStats as $row) {
                if ((int) $row->rec > 0) {
                    $rate = ($row->wst / $row->rec) * 100;
                    if ($rate > 5.0) {
                        $highWaste++;
                    }
                    if ($rate > 10.0) {
                        $adjustments++;
                    }
                }
            }
            $adminAlerts['high_waste_schools'] = $highWaste;
            $adminAlerts['quota_adjustments'] = $adjustments;
        }

        return [
            'stepper' => [
                'produced_portions' => $todayProducedPortions,
                'production_batches' => $todayProductionBatches,
                'dikemas_count' => $dikemasCount,
                'in_transit_count' => $inTransitCount,
                'active_shipping_count' => $activeShippingCount,
                'received_today_count' => $receivedTodayCount,
                'today_waste_portions' => $todayWastePortions,
                'unverified_packaging_count' => $unverifiedPackagingCount,
                'verified_packaging_today' => $verifiedPackagingToday,
            ],
            'packedDistributions' => $packedDistributions,
            'unverifiedPackagings' => $unverifiedPackagings,
            'incomingSchoolDistributions' => $incomingSchoolDistributions,
            'latestReceivedForWaste' => $latestReceivedForWaste,
            'latestPackagingForUpdate' => $latestPackagingForUpdate,
            'adminAlerts' => $adminAlerts,
        ];
    }

    private function productionsQuery(User $user, Carbon $s, Carbon $e)
    {
        return Production::query()
            ->whereBetween('production_date', [$s->toDateString(), $e->toDateString() . ' 23:59:59'])
            ->when($user->isSppg(), fn ($q) => $q->where('sppg_id', $user->sppg_id))
            ->when($user->isSekolah(), fn ($q) => $q->whereRaw('1 = 0'));
    }

    private function distributionsQuery(User $user, Carbon $s, Carbon $e)
    {
        return $this->distributionsAllQuery($user)->whereHas(
            'production',
            fn ($q) => $q->whereBetween('production_date', [$s->toDateString(), $e->toDateString() . ' 23:59:59'])
        );
    }

    private function distributionsAllQuery(User $user)
    {
        return Distribution::query()
            ->when($user->isSppg(), fn ($q) => $q->whereHas('production', fn ($p) => $p->where('sppg_id', $user->sppg_id)))
            ->when($user->isSekolah(), fn ($q) => $q->where('school_id', $user->school_id));
    }

    private function foodWastesQuery(User $user, Carbon $s, Carbon $e)
    {
        return FoodWaste::query()
            ->whereBetween('waste_date', [$s->toDateString(), $e->toDateString() . ' 23:59:59'])
            ->when($user->isSppg(), fn ($q) => $q->where(function ($w) use ($user) {
                $w->whereHas('production', fn ($p) => $p->where('sppg_id', $user->sppg_id))
                  ->orWhereHas('distribution.production', fn ($p) => $p->where('sppg_id', $user->sppg_id));
            }))
            ->when($user->isSekolah(), fn ($q) => $q->whereHas('distribution', fn ($d) => $d->where('school_id', $user->school_id)));
    }

    private function packagingWastesQuery(User $user, Carbon $s, Carbon $e)
    {
        return PackagingWaste::query()
            ->whereBetween('recorded_date', [$s->toDateString(), $e->toDateString() . ' 23:59:59'])
            ->when($user->isSppg(), fn ($q) => $q->whereHas('distribution.production', fn ($p) => $p->where('sppg_id', $user->sppg_id)))
            ->when($user->isSekolah(), fn ($q) => $q->whereHas('distribution', fn ($d) => $d->where('school_id', $user->school_id)));
    }
}
