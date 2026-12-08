import maplibregl from 'maplibre-gl';
import { detectPerformanceTier } from './ThreeWorldEngine.js';
import { UrbanEnvironmentLayer } from './UrbanEnvironmentLayer.js';

export const BOUNDS_SURABAYA_SIDOARJO = [
    [112.5000, -7.5600], // Southwest [lng, lat]
    [112.8600, -7.1600], // Northeast [lng, lat]
];

export const CENTER_SURABAYA = [112.7460, -7.2740];

export const PHOTON_SURABAYA_BBOX = '112.45,-7.62,112.95,-7.08';

/**
 * Single minimalist vertical frosted-glass control group containing 4 touch-friendly (40x40px) icons:
 *  - Perbesar (+)
 *  - Perkecil (-)
 *  - Reset Arah & 3D
 *  - Layar Penuh
 */
class MinimalNavControl {
    constructor(handlers = {}) {
        this.handlers = handlers;
        this.container = null;
    }

    onAdd() {
        const div = document.createElement('div');
        div.className = 'mbg-nav-group flex flex-col bg-white/95 backdrop-blur-sm rounded-xl border border-slate-200 shadow-sm divide-y divide-slate-200 pointer-events-auto';
        div.setAttribute('data-nav-controls', '');

        const items = [
            {
                attr: 'data-nav-zoom-in',
                label: 'Perbesar (+)',
                svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>',
                action: () => this.handlers.onZoomIn?.(),
                radius: 'rounded-t-xl',
            },
            {
                attr: 'data-nav-zoom-out',
                label: 'Perkecil (-)',
                svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12h-15"/>',
                action: () => this.handlers.onZoomOut?.(),
                radius: '',
            },
            {
                attr: 'data-reset-orientation-3d',
                label: 'Reset Arah & 3D',
                svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/>',
                action: () => this.handlers.onResetOrientation3D?.(),
                radius: '',
            },
            {
                attr: 'data-map-fullscreen',
                label: 'Layar Penuh',
                svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15"/>',
                action: () => this.handlers.onFullscreen?.(),
                radius: 'rounded-b-xl',
            },
        ];

        items.forEach(({ attr, label, svg, action, radius }) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute(attr, '');
            btn.title = label;
            btn.setAttribute('aria-label', label);
            btn.className = `group relative w-10 h-10 min-w-[40px] min-h-[40px] flex items-center justify-center text-[#475569] hover:text-[#0F172A] hover:bg-slate-50 transition-colors focus:outline-none ${radius}`;
            btn.innerHTML = `
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">${svg}</svg>
                <span role="tooltip" class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute right-full mr-2 px-2 py-1 rounded-md bg-[#0F172A] text-white text-[11px] font-medium whitespace-nowrap shadow-md hidden sm:block">${label}</span>
            `;
            btn.addEventListener('click', e => {
                e.stopPropagation();
                action();
            });
            div.appendChild(btn);
        });

        this.container = div;
        return div;
    }

    onRemove() {
        this.container?.remove();
        this.container = null;
    }
}

/**
 * Encapsulates MapLibre GL JS lifecycle, basemap styles (Streets / Satellite Hybrid / 3D City),
 * adaptive DPR tiering, TomTom traffic flow tiles, parabolic 3D camera flights,
 * and delegates 3D architectural buildings, natural accents, light, sky, and building hover
 * to UrbanEnvironmentLayer.
 */
