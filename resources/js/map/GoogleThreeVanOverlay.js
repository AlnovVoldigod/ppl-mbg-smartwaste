import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { resolveZoomAdaptiveVanScale, shortestAngleDelta } from './mbgMapLogic.js';

/**
 * Calibration constant for mbg-van.glb nose alignment (degrees).
 * Adjust if a custom .glb asset faces a different local axis.
 */
export const VAN_YAW_OFFSET_DEG = 0;

const VAN_MODEL_URL = '/models/mbg-van.glb';
let _cachedGltfPromise = null;

/**
 * Detect software WebGL (SwiftShader / llvmpipe) to safely decide whether to run
 * WebGLOverlayView or automatically degrade to the crisp rotating SVG fleet marker.
 */
function detectSoftwareWebGL() {
    try {
        const canvas = document.createElement('canvas');
        const gl = canvas.getContext('webgl2') || canvas.getContext('webgl');
        if (!gl) return true;
        const ext = gl.getExtension('WEBGL_debug_renderer_info');
        const rendererStr = String(gl.getParameter(ext ? ext.UNMASKED_RENDERER_WEBGL : gl.RENDERER) || '');
        gl.getExtension('WEBGL_lose_context')?.loseContext();
        return /SwiftShader|llvmpipe|softpipe|Software|Basic Render/i.test(rendererStr);
    } catch (_) {
        return true;
    }
}

/**
 * Load and cache /models/mbg-van.glb exactly once in memory.
 */
function loadCachedVanGltf() {
    if (!_cachedGltfPromise) {
        const loader = new GLTFLoader();
        _cachedGltfPromise = new Promise((resolve, reject) => {
            loader.load(VAN_MODEL_URL, gltf => resolve(gltf), undefined, err => reject(err));
        });
    }
    return _cachedGltfPromise;
}

/**
 * Normalize an external GLB model so it has realistic van proportions (~5.2m length),
 * is centered horizontally on X/Y, and sits flush on altitude z = 0 (Google Maps WebGL Z-up).
 */
function normalizeVanModelForZUp(rawScene) {
    const wrapper = new THREE.Group();
    const model = rawScene.clone(true);

    // Standard glTF is Y-up; rotate +90deg around X to convert to Google Maps WebGLOverlayView Z-up
    model.rotation.x = Math.PI / 2;
    model.updateMatrixWorld(true);

    const box = new THREE.Box3().setFromObject(model);
    const size = new THREE.Vector3();
    const center = new THREE.Vector3();
    box.getSize(size);
    box.getCenter(center);

    const maxHoriz = Math.max(size.x, size.y, 0.001);
    const targetLengthMeters = 5.4;
    const scaleFactor = targetLengthMeters / maxHoriz;

    model.scale.multiplyScalar(scaleFactor);
    model.updateMatrixWorld(true);

    const normBox = new THREE.Box3().setFromObject(model);
    const normCenter = new THREE.Vector3();
    normBox.getCenter(normCenter);

    model.position.x -= normCenter.x;
    model.position.y -= normCenter.y;
    model.position.z -= normBox.min.z; // Tires touch altitude = 0

    model.traverse(child => {
        if (child.isMesh && child.material) {
            child.castShadow = false;
            child.receiveShadow = false;
        }
    });

    wrapper.add(model);
    return wrapper;
}

/**
 * Composite 9-part procedural 3D MBG refrigerated delivery van (Z-up, grounded at z = 0)
 * used seamlessly if /models/mbg-van.glb is not yet uploaded on disk.
 */
