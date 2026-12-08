<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Distribution;
use App\Services\DashboardMetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class DistributionLocationController extends Controller
{
    public function live(Request $request): JsonResponse
    {
        $user = Auth::user();
        $gpsVersion = DashboardMetricsService::gpsVersion();
        $etag = sprintf('"mbg-gps-v%d-%s-%s-%s"', $gpsVersion, $user->role, $user->sppg_id ?? '0', $user->school_id ?? '0');

        if ($request->headers->get('If-None-Match') === $etag) {
            return response()->json(null, 304, [
                'ETag' => $etag,
                'Cache-Control' => 'private, max-age=2, must-revalidate',
            ]);
        }

        $cacheKey = sprintf('mbg:gps:live:v%d:%s:%s:%s', $gpsVersion, $user->role, $user->sppg_id ?? '0', $user->school_id ?? '0');

        $payload = Cache::remember($cacheKey, now()->addSeconds(5), function () use ($user) {
            $query = Distribution::query()
                ->select(['id', 'production_id', 'school_id', 'status', 'sent_portions'])
                ->with([
                    'production:id,sppg_id',
                    'production.sppg:id,name,latitude,longitude',
                    'school:id,name,student_quota,latitude,longitude',
                    'latestLocation',
                ])
                ->whereIn('status', ['Dikemas', 'Dalam Perjalanan']);

            if ($user->isSppg() && $user->sppg_id) {
                $query->whereHas('production', fn ($p) => $p->where('sppg_id', $user->sppg_id));
            } elseif ($user->isSekolah() && $user->school_id) {
                $query->where('school_id', $user->school_id);
            }

            $activeDistributions = $query->get();

            $data = $activeDistributions->map(function ($dist) {
                $latestLoc = $dist->latestLocation;
                $sppg = $dist->production?->sppg;
                $school = $dist->school;

                $lat = $latestLoc ? (float) $latestLoc->latitude : ($sppg ? (float) $sppg->latitude : null);
                $lng = $latestLoc ? (float) $latestLoc->longitude : ($sppg ? (float) $sppg->longitude : null);
                $speed = $latestLoc ? (float) ($latestLoc->speed ?? 0) : 0;
                $bearing = $latestLoc ? (float) ($latestLoc->bearing ?? 0) : 0;
                $recordedAt = $latestLoc ? $latestLoc->recorded_at : null;
                $secondsAgo = $recordedAt ? (int) max(0, now()->diffInSeconds($recordedAt)) : null;

                return [
                    'distribution_id' => $dist->id,
                    'status' => $dist->status,
                    'sent_portions' => (int) $dist->sent_portions,
                    'sppg' => $sppg ? [
                        'id' => $sppg->id,
                        'name' => $sppg->name,
                        'latitude' => (float) $sppg->latitude,
                        'longitude' => (float) $sppg->longitude,
                    ] : null,
                    'school' => $school ? [
                        'id' => $school->id,
                        'name' => $school->name,
                        'student_quota' => $school->student_quota,
                        'latitude' => (float) $school->latitude,
                        'longitude' => (float) $school->longitude,
                    ] : null,
                    'current_position' => ($lat && $lng) ? [
                        'latitude' => $lat,
                        'longitude' => $lng,
                        'speed' => $speed,
                        'bearing' => $bearing,
                        'recorded_at' => $recordedAt ? $recordedAt->toIso8601String() : null,
                        'seconds_ago' => $secondsAgo,
                        'is_live' => $latestLoc !== null,
                    ] : null,
                ];
            })->values();

            return [
                'count' => $data->count(),
                'distributions' => $data,
                'timestamp' => now()->toIso8601String(),
            ];
        });

        return response()->json($payload, 200, [
            'ETag' => $etag,
            'Cache-Control' => 'private, max-age=2, must-revalidate',
        ]);
    }

    public function store(Request $request, Distribution $distribution): JsonResponse
    {
        $user = Auth::user();

        $isAuthorized = $user->isAdmin() || (
            $user->isSppg() &&
            $user->sppg_id &&
            $distribution->production &&
            (string) $distribution->production->sppg_id === (string) $user->sppg_id
        );

        if (!$isAuthorized) {
            return response()->json(['message' => 'Akses ditolak. Anda tidak memiliki izin memperbarui lokasi pengiriman ini.'], 403);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'speed' => ['nullable', 'numeric', 'min:0'],
            'bearing' => ['nullable', 'numeric', 'between:0,360'],
            'recorded_at' => ['required', 'date'],
        ]);

        $location = $distribution->locations()->create([
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'speed' => $validated['speed'] ?? null,
            'bearing' => $validated['bearing'] ?? null,
            'recorded_at' => $validated['recorded_at'],
        ]);

        return response()->json([
            'message' => 'Lokasi telemetri GPS berhasil dicatat.',
            'data' => $location,
        ], 201);
    }
}
