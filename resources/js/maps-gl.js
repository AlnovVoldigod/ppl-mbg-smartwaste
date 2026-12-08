/**
 * Ultra-lightweight lazy map bootstrapper (< 1 KB).
 * Dynamically imports heavy Three.js / MapLibre 3D chunks ONLY when #mbg-map-container is present.
 * Non-map pages NEVER download Three.js or MapLibre bundles.
 */
document.addEventListener('DOMContentLoaded', () => {
    const mapContainer = document.getElementById('mbg-map-container');
    const overviewRoots = document.querySelectorAll('[data-overview-map]');

    if (mapContainer && overviewRoots.length > 0) {
        import('./map/overview-loader.js').then(({ initOverviewMap }) => {
            overviewRoots.forEach(initOverviewMap);
        });
    }

    const pickerRoots = document.querySelectorAll('[data-coordinate-picker]');
    if (pickerRoots.length > 0) {
        import('./map/coordinate-picker.js').then(({ initCoordinatePicker }) => {
            pickerRoots.forEach(initCoordinatePicker);
        });
    }
});