function buildProceduralMbgVanZUp() {
    const group = new THREE.Group();

    const bodyMat = new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.45, metalness: 0.12 });
    const stripeMat = new THREE.MeshStandardMaterial({ color: 0x047857, roughness: 0.35, metalness: 0.15 });
    const cabMat = new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.38, metalness: 0.18 });
    const glassMat = new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.12, metalness: 0.35 });
    const wheelMat = new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.85, metalness: 0.05 });
    const rimMat = new THREE.MeshStandardMaterial({ color: 0xcbd5e1, roughness: 0.3, metalness: 0.7 });
    const lightMat = new THREE.MeshStandardMaterial({ color: 0xfef08a, emissive: 0xfef08a, emissiveIntensity: 0.45, roughness: 0.2 });
    const brakeMat = new THREE.MeshStandardMaterial({ color: 0xef4444, emissive: 0x991b1b, emissiveIntensity: 0.35, roughness: 0.25 });

    // Soft contact grounding shadow at z = 0.02
    const shadowGeo = new THREE.PlaneGeometry(2.5, 5.6);
    const shadowMat = new THREE.MeshBasicMaterial({ color: 0x0f172a, transparent: true, opacity: 0.28, depthWrite: false });
    const shadowMesh = new THREE.Mesh(shadowGeo, shadowMat);
    shadowMesh.position.set(0, 0, 0.02);
    group.add(shadowMesh);

    // 1. Primary cargo box (rear-center, +Y = forward North)
    const cargo = new THREE.Mesh(new THREE.BoxGeometry(2.05, 3.45, 1.95), bodyMat);
    cargo.position.set(0, -0.68, 1.45);
    group.add(cargo);

    // 2. Emerald MBG brand stripe wrap
    const stripe = new THREE.Mesh(new THREE.BoxGeometry(2.11, 3.48, 0.34), stripeMat);
    stripe.position.set(0, -0.68, 1.32);
    group.add(stripe);

    // 3. Refrigerated roof unit
    const chiller = new THREE.Mesh(new THREE.BoxGeometry(1.15, 0.85, 0.28), cabMat);
    chiller.position.set(0, 0.55, 2.55);
    group.add(chiller);

    // 4. Front cab (+Y forward)
    const cab = new THREE.Mesh(new THREE.BoxGeometry(1.92, 1.45, 1.52), cabMat);
    cab.position.set(0, 1.72, 1.24);
    group.add(cab);

    // 5. Windshield
    const windshield = new THREE.Mesh(new THREE.BoxGeometry(1.74, 0.16, 0.68), glassMat);
    windshield.position.set(0, 2.42, 1.56);
    windshield.rotation.x = -0.22;
    group.add(windshield);

    // 6. Front bumper & headlights
    const bumper = new THREE.Mesh(new THREE.BoxGeometry(2.0, 0.25, 0.34), wheelMat);
    bumper.position.set(0, 2.46, 0.58);
    group.add(bumper);

    [-0.65, 0.65].forEach(x => {
        const hl = new THREE.Mesh(new THREE.BoxGeometry(0.32, 0.08, 0.18), lightMat);
        hl.position.set(x, 2.46, 0.94);
        group.add(hl);

        const tl = new THREE.Mesh(new THREE.BoxGeometry(0.28, 0.08, 0.2), brakeMat);
        tl.position.set(x, -2.42, 0.88);
        tl.name = 'mbg-brake-light';
        group.add(tl);
    });

    // 7. Four grounded wheels (radius = 0.42 => center z = 0.42 so bottom rests at z = 0)
    const wheelGeo = new THREE.CylinderGeometry(0.42, 0.42, 0.26, 16);
    wheelGeo.rotateZ(Math.PI / 2);
    const rimGeo = new THREE.CylinderGeometry(0.22, 0.22, 0.28, 12);
    rimGeo.rotateZ(Math.PI / 2);

    [
        [-0.95, 1.55],
        [0.95, 1.55],
        [-0.95, -1.45],
        [0.95, -1.45],
    ].forEach(([wx, wy]) => {
        const w = new THREE.Mesh(wheelGeo, wheelMat);
        w.position.set(wx, wy, 0.42);
        group.add(w);

        const r = new THREE.Mesh(rimGeo, rimMat);
        r.position.set(wx, wy, 0.42);
        group.add(r);
    });

    return group;
}

/**
 * Graceful fallback rotating SVG van marker using google.maps.OverlayView
 * (ZERO deprecated google.maps.Marker usage; crisp on raster/mobile/software-WebGL).
 */
