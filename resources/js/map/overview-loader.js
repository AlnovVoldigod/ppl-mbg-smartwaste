import {
    GoogleMapEngine,
    attachQuotaBanner,
    escapeHtml,
} from './GoogleMapEngine.js';
import { GoogleThreeVanOverlay } from './GoogleThreeVanOverlay.js';
import { SimulationController } from './SimulationController.js';
import {
    buildSyntheticDetourRoute,
    calculateDistanceKm,
    computeWibEta,
    evaluateFoodSafetySla,
    filterLocalUnits,
    formatKmId,
    getDeliveryStatusForSchool,
} from './mbgMapLogic.js';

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

function getDeliveryBadgeStyle(status) {
    if (status === 'Diterima') {
        return { text: 'Diterima', cls: 'bg-emerald-50 text-[#047857] border-emerald-200' };
    }
    if (status === 'Dalam Perjalanan') {
        return { text: 'Di Jalan', cls: 'bg-amber-50 text-amber-800 border-amber-200' };
    }
    if (status === 'Dikemas') {
        return { text: 'Dikemas', cls: 'bg-slate-100 text-slate-600 border-slate-200' };
    }
    return null;
}

function formatRoutingSourceLabel(source) {
    switch (source) {
        case 'google_routes':
            return { label: 'Google Routes Traffic', cls: 'bg-emerald-50 text-[#047857] border-emerald-200' };
        case 'fallback_ors':
            return { label: 'Fallback OpenRouteService', cls: 'bg-amber-50 text-amber-800 border-amber-200' };
        case 'fallback_osrm':
            return { label: 'Fallback OSRM', cls: 'bg-slate-100 text-slate-700 border-slate-200' };
        default:
            return { label: 'Estimasi Jarak', cls: 'bg-slate-100 text-slate-600 border-slate-200' };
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
 * Dynamically imported Interactive Google Maps Platform + WebGLOverlayView Controller.
 * Loaded strictly when #mbg-map-container exists in DOM.
 */
export async function initOverviewMap(rootElement) {
    if (!rootElement || rootElement.dataset.mbgInitialized === '1') return;
    rootElement.dataset.mbgInitialized = '1';

    attachQuotaBanner(rootElement);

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

    // Top-level overlay zones (hidden gracefully if API key is missing)
    const searchZone = rootElement.querySelector('[data-map-search-zone]');
    const layerSwitcherEl = rootElement.querySelector('[data-layer-switcher]');

    const engine = new GoogleMapEngine(mapContainer, mapConfig);
    let ready = false;
    try {
        ready = await engine.init();
    } catch (err) {
        console.warn('Google Maps initialization error:', err);
        ready = false;
    }

    if (!ready) {
        searchZone?.classList.add('hidden');
        layerSwitcherEl?.classList.add('hidden');
        return () => {
            delete rootElement.dataset.mbgInitialized;
        };
    }

    const vanOverlay = new GoogleThreeVanOverlay(engine, {
        availableModels: mapConfig.available_models || { van: false },
    });

    let selectedSppg = null;
    let selectedSchool = null;
    let activeRouteData = null;
    let isochroneActive = false;
    let trafficActive = false;
    let searchFilterMode = 'all'; // 'all' | 'sppg' | 'school'

    const sppgMarkers = [];
    const schoolMarkers = [];

    // 1. Search Bar & 3 Quick Filter Controls
    const searchInput = rootElement.querySelector('[data-map-search-input]');
    const searchClearBtn = rootElement.querySelector('[data-map-search-clear]');
    const searchDropdown = rootElement.querySelector('[data-map-search-dropdown]');
    const searchResults = rootElement.querySelector('[data-map-search-results]');
    const searchFilterBtns = rootElement.querySelectorAll('[data-search-filter]');

    // 2. Layer Switcher Popover Controls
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
    const drawerTrafficDelay = rootElement.querySelector('[data-drawer-traffic-delay]');
    const drawerEta = rootElement.querySelector('[data-drawer-eta]');
    const drawerSlaBox = rootElement.querySelector('[data-drawer-sla-box]');
    const drawerSlaBadge = rootElement.querySelector('[data-drawer-sla-badge]');
    const drawerSlaMessage = rootElement.querySelector('[data-drawer-sla-message]');
    const drawerSlaAltBtn = rootElement.querySelector('[data-drawer-sla-alt-btn]');
    const drawerRoutingSource = rootElement.querySelector('[data-drawer-routing-source]');
    const drawerPortions = rootElement.querySelector('[data-drawer-portions]');
    const drawerStatus = rootElement.querySelector('[data-drawer-status]');
    const drawerStepsContainer = rootElement.querySelector('[data-drawer-steps-container]');
    const drawerStepsList = rootElement.querySelector('[data-drawer-steps-list]');

    // Reroute Confirmation Card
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
        const measuredDockH = dockVisible
            ? Math.ceil(floatingDock.getBoundingClientRect().height || floatingDock.offsetHeight || 0)
            : 0;
        const dockHeight = dockVisible ? Math.max(58, measuredDockH) : 0;

        const baseBottomClearance = 34;
        const dockBottomPx = mobile && sheetHeight > 0 ? sheetHeight + 10 : baseBottomClearance;
        rootElement.style.setProperty('--mbg-dock-bottom', `${dockBottomPx}px`);
        if (floatingDockSlot) {
            floatingDockSlot.style.bottom = `${dockBottomPx}px`;
            floatingDockSlot.style.right = !mobile && drawerOpen ? '20.5rem' : '';
            floatingDockSlot.style.opacity = isMobileSheetExpanded ? '0' : '';
            floatingDockSlot.style.visibility = isMobileSheetExpanded ? 'hidden' : '';
            floatingDockSlot.style.pointerEvents = isMobileSheetExpanded ? 'none' : '';
        }

        let controlsBottomPx = mobile && sheetHeight > 0 ? sheetHeight + 10 : baseBottomClearance;
        if (dockVisible) {
            const canvasWidth = mapContainer.clientWidth || rootElement.clientWidth || 800;
            const effectiveWidth = !mobile && drawerOpen ? canvasWidth - 320 : canvasWidth;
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

        const navCtrlWrap = rootElement.querySelector('[data-gmap-nav-controls]');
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

    const simController = new SimulationController(engine, vanOverlay, {
        onApproachCongestion: () => {
            promptRerouteSuggestion(8);
        },
        onTelemetryUpdate: telemetry => {
            if (simProgressBar) simProgressBar.style.width = `${(telemetry.progress * 100).toFixed(1)}%`;
            if (simDistRemaining) {
                simDistRemaining.textContent = telemetry.progress >= 1
                    ? 'Tiba di Sekolah'
                    : `${formatKmId(telemetry.remainingKm)} km`;
            }
            if (simEtaCountdown) {
                simEtaCountdown.textContent = telemetry.progress >= 1
                    ? 'Tunggu Konfirmasi'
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
        simController.clearCongestionZone();
        dockMoreMenu?.classList.add('hidden');
        dockMoreBtn?.setAttribute('aria-expanded', 'false');
        if (floatingDock) {
            floatingDock.classList.add('hidden');
        }
        engine.clearRoutes();
        rerouteCard?.classList.add('hidden');
        vanOverlay.updateVehiclePosition(112.7344, -7.2892, 0, false, true);
        syncOverlayClearances();
    }

    function applyMarkerFilterVisibility() {
        const showSppg = searchFilterMode === 'all' || searchFilterMode === 'sppg';
        const showSchool = searchFilterMode === 'all' || searchFilterMode === 'school';

        sppgMarkers.forEach(({ marker }) => marker.setVisible(showSppg));
        schoolMarkers.forEach(({ marker }) => marker.setVisible(showSchool));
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
            el.setAttribute('data-marker-type', 'sppg');
            el.setAttribute('data-marker-id', String(sppg.id));
            el.className = 'group relative flex flex-col items-center cursor-pointer focus:outline-none select-none';
            el.setAttribute('aria-label', `Dapur ${sppg.name}`);
            el.innerHTML = `
                <span class="px-2.5 py-1 rounded-xl bg-white/95 backdrop-blur-xs border border-[#047857]/35 shadow-sm flex items-center gap-1.5 whitespace-nowrap group-hover:border-[#047857] group-hover:shadow-md transition-all">
                    <span class="w-5 h-5 rounded-md bg-[#047857] text-white flex items-center justify-center flex-shrink-0">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                        </svg>
                    </span>
                    <span class="text-[11px] font-semibold text-[#0F172A] group-hover:text-[#047857] transition-colors">${cleanName}</span>
                    <span class="text-[10px] font-medium text-[#475569] border-l border-[#E2E8F0] pl-1.5 tabular-nums">${capText}</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 flex-shrink-0" title="Operasional Aktif"></span>
                </span>
                <span class="w-[1.5px] h-2.5 bg-[#047857]/80 pointer-events-none"></span>
                <span class="w-2.5 h-2.5 rounded-full bg-[#047857] border-2 border-white shadow-xs pointer-events-none"></span>
            `;

            const marker = engine.createCustomMarker({
                lat: parseFloat(sppg.latitude),
                lng: parseFloat(sppg.longitude),
                element: el,
                title: sppg.name,
                zIndex: 28,
                onClick: () => openSppgDrawer(sppg),
            });
            if (marker) sppgMarkers.push({ marker, el });
        });

        schools.forEach(school => {
            if (!school.latitude || !school.longitude) return;

            const cleanName = escapeHtml((school.name || '').replace(' (Demo)', ''));
            const quotaText = school.student_quota
                ? `${Number(school.student_quota).toLocaleString('id-ID')} siswa`
                : 'Sekolah';
            const deliveryStatus = getDeliveryStatusForSchool(deliveries, school.id);
            const badge = getDeliveryBadgeStyle(deliveryStatus);

            const el = document.createElement('button');
            el.type = 'button';
            el.setAttribute('data-marker-type', 'school');
            el.setAttribute('data-marker-id', String(school.id));
            el.className = 'group relative flex flex-col items-center cursor-pointer focus:outline-none select-none';
            el.setAttribute('aria-label', `Sekolah ${school.name}`);
            el.innerHTML = `
                <span class="px-2 py-1 rounded-xl bg-white/95 backdrop-blur-xs border border-[#0284C7]/35 shadow-xs flex items-center gap-1.5 whitespace-nowrap group-hover:border-[#0284C7] group-hover:shadow-md transition-all">
                    <span class="w-4 h-4 rounded bg-[#0284C7] text-white flex items-center justify-center flex-shrink-0">
                        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342" />
                        </svg>
                    </span>
                    <span class="text-[10.5px] font-medium text-[#0F172A] group-hover:text-[#0284C7] transition-colors">${cleanName}</span>
                    <span class="text-[10px] text-[#475569] border-l border-[#E2E8F0] pl-1.5 tabular-nums">${quotaText}</span>
                    ${badge ? `<span class="text-[9.5px] font-semibold px-1.5 py-0.5 rounded border ${badge.cls}">${badge.text}</span>` : ''}
                </span>
                <span class="w-[1.5px] h-2 bg-[#0284C7]/75 pointer-events-none"></span>
                <span class="w-2 h-2 rounded-full bg-[#0284C7] border-2 border-white shadow-xs pointer-events-none"></span>
            `;

            const marker = engine.createCustomMarker({
                lat: parseFloat(school.latitude),
                lng: parseFloat(school.longitude),
                element: el,
                title: school.name,
                zIndex: 24,
                onClick: () => onSchoolHitboxClicked(school),
            });
            if (marker) schoolMarkers.push({ marker, el });
        });

        applyMarkerFilterVisibility();
    }

    function showLocationPopover(lng, lat, locationMeta = null) {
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

        const titleText = locationMeta?.name ? escapeHtml(locationMeta.name) : 'Titik Lokasi';
        const sppgText = closest
            ? `${escapeHtml((closest.name || '').replace(' (Demo)', ''))} (${formatKmId(closestDist)} km)`
            : 'Tidak ada SPPG terdekat';

        const card = document.createElement('div');
        card.className = 'w-60 p-3 space-y-2 text-xs font-sans bg-white rounded-xl';
        card.setAttribute('data-building-popover', '');
        card.innerHTML = `
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <strong class="text-xs font-bold text-[#0F172A] font-heading block truncate">${titleText}</strong>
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
            engine.clearDroppedPin();
        });

        card.querySelector('[data-pop-sim-route]')?.addEventListener('click', e => {
            e.stopPropagation();
            if (!closest) return;
            openSppgDrawer(closest, false);
            const tempSchool = {
                id: 'custom_pin',
                name: locationMeta?.name || `Titik Lokasi (${lat.toFixed(4)}, ${lng.toFixed(4)})`,
                latitude: lat,
                longitude: lng,
                student_quota: 250,
            };
            selectedSchool = tempSchool;
            fetchRouteAndDisplay(closest, tempSchool);
            engine.clearDroppedPin();
        });

        engine.showInfoCard(lat, lng, card);
    }

    engine.addMapListener('click', e => {
        const lat = e.latLng?.lat?.();
        const lng = e.latLng?.lng?.();
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
        if (lng < 112.35 || lng > 113.05 || lat < -7.70 || lat > -7.00) return;
        showLocationPopover(lng, lat, null);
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

    function syncLayerModeUI(mode, applyToEngine = true) {
        const modeLabels = {
            streets: 'Peta Jalan',
            satellite: 'Satelit Hybrid',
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

        if (applyToEngine) {
            engine.setMode(mode);
        }
        layerPanel?.classList.add('hidden');
        layerToggleBtn?.setAttribute('aria-expanded', 'false');
    }

    syncLayerModeUI(engine.currentMode, false);

    btnStreets?.addEventListener('click', () => syncLayerModeUI('streets'));
    btnSatellite?.addEventListener('click', () => syncLayerModeUI('satellite'));
    btn3D?.addEventListener('click', () => syncLayerModeUI('buildings3d'));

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
    });

    btnIsochrone?.addEventListener('click', () => {
        isochroneActive = !isochroneActive;
        btnIsochrone.classList.toggle('bg-emerald-50', isochroneActive);
        btnIsochrone.classList.toggle('text-[#047857]', isochroneActive);
        dockMoreMenu?.classList.add('hidden');

        if (!isochroneActive) {
            engine.clearIsochrone();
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
                    engine.setIsochroneGeoJson(data.geojson);
                    engine.flyTo([parseFloat(origin.longitude), parseFloat(origin.latitude)], 12.8);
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
            top: 48,
            bottom: isMobileViewport() ? 140 : 84,
            left: 28,
            right: !isMobileViewport() && isDrawerOpen() ? 344 : 28,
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

    btnCongestionTest?.addEventListener('click', () => {
        dockMoreMenu?.classList.add('hidden');
        const ahead = getAheadCongestionSegment();
        if (!ahead || !activeRouteData?.primary) return;

        engine.setCongestionSegment(ahead.coords);
        simController.setCongestionZone(ahead.startFrac, ahead.endFrac, 'jammed');
        vanOverlay.setVehicleBraking(true);

        const ensureAlternativeAndPrompt = () => {
            if (!activeRouteData.alternatives || activeRouteData.alternatives.length === 0) {
                const synth = buildSyntheticDetourRoute(activeRouteData.primary, ahead.startFrac, ahead.endFrac);
                if (synth) {
                    activeRouteData.alternatives = [synth];
                    engine.renderRoutes(activeRouteData, false, altIdx => switchToAlternativeRoute(altIdx));
                    engine.setCongestionSegment(ahead.coords);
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
                        engine.renderRoutes(activeRouteData, false, altIdx => switchToAlternativeRoute(altIdx));
                        engine.setCongestionSegment(ahead.coords);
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

        engine.clearCongestion();
        engine.renderRoutes(activeRouteData, true, idx => switchToAlternativeRoute(idx));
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
                    : 'mbg-frosted-glass btn-press min-h-[40px] min-w-[40px] px-3 rounded-lg text-[11px] font-semibold transition-colors text-[#475569] hover:bg-white';
            });
            applyMarkerFilterVisibility();

            const raw = searchInput?.value.trim() || '';
            if (raw) {
                executeDatabaseFirstSearch(raw);
            } else if (searchFilterMode !== 'all') {
                executeDatabaseFirstSearch('');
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
            // Local database filtering is instantaneous; external Places API is strictly opt-in via button
            debounceTimer = setTimeout(() => executeDatabaseFirstSearch(raw), 180);
        });

        searchClearBtn?.addEventListener('click', () => {
            searchInput.value = '';
            searchClearBtn.classList.add('hidden');
            searchDropdown?.classList.add('hidden');
        });
    }

    function appendSearchRow(title, subtitle, badge, badgeClass, onClick) {
        if (!searchResults) return;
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
            searchDropdown?.classList.add('hidden');
            onClick();
        });
        searchResults.appendChild(row);
    }

    function executeDatabaseFirstSearch(rawQuery) {
        if (!searchResults || !searchDropdown) return;
        searchResults.innerHTML = '';

        // 1. Database-First Search (0 Google Places API billing cost)
        const localMatches = filterLocalUnits(sppgs, schools, rawQuery, searchFilterMode);

        localMatches.slice(0, 6).forEach(m => {
            appendSearchRow(
                m.title,
                m.subtitle,
                m.type === 'sppg' ? 'SPPG' : 'Sekolah',
                m.type === 'sppg' ? 'bg-emerald-50 text-[#047857]' : 'bg-sky-50 text-sky-700',
                () => {
                    if (m.item.latitude && m.item.longitude) {
                        engine.flyTo([parseFloat(m.item.longitude), parseFloat(m.item.latitude)], 16.0);
                        if (m.type === 'sppg') openSppgDrawer(m.item);
                        else onSchoolHitboxClicked(m.item);
                    }
                }
            );
        });

        // 2. Explicit External Places API (New) trigger button — called ONLY on click to protect quota
        if (rawQuery.length >= 3 && searchFilterMode === 'all') {
            const extBtn = document.createElement('button');
            extBtn.type = 'button';
            extBtn.setAttribute('data-google-places-trigger', 'true');
            extBtn.className = 'w-full min-h-[42px] px-2.5 py-2 text-left bg-[#F8FAFC] hover:bg-emerald-50/70 text-[#047857] text-xs font-semibold flex items-center justify-between gap-2 transition-colors';
            extBtn.innerHTML = `
                <span class="flex items-center gap-1.5 min-w-0 truncate">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <span class="truncate">Cari "${escapeHtml(rawQuery)}" di Google Maps</span>
                </span>
                <span class="text-[10px] font-medium text-[#64748B] flex-shrink-0">Alamat</span>
            `;

            extBtn.addEventListener('click', async e => {
                e.stopPropagation();
                extBtn.disabled = true;
                extBtn.innerHTML = '<span class="text-[11px] text-[#475569]">Mencari alamat Surabaya–Sidoarjo...</span>';
                const preds = await engine.searchGooglePlaces(rawQuery);
                extBtn.remove();

                if (!preds.length) {
                    const emptyNote = document.createElement('div');
                    emptyNote.className = 'p-2.5 text-[11px] text-[#64748B]';
                    emptyNote.textContent = 'Alamat tidak ditemukan pada area Surabaya–Sidoarjo.';
                    searchResults.appendChild(emptyNote);
                    return;
                }

                preds.forEach(pred => {
                    appendSearchRow(
                        pred.mainText,
                        pred.secondaryText,
                        'Google Maps',
                        'bg-slate-100 text-[#475569]',
                        async () => {
                            const place = await engine.resolvePlacePrediction(pred.placePrediction);
                            if (place) {
                                engine.flyTo([place.lng, place.lat], 16.0);
                                showLocationPopover(place.lng, place.lat, place);
                            }
                        }
                    );
                });
            });

            searchResults.appendChild(extBtn);
        }

        if (searchResults.children.length > 0) {
            searchDropdown.classList.remove('hidden');
        } else {
            searchDropdown.classList.add('hidden');
        }
    }

    // Drawer / Mobile Bottom Sheet Lifecycle
    function openSppgDrawer(sppg, autoSelectDelivery = true) {
        selectedSppg = sppg;
        if (!drawer) return;

        setDrawerOpenState(true);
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
        const params = new URLSearchParams({
            from_lat: String(sppg.latitude),
            from_lng: String(sppg.longitude),
            to_lat: String(school.latitude),
            to_lng: String(school.longitude),
        });
        if (drawerDepartureInput?.value) {
            params.set('departure_time', drawerDepartureInput.value);
        }

        fetch(`/api/route?${params.toString()}`, { headers: { Accept: 'application/json' } })
            .then(r => (r.ok ? r.json() : null))
            .then(data => {
                if (!data?.primary) return;
                activeRouteData = data;
                engine.clearCongestion();
                simController.clearCongestionZone();
                rerouteCard?.classList.add('hidden');

                engine.renderRoutes(data, true, altIdx => switchToAlternativeRoute(altIdx));
                updateDrawerMetrics();
                renderTurnByTurnDirections(data.primary);
                simController.loadRoute(data.primary);

                // Register real TRAFFIC_JAM segment in simulation controller if returned by Google Routes v2
                const segments = data.primary.traffic_segments || [];
                const totalPts = Math.max(1, (data.primary.coordinates || []).length);
                let cursor = 0;
                for (const seg of segments) {
                    const segLen = Math.max(1, (seg.coordinates || []).length - 1);
                    if (seg.speed === 'TRAFFIC_JAM') {
                        simController.setCongestionZone(cursor / totalPts, (cursor + segLen) / totalPts, 'jammed');
                        break;
                    }
                    cursor += segLen;
                }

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

        const delayMin = Number(route.traffic_delay_minutes || 0);
        if (drawerTrafficDelay) {
            if (delayMin > 0) {
                drawerTrafficDelay.textContent = `+${delayMin} mnt macet`;
                drawerTrafficDelay.classList.remove('hidden');
            } else {
                drawerTrafficDelay.classList.add('hidden');
            }
        }

        const eta = computeWibEta(drawerDepartureInput?.value, route.duration_minutes);
        if (drawerEta) {
            drawerEta.textContent = eta.label;
        }
        if (drawerMiniSummary && selectedSppg) {
            drawerMiniSummary.textContent = `${(selectedSppg.name || '').replace(' (Demo)', '')} • ETA ${eta.label}`;
        }

        // Food-Safety SLA evaluation & alternative route recommendation
        const sla = route.food_safety_sla ||
            evaluateFoodSafetySla(route.duration_minutes, Boolean(route.has_long_traffic_jam), activeRouteData.alternatives || []);

        if (drawerSlaBox && drawerSlaBadge && drawerSlaMessage) {
            drawerSlaBox.classList.remove('hidden');
            const toneStyles = {
                emerald: {
                    box: 'border-emerald-200 bg-emerald-50/70',
                    badge: 'bg-[#047857] text-white',
                    msg: 'text-emerald-900',
                },
                amber: {
                    box: 'border-amber-200 bg-amber-50/80',
                    badge: 'bg-amber-600 text-white',
                    msg: 'text-amber-900',
                },
                rose: {
                    box: 'border-rose-200 bg-rose-50/80',
                    badge: 'bg-rose-600 text-white',
                    msg: 'text-rose-900',
                },
            };
            const st = toneStyles[sla.tone] || toneStyles.emerald;
            drawerSlaBox.className = `p-2.5 rounded-lg border space-y-1.5 ${st.box}`;
            drawerSlaBadge.className = `inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold tracking-wide ${st.badge}`;
            drawerSlaBadge.textContent = sla.label;
            drawerSlaMessage.className = `text-[11px] leading-snug ${st.msg}`;
            drawerSlaMessage.textContent = sla.message;

            if (drawerSlaAltBtn) {
                const canRecommend = Boolean(
                    sla.recommend_alternative &&
                    sla.recommended_alternative_index !== null &&
                    activeRouteData.alternatives?.[sla.recommended_alternative_index]
                );
                drawerSlaAltBtn.classList.toggle('hidden', !canRecommend);
                drawerSlaAltBtn.dataset.altIndex = canRecommend ? String(sla.recommended_alternative_index) : '';
                if (canRecommend) {
                    const savingsText = sla.potential_savings_minutes > 0
                        ? ` (Hemat ${sla.potential_savings_minutes} mnt)`
                        : '';
                    drawerSlaAltBtn.textContent = `Beralih ke Rute Alternatif${savingsText}`;
                }
            }
        }

        // Honest Routing Source indicator
        if (drawerRoutingSource) {
            const srcInfo = formatRoutingSourceLabel(activeRouteData.routing_source || activeRouteData.provider);
            drawerRoutingSource.textContent = srcInfo.label;
            drawerRoutingSource.className = `inline-flex items-center px-1.5 py-0.5 rounded border text-[10px] font-semibold ${srcInfo.cls}`;
        }

        const del = deliveries.find(d => selectedSchool && d.school && String(d.school.id) === String(selectedSchool.id));
        if (drawerPortions) {
            drawerPortions.textContent = del
                ? `${del.portions} porsi`
                : `${selectedSchool?.student_quota || 350} porsi`;
        }
        if (drawerStatus) drawerStatus.textContent = del ? del.status : 'Siap Kirim';
    }

    drawerSlaAltBtn?.addEventListener('click', () => {
        const idx = parseInt(drawerSlaAltBtn.dataset.altIndex || '0', 10);
        if (Number.isFinite(idx)) {
            switchToAlternativeRoute(idx);
        }
    });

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
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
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
                    engine.flyTo(targetCoord, 16.5);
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

    // Mount all SPPG & School markers immediately
    renderInteractiveLandmarks();
    syncOverlayClearances();

    const boundFocusHandler = e => {
        const distId = e.detail?.distributionId;
        if (distId) focusDistributionById(distId);
    };
    window.addEventListener('focus-distribution-on-map', boundFocusHandler);

    const params = new URLSearchParams(window.location.search);
    const focusParam = params.get('focus_distribution');
    if (focusParam) {
        focusDistributionById(focusParam);
    }

    const destroy = () => {
        layoutObserver?.disconnect();
        window.removeEventListener('resize', boundResize);
        document.removeEventListener('click', boundDocClick);
        window.removeEventListener('focus-distribution-on-map', boundFocusHandler);
        sppgMarkers.forEach(item => item.marker.remove());
        schoolMarkers.forEach(item => item.marker.remove());
        simController.destroy();
        vanOverlay.dispose();
        engine.destroy();
        delete rootElement.dataset.mbgInitialized;
    };

    window.mbgOverviewMap = engine.getMap();
    window.mbgGoogleMapEngine = engine;
    window.mbgVanOverlay = vanOverlay;
    window.mbgOverviewMapDestroy = destroy;
    return destroy;
}
