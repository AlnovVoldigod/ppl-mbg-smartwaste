import 'maplibre-gl/dist/maplibre-gl.css';
import maplibregl from 'maplibre-gl';
import { MapEngine, PHOTON_SURABAYA_BBOX } from './MapEngine.js';
import { ThreeWorldEngine } from './ThreeWorldEngine.js';
import { TrafficAndRoute3D } from './TrafficAndRoute3D.js';
import { RouteRenderer } from './RouteRenderer.js';
import { SimulationController } from './SimulationControllerMapLibre.js';

function calculateDistanceKm(lat1, lon1, lat2, lon2) {
    const R = 6371;
    const dLat = ((lat2 - lat1) * Math.PI) / 180;
    const dLon = ((lon2 - lon1) * Math.PI) / 180;
    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos((lat1 * Math.PI) / 180) *
            Math.cos((lat2 * Math.PI) / 180) *
            Math.sin(dLon / 2) *
            Math.sin(dLon / 2);
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatKmId(km) {
    return Number(km || 0).toFixed(1).replace('.', ',');
}

function getStepIconSvg(iconType) {
    switch (iconType) {
        case 'turn-left':
            return '<path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 016 6v3" />';
        case 'turn-right':
            return '<path stroke-linecap="round" stroke-linejoin="round" d="M15 15l6-6m0 0l-6-6m6 6H9a6 6 0 00-6 6v3" />';
        case 'roundabout':
            return '<path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7" />';
        case 'arrive':
            return '<path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />';
        default:
            return '<path stroke-linecap="round" stroke-linejoin="round" d="M12 19.5v-15m0 0l-6.75 6.75M12 4.5l6.75 6.75" />';
    }
}

function buildPolygonAroundSegment(coords) {
    if (!coords || coords.length < 2) return null;
    const mid = coords[Math.floor(coords.length / 2)];
    const pad = 0.0022;
    return [
        [mid[0] - pad, mid[1] - pad],
        [mid[0] + pad, mid[1] - pad],
        [mid[0] + pad, mid[1] + pad],
        [mid[0] - pad, mid[1] + pad],
        [mid[0] - pad, mid[1] - pad],
    ];
}

/**
 * Synthesizes a smooth bypass detour around a congested segment when the external routing API
 * did not supply an alternative route, so reroute confirmation always diverts cleanly around the 3D jam.
 */
function buildSyntheticDetourRoute(primaryRoute, startFrac, endFrac) {
    const coords = primaryRoute?.coordinates || [];
    if (coords.length < 6) return null;

    const sIdx = Math.max(1, Math.floor(coords.length * Math.max(0.05, startFrac - 0.06)));
    const eIdx = Math.min(coords.length - 2, Math.ceil(coords.length * Math.min(0.95, endFrac + 0.06)));
    if (eIdx <= sIdx) return null;

    const pStart = coords[sIdx];
    const pEnd = coords[eIdx];
    const dx = pEnd[0] - pStart[0];
    const dy = pEnd[1] - pStart[1];
    const len = Math.hypot(dx, dy) || 0.004;
    // Perpendicular offset (~280m lateral bypass)
    const offsetMag = Math.max(0.0024, Math.min(0.0042, len * 0.35));
    const nx = (-dy / len) * offsetMag;
    const ny = (dx / len) * offsetMag;

    const detourBridge = [];
    const steps = 10;
    for (let i = 1; i < steps; i++) {
        const t = i / steps;
        const arch = Math.sin(t * Math.PI);
        const baseIdx = Math.min(coords.length - 1, Math.round(sIdx + (eIdx - sIdx) * t));
        const basePt = coords[baseIdx];
        detourBridge.push([basePt[0] + nx * arch, basePt[1] + ny * arch]);
    }

    const detourCoords = [
        ...coords.slice(0, sIdx + 1),
        ...detourBridge,
        ...coords.slice(eIdx),
    ];

    return {
        name: 'Rute Alternatif Bebas Macet',
        coordinates: detourCoords,
        distance_km: Number((Number(primaryRoute.distance_km || 2) * 1.08).toFixed(2)),
        duration_minutes: Math.max(1, Number(primaryRoute.duration_minutes || 6) + 2),
        steps: primaryRoute.steps || [],
    };
}

/**
 * Dynamically imported Interactive 3D Map Controller.
 * Loaded strictly when #mbg-map-container exists in DOM.
 */
export function initOverviewMap(rootElement) {
    if (!rootElement || rootElement.dataset.mbgInitialized === '1') return;
    rootElement.dataset.mbgInitialized = '1';

    const mapContainer = rootElement.querySelector('#mbg-map-container, [data-map-container]');
    const dataScript = rootElement.querySelector('[data-map-data]');
    if (!mapContainer || !dataScript) return;

    let mapData = {};
    try {
        mapData = JSON.parse(dataScript.textContent);
    } catch (e) {
        console.error('Failed to parse map data:', e);
        return;
    }

    const sppgs = mapData.sppgs || [];
    const schools = mapData.schools || [];
    const deliveries = mapData.deliveries || [];
    const mapConfig = mapData.config || {};

    const engine = new MapEngine(mapContainer, mapConfig);
    engine.setSiteExclusions(sppgs, schools);
    const map = engine.getMap();
    const urbanEnv = engine.getUrbanEnvironment();
    const trafficAndRoute = new TrafficAndRoute3D({
        config: mapConfig,
        tier: engine.tier,
    });
    const threeLayer = new ThreeWorldEngine({
        id: 'mbg-three-world-layer',
        config: mapConfig,
        tier: engine.tier,
    });
    threeLayer.attachSubsystems({ urbanEnv, trafficAndRoute });

    let selectedSppg = null;
    let selectedSchool = null;
    let activeRouteData = null;
    let isochroneActive = false;
    let trafficActive = false;
    let searchFilterMode = 'all'; // 'all' | 'sppg' | 'school'
    let inspectPopup = null;
    let droppedPinMarker = null;

    const sppgMarkers = [];
    const schoolMarkers = [];

    // 1. Search Bar & 3 Quick Filter Controls
    const searchInput = rootElement.querySelector('[data-map-search-input]');
    const searchClearBtn = rootElement.querySelector('[data-map-search-clear]');
    const searchDropdown = rootElement.querySelector('[data-map-search-dropdown]');
    const searchResults = rootElement.querySelector('[data-map-search-results]');
    const searchFilterBtns = rootElement.querySelectorAll('[data-search-filter]');

    // 2. Layer Switcher Popover Controls
    const layerSwitcherEl = rootElement.querySelector('[data-layer-switcher]');
    const layerToggleBtn = rootElement.querySelector('[data-layer-expander-btn]');
    const layerPanel = rootElement.querySelector('[data-layer-expander-panel]');
    const layerActiveLabel = rootElement.querySelector('[data-layer-active-label]');
    const btnStreets = rootElement.querySelector('[data-mode-streets]');
    const btnSatellite = rootElement.querySelector('[data-mode-satellite]');
    const btn3D = rootElement.querySelector('[data-mode-3d]');
    const btnTrafficToggle = rootElement.querySelector('[data-toggle-traffic]');
    const trafficTrack = rootElement.querySelector('[data-traffic-track]');
    const trafficKnob = rootElement.querySelector('[data-traffic-knob]');

    // 3. Single-Row Floating Action Dock & Overflow Menu Controls
    const floatingDockSlot = rootElement.querySelector('[data-floating-dock-slot]');
    const floatingDock = rootElement.querySelector('[data-floating-dock]');
    const simPlayBtn = rootElement.querySelector('[data-sim-play]');
    const simPlayIcon = rootElement.querySelector('[data-sim-play-icon]');
    const simPauseIcon = rootElement.querySelector('[data-sim-pause-icon]');
    const simPlayLabel = rootElement.querySelector('[data-sim-play-label]');
    const simSpeedCycleBtn = rootElement.querySelector('[data-sim-speed-cycle]');
    const btnFollowCam = rootElement.querySelector('[data-nav-follow-cam]');
    const btnFollowCamLabel = rootElement.querySelector('[data-nav-follow-label]');
    const dockMoreBtn = rootElement.querySelector('[data-dock-more-btn]');
    const dockMoreMenu = rootElement.querySelector('[data-dock-more-menu]');

    const simResetBtn = rootElement.querySelector('[data-sim-reset]');
    const btnCongestionTest = rootElement.querySelector('[data-sim-traffic-btn]');
    const btnToggleRealtime = rootElement.querySelector('[data-toggle-realtime]');
    const realtimeIndicator = rootElement.querySelector('[data-realtime-indicator]');
    const btnBroadcastGps = rootElement.querySelector('[data-broadcast-gps]');
    const broadcastDot = rootElement.querySelector('[data-broadcast-badge]');
    const btnIsochrone = rootElement.querySelector('[data-toggle-isochrone]');
    const dockCloseBtn = rootElement.querySelector('[data-dock-close]');

    const simProgressBar = rootElement.querySelector('[data-sim-progress]');
    const simDistRemaining = rootElement.querySelector('[data-sim-dist-remaining]');
    const simEtaCountdown = rootElement.querySelector('[data-sim-eta-countdown]');

    // 4. Right Drawer (Desktop) / Bottom Sheet (Mobile < 768px)
    const drawer = rootElement.querySelector('[data-sppg-drawer]');
    const drawerBody = rootElement.querySelector('[data-drawer-body]');
    const drawerMiniSummary = rootElement.querySelector('[data-drawer-mini-summary]');
    const sheetToggleBtn = rootElement.querySelector('[data-sheet-toggle]');
    const sheetChevron = rootElement.querySelector('[data-sheet-chevron]');
    const drawerClose = rootElement.querySelector('[data-drawer-close]');
    const drawerSppgName = rootElement.querySelector('[data-drawer-sppg-name]');
    const drawerSppgAddress = rootElement.querySelector('[data-drawer-sppg-address]');
    const drawerSppgCapacity = rootElement.querySelector('[data-drawer-sppg-capacity]');
    const drawerSchoolSelect = rootElement.querySelector('[data-drawer-school-select]');
    const drawerDepartureInput = rootElement.querySelector('[data-drawer-departure-time]');
    const drawerMetrics = rootElement.querySelector('[data-drawer-metrics]');
    const drawerDistance = rootElement.querySelector('[data-drawer-distance]');
    const drawerDuration = rootElement.querySelector('[data-drawer-duration]');
    const drawerEta = rootElement.querySelector('[data-drawer-eta]');
    const drawerPortions = rootElement.querySelector('[data-drawer-portions]');
    const drawerStatus = rootElement.querySelector('[data-drawer-status]');
    const drawerRoutingSource = rootElement.querySelector('[data-drawer-routing-source]');
    const drawerSlaBox = rootElement.querySelector('[data-drawer-sla-box]');
    const drawerSlaBadge = rootElement.querySelector('[data-drawer-sla-badge]');
    const drawerSlaMessage = rootElement.querySelector('[data-drawer-sla-message]');
    const drawerStepsContainer = rootElement.querySelector('[data-drawer-steps-container]');
    const drawerStepsList = rootElement.querySelector('[data-drawer-steps-list]');

    // Reroute Prompt
    const rerouteCard = rootElement.querySelector('[data-reroute-card]');
    const rerouteSavingsText = rootElement.querySelector('[data-reroute-savings]');
    const rerouteAcceptBtn = rootElement.querySelector('[data-reroute-accept]');
    const rerouteDeclineBtn = rootElement.querySelector('[data-reroute-decline]');

    if (drawerDepartureInput) {
        const now = new Date();
        drawerDepartureInput.value = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
    }

    function isMobileViewport() {
        return window.innerWidth < 768;
    }

    function isDrawerOpen() {
        return drawer?.dataset.drawerOpen === 'true';
    }

    function syncOverlayClearances() {
        const mobile = isMobileViewport();
        const drawerOpen = isDrawerOpen();
        const isMobileSheetExpanded = mobile && drawerOpen && drawer?.dataset.sheetExpanded === 'true';
        const sheetHeight = mobile && drawerOpen && drawer ? drawer.offsetHeight || 60 : 0;
        const dockVisible = floatingDock && !floatingDock.classList.contains('hidden');
        const measuredDockH = dockVisible ? Math.ceil(floatingDock.getBoundingClientRect().height || floatingDock.offsetHeight || 0) : 0;
        const dockHeight = dockVisible ? Math.max(58, measuredDockH) : 0;

        // Dock bottom clearance
        const dockBottomPx = mobile && sheetHeight > 0 ? sheetHeight + 10 : 12;
        rootElement.style.setProperty('--mbg-dock-bottom', `${dockBottomPx}px`);
        if (floatingDockSlot) {
            floatingDockSlot.style.bottom = `${dockBottomPx}px`;
            floatingDockSlot.style.right = !mobile && drawerOpen ? '20.5rem' : '';
            floatingDockSlot.style.opacity = isMobileSheetExpanded ? '0' : '';
            floatingDockSlot.style.visibility = isMobileSheetExpanded ? 'hidden' : '';
            floatingDockSlot.style.pointerEvents = isMobileSheetExpanded ? 'none' : '';
        }

        // Bottom-left Layer Switcher & Bottom-Right Nav Controls: always stay strictly clear above Dock + Mobile Sheet
        let controlsBottomPx = mobile && sheetHeight > 0 ? sheetHeight + 10 : 12;
        if (dockVisible) {
            const canvasWidth = mapContainer.clientWidth || rootElement.clientWidth || 800;
            const effectiveWidth = !mobile && drawerOpen ? canvasWidth - 320 : canvasWidth;
            // Whenever horizontal space is compact (< 760px) or on mobile, lift controls strictly above the dock
            if (mobile || effectiveWidth < 760) {
                controlsBottomPx = dockBottomPx + dockHeight + 14;
            }
        }

        rootElement.style.setProperty('--mbg-switcher-bottom', `${controlsBottomPx}px`);
        rootElement.style.setProperty('--mbg-nav-bottom', `${controlsBottomPx}px`);
        if (layerSwitcherEl) {
            layerSwitcherEl.style.setProperty('bottom', `${controlsBottomPx}px`, 'important');
            layerSwitcherEl.style.opacity = isMobileSheetExpanded ? '0' : '';
            layerSwitcherEl.style.visibility = isMobileSheetExpanded ? 'hidden' : '';
            layerSwitcherEl.style.pointerEvents = isMobileSheetExpanded ? 'none' : '';
        }
        const navCtrlWrap = mapContainer.querySelector('.maplibregl-ctrl-bottom-right');
        if (navCtrlWrap) {
            navCtrlWrap.style.setProperty('bottom', `${controlsBottomPx}px`, 'important');
            navCtrlWrap.style.opacity = isMobileSheetExpanded ? '0' : '';
            navCtrlWrap.style.visibility = isMobileSheetExpanded ? 'hidden' : '';
            navCtrlWrap.style.pointerEvents = isMobileSheetExpanded ? 'none' : '';
        }
    }

    const layoutObserver = typeof ResizeObserver !== 'undefined'
        ? new ResizeObserver(() => syncOverlayClearances())
        : null;
    if (layoutObserver) {
        if (floatingDock) layoutObserver.observe(floatingDock);
        if (drawer) layoutObserver.observe(drawer);
        layoutObserver.observe(mapContainer);
    }

    const boundResize = () => syncOverlayClearances();
    window.addEventListener('resize', boundResize);

    function setDrawerOpenState(open) {
        if (!drawer) return;
        drawer.dataset.drawerOpen = open ? 'true' : 'false';

        if (open) {
            drawer.classList.remove('translate-y-full', 'md:translate-x-full');
            drawer.classList.add('translate-y-0', 'md:translate-x-0');
        } else {
            drawer.classList.remove('translate-y-0', 'md:translate-x-0');
            drawer.classList.add('translate-y-full', 'md:translate-x-full');
            setMobileSheetExpanded(false);
        }

        syncOverlayClearances();
        requestAnimationFrame(syncOverlayClearances);
    }

    function setMobileSheetExpanded(expanded) {
        if (!drawer || !drawerBody) return;
        const next = Boolean(expanded);
        drawer.dataset.sheetExpanded = next ? 'true' : 'false';
        sheetToggleBtn?.setAttribute('aria-expanded', next ? 'true' : 'false');

        if (next) {
            drawerBody.classList.remove('hidden');
            sheetChevron?.classList.add('rotate-180');
        } else {
            drawerBody.classList.add('hidden');
            sheetChevron?.classList.remove('rotate-180');
        }

        syncOverlayClearances();
        requestAnimationFrame(syncOverlayClearances);
    }

    sheetToggleBtn?.addEventListener('click', e => {
        e.stopPropagation();
        const expanded = drawer?.dataset.sheetExpanded === 'true';
        setMobileSheetExpanded(!expanded);
    });

    const routeRenderer = new RouteRenderer(engine, {
        onSelectAlternative: altIdx => switchToAlternativeRoute(altIdx),
        getRightPadding: () => (!isMobileViewport() && isDrawerOpen() ? 360 : 68),
        getBottomPadding: () => (isMobileViewport() ? 175 : 104),
    });

    const simController = new SimulationController(engine, threeLayer, routeRenderer, {
        trafficAndRoute,
        onApproachCongestion: () => {
            promptRerouteSuggestion(8);
        },
        onTelemetryUpdate: telemetry => {
            if (simProgressBar) simProgressBar.style.width = `${(telemetry.progress * 100).toFixed(1)}%`;
            if (simDistRemaining) {
                simDistRemaining.textContent = telemetry.progress >= 1
                    ? '0 km'
                    : `${formatKmId(telemetry.remainingKm)} km`;
            }
            if (simEtaCountdown) {
                simEtaCountdown.textContent = telemetry.progress >= 1
                    ? 'Tiba di Sekolah · Tunggu Konfirmasi'
                    : `${telemetry.remainingMin} mnt`;
            }
        },
        onStateChange: state => {
            if (simPlayIcon && simPauseIcon) {
                simPlayIcon.classList.toggle('hidden', !state.paused);
                simPauseIcon.classList.toggle('hidden', state.paused);
            }
            if (simPlayLabel) {
                simPlayLabel.textContent = state.paused ? 'Mulai' : 'Jeda';
            }
            if (simSpeedCycleBtn) {
                simSpeedCycleBtn.textContent = `${state.speed}x`;
                const fast = state.speed > 1;
                simSpeedCycleBtn.classList.toggle('bg-emerald-50', fast);
                simSpeedCycleBtn.classList.toggle('text-[#047857]', fast);
            }
            if (realtimeIndicator) {
                const isLive = state.mode === 'realtime';
                realtimeIndicator.textContent = isLive ? 'Live' : 'Sim';
                realtimeIndicator.className = isLive
                    ? 'text-[10px] font-semibold px-1.5 py-0.5 rounded bg-emerald-100 text-[#047857]'
                    : 'text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600';
            }
        },
        onFollowCamChange: ({ active, pausedByDrag }) => {
            if (!btnFollowCam) return;
            btnFollowCam.classList.toggle('bg-[#047857]', active);
            btnFollowCam.classList.toggle('text-white', active);
            btnFollowCam.classList.toggle('border-[#047857]', active);
            if (btnFollowCamLabel) {
                btnFollowCamLabel.textContent = active
                    ? 'Ikuti Aktif'
                    : pausedByDrag
                        ? 'Lanjutkan'
                        : 'Ikuti Armada';
            }
        },
    });

    function showFloatingDock() {
        if (floatingDock) {
            floatingDock.classList.remove('hidden');
        }
        syncOverlayClearances();
        requestAnimationFrame(syncOverlayClearances);
        setTimeout(syncOverlayClearances, 120);
    }

    function hideFloatingDock() {
        simController.pause();
        simController.toggleFollowCam(false);
        dockMoreMenu?.classList.add('hidden');
        dockMoreBtn?.setAttribute('aria-expanded', 'false');
        if (floatingDock) {
            floatingDock.classList.add('hidden');
        }
        routeRenderer.clearAll();
        trafficAndRoute.clearAll();
        urbanEnv.syncRouteCorridor([]);
        rerouteCard?.classList.add('hidden');
        threeLayer.updateVehiclePosition(112.748, -7.316, 0, false);
        syncOverlayClearances();
    }

    function applyMarkerFilterVisibility() {
        const showSppg = searchFilterMode === 'all' || searchFilterMode === 'sppg';
        const showSchool = searchFilterMode === 'all' || searchFilterMode === 'school';

        sppgMarkers.forEach(({ marker, el }) => {
            el.style.display = showSppg ? '' : 'none';
            if (marker.getElement()) marker.getElement().style.pointerEvents = showSppg ? 'auto' : 'none';
        });
        schoolMarkers.forEach(({ marker, el }) => {
            el.style.display = showSchool ? '' : 'none';
            if (marker.getElement()) marker.getElement().style.pointerEvents = showSchool ? 'auto' : 'none';
        });
    }

    function renderInteractiveLandmarks() {
        sppgMarkers.forEach(item => item.marker.remove());
        schoolMarkers.forEach(item => item.marker.remove());
        sppgMarkers.length = 0;
        schoolMarkers.length = 0;

        sppgs.forEach(sppg => {
            if (!sppg.latitude || !sppg.longitude) return;

            const cleanName = escapeHtml((sppg.name || '').replace(' (Demo)', ''));
            const capText = sppg.daily_capacity
                ? `${Number(sppg.daily_capacity).toLocaleString('id-ID')} porsi`
                : 'Dapur SPPG';

            const el = document.createElement('button');
            el.type = 'button';
            el.className = 'group relative flex flex-col items-center cursor-pointer focus:outline-none select-none';
            el.setAttribute('aria-label', `Dapur ${sppg.name}`);
            el.innerHTML = `
                <span class="px-2.5 py-1 rounded-full bg-white/95 backdrop-blur-[2px] border border-[#E2E8F0] shadow-sm flex items-center gap-1.5 whitespace-nowrap group-hover:border-[#047857] group-hover:shadow-md transition-all">
                    <span class="w-2 h-2 rounded-full bg-[#047857] flex-shrink-0"></span>
                    <span class="text-[11px] font-semibold text-[#0F172A] group-hover:text-[#047857] transition-colors">${cleanName}</span>
                    <span class="text-[10px] font-medium text-[#475569] border-l border-[#E2E8F0] pl-1.5 tabular-nums">${capText}</span>
                </span>
                <span class="w-[1.5px] h-4 bg-slate-400/75 group-hover:bg-[#047857]/80 pointer-events-none transition-colors"></span>
                <span class="w-14 h-7 rounded-lg bg-transparent pointer-events-auto" aria-hidden="true"></span>
            `;

            el.addEventListener('click', e => {
                e.stopPropagation();
                openSppgDrawer(sppg);
            });

            const marker = new maplibregl.Marker({ element: el, anchor: 'bottom', offset: [0, -14] })
                .setLngLat([parseFloat(sppg.longitude), parseFloat(sppg.latitude)])
                .addTo(map);
            sppgMarkers.push({ marker, el });
        });

        schools.forEach(school => {
            if (!school.latitude || !school.longitude) return;

            const cleanName = escapeHtml((school.name || '').replace(' (Demo)', ''));
            const quotaText = school.student_quota
                ? `${Number(school.student_quota).toLocaleString('id-ID')} siswa`
                : 'Sekolah';

            const el = document.createElement('button');
            el.type = 'button';
            el.className = 'group relative flex flex-col items-center cursor-pointer focus:outline-none select-none';
            el.setAttribute('aria-label', `Sekolah ${school.name}`);
            el.innerHTML = `
                <span class="px-2 py-0.5 rounded-full bg-white/95 backdrop-blur-[2px] border border-[#E2E8F0] shadow-xs flex items-center gap-1.5 whitespace-nowrap group-hover:border-[#0284C7] group-hover:shadow-md transition-all">
                    <span class="w-2 h-2 rounded-full bg-[#0284C7] flex-shrink-0"></span>
                    <span class="text-[10.5px] font-medium text-[#0F172A] group-hover:text-[#0284C7] transition-colors">${cleanName}</span>
                    <span class="text-[10px] text-[#475569] border-l border-[#E2E8F0] pl-1.5 tabular-nums">${quotaText}</span>
                </span>
                <span class="w-[1.5px] h-4 bg-slate-400/75 group-hover:bg-[#0284C7]/80 pointer-events-none transition-colors"></span>
                <span class="w-12 h-6 rounded-lg bg-transparent pointer-events-auto" aria-hidden="true"></span>
            `;

            el.addEventListener('click', e => {
                e.stopPropagation();
                onSchoolHitboxClicked(school);
            });

            const marker = new maplibregl.Marker({ element: el, anchor: 'bottom', offset: [0, -12] })
                .setLngLat([parseFloat(school.longitude), parseFloat(school.latitude)])
                .addTo(map);
            schoolMarkers.push({ marker, el });
        });

        applyMarkerFilterVisibility();
    }

    function attachAllMapLayers() {
        routeRenderer.setupLayers();
        if (!map.getLayer(threeLayer.id)) {
            try {
                map.addLayer(threeLayer);
            } catch (err) {
                console.warn('Could not attach ThreeWorldEngine:', err);
            }
        }
        threeLayer.syncSppgs(sppgs);
        threeLayer.syncSchools(schools);
        renderInteractiveLandmarks();

        if (activeRouteData?.primary) {
            trafficAndRoute.setRoutes(activeRouteData, map.getZoom());
            urbanEnv.syncRouteCorridor(activeRouteData.primary.coordinates || []);
        }

        if (simController.currentLngLat) {
            threeLayer.updateVehiclePosition(
                simController.currentLngLat[0],
                simController.currentLngLat[1],
                simController.smoothBearing,
                true,
                true
            );
            trafficAndRoute.updateVanProgress(simController.progress || 0);
            if (simController.progress > 0 && simController.coords?.length >= 2) {
                const splitIdx = Math.min(
                    simController.coords.length - 2,
                    Math.floor(simController.progress * (simController.coords.length - 1))
                );
                routeRenderer.lastProgressUpdateTs = 0;
                routeRenderer.updateProgressSplit(simController.coords, splitIdx, simController.currentLngLat);
            }
        }

        engine.ensureLayerOrder(threeLayer.id);
    }

    engine.onStyleReady(() => {
        attachAllMapLayers();
    });

    function clearInspectPopup() {
        inspectPopup?.remove();
        inspectPopup = null;
        droppedPinMarker?.remove();
        droppedPinMarker = null;
    }

    function showBuildingOrLocationPopover(lng, lat, buildingInfo = null) {
        clearInspectPopup();

        let closestDist = Infinity;
        let closest = null;

        sppgs.forEach(s => {
            if (s.latitude && s.longitude) {
                const dist = calculateDistanceKm(lat, lng, parseFloat(s.latitude), parseFloat(s.longitude));
                if (dist < closestDist) {
                    closestDist = dist;
                    closest = s;
                }
            }
        });

        const pinEl = document.createElement('div');
        pinEl.className = 'w-3.5 h-3.5 rounded-full bg-[#047857] border-2 border-white shadow-md';
        droppedPinMarker = new maplibregl.Marker({ element: pinEl }).setLngLat([lng, lat]).addTo(map);

        const titleText = buildingInfo?.name
            ? escapeHtml(buildingInfo.name)
            : buildingInfo
                ? 'Bangunan Kawasan'
                : 'Titik Lokasi';

        const heightRow = buildingInfo?.heightMeters
            ? `<span class="px-1.5 py-0.5 rounded bg-emerald-50 text-[#047857] font-semibold text-[10px] tabular-nums">~${buildingInfo.heightMeters} m</span>`
            : '';

        const sppgText = closest
            ? `${escapeHtml((closest.name || '').replace(' (Demo)', ''))} (${formatKmId(closestDist)} km)`
            : 'Tidak ada SPPG terdekat';

        const card = document.createElement('div');
        card.className = 'w-60 p-3 space-y-2 text-xs font-sans bg-white rounded-xl';
        card.setAttribute('data-building-popover', '');
        card.innerHTML = `
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <strong class="text-xs font-bold text-[#0F172A] font-heading truncate">${titleText}</strong>
                        ${heightRow}
                    </div>
                    <span class="text-[10px] font-mono text-[#64748B] tabular-nums block mt-0.5">${lat.toFixed(5)}, ${lng.toFixed(5)}</span>
                </div>
                <button type="button" data-pop-close aria-label="Tutup" class="w-8 h-8 -mt-1 -mr-1 flex items-center justify-center text-slate-400 hover:text-slate-700 rounded-lg">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="p-2 rounded-lg bg-[#F8FAFC] border border-[#E2E8F0] text-[11px]">
                <span class="text-[#64748B] block">SPPG Terdekat (Garis Lurus):</span>
                <strong class="text-[#047857] font-semibold tabular-nums block mt-0.5">${sppgText}</strong>
            </div>
            ${closest ? `
            <button type="button" data-pop-sim-route class="btn-press w-full min-h-[40px] px-3 rounded-lg bg-[#047857] hover:bg-[#065F46] text-white text-xs font-semibold transition-colors">
                Simulasikan Rute ke Titik Ini
            </button>` : ''}
        `;

        card.querySelector('[data-pop-close]')?.addEventListener('click', e => {
            e.stopPropagation();
            clearInspectPopup();
        });

        card.querySelector('[data-pop-sim-route]')?.addEventListener('click', e => {
            e.stopPropagation();
            if (!closest) return;
            openSppgDrawer(closest, false);
            const tempSchool = {
                id: 'custom_pin',
                name: buildingInfo?.name || `Titik Lokasi (${lat.toFixed(4)}, ${lng.toFixed(4)})`,
                latitude: lat,
                longitude: lng,
                student_quota: 250,
            };
            selectedSchool = tempSchool;
            fetchRouteAndDisplay(closest, tempSchool);
            clearInspectPopup();
        });

        inspectPopup = new maplibregl.Popup({
            closeButton: false,
            closeOnClick: false,
            offset: 12,
            maxWidth: '260px',
        })
            .setLngLat([lng, lat])
            .setDOMContent(card)
            .addTo(map);
    }

    map.on('click', e => {
        // 1. Exact 3D Raycasting on Hero Models (Van, SPPG, School)
        const hit3d = threeLayer.raycastPoint(e.point);
        if (hit3d) {
            clearInspectPopup();
            if (hit3d.type === 'sppg' && hit3d.data) {
                engine.flyTo([parseFloat(hit3d.data.longitude), parseFloat(hit3d.data.latitude)], 16.8, 58);
                openSppgDrawer(hit3d.data);
                return;
            }
            if (hit3d.type === 'school' && hit3d.data) {
                engine.flyTo([parseFloat(hit3d.data.longitude), parseFloat(hit3d.data.latitude)], 16.8, 58);
                onSchoolHitboxClicked(hit3d.data);
                return;
            }
            if (hit3d.type === 'van') {
                if (simController.currentLngLat) {
                    engine.flyTo(simController.currentLngLat, 16.8, 58);
                }
                if (selectedSppg) {
                    setDrawerOpenState(true);
                    if (isMobileViewport()) setMobileSheetExpanded(true);
                }
                return;
            }
        }

        // 2. Surrounding 3D City Building Info / Location Popover
        const lng = e.lngLat.lng;
        const lat = e.lngLat.lat;
        if (lng < 112.40 || lng > 113.00 || lat < -7.65 || lat > -7.05) return;

        const buildingInfo = engine.queryBuildingAtPoint(e.point);
        showBuildingOrLocationPopover(lng, lat, buildingInfo);
    });

    // Layer Switcher Popover Controls
    layerToggleBtn?.addEventListener('click', e => {
        e.stopPropagation();
        const isHidden = layerPanel?.classList.toggle('hidden');
        layerToggleBtn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
        dockMoreMenu?.classList.add('hidden');
    });

    dockMoreBtn?.addEventListener('click', e => {
        e.stopPropagation();
        const isHidden = dockMoreMenu?.classList.toggle('hidden');
        dockMoreBtn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
        layerPanel?.classList.add('hidden');
    });

    const boundDocClick = e => {
        if (layerPanel && !layerPanel.contains(e.target) && !layerToggleBtn?.contains(e.target)) {
            layerPanel.classList.add('hidden');
            layerToggleBtn?.setAttribute('aria-expanded', 'false');
        }
        if (dockMoreMenu && !dockMoreMenu.contains(e.target) && !dockMoreBtn?.contains(e.target)) {
            dockMoreMenu.classList.add('hidden');
            dockMoreBtn?.setAttribute('aria-expanded', 'false');
        }
        if (searchDropdown && !searchDropdown.contains(e.target) && !searchInput?.contains(e.target)) {
            searchDropdown.classList.add('hidden');
        }
    };
    document.addEventListener('click', boundDocClick);

    function setLayerModeUI(mode) {
        const modeLabels = {
            streets: 'Peta Jalan',
            satellite: 'Satelit',
            buildings3d: 'Mode 3D',
        };
        btnStreets?.classList.toggle('active', mode === 'streets');
        btnSatellite?.classList.toggle('active', mode === 'satellite');
        btn3D?.classList.toggle('active', mode === 'buildings3d');

        rootElement.querySelectorAll('[data-mode-check]').forEach(icon => {
            icon.classList.toggle('hidden', icon.getAttribute('data-mode-check') !== mode);
        });

        if (layerActiveLabel && modeLabels[mode]) {
            layerActiveLabel.textContent = modeLabels[mode];
        }

        engine.setMode(mode);
        layerPanel?.classList.add('hidden');
        layerToggleBtn?.setAttribute('aria-expanded', 'false');
    }

    btnStreets?.addEventListener('click', () => setLayerModeUI('streets'));
    btnSatellite?.addEventListener('click', () => setLayerModeUI('satellite'));
    btn3D?.addEventListener('click', () => setLayerModeUI('buildings3d'));

    function getAheadCongestionSegment() {
        const coords = simController.coords?.length >= 6
            ? simController.coords
            : activeRouteData?.primary?.coordinates;
        if (!coords || coords.length < 6) return null;

        const curProg = Number(simController.progress || 0);
        const startRatio = curProg >= 0.78
            ? Math.max(0.55, curProg - 0.15)
            : Math.min(0.72, Math.max(0.14, curProg + 0.08));
        const endRatio = Math.min(0.95, startRatio + 0.24);

        const s1 = Math.min(coords.length - 3, Math.max(1, Math.floor(coords.length * startRatio)));
        const s2 = Math.min(coords.length, Math.max(s1 + 2, Math.ceil(coords.length * endRatio)));
        return {
            startFrac: startRatio,
            endFrac: endRatio,
            coords: coords.slice(s1, s2),
        };
    }

    btnTrafficToggle?.addEventListener('click', () => {
        trafficActive = !trafficActive;
        btnTrafficToggle.setAttribute('aria-checked', trafficActive ? 'true' : 'false');
        if (trafficTrack) {
            trafficTrack.classList.toggle('bg-[#047857]', trafficActive);
            trafficTrack.classList.toggle('bg-slate-300', !trafficActive);
        }
        if (trafficKnob) {
            trafficKnob.classList.toggle('translate-x-4', trafficActive);
            trafficKnob.classList.toggle('translate-x-1', !trafficActive);
        }
        engine.setTrafficVisible(trafficActive);
        threeLayer.setAmbientMotionEnabled(trafficActive || !simController.paused);

        if (trafficActive) {
            const ahead = getAheadCongestionSegment();
            if (ahead) {
                routeRenderer.setCongestionSegment(ahead.coords);
                trafficAndRoute.setCongestionZone(ahead.startFrac, ahead.endFrac, 'moderate');
            }
        } else {
            routeRenderer.clearCongestion();
            trafficAndRoute.clearCongestion();
        }
        engine.ensureLayerOrder(threeLayer.id);
    });

    btnIsochrone?.addEventListener('click', () => {
        isochroneActive = !isochroneActive;
        btnIsochrone.classList.toggle('bg-emerald-50', isochroneActive);
        btnIsochrone.classList.toggle('text-[#047857]', isochroneActive);
        dockMoreMenu?.classList.add('hidden');

        if (!isochroneActive) {
            routeRenderer.clearIsochrone();
            return;
        }

        const origin = selectedSppg || sppgs.find(s => s.latitude && s.longitude);
        if (!origin) return;

        fetch(`/api/isochrone?lat=${origin.latitude}&lng=${origin.longitude}&minutes=15`, {
            headers: { Accept: 'application/json' },
        })
            .then(r => (r.ok ? r.json() : null))
            .then(data => {
                if (data?.geojson) {
                    routeRenderer.setIsochroneGeoJson(data.geojson);
                    engine.flyTo([parseFloat(origin.longitude), parseFloat(origin.latitude)], 12.8, 25);
                }
            })
            .catch(() => {});
    });

    engine.setUtilityHandlers({
        onReset: () => {
            simController.toggleFollowCam(false);
            engine.resetBounds();
        },
        onFullscreen: () => engine.toggleFullscreen(rootElement),
        getCameraPadding: () => ({
            top: 44,
            bottom: isMobileViewport() ? 130 : 68,
            left: 24,
            right: !isMobileViewport() && isDrawerOpen() ? 336 : 24,
        }),
    });

    dockCloseBtn?.addEventListener('click', hideFloatingDock);

    simPlayBtn?.addEventListener('click', () => {
        if (simController.paused) simController.play();
        else simController.pause();
    });

    simSpeedCycleBtn?.addEventListener('click', () => {
        simController.cycleSpeed();
    });

    simResetBtn?.addEventListener('click', () => {
        simController.reset();
        dockMoreMenu?.classList.add('hidden');
    });

    btnFollowCam?.addEventListener('click', () => simController.toggleFollowCam());

    btnToggleRealtime?.addEventListener('click', () => {
        const nextMode = simController.mode === 'realtime' ? 'simulation' : 'realtime';
        simController.setTrackingMode(nextMode);
        dockMoreMenu?.classList.add('hidden');
    });

    btnBroadcastGps?.addEventListener('click', () => {
        const activeDel = deliveries.find(d => d.status === 'Dalam Perjalanan') || deliveries[0];
        if (!activeDel) return;

        simController.toggleDeviceBroadcast(activeDel.id, ({ active, error }) => {
            btnBroadcastGps.classList.toggle('bg-rose-50', active);
            btnBroadcastGps.classList.toggle('text-rose-700', active);
            broadcastDot?.classList.toggle('hidden', !active);
            if (error) console.warn('Broadcast GPS:', error);
        });
    });

    btnCongestionTest?.addEventListener('click', () => {
        dockMoreMenu?.classList.add('hidden');
        const ahead = getAheadCongestionSegment();
        if (!ahead) return;

        // 1. Spawn 3D Congestion Zone, Traffic Cones & Road Barrier + jam 3D ambient traffic
        trafficAndRoute.setCongestionZone(ahead.startFrac, ahead.endFrac, 'jammed');
        routeRenderer.setCongestionSegment(ahead.coords);
        threeLayer.setAmbientMotionEnabled(true);
        threeLayer.setVehicleBraking(true);
        simController.congestionAlertNotified = false;
        engine.ensureLayerOrder(threeLayer.id);
        trafficActive = true;

        const ensureAlternativeAndPrompt = () => {
            if (!activeRouteData.alternatives || activeRouteData.alternatives.length === 0) {
                const synth = buildSyntheticDetourRoute(activeRouteData.primary, ahead.startFrac, ahead.endFrac);
                if (synth) {
                    activeRouteData.alternatives = [synth];
                    trafficAndRoute.setRoutes(activeRouteData, map.getZoom());
                    trafficAndRoute.setCongestionZone(ahead.startFrac, ahead.endFrac, 'jammed');
                    trafficAndRoute.updateVanProgress(simController.progress || 0);
                    routeRenderer.renderRoutes(activeRouteData, false);
                    routeRenderer.setCongestionSegment(ahead.coords);
                }
            }
            promptRerouteSuggestion(8);
        };

        if (mapConfig.ors_enabled && selectedSppg && selectedSchool) {
            const poly = buildPolygonAroundSegment(ahead.coords);
            const url = `/api/route?from_lat=${selectedSppg.latitude}&from_lng=${selectedSppg.longitude}&to_lat=${selectedSchool.latitude}&to_lng=${selectedSchool.longitude}&avoid_polygon=${encodeURIComponent(JSON.stringify(poly))}`;
            fetch(url, { headers: { Accept: 'application/json' } })
                .then(r => (r.ok ? r.json() : null))
                .then(detourData => {
                    if (detourData?.primary) {
                        activeRouteData.alternatives = [detourData.primary];
                        trafficAndRoute.setRoutes(activeRouteData, map.getZoom());
                        trafficAndRoute.setCongestionZone(ahead.startFrac, ahead.endFrac, 'jammed');
                        trafficAndRoute.updateVanProgress(simController.progress || 0);
                        routeRenderer.renderAlternativeEtaPills(activeRouteData.primary, activeRouteData.alternatives);
                    }
                    ensureAlternativeAndPrompt();
                })
                .catch(() => ensureAlternativeAndPrompt());
        } else {
            ensureAlternativeAndPrompt();
        }
    });

    function promptRerouteSuggestion(delayMin) {
        if (!activeRouteData?.alternatives?.length || !rerouteCard) return;
        const alt = activeRouteData.alternatives[0];
        const newPrimaryDur = Number(activeRouteData.primary.duration_minutes || 0) + delayMin;
        const saved = Math.max(3, newPrimaryDur - Number(alt.duration_minutes || 0));

        rerouteCard.classList.remove('hidden');
        if (rerouteSavingsText) {
            rerouteSavingsText.textContent = `Rute alternatif menghindari kemacetan dan lebih cepat ${saved} menit.`;
        }
    }

    function switchToAlternativeRoute(altIndex = 0) {
        if (!activeRouteData?.alternatives?.[altIndex]) return;
        const chosen = activeRouteData.alternatives[altIndex];
        const previousPrimary = activeRouteData.primary;

        const adaptedRoute = simController.switchRouteFromCurrentPosition(chosen);
        activeRouteData.primary = adaptedRoute;
        activeRouteData.alternatives[altIndex] = previousPrimary;

        routeRenderer.clearCongestion();
        trafficAndRoute.clearCongestion();
        routeRenderer.renderRoutes(activeRouteData, true);
        trafficAndRoute.setRoutes(activeRouteData, map.getZoom());
        urbanEnv.syncRouteCorridor(adaptedRoute.coordinates || []);
        engine.ensureLayerOrder(threeLayer.id);
        updateDrawerMetrics();
        renderTurnByTurnDirections(adaptedRoute);
        simController.play();
        rerouteCard?.classList.add('hidden');
    }

    rerouteAcceptBtn?.addEventListener('click', () => switchToAlternativeRoute(0));
    rerouteDeclineBtn?.addEventListener('click', () => rerouteCard?.classList.add('hidden'));

    // Quick Filters (`Semua` | `SPPG` | `Sekolah`)
    searchFilterBtns.forEach(btn => {
        btn.addEventListener('click', e => {
            e.stopPropagation();
            searchFilterMode = btn.getAttribute('data-search-filter') || 'all';
            searchFilterBtns.forEach(b => {
                const isActive = b.getAttribute('data-search-filter') === searchFilterMode;
                b.className = isActive
                    ? 'btn-press min-h-[40px] min-w-[40px] px-3 rounded-lg text-[11px] font-semibold border transition-colors bg-[#047857] text-white border-[#047857] shadow-xs'
                    : 'btn-press min-h-[40px] min-w-[40px] px-3 rounded-lg text-[11px] font-semibold border transition-colors bg-white/95 text-[#475569] border-[#E2E8F0] hover:bg-slate-50 shadow-xs';
            });
            applyMarkerFilterVisibility();

            const raw = searchInput?.value.trim() || '';
            if (raw) {
                executeMapSearch(raw);
            } else if (searchFilterMode !== 'all') {
                // Immediately populate quick list for chosen category so user understands in 1 click
                executeMapSearch('');
            } else {
                searchDropdown?.classList.add('hidden');
            }
        });
    });

    if (searchInput) {
        let debounceTimer = null;

        searchInput.addEventListener('input', e => {
            const raw = e.target.value.trim();
            searchClearBtn?.classList.toggle('hidden', raw.length === 0);

            if (!raw && searchFilterMode === 'all') {
                searchDropdown?.classList.add('hidden');
                return;
            }

            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => executeMapSearch(raw), 220);
        });

        searchClearBtn?.addEventListener('click', () => {
            searchInput.value = '';
            searchClearBtn.classList.add('hidden');
            searchDropdown?.classList.add('hidden');
        });
    }

    function executeMapSearch(rawQuery) {
        if (!searchResults || !searchDropdown) return;
        const q = rawQuery.toLowerCase();
        searchResults.innerHTML = '';

        const localMatches = [];
        if (searchFilterMode === 'all' || searchFilterMode === 'sppg') {
            sppgs.forEach(s => {
                if (!q || s.name?.toLowerCase().includes(q) || s.address?.toLowerCase().includes(q)) {
                    localMatches.push({ type: 'sppg', item: s, title: s.name, subtitle: s.address || 'Fasilitas Dapur SPPG' });
                }
            });
        }
        if (searchFilterMode === 'all' || searchFilterMode === 'school') {
            schools.forEach(sch => {
                if (!q || sch.name?.toLowerCase().includes(q) || sch.address?.toLowerCase().includes(q)) {
                    localMatches.push({
                        type: 'school',
                        item: sch,
                        title: sch.name,
                        subtitle: `Kuota: ${sch.student_quota || '-'} siswa`,
                    });
                }
            });
        }

        const appendSearchItem = (title, subtitle, badge, badgeClass, onClick) => {
            const row = document.createElement('button');
            row.type = 'button';
            row.className = 'w-full min-h-[40px] text-left p-2.5 hover:bg-slate-50 flex items-center justify-between gap-2 text-xs transition-colors';
            row.innerHTML = `
                <div class="min-w-0">
                    <span class="font-semibold text-[#0F172A] block truncate">${escapeHtml(title)}</span>
                    <span class="text-[11px] text-[#64748B] block truncate">${escapeHtml(subtitle)}</span>
                </div>
                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded flex-shrink-0 ${badgeClass}">${escapeHtml(badge)}</span>
            `;
            row.addEventListener('click', () => {
                searchDropdown.classList.add('hidden');
                onClick();
            });
            searchResults.appendChild(row);
        };

        localMatches.slice(0, 6).forEach(m => {
            appendSearchItem(
                m.title,
                m.subtitle,
                m.type === 'sppg' ? 'SPPG' : 'Sekolah',
                m.type === 'sppg' ? 'bg-emerald-50 text-[#047857]' : 'bg-sky-50 text-sky-700',
                () => {
                    if (m.item.latitude && m.item.longitude) {
                        engine.flyTo([parseFloat(m.item.longitude), parseFloat(m.item.latitude)], 16.0, 50);
                        if (m.type === 'sppg') openSppgDrawer(m.item);
                        else onSchoolHitboxClicked(m.item);
                    }
                }
            );
        });

        if (localMatches.length > 0) {
            searchDropdown.classList.remove('hidden');
        }

        if (q.length >= 2 && searchFilterMode === 'all') {
            const photonBase = (mapConfig.photon_base_url || 'https://photon.komoot.io/api').replace(/\/$/, '');
            fetch(`${photonBase}/?q=${encodeURIComponent(rawQuery)}&bbox=${PHOTON_SURABAYA_BBOX}&limit=4&lat=-7.316&lon=112.748`)
                .then(r => (r.ok ? r.json() : null))
                .then(geojson => {
                    const features = geojson?.features || [];
                    if (!features.length) return;

                    features.forEach(feat => {
                        const coords = feat.geometry?.coordinates;
                        const props = feat.properties || {};
                        if (!coords || coords.length < 2) return;

                        const name = props.name || props.street || props.district || rawQuery;
                        const parts = [props.street, props.district, props.city || props.county, props.state].filter(Boolean);
                        const sub = parts.join(', ') || 'Surabaya–Sidoarjo';

                        appendSearchItem(name, sub, 'Jalan/Area', 'bg-slate-100 text-[#475569]', () => {
                            engine.flyTo([coords[0], coords[1]], 16.0, 48);
                            showBuildingOrLocationPopover(coords[0], coords[1], null);
                        });
                    });
                    searchDropdown.classList.remove('hidden');
                })
                .catch(() => {});
        }
    }

    // Drawer / Mobile Bottom Sheet Lifecycle
    function openSppgDrawer(sppg, autoSelectDelivery = true) {
        selectedSppg = sppg;
        if (!drawer) return;

        setDrawerOpenState(true);
        // On mobile keep bottom sheet compact initially so the map stays airy
        if (isMobileViewport()) {
            setMobileSheetExpanded(false);
        }

        const shortSppg = (sppg.name || '').replace(' (Demo)', '');
        if (drawerSppgName) drawerSppgName.textContent = sppg.name;
        if (drawerMiniSummary) drawerMiniSummary.textContent = shortSppg || 'Rute & jadwal aktif';
        if (drawerSppgAddress) drawerSppgAddress.textContent = sppg.address || 'Surabaya–Sidoarjo';
        if (drawerSppgCapacity) {
            drawerSppgCapacity.textContent = `${Number(sppg.daily_capacity || 0).toLocaleString('id-ID')} porsi/hari`;
        }

        if (drawerSchoolSelect) {
            drawerSchoolSelect.innerHTML = '<option value="">-- Pilih Sekolah Penerima --</option>';
            schools
                .filter(s => s.latitude && s.longitude)
                .forEach(sch => {
                    const opt = document.createElement('option');
                    opt.value = sch.id;
                    opt.textContent = `${sch.name}${sch.student_quota ? ` (${sch.student_quota} siswa)` : ''}`;
                    drawerSchoolSelect.appendChild(opt);
                });

            if (autoSelectDelivery) {
                const activeDel = deliveries.find(d => d.sppg && String(d.sppg.id) === String(sppg.id));
                if (activeDel?.school) {
                    drawerSchoolSelect.value = activeDel.school.id;
                    onSchoolSelected(activeDel.school.id);
                }
            }
        }
    }

    function onSchoolHitboxClicked(school) {
        if (!selectedSppg) {
            const matchingDel = deliveries.find(d => d.school && String(d.school.id) === String(school.id));
            const linkedSppg = matchingDel?.sppg
                ? sppgs.find(s => String(s.id) === String(matchingDel.sppg.id))
                : sppgs.find(s => s.latitude && s.longitude);
            if (!linkedSppg) return;
            openSppgDrawer(linkedSppg, false);
        }
        if (drawerSchoolSelect) drawerSchoolSelect.value = school.id;
        selectedSchool = school;
        fetchRouteAndDisplay(selectedSppg, school);
    }

    drawerClose?.addEventListener('click', () => {
        setDrawerOpenState(false);
    });

    function onSchoolSelected(schoolId) {
        const sch = schools.find(s => String(s.id) === String(schoolId));
        if (!selectedSppg || !sch) return;
        selectedSchool = sch;
        fetchRouteAndDisplay(selectedSppg, sch);
    }

    drawerSchoolSelect?.addEventListener('change', e => onSchoolSelected(e.target.value));
    drawerDepartureInput?.addEventListener('change', () => updateDrawerMetrics());

    function fetchRouteAndDisplay(sppg, school) {
        const url = `/api/route?from_lat=${sppg.latitude}&from_lng=${sppg.longitude}&to_lat=${school.latitude}&to_lng=${school.longitude}`;
        fetch(url, { headers: { Accept: 'application/json' } })
            .then(r => r.json())
            .then(data => {
                activeRouteData = data;
                routeRenderer.clearCongestion();
                trafficAndRoute.clearCongestion();
                rerouteCard?.classList.add('hidden');
                routeRenderer.renderRoutes(data, true);
                trafficAndRoute.setRoutes(data, map.getZoom());
                urbanEnv.syncRouteCorridor(data?.primary?.coordinates || []);
                engine.ensureLayerOrder(threeLayer.id);
                updateDrawerMetrics();
                renderTurnByTurnDirections(data.primary);
                simController.loadRoute(data.primary);
                showFloatingDock();
            })
            .catch(err => console.error('Failed to compute route:', err));
    }

    function updateDrawerMetrics() {
        if (!activeRouteData?.primary || !drawerMetrics) return;
        const route = activeRouteData.primary;
        drawerMetrics.classList.remove('hidden');

        if (drawerDistance) drawerDistance.textContent = `${formatKmId(route.distance_km)} km`;
        if (drawerDuration) drawerDuration.textContent = `${route.duration_minutes} menit`;

        const depTime = new Date();
        if (drawerDepartureInput?.value) {
            const [h, m] = drawerDepartureInput.value.split(':');
            depTime.setHours(parseInt(h, 10), parseInt(m, 10), 0);
        }

        const arrivalTime = new Date(depTime.getTime() + Number(route.duration_minutes || 0) * 60000);
        const etaStr = `${String(arrivalTime.getHours()).padStart(2, '0')}:${String(arrivalTime.getMinutes()).padStart(2, '0')} WIB`;
        if (drawerEta) {
            drawerEta.textContent = etaStr;
        }
        if (drawerMiniSummary && selectedSppg) {
            drawerMiniSummary.textContent = `${(selectedSppg.name || '').replace(' (Demo)', '')} • ETA ${etaStr}`;
        }

        const del = deliveries.find(d => selectedSchool && d.school && String(d.school.id) === String(selectedSchool.id));
        if (drawerPortions) {
            drawerPortions.textContent = del
                ? `${del.portions} porsi`
                : `${selectedSchool?.student_quota || 350} porsi`;
        }
        if (drawerStatus) drawerStatus.textContent = del ? del.status : 'Siap Kirim';
        if (drawerRoutingSource) {
            const src = String(activeRouteData?.source || 'osrm').toUpperCase();
            drawerRoutingSource.textContent = `3D Gratis · ${src}`;
        }
        const sla = route.food_safety_sla;
        if (drawerSlaBox && sla) {
            drawerSlaBox.classList.remove('hidden');
            if (drawerSlaBadge) {
                drawerSlaBadge.textContent = sla.label || 'Aman';
                drawerSlaBadge.className = sla.level === 'risk'
                    ? 'inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-600 text-white'
                    : sla.level === 'monitor'
                        ? 'inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-600 text-white'
                        : 'inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#047857] text-white';
            }
            if (drawerSlaMessage) {
                drawerSlaMessage.textContent = sla.message || 'Mutu pangan aman dalam jendela pengiriman MBG.';
            }
        }
    }

    function renderTurnByTurnDirections(route) {
        if (!drawerStepsList) return;
        const steps = route?.steps || [];
        if (!steps.length) {
            drawerStepsContainer?.classList.add('hidden');
            return;
        }

        drawerStepsContainer?.classList.remove('hidden');
        drawerStepsList.innerHTML = '';

        steps.forEach(step => {
            const distVal = step.distance_meters !== undefined ? step.distance_meters : step.distance_m;
            const distStr =
                step.distance_text ||
                (distVal !== undefined && distVal !== null
                    ? distVal >= 1000
                        ? `${formatKmId(distVal / 1000)} km`
                        : `${Math.round(distVal)} m`
                    : '');

            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'w-full min-h-[40px] text-left flex items-start gap-2.5 p-2.5 rounded hover:bg-slate-50 border-b border-slate-100 last:border-b-0 text-xs transition-colors';
            item.innerHTML = `
                <div class="w-6 h-6 rounded-full bg-slate-100 text-[#0F172A] flex items-center justify-center flex-shrink-0 mt-0.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        ${getStepIconSvg(step.icon)}
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-medium text-[#0F172A] leading-snug">${escapeHtml(step.instruction)}</p>
                    <span class="text-[10px] text-[#64748B] tabular-nums">${escapeHtml(distStr)}</span>
                </div>
            `;

            item.addEventListener('click', () => {
                const targetCoord = step.location || step.coordinate;
                if (targetCoord) {
                    engine.flyTo(targetCoord, 16.5, 50);
                }
            });

            drawerStepsList.appendChild(item);
        });
    }

    function focusDistributionById(distId) {
        const match = deliveries.find(d => String(d.id) === String(distId));
        if (!match?.sppg || !match?.school) return false;
        const originSppg = sppgs.find(s => String(s.id) === String(match.sppg.id)) || match.sppg;
        const destSchool = schools.find(s => String(s.id) === String(match.school.id)) || match.school;
        openSppgDrawer(originSppg, false);
        if (drawerSchoolSelect) drawerSchoolSelect.value = destSchool.id;
        selectedSchool = destSchool;
        fetchRouteAndDisplay(originSppg, destSchool);
        return true;
    }

    const boundFocusHandler = e => {
        const distId = e.detail?.distributionId;
        if (distId) focusDistributionById(distId);
    };
    window.addEventListener('focus-distribution-on-map', boundFocusHandler);

    const params = new URLSearchParams(window.location.search);
    const focusParam = params.get('focus_distribution');
    if (focusParam) {
        if (map.isStyleLoaded()) {
            focusDistributionById(focusParam);
        } else {
            map.once('style.load', () => focusDistributionById(focusParam));
        }
    }

    const destroy = () => {
        layoutObserver?.disconnect();
        window.removeEventListener('resize', boundResize);
        document.removeEventListener('click', boundDocClick);
        window.removeEventListener('focus-distribution-on-map', boundFocusHandler);
        clearInspectPopup();
        sppgMarkers.forEach(item => item.marker.remove());
        schoolMarkers.forEach(item => item.marker.remove());
        simController.destroy();
        routeRenderer.destroy();
        threeLayer.dispose();
        engine.destroy();
        delete rootElement.dataset.mbgInitialized;
    };

    window.mbgOverviewMap = map;
    window.mbgThreeWorld = threeLayer;
    window.mbgTrafficAndRoute = trafficAndRoute;
    window.mbgOverviewMapDestroy = destroy;
    return destroy;
}
