import * as THREE from 'three';
import maplibregl from 'maplibre-gl';
import { HeroAssetsBuilder } from './HeroAssetsBuilder.js';

/**
 * Fixed local-origin reference point at the heart of Surabaya-Sidoarjo.
 * All 3D scene coordinates are expressed in local meters (x=East, y=Up, z=South)
 * relative to this origin so GPU shaders never suffer float32 jitter at zoom 16-19.
 */
export const ORIGIN_LNG = 112.7521;
export const ORIGIN_LAT = -7.2575;

const ORIGIN_MERCATOR = maplibregl.MercatorCoordinate.fromLngLat([ORIGIN_LNG, ORIGIN_LAT], 0);
export const ORIGIN_METER_SCALE = ORIGIN_MERCATOR.meterInMercatorCoordinateUnits();

/**
 * Convert [lng, lat] + altitudeMeters into Three.js right-handed Y-up local meters
 * relative to (ORIGIN_LNG, ORIGIN_LAT).
 *   +x = East (meters)
 *   +y = Up (meters)
 *   +z = South (meters)
 */
export function lngLatToLocalMeters(lng, lat, altitudeMeters = 0) {
    const mc = maplibregl.MercatorCoordinate.fromLngLat([lng, lat], altitudeMeters);
    return {
        x: (mc.x - ORIGIN_MERCATOR.x) / ORIGIN_METER_SCALE,
        y: altitudeMeters,
        z: (mc.y - ORIGIN_MERCATOR.y) / ORIGIN_METER_SCALE,
    };
}

export function shortestAngleDelta(fromDeg, toDeg) {
    return ((toDeg - fromDeg + 540) % 360) - 180;
}

/**
 * Adaptive device tier detection:
 *  - Desktop (>= 1024px & > 4 CPU cores): full tier (DPR <= 2, 35 traffic cars, full trees + street lamps, building hover)
 *  - Mobile / Low-End (< 1024px or <= 4 CPU cores): light tier (DPR <= 1.5, 12 traffic cars, 50% trees, no building hover)
 */
export function detectPerformanceTier() {
    if (typeof window === 'undefined') {
        return {
            isLowTier: false,
            maxDpr: 2,
            maxTrafficVehicles: 35,
            treeDensityFactor: 1.0,
            enableStreetLamps: true,
            enableBuildingHover: true,
        };
    }

    const narrow = window.innerWidth < 1024;
    const lowCores = typeof navigator !== 'undefined' && navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 4;
    const isLowTier = Boolean(narrow || lowCores);

    return {
        isLowTier,
        maxDpr: isLowTier ? 1.5 : 2,
        maxTrafficVehicles: isLowTier ? 12 : 35,
        treeDensityFactor: isLowTier ? 0.5 : 1.0,
        enableStreetLamps: !isLowTier,
        enableBuildingHover: !isLowTier,
    };
}

export function detectLowTierDevice() {
    return detectPerformanceTier().isLowTier;
}

/**
 * Unified Three.js + MapLibre GL JS Custom WebGL World Layer.
 *
 * Features:
 *  - Fixed Local-Origin Coordinate Rebasing (Surabaya-Sidoarjo center, zero zoom 16-19 jitter)
 *  - WebGL state isolation (`autoClear = false`, `renderer.resetState()` around every render)
 *  - ACES Filmic sRGB Daylight Architectural Lighting synchronized with MapLibre `setLight`
 *  - Modular subsystems: HeroAssetsBuilder (SPPG, School, mbg-van.glb), UrbanEnvironmentLayer
 *    (instanced 3D trees & street lamps), TrafficAndRoute3D (3D route ribbon, beacons, ambient traffic, barriers)
 *  - Inverse-MVP 3D Raycasting for clicking SPPG, School, and Van models directly in 3D space
 *  - Smart Frame Throttling: pauses WebGL repaint loop when hidden or idle
 */
