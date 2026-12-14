import { setOptions, importLibrary } from '@googlemaps/js-api-loader';
import {
    SURABAYA_SIDOARJO_DEFAULT,
    computeAlternativeTimeDeltaLabel,
    escapeHtml,
} from './mbgMapLogic.js';

const USAGE_ATTRIBUTION_ID = 'gmp_mcp_codeassist_v1_aistudio';

let _loaderConfigured = false;
let _quotaListenersInstalled = false;

/**
 * Two-Tier Client-Side Quota Defense (Tier 1: global Maps JS auth/quota hook).
 * Dispatches 'gmp-quota-exceeded' only on genuine OverQuotaMapError / QuotaExceededError / gm_authFailure.
 */
export function installGlobalQuotaGuard() {
    if (_quotaListenersInstalled || typeof window === 'undefined') return;
    _quotaListenersInstalled = true;

    const prevAuthFailure = window.gm_authFailure;
    window.gm_authFailure = () => {
        if (typeof prevAuthFailure === 'function') prevAuthFailure();
        window.dispatchEvent(new CustomEvent('gmp-quota-exceeded'));
    };

    const origError = console.error;
    console.error = (...args) => {
        origError.apply(console, args);
        const msg = args.map(a => String(a ?? '')).join(' ');
        if (msg.includes('OverQuotaMapError') || msg.includes('QuotaExceededError')) {
            window.dispatchEvent(new CustomEvent('gmp-quota-exceeded'));
        }
    };
}

/**
 * Mounts a compact, non-intrusive quota notice banner when 'gmp-quota-exceeded' fires.
 */
export function attachQuotaBanner(rootEl) {
    if (!rootEl || rootEl.dataset.gmpQuotaBannerBound === '1') return;
    rootEl.dataset.gmpQuotaBannerBound = '1';

    window.addEventListener('gmp-quota-exceeded', () => {
        if (rootEl.querySelector('[data-gmp-quota-banner]')) return;
        const banner = document.createElement('div');
        banner.setAttribute('data-gmp-quota-banner', 'true');
        banner.className =
            'bg-amber-50 border-b border-amber-200 text-amber-900 px-4 py-2.5 text-xs md:text-sm text-center sticky top-0 z-50 shadow-sm';
        banner.innerHTML =
            '<span>Google Maps Platform quota reached. If you are the app owner, visit ' +
            '<a href="https://developers.google.com/maps/ai/ai-studio?utm_campaign=gmp_mcp_codeassist_v1_aistudio#quota_exceeded_errors" ' +
            'target="_blank" rel="noopener noreferrer" class="underline font-semibold text-amber-950 hover:text-amber-800">' +
            'maps developer site</a> for instructions to update your account.</span>';
        rootEl.prepend(banner);
    });
}

/**
 * Ensure Google Maps JavaScript API options are configured once via @googlemaps/js-api-loader.
 */
export async function loadGoogleMapsLibraries(browserKey, mapId = '', libraries = ['maps', 'geometry']) {
    installGlobalQuotaGuard();

    if (!browserKey) {
        throw new Error('GOOGLE_MAPS_BROWSER_KEY_MISSING');
    }

    if (!_loaderConfigured) {
        const opts = {
            key: browserKey,
            v: 'weekly',
            language: 'id',
            region: 'ID',
        };
        if (mapId) {
            opts.mapIds = [mapId];
        }
        setOptions(opts);
        _loaderConfigured = true;
    }

    const loaded = {};
    await Promise.all(
        libraries.map(async lib => {
            loaded[lib] = await importLibrary(lib);
        })
    );
    return loaded;
}

/**
 * Render a clean, professional degraded state inside the map container when GOOGLE_MAPS_BROWSER_KEY is unset.
 */