export class MapEngine {
    constructor(container, config = {}) {
        this.container = container;
        this.config = config;
        this.tier = detectPerformanceTier();
        this.isLowTier = this.tier.isLowTier;
        this.currentMode = 'buildings3d'; // 'streets' | 'satellite' | 'buildings3d'
        this.isPitch3D = true;
        this.trafficVisible = false;
        this.styleReadyCallbacks = [];
        this.threeLayerId = null;

        this.urbanEnv = new UrbanEnvironmentLayer({ tier: this.tier });
        this.styles = this.buildStyles(config);

        const sw = config?.bounds?.sw ? [config.bounds.sw[1], config.bounds.sw[0]] : BOUNDS_SURABAYA_SIDOARJO[0];
        const ne = config?.bounds?.ne ? [config.bounds.ne[1], config.bounds.ne[0]] : BOUNDS_SURABAYA_SIDOARJO[1];
        this.areaBounds = [sw, ne];
        this.defaultCenter = CENTER_SURABAYA;

        const targetDpr = Math.min(window.devicePixelRatio || 1, this.tier.maxDpr);

        this.map = new maplibregl.Map({
            container: this.container,
            style: this.styles.buildings3d,
            center: this.defaultCenter,
            zoom: 14.6,
            pitch: 54,
            bearing: -18,
            pixelRatio: targetDpr,
            maxBounds: [
                [112.3500, -7.7000],
                [113.1000, -7.0000],
            ],
            attributionControl: false,
        });

        this.urbanEnv.attachMap(this.map);
        this.map.addControl(new maplibregl.AttributionControl({ compact: true }), 'top-right');

        // Silently supply transparent 1x1 pixel for missing external vector style sprites (zero console warnings)
        this.map.on('styleimagemissing', e => {
            if (e.id && !this.map.hasImage(e.id)) {
                this.map.addImage(e.id, { width: 1, height: 1, data: new Uint8Array([0, 0, 0, 0]) });
            }
        });

        this.navControl = new MinimalNavControl({
            onZoomIn: () => this.map.zoomIn({ duration: 300 }),
            onZoomOut: () => this.map.zoomOut({ duration: 300 }),
            onResetOrientation3D: () => this.resetOrientationAnd3D(),
            onFullscreen: () => this.triggerFullscreen?.(),
        });
        this.map.addControl(this.navControl, 'bottom-right');

        this.boundOnPitch = () => this.urbanEnv.syncAtmosphereForPitch();
        this.boundOnMouseMove = e => this.urbanEnv.handleBuildingHoverMove(e);
        this.boundOnMouseLeave = () => this.urbanEnv.clearBuildingHover();

        this.initialStyleHandled = false;
        this.map.once('style.load', () => {
            if (!this.initialStyleHandled) {
                this.initialStyleHandled = true;
                this.onStyleReadyInternal();
            }
        });
        this.map.on('load', () => {
            if (!this.initialStyleHandled) {
                this.initialStyleHandled = true;
                this.onStyleReadyInternal();
            }
        });
        this.map.on('pitch', this.boundOnPitch);

        if (this.tier.enableBuildingHover) {
            this.map.on('mousemove', this.boundOnMouseMove);
            this.map.on('mouseout', this.boundOnMouseLeave);
        }
    }

    getUrbanEnvironment() {
        return this.urbanEnv;
    }

    setUtilityHandlers({ onFullscreen, onReset, getCameraPadding } = {}) {
        this.triggerFullscreen = onFullscreen;
        this.triggerReset = onReset;
        this.getCameraPadding = getCameraPadding || (() => ({ top: 24, bottom: 48, left: 24, right: 24 }));
    }

    setSiteExclusions(sppgs = [], schools = []) {
        this.urbanEnv.setSiteExclusionsFromRaw(sppgs, schools);
    }

    /**
     * Enforces strict visual depth order:
     *  Basemap / Satellite Hybrid
     *  -> Roads & Traffic Flow
     *  -> 2D Route Underlay & Isochrone
     *  -> 3D City Extruded Buildings (`mbg-3d-buildings`, `mbg-3d-buildings-highlight`)
     *  -> Three.js Unified World Layer (3D Route Ribbon, SPPG, Schools, Trees, Lamps, 3D Traffic, mbg-van.glb)
     */
    ensureLayerOrder(threeLayerId) {
        if (threeLayerId) this.threeLayerId = threeLayerId;

        const orderedLayers = [
            'tomtom-traffic-flow-layer',
            'mbg-isochrone-fill',
            'mbg-isochrone-outline',
            'mbg-route-alt-casing',
            'mbg-route-alt-layer',
            'mbg-route-traversed-layer',
            'mbg-route-upcoming-casing',
            'mbg-route-upcoming-core',
            'mbg-route-upcoming-arrows',
            'mbg-route-congestion-casing',
            'mbg-route-congestion-core',
            'mbg-3d-buildings',
            'mbg-3d-buildings-highlight',
            this.threeLayerId,
        ];

        orderedLayers.forEach(id => {
            if (id && this.map.getLayer(id)) {
                try {
                    this.map.moveLayer(id);
                } catch (_) {}
            }
        });
    }