function createSvgFallbackVanOverlay(map, googleMaps) {
    class SvgVanOverlay extends googleMaps.OverlayView {
        constructor() {
            super();
            this.position = null;
            this.bearing = 0;
            this.visible = false;
            this.braking = false;
            this.div = null;
            this.rotEl = null;
            this.brakeEl = null;
        }

        onAdd() {
            const div = document.createElement('div');
            div.style.position = 'absolute';
            div.style.pointerEvents = 'none';
            div.style.transform = 'translate(-50%, -50%)';
            div.style.display = this.visible ? 'block' : 'none';
            div.style.zIndex = '45';
            div.setAttribute('data-mbg-van-fallback', 'true');
            div.innerHTML = `
                <div data-van-rot style="width:40px;height:40px;display:flex;align-items:center;justify-content:center;transition:transform 120ms linear;filter:drop-shadow(0 4px 8px rgba(15,23,42,0.32));">
                    <svg width="34" height="34" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Armada MBG">
                        <rect x="9" y="4" width="18" height="28" rx="5" fill="#FFFFFF" stroke="#047857" stroke-width="2.2"/>
                        <rect x="11" y="13" width="14" height="15" rx="2" fill="#ECFDF5" stroke="#047857" stroke-width="1.2"/>
                        <path d="M12 10.5C12 8.8 13.3 7.5 15 7.5H21C22.7 7.5 24 8.8 24 10.5V12H12V10.5Z" fill="#0F172A"/>
                        <rect x="13" y="18" width="10" height="3" rx="1.5" fill="#047857"/>
                        <circle cx="13" cy="5.5" r="1.4" fill="#FDE047"/>
                        <circle cx="23" cy="5.5" r="1.4" fill="#FDE047"/>
                        <rect data-van-brake x="11" y="30" width="14" height="2.2" rx="1" fill="#DC2626" opacity="0.35"/>
                    </svg>
                </div>
            `;
            this.div = div;
            this.rotEl = div.querySelector('[data-van-rot]');
            this.brakeEl = div.querySelector('[data-van-brake]');
            const panes = this.getPanes();
            panes?.overlayMouseTarget?.appendChild(div);
        }

        draw() {
            if (!this.div || !this.position || !this.visible) {
                if (this.div) this.div.style.display = 'none';
                return;
            }
            const proj = this.getProjection();
            if (!proj) return;
            const pt = proj.fromLatLngToDivPixel(new googleMaps.LatLng(this.position.lat, this.position.lng));
            if (!pt) return;
            this.div.style.display = 'block';
            this.div.style.left = `${pt.x}px`;
            this.div.style.top = `${pt.y}px`;
            if (this.rotEl) {
                this.rotEl.style.transform = `rotate(${this.bearing.toFixed(1)}deg)`;
            }
            if (this.brakeEl) {
                this.brakeEl.setAttribute('opacity', this.braking ? '1' : '0.35');
            }
        }

        onRemove() {
            if (this.div?.parentNode) {
                this.div.parentNode.removeChild(this.div);
            }
            this.div = null;
        }

        sync(lat, lng, bearing, visible, braking) {
            this.position = { lat, lng };
            this.bearing = bearing;
            this.visible = Boolean(visible);
            this.braking = Boolean(braking);
            this.draw();
        }
    }

    const overlay = new SvgVanOverlay();
    overlay.setMap(map);
    return overlay;
}

/**
 * Google Maps WebGLOverlayView + Three.js 3D MBG Van Overlay with automatic
 * on-demand rendering and graceful raster/low-end GPU SVG fallback.
 */