export function renderMissingApiKeyState(container, compact = false) {
    if (!container) return;
    container.innerHTML = `
        <div data-map-missing-key class="w-full h-full min-h-[260px] flex items-center justify-center p-6 bg-[#F8FAFC] text-[#0F172A]">
            <div class="max-w-md w-full bg-white border border-[#E2E8F0] rounded-xl p-5 shadow-xs space-y-3.5">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-[#047857] flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-[#0F172A] font-heading">Konfigurasi Google Maps Platform Diperlukan</h3>
                        <p class="text-xs text-[#475569] mt-1 leading-relaxed">
                            Peta operasional Surabaya–Sidoarjo membutuhkan kunci API Google Maps pada berkas <code class="font-mono text-[11px] px-1 py-0.5 rounded bg-slate-100 text-[#0F172A]">.env</code> lokal Anda.
                        </p>
                    </div>
                </div>
                ${compact ? '' : `
                <div class="rounded-lg bg-[#F8FAFC] border border-[#E2E8F0] p-3 space-y-1.5 text-[11px] font-mono text-[#334155]">
                    <div><span class="text-[#047857] font-semibold">MAP_PROVIDER</span>=google</div>
                    <div><span class="text-[#047857] font-semibold">GOOGLE_MAPS_BROWSER_KEY</span>=&lt;API Key Browser&gt;</div>
                    <div><span class="text-[#64748B]">GOOGLE_MAPS_MAP_ID</span>=&lt;Opsional Vector 3D Map ID&gt;</div>
                    <div><span class="text-[#047857] font-semibold">GOOGLE_MAPS_ROUTES_KEY</span>=&lt;API Key Server Routes v2&gt;</div>
                </div>
                `}
                <p class="text-[11px] text-[#64748B] leading-relaxed">
                    Batasi <code class="font-mono">GOOGLE_MAPS_BROWSER_KEY</code> ke HTTP Referrer domain aplikasi, dan jalankan <code class="font-mono">php artisan config:clear</code> setelah menyimpan perubahan.
                </p>
            </div>
        </div>
    `;
}

/**
 * Custom HTML OverlayView Marker used cleanly when mapId is empty (raster mode),
 * avoiding deprecated google.maps.Marker completely.
 */
function createHtmlOverlayMarker(map, googleMaps, { position, element, zIndex = 20, draggable = false, onDragEnd = null }) {
    class HtmlPinOverlay extends googleMaps.OverlayView {
        constructor() {
            super();
            this._pos = position;
            this._el = element;
            this._visible = true;
            this._zIndex = zIndex;
            this._wrap = null;
        }

        onAdd() {
            const wrap = document.createElement('div');
            wrap.style.position = 'absolute';
            wrap.style.transform = 'translate(-50%, -100%)';
            wrap.style.zIndex = String(this._zIndex);
            wrap.style.cursor = draggable ? 'grab' : 'pointer';
            wrap.appendChild(this._el);

            if (draggable) {
                let dragging = false;
                const onDown = e => {
                    dragging = true;
                    wrap.style.cursor = 'grabbing';
                    map.setOptions({ draggable: false });
                    e.stopPropagation();
                };
                const onMove = e => {
                    if (!dragging) return;
                    const proj = this.getProjection();
                    const rect = map.getDiv().getBoundingClientRect();
                    const px = e.clientX - rect.left;
                    const py = e.clientY - rect.top;
                    const ll = proj?.fromContainerPixelToLatLng(new googleMaps.Point(px, py));
                    if (ll) {
                        this._pos = { lat: ll.lat(), lng: ll.lng() };
                        this.draw();
                    }
                };
                const onUp = () => {
                    if (!dragging) return;
                    dragging = false;
                    wrap.style.cursor = 'grab';
                    map.setOptions({ draggable: true });
                    if (typeof onDragEnd === 'function') {
                        onDragEnd(this._pos);
                    }
                };
                wrap.addEventListener('pointerdown', onDown);
                window.addEventListener('pointermove', onMove);
                window.addEventListener('pointerup', onUp);
                this._cleanupDrag = () => {
                    wrap.removeEventListener('pointerdown', onDown);
                    window.removeEventListener('pointermove', onMove);
                    window.removeEventListener('pointerup', onUp);
                };
            }

            this._wrap = wrap;
            this.getPanes()?.overlayMouseTarget?.appendChild(wrap);
        }

        draw() {
            if (!this._wrap || !this._pos) return;
            this._wrap.style.display = this._visible ? 'block' : 'none';
            if (!this._visible) return;
            const proj = this.getProjection();
            if (!proj) return;
            const pt = proj.fromLatLngToDivPixel(new googleMaps.LatLng(this._pos.lat, this._pos.lng));
            if (pt) {
                this._wrap.style.left = `${pt.x}px`;
                this._wrap.style.top = `${pt.y}px`;
            }
        }

        onRemove() {
            this._cleanupDrag?.();
            if (this._wrap?.parentNode) this._wrap.parentNode.removeChild(this._wrap);
            this._wrap = null;
        }

        setPosition(nextPos) {
            this._pos = nextPos;
            this.draw();
        }

        getPosition() {
            return this._pos;
        }

        setVisible(vis) {
            this._visible = Boolean(vis);
            this.draw();
        }
    }

    const overlay = new HtmlPinOverlay();
    overlay.setMap(map);
    return {
        isAdvanced: false,
        instance: overlay,
        element,
        setPosition: pos => overlay.setPosition(pos),
        setVisible: vis => overlay.setVisible(vis),
        remove: () => overlay.setMap(null),
    };
}