export class ThreeWorldEngine {
    constructor(options = {}) {
        this.id = options.id || 'mbg-three-world-layer';
        this.type = 'custom';
        this.renderingMode = '3d';
        this.config = options.config || {};
        this.tier = options.tier || detectPerformanceTier();
        this.isLowTier = this.tier.isLowTier;

        this.map = null;
        this.gl = null;
        this.camera = new THREE.Camera();
        this.scene = new THREE.Scene();
        this.renderer = null;
        this.rendererContext = null;

        // Precomputed Local-Meters (Y-up right-handed) -> MapLibre Mercator transform matrix
        // T(origin) * S(meterScale, -meterScale, meterScale) * Rx(+PI/2)
        // Guarantees right-handed winding in OpenGL NDC (det(MapLibre) * det(L) > 0)
        // and eliminates large Mercator offset in Float64 before GPU uniform upload.
        this.localToWorldMatrix = new THREE.Matrix4()
            .makeTranslation(ORIGIN_MERCATOR.x, ORIGIN_MERCATOR.y, ORIGIN_MERCATOR.z)
            .scale(new THREE.Vector3(ORIGIN_METER_SCALE, -ORIGIN_METER_SCALE, ORIGIN_METER_SCALE))
            .multiply(new THREE.Matrix4().makeRotationX(Math.PI / 2));

        this.lastMVPMatrix = new THREE.Matrix4();
        this.hasValidMVP = false;
        this.raycaster = new THREE.Raycaster();

        // Organized scene hierarchy
        this.routeAndTrafficGroup = new THREE.Group();
        this.urbanPropsGroup = new THREE.Group();
        this.sppgGroup = new THREE.Group();
        this.schoolsGroup = new THREE.Group();
        this.vehiclesGroup = new THREE.Group();

        this.scene.add(this.routeAndTrafficGroup);
        this.scene.add(this.urbanPropsGroup);
        this.scene.add(this.sppgGroup);
        this.scene.add(this.schoolsGroup);
        this.scene.add(this.vehiclesGroup);

        // Hero assets builder
        this.heroBuilder = new HeroAssetsBuilder({ config: this.config });
        this.sppgRegistry = new Map();
        this.schoolRegistry = new Map();
        this.haloEntries = [];

        // Fleet rigs (primary route van + optional extra live vans)
        this.primaryVanRig = null;
        this.extraVanRigs = new Map();
        this.vehicleVisible = false;
        this.vehicleLocalPos = { x: 0, y: 0, z: 0 };
        this.vehicleLngLat = [ORIGIN_LNG, ORIGIN_LAT];
        this.currentBearing = 0;
        this.targetBearing = 0;
        this.vehicleBraking = false;
        this.vehicleSwayTarget = 0;

        // Attached modular 3D subsystems
        this.urbanEnv = null;
        this.trafficAndRoute = null;

        // Lifecycle & smart frame throttling state
        this.assetsInitialized = false;
        this.isSimulationRunning = false;
        this.ambientMotionEnabled = true;
        this.selectionPulseUntil = 0;
        this.lastFrameTime = performance.now();
        this.animClockSec = 0;
        this.cameraMoving = false;
        this.throttleTimerId = null;
        this.lastDatasetSyncTs = 0;
        this.vanGlbLoaded = false;
        this.isTabHidden = typeof document !== 'undefined' ? document.hidden : false;

        this.boundOnVisibility = () => {
            this.isTabHidden = document.hidden;
            if (!this.isTabHidden && this.map) {
                this.lastFrameTime = performance.now();
                this.map.triggerRepaint();
            }
        };
        if (typeof document !== 'undefined') {
            document.addEventListener('visibilitychange', this.boundOnVisibility);
        }
    }

    attachSubsystems({ urbanEnv = null, trafficAndRoute = null } = {}) {
        if (urbanEnv && this.urbanEnv !== urbanEnv) {
            this.urbanEnv = urbanEnv;
            this.urbanEnv.attachSceneGroup?.(this.urbanPropsGroup, this.tier);
        }
        if (trafficAndRoute && this.trafficAndRoute !== trafficAndRoute) {
            this.trafficAndRoute = trafficAndRoute;
            this.trafficAndRoute.attachSceneGroup?.(this.routeAndTrafficGroup, this.tier);
        }
    }