export class GoogleThreeVanOverlay {
    constructor(mapEngine, options = {}) {
        this.mapEngine = mapEngine;
        this.availableModels = options.availableModels || { van: false };
        this.isVectorMode = Boolean(mapEngine?.isVectorMap?.());
        this.isSoftwareGl = detectSoftwareWebGL();
        this.useWebGL = false;

        this.visible = false;
        this.lat = -7.2892;
        this.lng = 112.7344;
        this.currentBearing = 0;
        this.targetBearing = 0;
        this.braking = false;
        this.simulationActive = false;

        // Three.js WebGL state (pre-allocated math objects for zero GC in onDraw)
        this.webglOverlay = null;
        this.scene = null;
        this.camera = null;
        this.renderer = null;
        this.vanRoot = null;
        this._projMatrix = new THREE.Matrix4();
        this._cameraListeners = [];

        // Fallback rotating SVG marker
        this.svgOverlay = null;

        this._init();
    }

    _init() {
        const map = this.mapEngine?.getMap?.();
        const gMaps = window.google?.maps;
        if (!map || !gMaps) return;

        // Always keep SVG overlay ready if WebGLOverlayView is unavailable (raster mode, no Map ID, or software WebGL)
        const canAttachWebGL =
            this.isVectorMode &&
            !this.isSoftwareGl &&
            typeof gMaps.WebGLOverlayView === 'function';

        if (!canAttachWebGL) {
            this.useWebGL = false;
            this.svgOverlay = createSvgFallbackVanOverlay(map, gMaps);
            return;
        }

        try {
            this.useWebGL = true;
            const overlay = new gMaps.WebGLOverlayView();
            this.webglOverlay = overlay;

            overlay.onAdd = () => {
                this.scene = new THREE.Scene();
                this.camera = new THREE.PerspectiveCamera();

                // Warm sunlight key + cool sky/ground Hemisphere fill
                const hemi = new THREE.HemisphereLight(0xe0f2fe, 0x334155, 1.15);
                this.scene.add(hemi);

                const sun = new THREE.DirectionalLight(0xfffbeb, 1.35);
                sun.position.set(40, -60, 120);
                this.scene.add(sun);

                this.vanRoot = new THREE.Group();
                this.vanRoot.visible = this.visible;
                this.scene.add(this.vanRoot);

                const attachProcedural = () => {
                    if (!this.vanRoot) return;
                    this.vanRoot.clear();
                    this.vanRoot.add(buildProceduralMbgVanZUp());
                    this.requestRedraw();
                };

                if (this.availableModels.van) {
                    loadCachedVanGltf()
                        .then(gltf => {
                            if (!this.vanRoot) return;
                            this.vanRoot.clear();
                            this.vanRoot.add(normalizeVanModelForZUp(gltf.scene));
                            this.requestRedraw();
                        })
                        .catch(() => attachProcedural());
                } else {
                    attachProcedural();
                }
            };

            overlay.onContextRestored = ({ gl }) => {
                this.renderer = new THREE.WebGLRenderer({
                    canvas: gl.canvas,
                    context: gl,
                    ...gl.getContextAttributes(),
                });
                this.renderer.autoClear = false;
                this.renderer.outputColorSpace = THREE.SRGBColorSpace;
                this.renderer.toneMapping = THREE.ACESFilmicToneMapping;
                this.renderer.toneMappingExposure = 1.08;
                this.requestRedraw();
            };

            overlay.onDraw = ({ transformer }) => {
                if (!this.renderer || !this.scene || !this.camera || !this.vanRoot) return;

                if (!this.visible) {
                    this.renderer.resetState();
                    return;
                }

                // Shortest-angle smoothing
                const delta = shortestAngleDelta(this.currentBearing, this.targetBearing);
                this.currentBearing = (this.currentBearing + delta * 0.35 + 360) % 360;

                const zoom = map.getZoom?.() ?? 15;
                const s = resolveZoomAdaptiveVanScale(zoom);
                const yawRad = -((this.currentBearing + VAN_YAW_OFFSET_DEG) * Math.PI) / 180;

                this.vanRoot.visible = true;
                this.vanRoot.rotation.set(0, 0, yawRad);
                this.vanRoot.scale.set(s, s, s);

                // Update brake emissive glow on procedural lights if present
                this.vanRoot.traverse(child => {
                    if (child.name === 'mbg-brake-light' && child.material) {
                        child.material.emissiveIntensity = this.braking ? 1.4 : 0.35;
                    }
                });

                const matrix = transformer.fromLatLngAltitude({
                    lat: this.lat,
                    lng: this.lng,
                    altitude: 0,
                });
                this._projMatrix.fromArray(matrix);
                this.camera.projectionMatrix.copy(this._projMatrix);

                this.renderer.render(this.scene, this.camera);
                this.renderer.resetState();

                // On-demand redraw ONLY while bearing is still settling or simulation is actively running
                if (this.simulationActive || Math.abs(delta) > 0.35) {
                    overlay.requestRedraw();
                }
            };

            overlay.onContextLost = () => {
                this.renderer?.dispose();
                this.renderer = null;
            };

            overlay.onRemove = () => {
                this._disposeThreeScene();
            };

            overlay.setMap(map);

            // On-demand redraw when camera changes
            ['zoom_changed', 'tilt_changed', 'heading_changed', 'center_changed'].forEach(evt => {
                const l = map.addListener(evt, () => {
                    if (this.visible) this.requestRedraw();
                });
                this._cameraListeners.push(l);
            });
        } catch (err) {
            console.warn('WebGLOverlayView unavailable, falling back to rotating SVG fleet marker:', err);
            this.useWebGL = false;
            this.webglOverlay = null;
            this.svgOverlay = createSvgFallbackVanOverlay(map, gMaps);
        }
    }