/**
 * Google Maps Platform v3 Engine for MBG SmartWaste (Surabaya–Sidoarjo).
 */
export class GoogleMapEngine {
    constructor(container, config = {}) {
        this.container = container;
        this.config = config || {};
        this.browserKey = String(this.config.google_browser_key || '').trim();
        this.mapId = String(this.config.google_map_id || '').trim();
        this.boundsConfig = this.config.bounds || {
            center: [SURABAYA_SIDOARJO_DEFAULT.center.lat, SURABAYA_SIDOARJO_DEFAULT.center.lng],
            zoom: SURABAYA_SIDOARJO_DEFAULT.zoom,
            sw: [SURABAYA_SIDOARJO_DEFAULT.bounds.south, SURABAYA_SIDOARJO_DEFAULT.bounds.west],
            ne: [SURABAYA_SIDOARJO_DEFAULT.bounds.north, SURABAYA_SIDOARJO_DEFAULT.bounds.east],
        };

        this.map = null;
        this.mapsLib = null;
        this.markerLib = null;
        this.placesLib = null;
        this.trafficLayer = null;
        this.infoWindow = null;

        this.currentMode = this.mapId ? 'buildings3d' : 'streets';
        this.trafficVisible = false;
        this.utilityHandlers = {};
        this.utilityControlEl = null;

        // Route & Overlay layers
        this.routeCasingPolyline = null;
        this.routeSegmentPolylines = [];
        this.traveledPolyline = null;
        this.congestionPolyline = null;
        this.alternativePolylines = [];
        this.alternativePills = [];
        this.isochronePolygons = [];
        this.droppedPinMarker = null;
        this.activeRouteData = null;
        this.onSelectAlternative = null;

        this._placesSessionToken = null;
        this._listeners = [];
    }

    hasApiKey() {
        return this.browserKey.length > 0;
    }

    isVectorMap() {
        return Boolean(this.mapId && this.map);
    }

    getMap() {
        return this.map;
    }

    async init() {
        if (!this.hasApiKey()) {
            renderMissingApiKeyState(this.container);
            return false;
        }

        const libsToLoad = ['maps', 'geometry'];
        if (this.mapId) {
            libsToLoad.push('marker');
        }

        const libs = await loadGoogleMapsLibraries(this.browserKey, this.mapId, libsToLoad);
        this.mapsLib = libs.maps;
        this.markerLib = libs.marker || null;

        const { Map, TrafficLayer, InfoWindow, RenderingType } = this.mapsLib;
        const centerLat = Number(this.boundsConfig.center?.[0] ?? SURABAYA_SIDOARJO_DEFAULT.center.lat);
        const centerLng = Number(this.boundsConfig.center?.[1] ?? SURABAYA_SIDOARJO_DEFAULT.center.lng);
        const defaultZoom = Number(this.boundsConfig.zoom ?? SURABAYA_SIDOARJO_DEFAULT.zoom);

        const mapOptions = {
            center: { lat: centerLat, lng: centerLng },
            zoom: defaultZoom,
            mapTypeId: 'roadmap',
            disableDefaultUI: true,
            clickableIcons: true,
            gestureHandling: 'greedy',
            internalUsageAttributionIds: [USAGE_ATTRIBUTION_ID],
            restriction: {
                latLngBounds: {
                    south: -7.75,
                    west: 112.30,
                    north: -6.95,
                    east: 113.10,
                },
                strictBounds: false,
            },
        };

        if (this.mapId) {
            mapOptions.mapId = this.mapId;
            if (RenderingType?.VECTOR) {
                mapOptions.renderingType = RenderingType.VECTOR;
            }
            mapOptions.tilt = SURABAYA_SIDOARJO_DEFAULT.tilt3d;
            mapOptions.heading = SURABAYA_SIDOARJO_DEFAULT.heading3d;
            mapOptions.isFractionalZoomEnabled = true;
        }

        this.map = new Map(this.container, mapOptions);
        this.trafficLayer = new TrafficLayer();
        this.infoWindow = new InfoWindow({ disableAutoPan: false });

        this._mountUtilityControls();
        return true;
    }

