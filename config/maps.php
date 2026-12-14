<?php

return [
    'provider' => env('MAP_PROVIDER', 'google'),

    // Google Maps Platform (Primary Production Stack)
    // - browser_key: Scoped public key for Maps JavaScript API v3 (HTTP Referrer restricted)
    // - map_id: Optional Cloud Map ID for Vector Map, 3D Buildings, Advanced Markers & WebGLOverlayView
    // - routes_key: Server-side ONLY key for Routes API v2 (IP restricted; never exposed to browser)
    'google' => [
        'browser_key' => env('GOOGLE_MAPS_BROWSER_KEY') ?: env('VITE_GOOGLE_MAPS_API_KEY'),
        'map_id' => env('GOOGLE_MAPS_MAP_ID'),
        'routes_key' => env('GOOGLE_MAPS_ROUTES_KEY'),
    ],

    // Routing Cache & Food-Safety SLA Configuration
    'routing' => [
        'cache_ttl_seconds' => (int) env('MAPS_ROUTE_CACHE_TTL', 180), // 3 minutes
        'sla' => [
            'safe_max_minutes' => 30,
            'monitor_max_minutes' => 45,
            'jam_risk_ratio' => 0.15,
        ],
    ],

    // Automatic Fallback Providers (Free 3D MapLibre + Server-side OSRM/ORS)
    'openfreemap' => [
        'style_url' => env('OPENFREEMAP_STYLE_URL', 'https://tiles.openfreemap.org/styles/liberty'),
    ],
    'photon' => [
        'base_url' => env('PHOTON_BASE_URL', 'https://photon.komoot.io'),
    ],
    'tomtom' => [
        'api_key' => env('TOMTOM_API_KEY'),
    ],
    'maptiler' => [
        'api_key' => env('MAPTILER_API_KEY'),
    ],
    'osrm' => [
        'base_url' => env('OSRM_BASE_URL', 'https://router.project-osrm.org'),
    ],
    'ors' => [
        'api_key' => env('ORS_API_KEY'),
        'profile' => env('ORS_PROFILE', 'driving-hgv'),
    ],

    // Google AI Studio (Gemini API - Free Tier, Server-side ONLY, never exposed to browser)
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    ],

    // Cakupan Surabaya–Sidoarjo
    'bounds' => [
        'surabaya_sidoarjo' => [
            'center' => [-7.2892, 112.7344],
            'zoom' => 12.5,
            'sw' => [-7.5600, 112.5000],
            'ne' => [-7.1600, 112.8600],
        ],
    ],
];