    onAdd(map, gl) {
        this.map = map;
        this.gl = gl;

        if (!this.renderer || this.rendererContext !== gl) {
            this.renderer = new THREE.WebGLRenderer({
                canvas: map.getCanvas(),
                context: gl,
                antialias: true,
            });
            this.renderer.autoClear = false;
            this.renderer.outputColorSpace = THREE.SRGBColorSpace;
            this.renderer.toneMapping = THREE.ACESFilmicToneMapping;
            this.renderer.toneMappingExposure = 1.08;
            this.rendererContext = gl;
        }

        if (!this.assetsInitialized) {
            this.setupDaylightLighting();
            this.heroBuilder.initSharedResources();
            this.initPrimaryVan();
            this.loadPrimaryVanGlb();
            this.assetsInitialized = true;
        }

        this.map.triggerRepaint();
    }

    /**
     * Daylight Architectural Unified Lighting (Y-up local meter space).
     * Synchronized with MapLibre `setLight` (sun azimuth ~210° SW).
     */
    setupDaylightLighting() {
        // Sky + natural ground bounce
        const hemi = new THREE.HemisphereLight(0xf8fafc, 0x94a3b8, 1.35);
        hemi.position.set(0, 1, 0);
        this.scene.add(hemi);

        // Primary daylight sun from azimuth ~210 deg (South-West sky, crisp facade contrast)
        // Azimuth 210 deg => sin(210)=-0.5 (West -X), -cos(210)=+0.866 (South +Z), elevation ~48 deg (+Y)
        const sun = new THREE.DirectionalLight(0xfffbeb, 1.75);
        sun.position.set(-220, 360, 380);
        this.scene.add(sun);

        // Soft cool fill so shadowed sides stay crisp without washing out depth
        const fill = new THREE.DirectionalLight(0xe0f2fe, 0.32);
        fill.position.set(220, 200, -280);
        this.scene.add(fill);

        // Base ambient fill so shadows never turn pitch-black
        const ambient = new THREE.AmbientLight(0xffffff, 0.35);
        this.scene.add(ambient);
    }

    initPrimaryVan() {
        this.primaryVanRig = this.heroBuilder.createVanRig('primary', { label: 'Armada MBG Aktif' });
        this.vehiclesGroup.add(this.primaryVanRig.root);
    }

    async loadPrimaryVanGlb() {
        const template = await this.heroBuilder.loadVanTemplate();
        if (!template || !this.primaryVanRig) return;
        this.vanGlbLoaded = true;
        this.primaryVanRig.attachTemplate(template);
        this.extraVanRigs.forEach(rig => rig.attachTemplate(template));
        this.syncContainerDataset(true);
        if (this.map) this.map.triggerRepaint();
    }

    syncContainerDataset(force = false) {
        if (!this.map) return;
        const now = performance.now();
        if (!force && now - this.lastDatasetSyncTs < 350) return;
        this.lastDatasetSyncTs = now;

        const el = this.map.getContainer();
        if (!el) return;
        el.dataset.mbg3dReady = this.hasValidMVP ? '1' : '0';
        el.dataset.mbg3dTier = this.tier.isLowTier ? 'mobile' : 'desktop';
        el.dataset.mbg3dDprMax = String(this.tier.maxDpr);
        el.dataset.mbg3dSppgCount = String(this.sppgRegistry.size);
        el.dataset.mbg3dSchoolCount = String(this.schoolRegistry.size);
        el.dataset.mbg3dTreeCount = String(this.urbanEnv?.treesMesh?.count || 0);
        el.dataset.mbg3dLampCount = String(this.urbanEnv?.streetLampsMesh?.count || 0);
        el.dataset.mbg3dTrafficCount = String(this.trafficAndRoute?.trafficVehicles?.length || 0);
        el.dataset.mbg3dRouteActive = this.trafficAndRoute?.primaryPoly ? '1' : '0';
        el.dataset.mbg3dTraversedActive = this.trafficAndRoute?.traversedMesh ? '1' : '0';
        el.dataset.mbg3dCongestionActive = this.trafficAndRoute?.congestionZone ? '1' : '0';
        el.dataset.mbg3dVanGlb = this.vanGlbLoaded ? '1' : '0';
        el.dataset.mbg3dVanVisible = this.vehicleVisible ? '1' : '0';
        el.dataset.mbg3dVanBraking = this.vehicleBraking ? '1' : '0';
    }

    setSimulationActive(active) {
        const next = Boolean(active);
        this.isSimulationRunning = next;
        if (next && this.map) {
            this.lastFrameTime = performance.now();
            this.map.triggerRepaint();
        }
    }