    _mountUtilityControls() {
        const parent = this.container?.parentElement;
        if (!parent) return;

        // Clean Light Frosted Glass navigation stack at bottom-right
        const navWrap = document.createElement('div');
        navWrap.setAttribute('data-gmap-nav-controls', 'true');
        navWrap.className = 'mbg-gmap-nav-controls absolute right-3 z-30 flex flex-col gap-1.5';
        navWrap.style.bottom = 'var(--mbg-nav-bottom, 2.125rem)';

        const mkBtn = (action, label, svgPath) => `
            <button type="button" data-gmap-ctrl="${action}" aria-label="${label}" title="${label}"
                class="mbg-frosted-glass btn-press w-10 h-10 min-w-[40px] min-h-[40px] rounded-xl flex items-center justify-center text-[#0F172A] hover:text-[#047857] hover:bg-white transition-colors shadow-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">${svgPath}</svg>
            </button>
        `;

        navWrap.innerHTML = `
            <div class="mbg-frosted-glass rounded-xl overflow-hidden flex flex-col divide-y divide-slate-200/80 shadow-xs">
                <button type="button" data-gmap-ctrl="zoom-in" aria-label="Perbesar peta" title="Perbesar"
                    class="btn-press w-10 h-10 flex items-center justify-center text-[#0F172A] hover:text-[#047857] hover:bg-white/90 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                </button>
                <button type="button" data-gmap-ctrl="zoom-out" aria-label="Perkecil peta" title="Perkecil"
                    class="btn-press w-10 h-10 flex items-center justify-center text-[#0F172A] hover:text-[#047857] hover:bg-white/90 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12h-15"/></svg>
                </button>
                <button type="button" data-gmap-ctrl="reset-north" aria-label="Reset arah utara dan 2D/3D" title="Reset Utara & 2D/3D"
                    class="btn-press w-10 h-10 flex items-center justify-center text-[#0F172A] hover:text-[#047857] hover:bg-white/90 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2.25l3.75 9.75L12 9.75 8.25 12 12 2.25zm0 19.5l3.75-9.75L12 14.25 8.25 12 12 21.75z"/></svg>
                </button>
            </div>
            ${mkBtn('locate-me', 'Lokasi Saya', '<path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>')}
            ${mkBtn('reset-bounds', 'Reset cakupan Surabaya–Sidoarjo', '<path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z"/>')}
            ${mkBtn('fullscreen', 'Layar Penuh', '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15"/>')}
        `;

        navWrap.addEventListener('click', e => {
            const btn = e.target.closest?.('[data-gmap-ctrl]');
            if (!btn || !this.map) return;
            e.stopPropagation();
            const action = btn.getAttribute('data-gmap-ctrl');
            if (action === 'zoom-in') {
                this.map.setZoom((this.map.getZoom() || 12.5) + 1);
            } else if (action === 'zoom-out') {
                this.map.setZoom(Math.max(9, (this.map.getZoom() || 12.5) - 1));
            } else if (action === 'reset-north') {
                const curTilt = this.map.getTilt?.() || 0;
                const nextTilt = this.isVectorMap() ? (curTilt > 15 ? 0 : 48) : 0;
                this.moveCamera({ heading: 0, tilt: nextTilt });
            } else if (action === 'locate-me') {
                this.locateUser();
            } else if (action === 'reset-bounds') {
                if (typeof this.utilityHandlers.onReset === 'function') this.utilityHandlers.onReset();
                else this.resetBounds();
            } else if (action === 'fullscreen') {
                if (typeof this.utilityHandlers.onFullscreen === 'function') this.utilityHandlers.onFullscreen();
            }
        });

        parent.appendChild(navWrap);
        this.utilityControlEl = navWrap;
    }

    setUtilityHandlers(handlers = {}) {
        this.utilityHandlers = { ...this.utilityHandlers, ...handlers };
    }

    getCameraPadding() {
        if (typeof this.utilityHandlers.getCameraPadding === 'function') {
            return this.utilityHandlers.getCameraPadding();
        }
        return { top: 44, bottom: 72, left: 24, right: 24 };
    }

