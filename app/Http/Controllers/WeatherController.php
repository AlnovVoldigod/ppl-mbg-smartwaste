<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WeatherController extends Controller
{
    public function __invoke(Request $request)
    {
        $coordinates = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $latitude = round((float) $coordinates['latitude'], 2);
        $longitude = round((float) $coordinates['longitude'], 2);
        $key = "weather:{$latitude}:{$longitude}";
        $staleKey = "weather:last:{$latitude}:{$longitude}";

        try {
            $weather = Cache::remember($key, now()->addMinutes(30), function () use ($latitude, $longitude) {
                $response = Http::timeout(6)->retry(1, 200)->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => 'temperature_2m,relative_humidity_2m,weather_code,precipitation,wind_speed_10m',
                    'timezone' => 'auto',
                ])->throw()->json();

                if (!isset($response['current']) || !is_array($response['current'])) {
                    throw new \RuntimeException('Invalid weather response');
                }

                return ['current' => $response['current'], 'current_units' => $response['current_units'] ?? [], 'timezone' => $response['timezone'] ?? null];
            });

            Cache::put($staleKey, $weather, now()->addHours(12));

            return response()->json($weather);
        } catch (\Throwable $exception) {
            if ($stale = Cache::get($staleKey)) {
                return response()->json($stale);
            }

            return response()->json(['message' => 'Cuaca sementara tidak tersedia.'], 503);
        }
    }
}
