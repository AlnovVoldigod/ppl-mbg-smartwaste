import maplibregl from 'maplibre-gl';

const EMPTY_FC = { type: 'FeatureCollection', features: [] };

/**
 * Multi-layer Google Maps-grade Route & Traffic Renderer for MapLibre GL JS.
 * Layers (bottom to top):
 *  - Isochrone fill & border
 *  - Alternative routes (white casing + #64748B line + clickable ETA pill)
 *  - Traversed route behind vehicle (#94A3B8, opacity 0.7)
 *  - Upcoming route:
 *      1. Dark casing (#064E3B, 10px)
 *      2. Bright core (#059669, 6px)
 *      3. Directional white chevron arrows (gently pulsed when moving)
 *  - Congestion highlights (#7F1D1D casing + #DC2626 core + caution badge)
 */
export class RouteRenderer {
    constructor(mapEngine, options = {}) {
        this.mapEngine = mapEngine;
        this.onSelectAlternative = options.onSelectAlternative || null;
        this.getRightPadding = options.getRightPadding || (() => 56);
        this.getBottomPadding = options.getBottomPadding || (() => 112);
        this.activeRouteData = null;
        this.congestionCoords = null;
        this.isochroneGeoJson = null;
        this.altMarkers = [];
        this.congestionMarkers = [];
        this.lastProgressUpdateTs = 0;
        this.chevronPhase = 0;
    }

    ensureChevronSprite(map) {
        if (map.hasImage('mbg-route-chevron')) return;

        const size = 24;
        const canvas = document.createElement('canvas');
        canvas.width = size;
        canvas.height = size;
        const ctx = canvas.getContext('2d');

        ctx.clearRect(0, 0, size, size);
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.94)';
        ctx.lineWidth = 2.6;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';

        ctx.beginPath();
        ctx.moveTo(8, 5);
        ctx.lineTo(16, 12);
        ctx.lineTo(8, 19);
        ctx.stroke();