    setMode(mode) {
        if (!this.map) return;
        this.currentMode = mode;

        if (mode === 'satellite') {
            this.map.setMapTypeId('hybrid');
            this.moveCamera({ tilt: 0, heading: 0 });
        } else if (mode === 'buildings3d') {
            this.map.setMapTypeId('roadmap');
            const targetZoom = Math.max(this.map.getZoom() || 12.5, this.isVectorMap() ? 17 : 15);
            this.moveCamera({
                tilt: this.isVectorMap() ? SURABAYA_SIDOARJO_DEFAULT.tilt3dFocus : 0,
                heading: this.isVectorMap() ? SURABAYA_SIDOARJO_DEFAULT.heading3d : 0,
                zoom: targetZoom,
            });
        } else {
            this.map.setMapTypeId('roadmap');
            this.moveCamera({ tilt: 0, heading: 0 });
        }
    }

    setTrafficVisible(visible) {
        this.trafficVisible = Boolean(visible);
        if (!this.trafficLayer || !this.map) return;
        this.trafficLayer.setMap(this.trafficVisible ? this.map : null);
    }

    moveCamera({ center, zoom, tilt, heading } = {}) {
        if (!this.map) return;
        if (typeof this.map.moveCamera === 'function' && this.isVectorMap()) {
            const cam = {};
            if (center) cam.center = center;
            if (zoom !== undefined) cam.zoom = zoom;
            if (tilt !== undefined) cam.tilt = tilt;
            if (heading !== undefined) cam.heading = heading;
            this.map.moveCamera(cam);
            return;
        }
        if (center) this.map.panTo(center);
        if (zoom !== undefined) this.map.setZoom(zoom);
        if (tilt !== undefined && typeof this.map.setTilt === 'function') this.map.setTilt(tilt);
        if (heading !== undefined && typeof this.map.setHeading === 'function') this.map.setHeading(heading);
    }

    /**
     * Fly camera smoothly to [lng, lat] or {lat, lng}.
     */
    flyTo(target, zoom = 16, tilt = null, heading = null) {
        if (!this.map || !target) return;
        const center = Array.isArray(target)
            ? { lat: Number(target[1]), lng: Number(target[0]) }
            : { lat: Number(target.lat), lng: Number(target.lng) };

        this.moveCamera({
            center,
            zoom,
            tilt: tilt !== null && this.isVectorMap() ? tilt : undefined,
            heading: heading !== null && this.isVectorMap() ? heading : undefined,
        });
    }

    resetBounds() {
        if (!this.map) return;
        this.moveCamera({
            center: {
                lat: Number(this.boundsConfig.center?.[0] ?? SURABAYA_SIDOARJO_DEFAULT.center.lat),
                lng: Number(this.boundsConfig.center?.[1] ?? SURABAYA_SIDOARJO_DEFAULT.center.lng),
            },
            zoom: Number(this.boundsConfig.zoom ?? SURABAYA_SIDOARJO_DEFAULT.zoom),
            tilt: this.currentMode === 'buildings3d' && this.isVectorMap() ? SURABAYA_SIDOARJO_DEFAULT.tilt3d : 0,
            heading: this.currentMode === 'buildings3d' && this.isVectorMap() ? SURABAYA_SIDOARJO_DEFAULT.heading3d : 0,
        });
    }

    locateUser() {
        if (!navigator.geolocation || !this.map) return;
        navigator.geolocation.getCurrentPosition(
            pos => {
                this.flyTo({ lat: pos.coords.latitude, lng: pos.coords.longitude }, 16);
            },
            () => {},
            { enableHighAccuracy: true, timeout: 6000 }
        );
    }

    toggleFullscreen(targetEl) {
        const el = targetEl || this.container;
        if (!el) return;
        if (!document.fullscreenElement) {
            el.requestFullscreen?.().catch(() => {});
        } else {
            document.exitFullscreen?.().catch(() => {});
        }
    }

