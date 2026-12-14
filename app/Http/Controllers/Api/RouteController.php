<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\RoutingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RouteController extends Controller
{
    public function compute(Request $request, RoutingService $routing): JsonResponse
    {
        $validated = $request->validate([
            'from_lat' => ['required', 'numeric', 'between:-90,90'],
            'from_lng' => ['required', 'numeric', 'between:-180,180'],
            'to_lat' => ['required', 'numeric', 'between:-90,90'],
            'to_lng' => ['required', 'numeric', 'between:-180,180'],
            'departure_time' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'avoid_polygon' => ['nullable', 'string', 'max:4096'],
        ]);

        $avoidPolygon = null;
        if (!empty($validated['avoid_polygon'])) {
            $decoded = json_decode($validated['avoid_polygon'], true);
            if (is_array($decoded) && count($decoded) >= 4) {
                $avoidPolygon = $decoded;
            }
        }

        try {
            $route = $routing->computeRoute(
                (float) $validated['from_lat'],
                (float) $validated['from_lng'],
                (float) $validated['to_lat'],
                (float) $validated['to_lng'],
                $avoidPolygon,
                $validated['departure_time'] ?? null
            );

            return response()->json($route);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Layanan rute navigasi sementara tidak tersedia.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 503);
        }
    }

    public function isochrone(Request $request, RoutingService $routing): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'minutes' => ['nullable', 'integer', 'between:5,45'],
        ]);

        try {
            $iso = $routing->computeIsochrone(
                (float) $validated['lat'],
                (float) $validated['lng'],
                (int) ($validated['minutes'] ?? 15)
            );

            return response()->json($iso);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Gagal menghitung area jangkauan tempuh.',
            ], 503);
        }
    }
}
