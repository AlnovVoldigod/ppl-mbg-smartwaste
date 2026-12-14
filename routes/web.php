<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DistributionController;
use App\Http\Controllers\FoodWasteController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PackagingWasteController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\SchoolReceiptController;
use App\Http\Controllers\SppgController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Redirect root to dashboard (or login if unauthenticated)
Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Static 3D Model (.glb) cached delivery route (fallback / Laravel proxy compatibility)
Route::get('/models/{filename}', function (string $filename) {
    $path = public_path('models/' . $filename);
    abort_unless(is_file($path), 404);

    return response()->file($path, [
        'Content-Type' => 'model/gltf-binary',
        'Cache-Control' => 'public, max-age=604800',
    ]);
})->where('filename', '[A-Za-z0-9\-_]+\.glb')->name('models.asset');

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Protected Routes
Route::middleware('auth')->group(function () {

    // Main Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/weather', \App\Http\Controllers\WeatherController::class)->middleware('throttle:60,1')->name('weather');

    // Master Data SPPG (CRUD Admin, Read-only others)
    Route::resource('sppgs', SppgController::class);

    // Master Data Sekolah (CRUD Admin, Read-only others)
    Route::resource('schools', SchoolController::class);

    // Master Data Menu & Kemasan
    Route::resource('menus', MenuController::class);

    // Manajemen Pengguna & Role (Admin only)
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class);
    });

    // Operasional Produksi SPPG
    Route::resource('productions', ProductionController::class);

    // Operasional Distribusi & Tracking
    Route::resource('distributions', DistributionController::class);
    Route::patch('/distributions/{distribution}/status', [DistributionController::class, 'updateStatus'])->name('distributions.updateStatus');

    // Konfirmasi Penerimaan Sekolah
    Route::get('/school-receipts', [SchoolReceiptController::class, 'index'])->name('school-receipts.index');
    Route::post('/school-receipts/{distribution}/confirm', [SchoolReceiptController::class, 'confirm'])->name('school-receipts.confirm');

    // Food Waste Management
    Route::resource('food-wastes', FoodWasteController::class)->except(['edit', 'update']);

    // Packaging Waste Management & Return Tracking
    Route::resource('packaging-wastes', PackagingWasteController::class)->except(['destroy']);
    Route::post('/packaging-wastes/{packagingWaste}/verify', [PackagingWasteController::class, 'verifyReturn'])->name('packaging-wastes.verifyReturn');

    // Rekomendasi Kuota Porsi
    Route::get('/recommendations', [RecommendationController::class, 'index'])->name('recommendations.index');
    Route::post('/recommendations/{school}/apply', [RecommendationController::class, 'apply'])->name('recommendations.apply');

    // Export Laporan Formal (PDF & Excel)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export-pdf', [ReportController::class, 'exportPdf'])->name('reports.exportPdf');
    Route::get('/reports/export-excel', [ReportController::class, 'exportExcel'])->name('reports.exportExcel');

    // API Rute, Pencarian Global, Timeline & Telemetri GPS (Google Maps Platform + Fallback)
    Route::prefix('api')->group(function () {
        Route::get('/command-search', \App\Http\Controllers\Api\CommandSearchController::class)->name('api.command-search');
        Route::get('/route', [\App\Http\Controllers\Api\RouteController::class, 'compute'])
            ->middleware('throttle:30,1')
            ->name('api.route');
        Route::get('/isochrone', [\App\Http\Controllers\Api\RouteController::class, 'isochrone'])
            ->middleware('throttle:30,1')
            ->name('api.isochrone');
        Route::get('/distributions/live-locations', [\App\Http\Controllers\Api\DistributionLocationController::class, 'live'])
            ->middleware('throttle:60,1')
            ->name('api.distributions.live');
        Route::get('/distributions/{distribution}/detail', [DistributionController::class, 'detail'])->name('api.distributions.detail');
        Route::post('/distributions/{distribution}/location', [\App\Http\Controllers\Api\DistributionLocationController::class, 'store'])
            ->middleware('throttle:60,1')
            ->name('api.distribution.location');
        Route::post('/ai/analyze', [\App\Http\Controllers\Api\AiAdvisorController::class, 'analyze'])
            ->middleware('throttle:15,1')
            ->name('api.ai.analyze');
        Route::get('/map-config', function () {
            return response()->json([
                'provider' => config('maps.provider', 'google'),
                'google_browser_key' => config('maps.google.browser_key'),
                'google_map_id' => config('maps.google.map_id'),
                'openfreemap' => config('maps.openfreemap'),
                'photon_base_url' => config('maps.photon.base_url'),
                'ors_enabled' => !empty(config('maps.ors.api_key')),
                'gemini_enabled' => !empty(config('maps.gemini.api_key')),
                'available_models' => [
                    'van' => file_exists(public_path('models/mbg-van.glb')),
                ],
                'bounds' => config('maps.bounds.surabaya_sidoarjo'),
            ]);
        })->name('api.map-config');
    });

});