    /**
     * Create an AdvancedMarkerElement (when mapId is active) or clean HTML OverlayView marker fallback.
     * Follows CF7: uses marker.append(element) instead of deprecated .content setter.
     */
    createCustomMarker({ lat, lng, element, title = '', zIndex = 20, draggable = false, onClick = null, onDragEnd = null }) {
        if (!this.map || !window.google?.maps) return null;
        const pos = { lat: Number(lat), lng: Number(lng) };

        if (this.mapId && this.markerLib?.AdvancedMarkerElement) {
            const { AdvancedMarkerElement } = this.markerLib;
            const marker = new AdvancedMarkerElement({
                map: this.map,
                position: pos,
                title,
                zIndex,
                gmpDraggable: draggable,
            });
            marker.append(element);

            if (typeof onClick === 'function') {
                element.addEventListener('click', e => {
                    e.stopPropagation();
                    onClick(e);
                });
            }
            if (draggable && typeof onDragEnd === 'function') {
                marker.addListener('dragend', () => {
                    const p = marker.position;
                    if (!p) return;
                    const outLat = typeof p.lat === 'function' ? p.lat() : p.lat;
                    const outLng = typeof p.lng === 'function' ? p.lng() : p.lng;
                    onDragEnd({ lat: Number(outLat), lng: Number(outLng) });
                });
            }

            return {
                isAdvanced: true,
                instance: marker,
                element,
                setPosition: next => {
                    marker.position = { lat: Number(next.lat), lng: Number(next.lng) };
                },
                setVisible: vis => {
                    marker.map = vis ? this.map : null;
                },
                remove: () => {
                    marker.map = null;
                },
            };
        }

        if (typeof onClick === 'function') {
            element.addEventListener('click', e => {
                e.stopPropagation();
                onClick(e);
            });
        }

        return createHtmlOverlayMarker(this.map, window.google.maps, {
            position: pos,
            element,
            zIndex,
            draggable,
            onDragEnd,
        });
    }

    /**
     * Render multi-segment traffic polylines for primary route + slate-blue alternative routes
     * with clickable time-delta info pills directly on the map.
     */
    renderRoutes(routeData, fitBounds = true, onSelectAlternative = null) {
        this.clearRoutes();
        if (!this.map || !window.google?.maps || !routeData?.primary) return;

        this.activeRouteData = routeData;
        if (typeof onSelectAlternative === 'function') {
            this.onSelectAlternative = onSelectAlternative;
        }

        const gMaps = window.google.maps;
        const primary = routeData.primary;
        const primaryPath = (primary.coordinates || []).map(c => ({ lat: Number(c[1]), lng: Number(c[0]) }));
        if (primaryPath.length < 2) return;

        // 1. Alternative Routes (rendered underneath primary) + clickable mid-route delta info pill
        const alternatives = routeData.alternatives || [];
        alternatives.forEach((alt, idx) => {
            const altPath = (alt.coordinates || []).map(c => ({ lat: Number(c[1]), lng: Number(c[0]) }));
            if (altPath.length < 2) return;

            const poly = new gMaps.Polyline({
                map: this.map,
                path: altPath,
                strokeColor: '#64748B',
                strokeOpacity: 0.78,
                strokeWeight: 5,
                clickable: true,
                zIndex: 8,
            });
            poly.addListener('click', () => {
                this.onSelectAlternative?.(idx);
            });
            this.alternativePolylines.push(poly);

            const midPt = altPath[Math.floor(altPath.length / 2)];
            const deltaText = computeAlternativeTimeDeltaLabel(primary.duration_minutes, alt.duration_minutes);
            const isFaster = Number(alt.duration_minutes || 0) < Number(primary.duration_minutes || 0);

            const pillEl = document.createElement('button');
            pillEl.type = 'button';
            pillEl.setAttribute('data-alt-route-pill', String(idx));
            pillEl.className = isFaster
                ? 'px-2.5 py-1 rounded-lg bg-[#047857] hover:bg-[#065F46] text-white border border-white shadow-md text-[11px] font-semibold tabular-nums whitespace-nowrap transition-transform hover:scale-105 cursor-pointer'
                : 'px-2.5 py-1 rounded-lg bg-white hover:bg-slate-50 text-[#334155] border border-[#CBD5E1] shadow-md text-[11px] font-semibold tabular-nums whitespace-nowrap transition-transform hover:scale-105 cursor-pointer';
            pillEl.textContent = `${deltaText} • ${alt.duration_minutes} mnt`;

            const pillMarker = this.createCustomMarker({
                lat: midPt.lat,
                lng: midPt.lng,
                element: pillEl,
                title: `Pilih rute alternatif (${deltaText})`,
                zIndex: 32,
                onClick: () => this.onSelectAlternative?.(idx),
            });
            if (pillMarker) this.alternativePills.push(pillMarker);
        });

        // 2. Primary Route Dark Emerald Casing (#064E3B)
        this.routeCasingPolyline = new gMaps.Polyline({
            map: this.map,
            path: primaryPath,
            strokeColor: '#064E3B',
            strokeOpacity: 0.92,
            strokeWeight: 9,
            zIndex: 12,
        });

        // 3. Multi-segment Dynamic Traffic Colors (speedReadingIntervals)
        const segments = Array.isArray(primary.traffic_segments) && primary.traffic_segments.length > 0
            ? primary.traffic_segments
            : [{ color: '#059669', coordinates: primary.coordinates }];

        segments.forEach(seg => {
            const segPath = (seg.coordinates || []).map(c => ({ lat: Number(c[1]), lng: Number(c[0]) }));
            if (segPath.length < 2) return;
            const segPoly = new gMaps.Polyline({
                map: this.map,
                path: segPath,
                strokeColor: seg.color || '#059669',
                strokeOpacity: 1,
                strokeWeight: 5.5,
                zIndex: 14,
            });
            this.routeSegmentPolylines.push(segPoly);
        });

        // 4. Traveled Trail Polyline (muted slate #94A3B8 updated as van moves)
        this.traveledPolyline = new gMaps.Polyline({
            map: this.map,
            path: [],
            strokeColor: '#94A3B8',
            strokeOpacity: 0.95,
            strokeWeight: 5.8,
            zIndex: 16,
        });

        if (fitBounds) {
            const bounds = new gMaps.LatLngBounds();
            primaryPath.forEach(pt => bounds.extend(pt));
            const pad = this.getCameraPadding();
            this.map.fitBounds(bounds, {
                top: pad.top || 48,
                right: pad.right || 48,
                bottom: pad.bottom || 96,
                left: pad.left || 48,
            });
        }
    }