    setAmbientMotionEnabled(enabled) {
        this.ambientMotionEnabled = Boolean(enabled);
        if (this.ambientMotionEnabled && this.map) {
            this.lastFrameTime = performance.now();
            this.map.triggerRepaint();
        }
    }

    triggerSelectionPulse(durationMs = 1200) {
        this.selectionPulseUntil = performance.now() + durationMs;
        if (this.map) this.map.triggerRepaint();
    }

    syncSppgs(sppgs = []) {
        this.heroBuilder.initSharedResources();

        sppgs.forEach(sppg => {
            if (!sppg.latitude || !sppg.longitude) return;

            let entry = this.sppgRegistry.get(sppg.id);
            if (!entry) {
                const built = this.heroBuilder.createSppgInstance(sppg);
                this.sppgGroup.add(built.group);
                entry = {
                    sppg,
                    group: built.group,
                    haloMat: built.haloMat,
                    localPos: { x: 0, y: 0, z: 0 },
                };
                this.sppgRegistry.set(sppg.id, entry);
                this.haloEntries.push({ mat: built.haloMat, phase: this.haloEntries.length * 0.9 });
            } else {
                entry.sppg = sppg;
            }

            const pos = lngLatToLocalMeters(parseFloat(sppg.longitude), parseFloat(sppg.latitude), 0);
            entry.localPos = pos;
            entry.group.position.set(pos.x, 0, pos.z);
        });

        this.urbanEnv?.syncFacilitySites(
            Array.from(this.sppgRegistry.values()).map(e => ({ ...e.localPos, type: 'sppg', id: e.sppg.id })),
            Array.from(this.schoolRegistry.values()).map(e => ({ ...e.localPos, type: 'school', id: e.school.id }))
        );
        this.map?.triggerRepaint();
    }

    syncSchools(schools = []) {
        this.heroBuilder.initSharedResources();

        schools.forEach(school => {
            if (!school.latitude || !school.longitude) return;

            let entry = this.schoolRegistry.get(school.id);
            if (!entry) {
                const built = this.heroBuilder.createSchoolInstance(school);
                this.schoolsGroup.add(built.group);
                entry = {
                    school,
                    group: built.group,
                    haloMat: built.haloMat,
                    localPos: { x: 0, y: 0, z: 0 },
                };
                this.schoolRegistry.set(school.id, entry);
                this.haloEntries.push({ mat: built.haloMat, phase: Math.PI + this.haloEntries.length * 0.7 });
            } else {
                entry.school = school;
            }

            const pos = lngLatToLocalMeters(parseFloat(school.longitude), parseFloat(school.latitude), 0);
            entry.localPos = pos;
            entry.group.position.set(pos.x, 0, pos.z);
        });

        this.urbanEnv?.syncFacilitySites(
            Array.from(this.sppgRegistry.values()).map(e => ({ ...e.localPos, type: 'sppg', id: e.sppg.id })),
            Array.from(this.schoolRegistry.values()).map(e => ({ ...e.localPos, type: 'school', id: e.school.id }))
        );
        this.map?.triggerRepaint();
    }

    updateVehiclePosition(
        lng,
        lat,
        bearingDeg = 0,
        visible = true,
        snapBearing = false,
        options = {}
    ) {
        if (!this.primaryVanRig) return;

        this.vehicleLngLat = [lng, lat];
        this.vehicleVisible = Boolean(visible);
        this.primaryVanRig.root.visible = this.vehicleVisible;

        if (this.vehicleVisible) {
            this.vehicleLocalPos = lngLatToLocalMeters(lng, lat, 0);
            this.primaryVanRig.root.position.set(this.vehicleLocalPos.x, 0, this.vehicleLocalPos.z);

            const normalizedBearing = ((bearingDeg % 360) + 360) % 360;
            if (snapBearing) {
                this.currentBearing = normalizedBearing;
                this.targetBearing = normalizedBearing;
                this.vehicleSwayTarget = 0;
            } else {
                const delta = shortestAngleDelta(this.currentBearing, normalizedBearing);
                this.targetBearing = normalizedBearing;
                this.vehicleSwayTarget = Math.max(-0.06, Math.min(0.06, -delta * 0.0022));
            }

            if (options.braking !== undefined) {
                this.vehicleBraking = Boolean(options.braking);
            }
            if (options.meta) {
                this.primaryVanRig.pickTarget.data = options.meta;
            }
        } else {
            this.vehicleBraking = false;
            this.vehicleSwayTarget = 0;
        }

        if (this.map) {
            this.map.triggerRepaint();
        }
    }

