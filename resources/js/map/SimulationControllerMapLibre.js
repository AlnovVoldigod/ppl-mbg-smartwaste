import { shortestAngleDelta } from './ThreeWorldEngine.js';

export function calculateBearing(p1, p2) {
    const toRad = d => (d * Math.PI) / 180;
    const toDeg = r => (r * 180) / Math.PI;
    const y = Math.sin(toRad(p2[0] - p1[0])) * Math.cos(toRad(p2[1]));
    const x =
        Math.cos(toRad(p1[1])) * Math.sin(toRad(p2[1])) -
        Math.sin(toRad(p1[1])) * Math.cos(toRad(p2[1])) * Math.cos(toRad(p2[0] - p1[0]));
    return (toDeg(Math.atan2(y, x)) + 360) % 360;
}

export function haversineMeters(p1, p2) {
    const R = 6371000;
    const toRad = d => (d * Math.PI) / 180;
    const dLat = toRad(p2[1] - p1[1]);
    const dLng = toRad(p2[0] - p1[0]);
    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(toRad(p1[1])) * Math.cos(toRad(p2[1])) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

/**
 * Coordinates MBG van physics, congestion-aware deceleration & dynamic brake lights,
 * shortest-angle steering, damped 3D Follow-Cam (pitch: 64, zoom: 17.5),
 * and ETag-cached Live GPS polling.
 */
export class SimulationController {
    constructor(mapEngine, threeWorld, routeRenderer, options = {}) {
        this.mapEngine = mapEngine;
        this.threeWorld = threeWorld;
        this.routeRenderer = routeRenderer;
        this.trafficAndRoute = options.trafficAndRoute || null;
        this.onTelemetryUpdate = options.onTelemetryUpdate || null;
        this.onStateChange = options.onStateChange || null;
        this.onFollowCamChange = options.onFollowCamChange || null;
        this.onApproachCongestion = options.onApproachCongestion || null;

        this.coords = [];
        this.cumDistances = [];
        this.totalMeters = 0;
        this.totalDistanceKm = 0;
        this.totalDurationMin = 0;

        this.paused = true;
        this.progress = 0;
        this.speedMultiplier = 1;
        this.followCamActive = false;
        this.followCamPausedByDrag = false;
        this.mode = 'simulation'; // 'simulation' | 'realtime'

        this.currentLngLat = null;
        this.smoothBearing = 0;
        this.cameraBearing = 0;
        this.lastFrameTs = null;
        this.animFrameId = null;
        this.congestionAlertNotified = false;

        this.realtimeTimer = null;
        this.liveEtag = null;
        this.deviceWatchId = null;

        const map = this.mapEngine.getMap();
        this.boundDragStart = () => {
            if (this.followCamActive) {
                this.followCamActive = false;
                this.followCamPausedByDrag = true;
                this.emitFollowCam();
            }
        };
        if (map) {
            map.on('dragstart', this.boundDragStart);
        }

        // Automatically pause simulation when browser tab is hidden
        this.boundVisibilityChange = () => {
            if (document.hidden && !this.paused) {
                this.pause();
            }
        };
        document.addEventListener('visibilitychange', this.boundVisibilityChange);
    }

    loadRoute(route) {
        this.pause();
        const coords = route?.coordinates || [];
        if (coords.length < 2) return;

        this.coords = coords;
        this.totalDistanceKm = Number(route.distance_km || 0);
        this.totalDurationMin = Number(route.duration_minutes || 1);

        this.cumDistances = [0];
        let acc = 0;
        for (let i = 1; i < coords.length; i++) {
            acc += haversineMeters(coords[i - 1], coords[i]);
            this.cumDistances.push(acc);
        }
        this.totalMeters = Math.max(1, acc);
        this.progress = 0;
        this.congestionAlertNotified = false;

        this.currentLngLat = coords[0];
        this.smoothBearing = calculateBearing(coords[0], coords[1]);
        this.cameraBearing = this.smoothBearing;

        this.trafficAndRoute?.updateVanProgress(0);
        this.threeWorld.updateVehiclePosition(
            coords[0][0],
            coords[0][1],
            this.smoothBearing,
            true,
            true,
            { braking: false }
        );
        this.threeWorld.triggerSelectionPulse?.(1100);

        this.emitTelemetry(0);
        this.emitState();
    }

    switchRouteFromCurrentPosition(newRoute) {
        const altCoords = newRoute?.coordinates || [];
        if (altCoords.length < 3 || this.progress <= 0.02 || this.progress >= 0.96 || !this.currentLngLat) {
            this.loadRoute(newRoute);
            return newRoute;
        }

        let fullMeters = 0;
        for (let i = 1; i < altCoords.length; i++) {
            fullMeters += haversineMeters(altCoords[i - 1], altCoords[i]);
        }

        let bestIdx = 0;
        let bestDist = Infinity;
        for (let i = 0; i < altCoords.length - 2; i++) {
            const d = haversineMeters(this.currentLngLat, altCoords[i]);
            if (d < bestDist) {
                bestDist = d;
                bestIdx = i;
            }
        }

        const divertedCoords = [this.currentLngLat, ...altCoords.slice(Math.max(1, bestIdx + 1))];
        if (divertedCoords.length < 2) {
            this.loadRoute(newRoute);
            return newRoute;
        }

        let divertedMeters = 0;
        for (let i = 1; i < divertedCoords.length; i++) {
            divertedMeters += haversineMeters(divertedCoords[i - 1], divertedCoords[i]);
        }

        const ratio = fullMeters > 1 ? Math.max(0.15, Math.min(1, divertedMeters / fullMeters)) : 1;
        const adaptedRoute = {
            ...newRoute,
            coordinates: divertedCoords,
            distance_km: Number((Number(newRoute.distance_km || 0) * ratio).toFixed(2)),
            duration_minutes: Math.max(1, Math.round(Number(newRoute.duration_minutes || 1) * ratio)),
        };

        this.pause();
        this.coords = divertedCoords;
        this.totalDistanceKm = adaptedRoute.distance_km;
        this.totalDurationMin = adaptedRoute.duration_minutes;

        this.cumDistances = [0];
        let acc = 0;
        for (let i = 1; i < divertedCoords.length; i++) {
            acc += haversineMeters(divertedCoords[i - 1], divertedCoords[i]);
            this.cumDistances.push(acc);
        }
        this.totalMeters = Math.max(1, acc);
        this.progress = 0;
        this.congestionAlertNotified = false;

        const nextBearing = calculateBearing(divertedCoords[0], divertedCoords[1]);
        this.trafficAndRoute?.updateVanProgress(0);
        this.threeWorld.updateVehiclePosition(
            this.currentLngLat[0],
            this.currentLngLat[1],
            nextBearing,
            true,
            false,
            { braking: false }
        );

        this.emitTelemetry(Math.round(36 * this.speedMultiplier));
        this.emitState();
        return adaptedRoute;
    }

    play() {
        if (this.mode !== 'simulation') {
            this.setTrackingMode('simulation');
        }
        if (this.coords.length < 2) return;
        if (this.progress >= 1) {
            this.progress = 0;
            this.congestionAlertNotified = false;
            this.trafficAndRoute?.updateVanProgress(0);
            this.routeRenderer.renderRoutes(this.routeRenderer.activeRouteData, false);
        }

        this.paused = false;
        this.threeWorld.setSimulationActive?.(true);
        this.lastFrameTs = performance.now();
        this.emitState();
        this.animFrameId = requestAnimationFrame(ts => this.tick(ts));
    }

    pause() {
        this.paused = true;
        this.threeWorld.setSimulationActive?.(false);
        this.threeWorld.setVehicleBraking?.(this.progress >= 0.99);
        if (this.animFrameId) {
            cancelAnimationFrame(this.animFrameId);
            this.animFrameId = null;
        }
        this.emitState();
    }

    reset() {
        this.pause();
        if (this.coords.length < 2) return;

        this.progress = 0;
        this.congestionAlertNotified = false;
        this.currentLngLat = this.coords[0];
        this.smoothBearing = calculateBearing(this.coords[0], this.coords[1]);
        this.cameraBearing = this.smoothBearing;

        this.trafficAndRoute?.updateVanProgress(0);
        this.threeWorld.updateVehiclePosition(
            this.coords[0][0],
            this.coords[0][1],
            this.smoothBearing,
            true,
            true,
            { braking: false }
        );

        if (this.routeRenderer.activeRouteData) {
            this.routeRenderer.renderRoutes(this.routeRenderer.activeRouteData, false);
        }
        this.emitTelemetry(0);
        this.emitState();
    }

    cycleSpeed() {
        const order = [1, 2, 5];
        const next = order[(order.indexOf(this.speedMultiplier) + 1) % order.length];
        this.setSpeed(next);
        return next;
    }

    setSpeed(mult) {
        this.speedMultiplier = [1, 2, 5].includes(mult) ? mult : 1;
        this.emitState();
    }

    /**
     * Follow-Cam 3D: locks behind mbg-van.glb at pitch 64, zoom 17.5 with damped bearing lerp.
     */
    toggleFollowCam(forceState = null) {
        this.followCamActive = forceState !== null ? Boolean(forceState) : !this.followCamActive;
        this.followCamPausedByDrag = false;
        this.emitFollowCam();

        const map = this.mapEngine.getMap();
        if (this.followCamActive && map && this.currentLngLat) {
            this.cameraBearing = map.getBearing();
            const padding = typeof this.mapEngine.getCameraPadding === 'function'
                ? this.mapEngine.getCameraPadding()
                : undefined;
            map.easeTo({
                center: this.currentLngLat,
                pitch: 64,
                zoom: 17.5,
                bearing: this.smoothBearing,
                padding,
                duration: 650,
            });
        }
    }

    tick(ts) {
        if (this.paused || this.coords.length < 2) return;

        const dt = Math.min(0.08, (ts - (this.lastFrameTs || ts)) / 1000);
        this.lastFrameTs = ts;

        // Arrival deceleration approaching school destination
        const arrivalBraking = this.progress > 0.90;
        const arrivalFactor = arrivalBraking ? Math.max(0.16, (1 - this.progress) / 0.10) : 1.0;

        // Dynamic 3D Traffic & Congestion deceleration
        const trafficEval = this.trafficAndRoute
            ? this.trafficAndRoute.evaluateVanTraffic(this.progress)
            : { speedMultiplier: 1.0, braking: false, approachingJam: false, inJam: false };

        if (trafficEval.approachingJam && !this.congestionAlertNotified) {
            this.congestionAlertNotified = true;
            this.onApproachCongestion?.();
        }

        const effectiveFactor = Math.min(arrivalFactor, trafficEval.speedMultiplier);
        const progressPerSec = (1 / 28) * this.speedMultiplier * effectiveFactor;
        this.progress = Math.min(1, this.progress + progressPerSec * dt);

        const targetDist = this.progress * this.totalMeters;
        let segIdx = 0;
        while (segIdx < this.cumDistances.length - 2 && this.cumDistances[segIdx + 1] < targetDist) {
            segIdx++;
        }

        const dStart = this.cumDistances[segIdx];
        const dEnd = this.cumDistances[segIdx + 1];
        const segLen = Math.max(0.01, dEnd - dStart);
        const segT = Math.max(0, Math.min(1, (targetDist - dStart) / segLen));

        const p1 = this.coords[segIdx];
        const p2 = this.coords[segIdx + 1];
        const lng = p1[0] + (p2[0] - p1[0]) * segT;
        const lat = p1[1] + (p2[1] - p1[1]) * segT;
        this.currentLngLat = [lng, lat];

        let lookPt = p2;
        if (segLen < 14 && segIdx + 2 < this.coords.length) {
            lookPt = this.coords[segIdx + 2];
        }
        const targetBearing = calculateBearing(p1, lookPt);
        const diff = shortestAngleDelta(this.smoothBearing, targetBearing);
        const alpha = 1 - Math.exp(-10 * dt);
        this.smoothBearing = (this.smoothBearing + diff * alpha + 360) % 360;

        const isArrived = this.progress >= 1;
        const isBraking = isArrived || arrivalBraking || trafficEval.braking;

        this.trafficAndRoute?.updateVanProgress(this.progress);
        this.threeWorld.updateVehiclePosition(lng, lat, this.smoothBearing, true, false, {
            braking: isBraking,
        });
        this.routeRenderer.updateProgressSplit(this.coords, segIdx + segT, [lng, lat]);

        // Damped 3D Follow-Cam (pitch: 64, zoom: 17.5) with drawer-aware visible viewport padding
        const map = this.mapEngine.getMap();
        if (this.followCamActive && map) {
            const camDiff = shortestAngleDelta(this.cameraBearing, this.smoothBearing);
            const camAlpha = 1 - Math.exp(-4.8 * dt);
            this.cameraBearing = (this.cameraBearing + camDiff * camAlpha + 360) % 360;

            const currentZoom = map.getZoom();
            const dampedZoom = currentZoom + (17.5 - currentZoom) * (1 - Math.exp(-3.5 * dt));
            const padding = typeof this.mapEngine.getCameraPadding === 'function'
                ? this.mapEngine.getCameraPadding()
                : undefined;

            map.jumpTo({
                center: [lng, lat],
                bearing: this.cameraBearing,
                pitch: 64,
                zoom: dampedZoom,
                padding,
            });
        }

        const simSpeedKmh = isArrived ? 0 : Math.round(38 * this.speedMultiplier * effectiveFactor);
        this.emitTelemetry(simSpeedKmh);

        if (isArrived) {
            this.pause();
            return;
        }

        this.animFrameId = requestAnimationFrame(nextTs => this.tick(nextTs));
    }

    setTrackingMode(mode) {
        this.mode = mode === 'realtime' ? 'realtime' : 'simulation';
        if (this.mode === 'realtime') {
            this.pause();
            this.startLivePolling();
        } else {
            this.stopLivePolling();
        }
        this.emitState();
    }

    startLivePolling() {
        this.stopLivePolling();
        this.pollLiveLocations();
        this.realtimeTimer = setInterval(() => {
            if (!document.hidden && this.mode === 'realtime') {
                this.pollLiveLocations();
            }
        }, 3000);
    }

    stopLivePolling() {
        if (this.realtimeTimer) {
            clearInterval(this.realtimeTimer);
            this.realtimeTimer = null;
        }
    }

    pollLiveLocations() {
        const headers = { Accept: 'application/json' };
        if (this.liveEtag) {
            headers['If-None-Match'] = this.liveEtag;
        }

        fetch('/api/distributions/live-locations', { headers })
            .then(r => {
                if (r.status === 304) return null;
                const etag = r.headers.get('ETag');
                if (etag) this.liveEtag = etag;
                return r.ok ? r.json() : null;
            })
            .then(data => {
                if (!data?.distributions?.length) return;
                const active =
                    data.distributions.find(d => d.current_position?.is_live) ||
                    data.distributions[0];

                const pos = active?.current_position;
                if (!pos?.latitude || !pos?.longitude) return;

                const lng = parseFloat(pos.longitude);
                const lat = parseFloat(pos.latitude);
                const bearing = parseFloat(pos.bearing || 0);
                const speed = Math.round(parseFloat(pos.speed || 0));

                this.currentLngLat = [lng, lat];
                this.smoothBearing = bearing;
                this.threeWorld.updateVehiclePosition(lng, lat, bearing, true, false, {
                    braking: speed < 6,
                });

                if (this.followCamActive) {
                    const map = this.mapEngine.getMap();
                    map?.easeTo({ center: [lng, lat], bearing, pitch: 64, zoom: 17.5, duration: 500 });
                }

                if (typeof this.onTelemetryUpdate === 'function') {
                    this.onTelemetryUpdate({
                        progress: this.progress,
                        remainingKm: this.totalDistanceKm,
                        remainingMin: this.totalDurationMin,
                        speedKmh: speed,
                        isLive: Boolean(pos.is_live),
                        secondsAgo: pos.seconds_ago,
                        driverStatus: active.status,
                    });
                }
            })
            .catch(() => {});
    }

    toggleDeviceBroadcast(distributionId, onUpdate) {
        if (this.deviceWatchId !== null) {
            navigator.geolocation.clearWatch(this.deviceWatchId);
            this.deviceWatchId = null;
            if (typeof onUpdate === 'function') onUpdate({ active: false });
            return false;
        }

        if (!navigator.geolocation) {
            if (typeof onUpdate === 'function') onUpdate({ active: false, error: 'Geolocation tidak didukung.' });
            return false;
        }

        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        this.deviceWatchId = navigator.geolocation.watchPosition(
            pos => {
                const speedKmh = pos.coords.speed ? Math.max(0, Number((pos.coords.speed * 3.6).toFixed(1))) : 0;
                const bearing = pos.coords.heading !== null && !Number.isNaN(pos.coords.heading) ? pos.coords.heading : 0;

                fetch(`/api/distributions/${distributionId}/location`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        latitude: pos.coords.latitude,
                        longitude: pos.coords.longitude,
                        speed: speedKmh,
                        bearing,
                        recorded_at: new Date().toISOString(),
                    }),
                }).catch(() => {});

                if (typeof onUpdate === 'function') onUpdate({ active: true });
            },
            err => {
                if (typeof onUpdate === 'function') onUpdate({ active: false, error: err.message });
            },
            { enableHighAccuracy: true, maximumAge: 2000, timeout: 6000 }
        );

        return true;
    }

    emitTelemetry(speedKmh) {
        if (typeof this.onTelemetryUpdate !== 'function') return;
        const remainingKm = Math.max(0, this.totalDistanceKm * (1 - this.progress));
        const remainingMin = Math.max(0, Math.round(this.totalDurationMin * (1 - this.progress)));
        this.onTelemetryUpdate({
            progress: this.progress,
            remainingKm,
            remainingMin,
            speedKmh,
            isLive: false,
        });
    }

    emitState() {
        if (typeof this.onStateChange === 'function') {
            this.onStateChange({
                paused: this.paused,
                speed: this.speedMultiplier,
                mode: this.mode,
            });
        }
    }

    emitFollowCam() {
        if (typeof this.onFollowCamChange === 'function') {
            this.onFollowCamChange({
                active: this.followCamActive,
                pausedByDrag: this.followCamPausedByDrag,
            });
        }
    }

    destroy() {
        this.pause();
        this.stopLivePolling();
        if (this.deviceWatchId !== null && navigator.geolocation) {
            navigator.geolocation.clearWatch(this.deviceWatchId);
            this.deviceWatchId = null;
        }
        const map = this.mapEngine.getMap();
        map?.off('dragstart', this.boundDragStart);
        document.removeEventListener('visibilitychange', this.boundVisibilityChange);
    }
}
