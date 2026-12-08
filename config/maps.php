<?php

return [
    'provider' => env('MAP_PROVIDER', 'auto'),

    // Zero-key Open-Source Stack (Active by default)
    'openfreemap' => [
        'liberty_style' => env('OPENFREEMAP_LIBERTY_STYLE', 'https://tiles.openfreemap.org/styles/liberty'),
        'positron_style' => env('OPENFREEMAP_POSITRON_STYLE', 'https://tiles.openfreemap.org/styles/positron'),
    ],
    'photon' => [
        'base_url' => env('PHOTON_BASE_URL', 'https://photon.komoot.io/api'),
    ],
    'osrm' => [
        'base_url' => env('OSRM_BASE_URL', 'https://router.project-osrm.org'),
    ],

    // Optional Free-Tier Enhancements (Plug & Play via .env)
    'tomtom' => [
        'api_key' => env('TOMTOM_API_KEY'),
    ],
    'ors' => [
        'api_key' => env('ORS_API_KEY'),
        'profile' => env('ORS_PROFILE', 'driving-hgv'),
    ],
    'maptiler' => [
        'api_key' => env('MAPTILER_API_KEY'),
    ],

    // Enterprise Production Slot (Google Maps Platform)
    'google' => [
        'browser_key' => env('GOOGLE_MAPS_BROWSER_KEY'),
        'map_id' => env('GOOGLE_MAPS_MAP_ID'),
        'routes_key' => env('GOOGLE_MAPS_ROUTES_KEY'),
    ],

    // Cakupan Surabaya–Sidoarjo
    'bounds' => [
        'surabaya_sidoarjo' => [
            'center' => [-7.3160, 112.7480],
            'sw' => [-7.5600, 112.5000],
            'ne' => [-7.1600, 112.8600],
        ],
    ],
];