    setVehicleBraking(isBraking) {
        const next = Boolean(isBraking);
        if (this.vehicleBraking !== next) {
            this.vehicleBraking = next;
            this.map?.triggerRepaint();
        }
    }

    /**
     * Zoom-adaptive scaling:
     *  - Zoom 16-19: van stays cleanly proportional to road lane & hero visibility (~1.45x - 2.05x)
     *  - Zoom 13-15: smoothly clamped scale so hero van & buildings stay clearly readable
     */
    computeZoomScale(zoom, kind = 'building') {
        const z = Math.max(12.0, Math.min(19.5, zoom));
        if (kind === 'van') {
            if (z >= 18.0) return 1.45;
            if (z >= 16.0) return 1.45 + ((18.0 - z) / 2.0) * 0.65; // 1.45 .. 2.10
            return Math.min(5.6, 2.10 * Math.pow(1.36, 16.0 - z));
        }
        // Facilities (SPPG & School)
        if (z >= 17.0) return 1.05;
        return Math.min(3.6, 1.05 * Math.pow(1.3, 17.0 - z));
    }

    /**
     * Exact pixel-accurate 3D raycasting against SPPG, School, and Van hero models
     * using inverse of the exact MapLibre*Local MVP matrix.
     */
    raycastPoint(screenPoint) {
        if (!this.map || !this.hasValidMVP || !screenPoint) return null;

        const canvas = this.map.getCanvas();
        const rect = canvas.getBoundingClientRect();
        if (!rect.width || !rect.height) return null;

        const ndcX = (screenPoint.x / rect.width) * 2 - 1;
        const ndcY = 1 - (screenPoint.y / rect.height) * 2;

        const det = this.lastMVPMatrix.determinant();
        if (Math.abs(det) < 1e-18) return null;

        const invMVP = this.lastMVPMatrix.clone().invert();
        const nearPt = new THREE.Vector3(ndcX, ndcY, -1).applyMatrix4(invMVP);
        const farPt = new THREE.Vector3(ndcX, ndcY, 1).applyMatrix4(invMVP);
        const rayDir = farPt.sub(nearPt).normalize();

        this.raycaster.ray.set(nearPt, rayDir);

        const targets = [];
        if (this.primaryVanRig?.root?.visible) targets.push(this.primaryVanRig.root);
        targets.push(this.sppgGroup, this.schoolsGroup);

        const hits = this.raycaster.intersectObjects(targets, true);
        for (const hit of hits) {
            const pick = hit.object?.userData?.pickTarget;
            if (pick) return pick;
        }
        return null;
    }