        const imgData = ctx.getImageData(0, 0, size, size);
        map.addImage('mbg-route-chevron', imgData, { pixelRatio: 2 });
    }

    setupLayers() {
        const map = this.mapEngine.getMap();
        if (!map) return;

        this.ensureChevronSprite(map);

        const sources = [
            'mbg-isochrone',
            'mbg-route-alt',
            'mbg-route-traversed',
            'mbg-route-upcoming',
            'mbg-route-congestion',
        ];

        sources.forEach(srcId => {
            if (!map.getSource(srcId)) {
                map.addSource(srcId, { type: 'geojson', data: EMPTY_FC });
            }
        });

        if (!map.getLayer('mbg-isochrone-fill')) {
            map.addLayer({
                id: 'mbg-isochrone-fill',
                type: 'fill',
                source: 'mbg-isochrone',
                paint: { 'fill-color': '#047857', 'fill-opacity': 0.1 },
            });
            map.addLayer({
                id: 'mbg-isochrone-outline',
                type: 'line',
                source: 'mbg-isochrone',
                paint: {
                    'line-color': '#047857',
                    'line-width': 2,
                    'line-dasharray': [3, 2],
                    'line-opacity': 0.75,
                },
            });
        }

        const is3DMode = this.mapEngine.currentMode === 'buildings3d';

        if (!map.getLayer('mbg-route-alt-casing')) {
            map.addLayer({
                id: 'mbg-route-alt-casing',
                type: 'line',
                source: 'mbg-route-alt',
                layout: { 'line-join': 'round', 'line-cap': 'round' },
                paint: {
                    'line-color': '#FFFFFF',
                    'line-width': 7.0,
                    'line-opacity': is3DMode ? ['interpolate', ['linear'], ['zoom'], 11, 0.85, 13.5, 0.22] : 0.92,
                },
            });
            map.addLayer({
                id: 'mbg-route-alt-layer',
                type: 'line',
                source: 'mbg-route-alt',
                layout: { 'line-join': 'round', 'line-cap': 'round' },
                paint: {
                    'line-color': '#64748B',
                    'line-width': 4.2,
                    'line-opacity': is3DMode ? ['interpolate', ['linear'], ['zoom'], 11, 0.85, 13.5, 0.25] : 0.88,
                },
            });
        }

        if (!map.getLayer('mbg-route-traversed-layer')) {
            map.addLayer({
                id: 'mbg-route-traversed-layer',
                type: 'line',
                source: 'mbg-route-traversed',
                layout: { 'line-join': 'round', 'line-cap': 'round' },
                paint: {
                    'line-color': '#94A3B8',
                    'line-width': 5.5,
                    'line-opacity': is3DMode ? ['interpolate', ['linear'], ['zoom'], 11, 0.65, 13.5, 0.2] : 0.7,
                },
            });
        }

        if (!map.getLayer('mbg-route-upcoming-casing')) {
            map.addLayer({
                id: 'mbg-route-upcoming-casing',
                type: 'line',
                source: 'mbg-route-upcoming',
                layout: { 'line-join': 'round', 'line-cap': 'round' },
                paint: {
                    'line-color': '#064E3B',
                    'line-width': 9.5,
                    'line-opacity': is3DMode ? ['interpolate', ['linear'], ['zoom'], 11, 0.92, 13.5, 0.24] : 0.95,
                },
            });
            map.addLayer({
                id: 'mbg-route-upcoming-core',
                type: 'line',
                source: 'mbg-route-upcoming',
                layout: { 'line-join': 'round', 'line-cap': 'round' },
                paint: {
                    'line-color': '#059669',
                    'line-width': 5.8,
                    'line-opacity': is3DMode ? ['interpolate', ['linear'], ['zoom'], 11, 0.95, 13.5, 0.26] : 1.0,
                },
            });
        }

        if (!map.getLayer('mbg-route-upcoming-arrows')) {
            map.addLayer({
                id: 'mbg-route-upcoming-arrows',
                type: 'symbol',
                source: 'mbg-route-upcoming',
                layout: {
                    visibility: is3DMode ? 'none' : 'visible',
                    'symbol-placement': 'line',
                    'symbol-spacing': 56,
                    'icon-image': 'mbg-route-chevron',
                    'icon-size': 0.72,
                    'icon-rotation-alignment': 'map',
                    'icon-pitch-alignment': 'map',
                    'icon-allow-overlap': true,
                    'icon-ignore-placement': true,
                },
                paint: { 'icon-opacity': 0.9 },
            });
        }

        if (!map.getLayer('mbg-route-congestion-casing')) {
            map.addLayer({
                id: 'mbg-route-congestion-casing',
                type: 'line',
                source: 'mbg-route-congestion',
                layout: { 'line-join': 'round', 'line-cap': 'round' },
                paint: {
                    'line-color': '#7F1D1D',
                    'line-width': 9.5,
                    'line-opacity': is3DMode ? ['interpolate', ['linear'], ['zoom'], 11, 0.95, 13.5, 0.28] : 0.95,
                },
            });
            map.addLayer({
                id: 'mbg-route-congestion-core',
                type: 'line',
                source: 'mbg-route-congestion',
                layout: { 'line-join': 'round', 'line-cap': 'round' },
                paint: {
                    'line-color': '#DC2626',
                    'line-width': 5.8,
                    'line-opacity': is3DMode ? ['interpolate', ['linear'], ['zoom'], 11, 0.95, 13.5, 0.3] : 1.0,
                },
            });
        }

        if (this.activeRouteData) {
            this.renderRoutes(this.activeRouteData, false);
        }
        if (this.congestionCoords) {
            this.setCongestionSegment(this.congestionCoords);
        }
        if (this.isochroneGeoJson) {
            this.setIsochroneGeoJson(this.isochroneGeoJson);
        }
    }

    renderRoutes(routeData, fitBounds = true) {
        this.activeRouteData = routeData;
        const map = this.mapEngine.getMap();
        if (!map || !routeData?.primary) return;

        const primary = routeData.primary;
        const alternatives = routeData.alternatives || [];

        if (map.getSource('mbg-route-traversed')) {
            map.getSource('mbg-route-traversed').setData(EMPTY_FC);
        }
        if (map.getSource('mbg-route-upcoming')) {
            map.getSource('mbg-route-upcoming').setData({
                type: 'Feature',
                properties: {},
                geometry: { type: 'LineString', coordinates: primary.coordinates || [] },
            });
        }

        const altFeatures = alternatives
            .filter(alt => Array.isArray(alt.coordinates) && alt.coordinates.length >= 2)
            .map((alt, index) => ({
                type: 'Feature',
                properties: { index },
                geometry: { type: 'LineString', coordinates: alt.coordinates },
            }));

        if (map.getSource('mbg-route-alt')) {
            map.getSource('mbg-route-alt').setData({
                type: 'FeatureCollection',
                features: altFeatures,
            });
        }

        this.renderAlternativeEtaPills(primary, alternatives);

        if (fitBounds && Array.isArray(primary.coordinates) && primary.coordinates.length > 0) {
            const bounds = primary.coordinates.reduce(
                (b, coord) => b.extend(coord),
                new maplibregl.LngLatBounds(primary.coordinates[0], primary.coordinates[0])
            );
            const rightPad = this.getRightPadding();
            const bottomPad = this.getBottomPadding();
            map.fitBounds(bounds, {
                padding: { top: 88, bottom: bottomPad, left: 48, right: rightPad },
                maxZoom: 15.2,
                duration: 850,
            });
        }
    }

    renderAlternativeEtaPills(primary, alternatives) {
        this.clearAlternativeMarkers();
        const map = this.mapEngine.getMap();
        if (!map || !alternatives?.length) return;

        const baseDur = Number(primary?.duration_minutes || 0);

        alternatives.forEach((alt, index) => {
            const coords = alt.coordinates || [];
            if (coords.length < 2) return;

            const midCoord = coords[Math.floor(coords.length * 0.52)];
            const deltaMin = Number(alt.duration_minutes || 0) - baseDur;

            let labelText = '';
            let pillClasses = '';
            if (deltaMin < 0) {
                labelText = `Lebih cepat ${Math.abs(deltaMin)} mnt`;
                pillClasses = 'bg-[#047857] text-white border-[#064E3B]';
            } else if (deltaMin === 0) {
                labelText = 'Durasi sama';
                pillClasses = 'bg-white text-[#0F172A] border-[#CBD5E1]';
            } else {
                labelText = `+${deltaMin} mnt`;
                pillClasses = 'bg-white text-[#475569] border-[#CBD5E1] hover:border-[#047857] hover:text-[#047857]';
            }

            const pill = document.createElement('button');
            pill.type = 'button';
            pill.className = `px-2.5 py-1 rounded-full border shadow-md text-[11px] font-semibold tabular-nums transition-transform hover:scale-105 cursor-pointer ${pillClasses}`;
            pill.textContent = labelText;
            pill.title = `Klik untuk beralih ke ${alt.name || 'Rute Alternatif'}`;

            pill.addEventListener('click', e => {
                e.stopPropagation();
                if (typeof this.onSelectAlternative === 'function') {
                    this.onSelectAlternative(index);
                }
            });

            const marker = new maplibregl.Marker({ element: pill, anchor: 'center' })
                .setLngLat(midCoord)
                .addTo(map);

            this.altMarkers.push(marker);
        });
    }

    updateProgressSplit(coords, exactIndex, currentLngLat) {
        const map = this.mapEngine.getMap();
        if (!map || !Array.isArray(coords) || coords.length < 2) return;

        const now = performance.now();
        if (now - this.lastProgressUpdateTs < 32 && exactIndex < coords.length - 1) return;
        this.lastProgressUpdateTs = now;

        const idx = Math.floor(exactIndex);
        const traversedCoords = coords.slice(0, idx + 1);
        traversedCoords.push(currentLngLat);

        const upcomingCoords = [currentLngLat, ...coords.slice(idx + 1)];

        if (map.getSource('mbg-route-traversed')) {
            map.getSource('mbg-route-traversed').setData({
                type: 'Feature',
                properties: {},
                geometry: {
                    type: 'LineString',
                    coordinates: traversedCoords.length >= 2 ? traversedCoords : [coords[0], currentLngLat],
                },
            });
        }

        if (map.getSource('mbg-route-upcoming')) {
            map.getSource('mbg-route-upcoming').setData({
                type: 'Feature',
                properties: {},
                geometry: {
                    type: 'LineString',
                    coordinates: upcomingCoords.length >= 2 ? upcomingCoords : [currentLngLat, coords[coords.length - 1]],
                },
            });
        }

        // Gentle chevron forward pulse driven strictly by simulation progress updates (zero idle CPU)
        if (map.getLayer('mbg-route-upcoming-arrows')) {
            this.chevronPhase = (this.chevronPhase + 0.35) % (Math.PI * 2);
            map.setPaintProperty('mbg-route-upcoming-arrows', 'icon-opacity', 0.76 + 0.2 * Math.sin(this.chevronPhase));
        }
    }

    setCongestionSegment(coords) {
        this.congestionCoords = coords;
        this.clearCongestionMarkers();
        const map = this.mapEngine.getMap();
        if (!map) return;

        if (!coords || coords.length < 2) {
            if (map.getSource('mbg-route-congestion')) {
                map.getSource('mbg-route-congestion').setData(EMPTY_FC);
            }
            return;
        }

        if (map.getSource('mbg-route-congestion')) {
            map.getSource('mbg-route-congestion').setData({
                type: 'Feature',
                properties: {},
                geometry: { type: 'LineString', coordinates: coords },
            });
        }

        const midCoord = coords[Math.floor(coords.length / 2)];
        const warnEl = document.createElement('div');
        warnEl.className = 'w-6 h-6 rounded-full bg-[#DC2626] border-2 border-white shadow-md flex items-center justify-center text-white';
        warnEl.title = 'Kepadatan lalu lintas terdeteksi di ruas ini';
        warnEl.innerHTML = `<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008z"/></svg>`;

        const marker = new maplibregl.Marker({ element: warnEl, anchor: 'center' })
            .setLngLat(midCoord)
            .addTo(map);
        this.congestionMarkers.push(marker);
    }

    clearCongestion() {
        this.congestionCoords = null;
        this.clearCongestionMarkers();
        const map = this.mapEngine.getMap();
        if (map?.getSource('mbg-route-congestion')) {
            map.getSource('mbg-route-congestion').setData(EMPTY_FC);
        }
    }

    setIsochroneGeoJson(geojson) {
        this.isochroneGeoJson = geojson;
        const map = this.mapEngine.getMap();
        if (map?.getSource('mbg-isochrone')) {
            map.getSource('mbg-isochrone').setData(geojson || EMPTY_FC);
        }
    }

    clearIsochrone() {
        this.isochroneGeoJson = null;
        const map = this.mapEngine.getMap();
        if (map?.getSource('mbg-isochrone')) {
            map.getSource('mbg-isochrone').setData(EMPTY_FC);
        }
    }

    clearAlternativeMarkers() {
        this.altMarkers.forEach(m => m.remove());
        this.altMarkers = [];
    }

    clearCongestionMarkers() {
        this.congestionMarkers.forEach(m => m.remove());
        this.congestionMarkers = [];
    }

    clearAll() {
        this.activeRouteData = null;
        this.clearCongestion();
        this.clearAlternativeMarkers();
        const map = this.mapEngine.getMap();
        ['mbg-route-alt', 'mbg-route-traversed', 'mbg-route-upcoming', 'mbg-route-congestion'].forEach(id => {
            if (map?.getSource(id)) map.getSource(id).setData(EMPTY_FC);
        });
    }

    destroy() {
        this.clearAll();
        this.clearIsochrone();
    }
}
