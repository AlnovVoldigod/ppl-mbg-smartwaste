/**
 * Ultra-lightweight Hybrid Lazy Map Bootstrapper (< 2 KB).
 * - If GOOGLE_MAPS_BROWSER_KEY is configured: loads Google Maps Platform + Three.js WebGLOverlayView.
 * - If GOOGLE_MAPS_BROWSER_KEY is empty: automatically falls back to Free 3D OpenFreeMap + MapLibre + Three.js (no billing required).
 * Non-map pages NEVER download Google Maps, MapLibre, or Three.js bundles.
 */
function hasGoogleMapsKey(rootEl, scriptSelector) {
    try {
        const script = rootEl?.querySelector(scriptSelector);
        if (!script) return false;
        const parsed = JSON.parse(script.textContent || '{}');
        const cfg = parsed.config || parsed;
        return cfg.provider !== 'openfreemap' && typeof cfg.google_browser_key === 'string' && cfg.google_browser_key.trim().length > 0;
    } catch {
        return false;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const mapContainer = document.getElementById('mbg-map-container');
    const overviewRoots = document.querySelectorAll('[data-overview-map]');

    if (mapContainer && overviewRoots.length > 0) {
        const useGoogle = hasGoogleMapsKey(overviewRoots[0], 'script[data-map-data]');
        if (useGoogle) {
            import('./map/overview-loader.js').then(({ initOverviewMap }) => {
                overviewRoots.forEach(initOverviewMap);
            });
        } else {
            Promise.all([
                import('maplibre-gl/dist/maplibre-gl.css'),
                import('./map/overview-loader-maplibre.js'),
            ]).then(([, { initOverviewMap }]) => {
                overviewRoots.forEach(initOverviewMap);
            });
        }
    }

    const pickerRoots = document.querySelectorAll('[data-coordinate-picker]');
    if (pickerRoots.length > 0) {
        const useGoogle = hasGoogleMapsKey(pickerRoots[0], 'script[data-picker-config]');
        if (useGoogle) {
            import('./map/coordinate-picker.js').then(({ initCoordinatePicker }) => {
                pickerRoots.forEach(initCoordinatePicker);
            });
        } else {
            Promise.all([
                import('maplibre-gl/dist/maplibre-gl.css'),
                import('./map/coordinate-picker-maplibre.js'),
            ]).then(([, { initCoordinatePicker }]) => {
                pickerRoots.forEach(initCoordinatePicker);
            });
        }
    }
});