    render(gl, matrix) {
        if (!this.renderer || !this.map) return;

        const now = performance.now();
        const dt = this.isTabHidden ? 0 : Math.min(0.06, Math.max(0.001, (now - this.lastFrameTime) / 1000));
        this.lastFrameTime = now;
        this.animClockSec += dt;

        // Compute precision Float64 MVP: MapLibre matrix * Local-to-Mercator matrix
        this.lastMVPMatrix.fromArray(matrix).multiply(this.localToWorldMatrix);
        this.hasValidMVP = true;
        this.camera.projectionMatrix.copy(this.lastMVPMatrix);
        this.camera.matrixWorld.identity();
        this.camera.matrixWorldInverse.identity();

        const zoom = this.map.getZoom();
        const buildingScale = this.computeZoomScale(zoom, 'building');
        const vanScale = this.computeZoomScale(zoom, 'van');

        let needsNextFrame = this.isSimulationRunning || now < this.selectionPulseUntil;

        // 1. Scale SPPG & School hero facilities + gentle ground halo pulse
        this.sppgRegistry.forEach(entry => {
            entry.group.scale.setScalar(buildingScale);
        });
        this.schoolRegistry.forEach(entry => {
            entry.group.scale.setScalar(buildingScale);
        });

        // 2. Update primary MBG van steering, cornering sway & dynamic brake lights
        if (this.primaryVanRig && this.vehicleVisible) {
            const diff = shortestAngleDelta(this.currentBearing, this.targetBearing);
            if (Math.abs(diff) > 0.15) {
                const alpha = 1 - Math.exp(-12 * dt);
                this.currentBearing = (this.currentBearing + diff * alpha + 360) % 360;
                needsNextFrame = true;
            } else if (diff !== 0) {
                this.currentBearing = this.targetBearing;
            }

            this.primaryVanRig.root.scale.setScalar(vanScale);
            // +Z nose aligns to compass bearing B via rotation.y = (180 - B) deg
            this.primaryVanRig.root.rotation.y = ((180 - this.currentBearing) * Math.PI) / 180;
            this.primaryVanRig.setSway(this.isSimulationRunning ? this.vehicleSwayTarget : 0, dt);
            this.primaryVanRig.setBraking(this.vehicleBraking, dt);

            if (Math.abs(this.primaryVanRig.swayRad) > 0.002 && !this.isSimulationRunning) {
                needsNextFrame = true;
            }
        }

        // 3. Update Urban Props (instanced trees scale + high-zoom street lamps visibility)
        if (this.urbanEnv) {
            this.urbanEnv.updateThreeProps(zoom, buildingScale);
        }

        // 4. Update 3D Route Ribbon Chevrons, Floating Beacons & 3D Ambient Traffic
        let trafficNeedsFrame = false;
        if (this.trafficAndRoute) {
            trafficNeedsFrame = this.trafficAndRoute.update(dt, this.animClockSec, zoom, {
                ambientActive: this.ambientMotionEnabled && !this.isTabHidden,
                simulationActive: this.isSimulationRunning,
                vanScale,
            });
        }

        const animateHalos = needsNextFrame || trafficNeedsFrame;
        for (const halo of this.haloEntries) {
            halo.mat.opacity = animateHalos
                ? 0.30 + 0.18 * Math.sin(this.animClockSec * 2.2 + halo.phase)
                : 0.42;
        }

        // 5. Render Three.js scene with full WebGL state isolation
        this.renderer.resetState();
        this.renderer.render(this.scene, this.camera);
        this.renderer.resetState();

        if (typeof gl.bindVertexArray === 'function') {
            gl.bindVertexArray(null);
        }
        gl.bindBuffer(gl.ARRAY_BUFFER, null);
        gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, null);

        this.syncContainerDataset();

        // 6. Smart Frame Throttling: pause loop when hidden or completely idle;
        //    keep full 60fps during simulation & pulses, softly throttle idle mobile background traffic (~30fps).
        if (!this.isTabHidden && (needsNextFrame || trafficNeedsFrame)) {
            if (this.isLowTier && !needsNextFrame && trafficNeedsFrame) {
                if (!this.throttleTimerId) {
                    this.throttleTimerId = window.setTimeout(() => {
                        this.throttleTimerId = null;
                        if (!this.isTabHidden && this.map) {
                            this.map.triggerRepaint();
                        }
                    }, 34);
                }
            } else {
                this.map.triggerRepaint();
            }
        }
    }

    dispose() {
        this.isSimulationRunning = false;
        this.ambientMotionEnabled = false;
        if (this.throttleTimerId) {
            clearTimeout(this.throttleTimerId);
            this.throttleTimerId = null;
        }

        if (typeof document !== 'undefined') {
            document.removeEventListener('visibilitychange', this.boundOnVisibility);
        }

        this.urbanEnv?.disposeThreeProps?.();
        this.trafficAndRoute?.dispose?.();

        this.scene.traverse(obj => {
            // Preserve module-level cached GLB template geometries/materials
            let node = obj;
            while (node) {
                if (node.userData?.isSharedTemplate) return;
                node = node.parent;
            }
            if (obj.isMesh || obj.isInstancedMesh) {
                obj.geometry?.dispose?.();
                const mats = Array.isArray(obj.material) ? obj.material : [obj.material];
                mats.forEach(m => m?.dispose?.());
            }
        });

        this.heroBuilder.dispose();
        this.sppgRegistry.clear();
        this.schoolRegistry.clear();
        this.extraVanRigs.clear();
        this.haloEntries = [];

        this.renderer?.dispose?.();
        this.renderer = null;
        this.rendererContext = null;
        this.map = null;
        this.gl = null;
    }
}