    buildStyles(config) {
        const libertyStyle = config?.openfreemap?.liberty_style || 'https://tiles.openfreemap.org/styles/liberty';
        const maptilerKey = config?.maptiler_key;

        return {
            streets: maptilerKey
                ? `https://api.maptiler.com/maps/streets-v2/style.json?key=${encodeURIComponent(maptilerKey)}`
                : {
                    version: 8,
                    sources: {
                        osm: {
                            type: 'raster',
                            tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
                            tileSize: 256,
                            maxzoom: 19,
                            attribution: '&copy; OpenStreetMap contributors',
                        },
                    },
                    layers: [
                        {
                            id: 'osm-streets-layer',
                            type: 'raster',
                            source: 'osm',
                            minzoom: 0,
                            maxzoom: 22,
                        },
                    ],
                },

            satellite: {
                version: 8,
                glyphs: 'https://tiles.openfreemap.org/fonts/{fontstack}/{range}.pbf',
                sources: {
                    'esri-imagery': {
                        type: 'raster',
                        tiles: ['https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'],
                        tileSize: 256,
                        maxzoom: 18,
                        attribution: 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar',
                    },
                    'esri-transportation': {
                        type: 'raster',
                        tiles: ['https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}'],
                        tileSize: 256,
                        maxzoom: 18,
                    },
                    'esri-hybrid-labels': {
                        type: 'raster',
                        tiles: ['https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}'],
                        tileSize: 256,
                        maxzoom: 18,
                        attribution: '&copy; Esri Boundaries & Places',
                    },
                    'openmaptiles-hybrid': {
                        type: 'vector',
                        url: 'https://tiles.openfreemap.org/planet',
                    },
                },
                layers: [
                    {
                        id: 'esri-imagery-layer',
                        type: 'raster',
                        source: 'esri-imagery',
                        minzoom: 0,
                        maxzoom: 22,
                    },
                    {
                        id: 'esri-transportation-layer',
                        type: 'raster',
                        source: 'esri-transportation',
                        minzoom: 0,
                        maxzoom: 22,
                        paint: { 'raster-opacity': 0.55 },
                    },
                    {
                        id: 'esri-hybrid-labels-layer',
                        type: 'raster',
                        source: 'esri-hybrid-labels',
                        minzoom: 0,
                        maxzoom: 22,
                    },
                    {
                        id: 'hybrid-road-labels',
                        type: 'symbol',
                        source: 'openmaptiles-hybrid',
                        'source-layer': 'transportation_name',
                        minzoom: 12.5,
                        filter: ['has', 'name'],
                        layout: {
                            'symbol-placement': 'line',
                            'text-field': ['coalesce', ['get', 'name:latin'], ['get', 'name']],
                            'text-font': ['Noto Sans Regular'],
                            'text-size': ['interpolate', ['linear'], ['zoom'], 12.5, 10, 17, 13],
                            'text-max-angle': 30,
                            'text-padding': 4,
                        },
                        paint: {
                            'text-color': '#FFFFFF',
                            'text-halo-color': 'rgba(15, 23, 42, 0.92)',
                            'text-halo-width': 1.6,
                            'text-halo-blur': 0.4,
                        },
                    },
                    {
                        id: 'hybrid-place-labels',
                        type: 'symbol',
                        source: 'openmaptiles-hybrid',
                        'source-layer': 'place',
                        minzoom: 11,
                        filter: ['has', 'name'],
                        layout: {
                            'text-field': ['coalesce', ['get', 'name:latin'], ['get', 'name']],
                            'text-font': ['Noto Sans Regular'],
                            'text-size': ['interpolate', ['linear'], ['zoom'], 11, 11, 16, 14],
                        },
                        paint: {
                            'text-color': '#F8FAFC',
                            'text-halo-color': 'rgba(15, 23, 42, 0.92)',
                            'text-halo-width': 1.8,
                        },
                    },
                ],
            },

            buildings3d: maptilerKey
                ? `https://api.maptiler.com/maps/streets-v2/style.json?key=${encodeURIComponent(maptilerKey)}`
                : libertyStyle,
        };
    }

    onStyleReady(callback) {
        if (typeof callback !== 'function') return;
        this.styleReadyCallbacks.push(callback);
        if (this.initialStyleHandled || this.map.isStyleLoaded()) {
            try {
                callback(this.map, this.currentMode);
            } catch (err) {
                console.warn('Map style ready callback error:', err);
            }
        }
    }