    /**
     * Dim the traveled route behind the delivery van in muted slate (#94A3B8).
     */
    updateProgressSplit(coordsLngLat, segFloatIdx, currentLngLat) {
        if (!this.traveledPolyline || !Array.isArray(coordsLngLat) || coordsLngLat.length < 2) return;
        const idx = Math.max(0, Math.min(coordsLngLat.length - 1, Math.floor(segFloatIdx)));
        const traveledPath = coordsLngLat.slice(0, idx + 1).map(c => ({ lat: Number(c[1]), lng: Number(c[0]) }));
        if (currentLngLat) {
            traveledPath.push({ lat: Number(currentLngLat[1]), lng: Number(currentLngLat[0]) });
        }
        this.traveledPolyline.setPath(traveledPath);
    }

    setCongestionSegment(coordsLngLat) {
        this.clearCongestion();
        if (!this.map || !window.google?.maps || !Array.isArray(coordsLngLat) || coordsLngLat.length < 2) return;
        this.congestionPolyline = new window.google.maps.Polyline({
            map: this.map,
            path: coordsLngLat.map(c => ({ lat: Number(c[1]), lng: Number(c[0]) })),
            strokeColor: '#DC2626',
            strokeOpacity: 1,
            strokeWeight: 6.5,
            zIndex: 18,
        });
    }

    clearCongestion() {
        if (this.congestionPolyline) {
            this.congestionPolyline.setMap(null);
            this.congestionPolyline = null;
        }
    }

    setIsochroneGeoJson(geojson) {
        this.clearIsochrone();
        if (!this.map || !window.google?.maps || !geojson?.features?.length) return;
        const gMaps = window.google.maps;

        geojson.features.forEach(feat => {
            const geom = feat?.geometry;
            if (!geom) return;
            const rings =
                geom.type === 'Polygon'
                    ? [geom.coordinates[0]]
                    : geom.type === 'MultiPolygon'
                        ? geom.coordinates.map(poly => poly[0])
                        : [];

            rings.forEach(ring => {
                if (!Array.isArray(ring) || ring.length < 3) return;
                const poly = new gMaps.Polygon({
                    map: this.map,
                    paths: ring.map(c => ({ lat: Number(c[1]), lng: Number(c[0]) })),
                    strokeColor: '#047857',
                    strokeOpacity: 0.75,
                    strokeWeight: 2,
                    fillColor: '#047857',
                    fillOpacity: 0.12,
                    clickable: false,
                    zIndex: 4,
                });
                this.isochronePolygons.push(poly);
            });
        });
    }

    clearIsochrone() {
        this.isochronePolygons.forEach(p => p.setMap(null));
        this.isochronePolygons = [];
    }

    clearRoutes() {
        this.clearCongestion();
        if (this.routeCasingPolyline) {
            this.routeCasingPolyline.setMap(null);
            this.routeCasingPolyline = null;
        }
        this.routeSegmentPolylines.forEach(p => p.setMap(null));
        this.routeSegmentPolylines = [];
        if (this.traveledPolyline) {
            this.traveledPolyline.setMap(null);
            this.traveledPolyline = null;
        }
        this.alternativePolylines.forEach(p => p.setMap(null));
        this.alternativePolylines = [];
        this.alternativePills.forEach(m => m.remove());
        this.alternativePills = [];
    }