    requestRedraw() {
        if (this.useWebGL && this.webglOverlay) {
            this.webglOverlay.requestRedraw();
        }
    }

    setSimulationActive(active) {
        this.simulationActive = Boolean(active);
        if (this.simulationActive && this.visible) {
            this.requestRedraw();
        }
    }

    setVehicleBraking(braking) {
        this.braking = Boolean(braking);
        if (this.svgOverlay) {
            this.svgOverlay.sync(this.lat, this.lng, this.currentBearing, this.visible, this.braking);
        }
        if (this.visible) this.requestRedraw();
    }

    /**
     * Update MBG delivery van geographic coordinates & bearing.
     * Coordinates follow [lng, lat] order to match SimulationController.
     */
    updateVehiclePosition(lng, lat, bearing = 0, visible = true, instant = false, opts = {}) {
        this.lng = Number(lng);
        this.lat = Number(lat);
        this.visible = Boolean(visible);
        this.targetBearing = Number.isFinite(bearing) ? bearing : this.targetBearing;
        if (instant) {
            this.currentBearing = this.targetBearing;
        }
        if (typeof opts.braking === 'boolean') {
            this.braking = opts.braking;
        }

        if (this.useWebGL && this.webglOverlay) {
            if (this.vanRoot) this.vanRoot.visible = this.visible;
            this.webglOverlay.requestRedraw();
        } else if (this.svgOverlay) {
            const delta = shortestAngleDelta(this.currentBearing, this.targetBearing);
            this.currentBearing = instant
                ? this.targetBearing
                : (this.currentBearing + delta * 0.45 + 360) % 360;
            this.svgOverlay.sync(this.lat, this.lng, this.currentBearing, this.visible, this.braking);
        }
    }

    _disposeThreeScene() {
        if (this.scene) {
            this.scene.traverse(obj => {
                if (obj.geometry) obj.geometry.dispose();
                if (obj.material) {
                    if (Array.isArray(obj.material)) obj.material.forEach(m => m.dispose());
                    else obj.material.dispose();
                }
            });
        }
        this.renderer?.dispose();
        this.renderer = null;
        this.scene = null;
        this.camera = null;
        this.vanRoot = null;
    }

    dispose() {
        this._cameraListeners.forEach(l => l?.remove?.());
        this._cameraListeners = [];
        if (this.webglOverlay) {
            this.webglOverlay.setMap(null);
            this.webglOverlay = null;
        }
        if (this.svgOverlay) {
            this.svgOverlay.setMap(null);
            this.svgOverlay = null;
        }
        this._disposeThreeScene();
    }
}
