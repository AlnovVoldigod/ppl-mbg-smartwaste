<?php

namespace App\Providers;

use App\Models\Distribution;
use App\Models\DistributionLocation;
use App\Models\FoodWaste;
use App\Models\PackagingWaste;
use App\Models\Production;
use App\Models\School;
use App\Models\Sppg;
use App\Services\DashboardMetricsService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $invalidateDashboard = static fn () => DashboardMetricsService::invalidate();

        foreach ([Production::class, Distribution::class, FoodWaste::class, PackagingWaste::class, Sppg::class, School::class] as $modelClass) {
            $modelClass::saved($invalidateDashboard);
            $modelClass::deleted($invalidateDashboard);
        }

        DistributionLocation::saved(static fn () => DashboardMetricsService::invalidateGps());
    }
}