    showInfoCard(lat, lng, domNode) {
        if (!this.infoWindow || !this.map) return;
        this.clearDroppedPin();

        const pin = document.createElement('div');
        pin.className = 'w-3.5 h-3.5 rounded-full bg-[#047857] border-2 border-white shadow-md';
        this.droppedPinMarker = this.createCustomMarker({ lat, lng, element: pin, zIndex: 35 });

        this.infoWindow.setContent(domNode);
        this.infoWindow.setPosition({ lat: Number(lat), lng: Number(lng) });
        this.infoWindow.open({ map: this.map });
    }

    clearDroppedPin() {
        this.infoWindow?.close();
        if (this.droppedPinMarker) {
            this.droppedPinMarker.remove();
            this.droppedPinMarker = null;
        }
    }

    /**
     * Lazy-loaded Places API (New) address search strictly bounded to Surabaya–Sidoarjo.
     * Uses AutocompleteSuggestion + AutocompleteSessionToken + Place.fetchFields (zero legacy APIs).
     */
    async searchGooglePlaces(query) {
        const clean = String(query || '').trim();
        if (!clean || !this.hasApiKey()) return [];

        try {
            if (!this.placesLib) {
                this.placesLib = await importLibrary('places');
            }
            const { AutocompleteSuggestion, AutocompleteSessionToken } = this.placesLib;
            if (!AutocompleteSuggestion) return [];

            if (!this._placesSessionToken && AutocompleteSessionToken) {
                this._placesSessionToken = new AutocompleteSessionToken();
            }

            const { suggestions } = await AutocompleteSuggestion.fetchAutocompleteSuggestions({
                input: clean,
                sessionToken: this._placesSessionToken,
                language: 'id',
                region: 'ID',
                locationRestriction: {
                    south: SURABAYA_SIDOARJO_DEFAULT.bounds.south,
                    west: SURABAYA_SIDOARJO_DEFAULT.bounds.west,
                    north: SURABAYA_SIDOARJO_DEFAULT.bounds.north,
                    east: SURABAYA_SIDOARJO_DEFAULT.bounds.east,
                },
            });

            return (suggestions || [])
                .filter(s => s?.placePrediction)
                .slice(0, 5)
                .map(s => ({
                    mainText: s.placePrediction.mainText?.text || s.placePrediction.text?.text || clean,
                    secondaryText: s.placePrediction.secondaryText?.text || 'Surabaya–Sidoarjo',
                    placePrediction: s.placePrediction,
                }));
        } catch (err) {
            const msg = String(err?.message || err || '');
            if (msg.includes('RESOURCE_EXHAUSTED') || msg.includes('OVER_QUERY_LIMIT') || msg.includes('429')) {
                window.dispatchEvent(new CustomEvent('gmp-quota-exceeded'));
            }
            return [];
        }
    }

    async resolvePlacePrediction(placePrediction) {
        if (!placePrediction) return null;
        try {
            const place = placePrediction.toPlace();
            await place.fetchFields({ fields: ['displayName', 'formattedAddress', 'location'] });
            // Complete session after selection
            this._placesSessionToken = null;
            if (!place.location) return null;
            return {
                name: place.displayName || place.formattedAddress || 'Lokasi Google Maps',
                address: place.formattedAddress || 'Surabaya–Sidoarjo',
                lat: typeof place.location.lat === 'function' ? place.location.lat() : place.location.lat,
                lng: typeof place.location.lng === 'function' ? place.location.lng() : place.location.lng,
            };
        } catch (err) {
            const msg = String(err?.message || err || '');
            if (msg.includes('RESOURCE_EXHAUSTED') || msg.includes('OVER_QUERY_LIMIT') || msg.includes('429')) {
                window.dispatchEvent(new CustomEvent('gmp-quota-exceeded'));
            }
            return null;
        }
    }

    addMapListener(eventName, handler) {
        if (!this.map) return null;
        const listener = this.map.addListener(eventName, handler);
        this._listeners.push(listener);
        return listener;
    }

    destroy() {
        this._listeners.forEach(l => l?.remove?.());
        this._listeners = [];
        this.clearRoutes();
        this.clearIsochrone();
        this.clearDroppedPin();
        this.trafficLayer?.setMap(null);
        this.utilityControlEl?.remove();
        this.utilityControlEl = null;
        this.map = null;
    }
}

export { escapeHtml };