    onStyleReadyInternal() {
        const attribEl = this.container?.querySelector('.maplibregl-ctrl-attrib');
        attribEl?.classList.remove('maplibregl-compact-show');

        this.urbanEnv.setupMapLayers(this.currentMode);
        this.setupTomTomTrafficLayer();

        for (const cb of this.styleReadyCallbacks) {
            try {
                cb(this.map, this.currentMode);
            } catch (err) {
                console.warn('Map style ready callback error:', err);
            }
        }
    }

    setMode(mode) {
        if (!['streets', 'satellite', 'buildings3d'].includes(mode)) return;
        this.currentMode = mode;

        const targetStyle = this.styles[mode];
        this.map.setStyle(targetStyle, { diff: false });

        this.map.once('style.load', () => {
            if (mode === 'buildings3d') {
                this.isPitch3D = true;
                this.map.easeTo({
                    pitch: 56,
                    bearing: -18,
                    zoom: Math.max(this.map.getZoom(), 15.2),
                    duration: 850,
                });
            } else if (mode === 'streets') {
                this.isPitch3D = false;
                this.map.easeTo({ pitch: 0, bearing: 0, duration: 700 });
            }

            this.onStyleReadyInternal();
        });
    }

    queryBuildingAtPoint(point) {
        return this.urbanEnv.queryBuildingAtPoint(point);
    }

    setupTomTomTrafficLayer() {
        const key = this.config?.tomtom_key;
        if (!key) return;

        if (!this.map.getSource('tomtom-traffic-flow')) {
            this.map.addSource('tomtom-traffic-flow', {
                type: 'raster',
                tiles: [`https://api.tomtom.com/traffic/map/4/tile/flow/relative0/{z}/{x}/{y}.png?key=${encodeURIComponent(key)}&tileSize=256`],
                tileSize: 256,
                maxzoom: 18,
                attribution: '&copy; TomTom Traffic',
            });

            this.map.addLayer({
                id: 'tomtom-traffic-flow-layer',
                type: 'raster',
                source: 'tomtom-traffic-flow',
                layout: {
                    visibility: this.trafficVisible ? 'visible' : 'none',
                },
                paint: {
                    'raster-opacity': 0.85,
                },
            });
        }
    }

    setTrafficVisible(visible) {
        this.trafficVisible = Boolean(visible);
        if (this.map.getLayer('tomtom-traffic-flow-layer')) {
            this.map.setLayoutProperty(
                'tomtom-traffic-flow-layer',
                'visibility',
                this.trafficVisible ? 'visible' : 'none'
            );
        }
    }

    resetOrientationAnd3D() {
        const currentBearing = Math.abs(this.map.getBearing());
        const currentPitch = this.map.getPitch();

        if (this.currentMode === 'buildings3d') {
            if (currentBearing > 2 || currentPitch < 15) {
                this.isPitch3D = true;
                this.map.easeTo({ pitch: 56, bearing: 0, duration: 750 });
            } else {
                this.isPitch3D = false;
                this.map.easeTo({ pitch: 0, bearing: 0, duration: 700 });
            }
            return;
        }

        this.isPitch3D = currentBearing > 2 ? this.isPitch3D : !this.isPitch3D;
        this.map.easeTo({
            pitch: this.isPitch3D ? 54 : 0,
            bearing: 0,
            duration: 750,
        });
    }

    resetBounds() {
        this.map.fitBounds(this.areaBounds, { padding: 48, duration: 900 });
    }

    /**
     * Smooth parabolic 3D camera flight focusing a facility or vehicle in the visible canvas area.
     */
    flyTo(lngLat, zoom = 16.8, pitch = 58, bearing = null) {
        const padding = typeof this.getCameraPadding === 'function' ? this.getCameraPadding() : undefined;
        const opts = {
            center: lngLat,
            zoom,
            pitch,
            padding,
            curve: 1.42,
            speed: 1.15,
            duration: 950,
            essential: true,
        };
        if (bearing !== null) opts.bearing = bearing;
        this.map.flyTo(opts);
    }

    toggleFullscreen(rootEl) {
        const target = rootEl || this.container;
        if (!document.fullscreenElement) {
            target.requestFullscreen?.().catch(() => {});
            return true;
        }
        document.exitFullscreen?.().catch(() => {});
        return false;
    }

    getMap() {
        return this.map;
    }

    destroy() {
        this.styleReadyCallbacks = [];
        this.map.off('pitch', this.boundOnPitch);
        this.map.off('mousemove', this.boundOnMouseMove);
        this.map.off('mouseout', this.boundOnMouseLeave);
        this.map.remove();
    }
}
