import * as THREE from 'three';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';

/**
 * Calibration constant if /models/mbg-van.glb nose points along another horizontal axis.
 * Set to 0, 90, -90, or 180 degrees to align nose cleanly with road direction (+Z local).
 */
export const VAN_YAW_OFFSET_DEG = 0;

const VAN_MODEL_URL = '/models/mbg-van.glb';
const VAN_TARGET_LENGTH_M = 5.6;
const VAN_GROUND_Y = 0.05;

/**
 * Module-level GLB memory cache so /models/mbg-van.glb is fetched & parsed strictly ONCE
 * across component mounts, multiple fleet clones, and map style switches.
 */
const GLB_TEMPLATE_CACHE = new Map();
const GLB_INFLIGHT_CACHE = new Map();

function tagPickTarget(object3d, pickTarget) {
    object3d.traverse(obj => {
        if (obj.isMesh) {
            obj.frustumCulled = false;
            obj.userData.pickTarget = pickTarget;
        }
    });
    return object3d;
}

/**
 * Builds and manages all Hero 3D assets in native Three.js Y-up local meter space:
 *  1. Delivery Fleet (/models/mbg-van.glb cached 1x + cloned, auto-normalized, grounded at y=0.05,
 *     contact shadow, dynamic headlights & brake lights, subtle cornering sway).
 *  2. SPPG Facilities (procedural PBR + CanvasTexture, ZERO fetch to sppg-facility.glb).
 *  3. School Buildings (procedural PBR + CanvasTexture, ZERO fetch to school-building.glb).
 */
export class HeroAssetsBuilder {
    constructor(options = {}) {
        this.config = options.config || {};
        this.gltfLoader = new GLTFLoader();
        this.textures = {};
        this.sharedMaterials = {};
        this.sharedGeometries = {};
        this.texturesReady = false;
    }

    initSharedResources() {
        if (this.texturesReady) return;
        this.texturesReady = true;

        this.textures.contactShadow = this.makeRadialGlowTexture(
            'rgba(15, 23, 42, 0.54)',
            'rgba(15, 23, 42, 0.24)',
            'rgba(15, 23, 42, 0)'
        );
        this.textures.headlightGlow = this.makeRadialGlowTexture(
            'rgba(254, 249, 195, 0.92)',
            'rgba(254, 240, 138, 0.35)',
            'rgba(254, 240, 138, 0)'
        );
        this.textures.brakeGlow = this.makeRadialGlowTexture(
            'rgba(239, 68, 68, 0.96)',
            'rgba(220, 38, 38, 0.42)',
            'rgba(220, 38, 38, 0)'
        );

        this.textures.sppgWall = this.makePanelWallTexture();
        this.textures.sppgPlinth = this.makeParkingPlinthTexture();
        this.textures.sppgRoof = this.makeCorrugatedTexture('#047857', '#065F46', 20);
        this.textures.shutterDoor = this.makeShutterTexture();
        this.textures.solarPanel = this.makeSolarPanelTexture();

        this.textures.schoolCourtyard = this.makeSchoolCourtyardTexture();
        this.textures.schoolFacade = this.makeSchoolFacadeTexture();
        this.textures.schoolRoof = this.makeRoofTileTexture('#B45309', '#C2410C', '#9A3412');

        // Shared PBR materials for SPPG
        this.sharedMaterials.sppgPlinth = new THREE.MeshStandardMaterial({
            map: this.textures.sppgPlinth,
            roughness: 0.78,
            metalness: 0.04,
        });
        this.sharedMaterials.sppgWall = new THREE.MeshStandardMaterial({
            map: this.textures.sppgWall,
            roughness: 0.42,
            metalness: 0.06,
        });
        this.sharedMaterials.sppgTrim = new THREE.MeshStandardMaterial({
            color: 0x047857,
            roughness: 0.34,
            metalness: 0.14,
        });
        this.sharedMaterials.sppgRoof = new THREE.MeshStandardMaterial({
            map: this.textures.sppgRoof,
            roughness: 0.36,
            metalness: 0.24,
        });
        this.sharedMaterials.sppgCanopy = new THREE.MeshStandardMaterial({
            color: 0x065f46,
            roughness: 0.34,
            metalness: 0.2,
        });
        this.sharedMaterials.shutter = new THREE.MeshStandardMaterial({
            map: this.textures.shutterDoor,
            roughness: 0.34,
            metalness: 0.56,
        });
        this.sharedMaterials.solar = new THREE.MeshStandardMaterial({
            map: this.textures.solarPanel,
            roughness: 0.14,
            metalness: 0.72,
        });
        this.sharedMaterials.steel = new THREE.MeshStandardMaterial({
            color: 0xcbd5e1,
            roughness: 0.24,
            metalness: 0.82,
        });

        // Shared PBR materials for Schools
        this.sharedMaterials.schoolYard = new THREE.MeshStandardMaterial({
            map: this.textures.schoolCourtyard,
            roughness: 0.84,
            metalness: 0.02,
        });
        this.sharedMaterials.schoolFacade = new THREE.MeshStandardMaterial({
            map: this.textures.schoolFacade,
            roughness: 0.44,
            metalness: 0.1,
        });
        this.sharedMaterials.schoolWallPlain = new THREE.MeshStandardMaterial({
            color: 0xf8fafc,
            roughness: 0.5,
            metalness: 0.04,
        });
        this.sharedMaterials.schoolRoof = new THREE.MeshStandardMaterial({
            map: this.textures.schoolRoof,
            roughness: 0.54,
            metalness: 0.08,
        });
        this.sharedMaterials.schoolRidge = new THREE.MeshStandardMaterial({
            color: 0x475569,
            roughness: 0.48,
            metalness: 0.12,
        });
        this.sharedMaterials.schoolPortico = new THREE.MeshStandardMaterial({
            color: 0x0284c7,
            roughness: 0.34,
            metalness: 0.16,
        });
        this.sharedMaterials.flagRed = new THREE.MeshStandardMaterial({
            color: 0xdc2626,
            roughness: 0.55,
            side: THREE.DoubleSide,
        });
        this.sharedMaterials.flagWhite = new THREE.MeshStandardMaterial({
            color: 0xffffff,
            roughness: 0.55,
            side: THREE.DoubleSide,
        });

        this.sharedMaterials.contactShadow = new THREE.MeshBasicMaterial({
            map: this.textures.contactShadow,
            transparent: true,
            opacity: 0.72,
            depthWrite: false,
            polygonOffset: true,
            polygonOffsetFactor: -1,
            polygonOffsetUnits: -1,
        });

        this.sharedMaterials.vanShadow = new THREE.MeshBasicMaterial({
            map: this.textures.contactShadow,
            transparent: true,
            opacity: 0.78,
            depthWrite: false,
            polygonOffset: true,
            polygonOffsetFactor: -1,
            polygonOffsetUnits: -1,
        });

        // Shared geometries for facilities
        const roofShape = new THREE.Shape();
        roofShape.moveTo(-7.4, 0);
        roofShape.lineTo(7.4, 0);
        roofShape.lineTo(0, 3.6);
        roofShape.closePath();
        const sppgRoofGeo = new THREE.ExtrudeGeometry(roofShape, { depth: 22.0, bevelEnabled: false });
        sppgRoofGeo.rotateY(Math.PI / 2);
        sppgRoofGeo.translate(-11.0, 8.15, -1.6);
        this.sharedGeometries.sppgRoof = sppgRoofGeo;

        this.sharedGeometries.schoolMainRoof = this.createHippedRoofGeometry(24.8, 3.8, 9.8, 14.8, false);
        this.sharedGeometries.schoolSideRoof = this.createHippedRoofGeometry(9.2, 2.0, 11.4, 3.4, true);
    }

    makeRadialGlowTexture(innerColor, midColor, outerColor) {
        const canvas = document.createElement('canvas');
        canvas.width = 128;
        canvas.height = 128;
        const ctx = canvas.getContext('2d');
        const grad = ctx.createRadialGradient(64, 64, 4, 64, 64, 60);
        grad.addColorStop(0, innerColor);
        grad.addColorStop(0.48, midColor);
        grad.addColorStop(1, outerColor);
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, 128, 128);
        const tex = new THREE.CanvasTexture(canvas);
        tex.colorSpace = THREE.SRGBColorSpace;
        return tex;
    }

    makePanelWallTexture() {
        const canvas = document.createElement('canvas');
        canvas.width = 256;
        canvas.height = 256;
        const ctx = canvas.getContext('2d');

        ctx.fillStyle = '#F8FAFC';
        ctx.fillRect(0, 0, 256, 256);

        // Crisp vertical insulated cladding ribs
        ctx.strokeStyle = '#E2E8F0';
        ctx.lineWidth = 2;
        for (let x = 0; x <= 256; x += 32) {
            ctx.beginPath();
            ctx.moveTo(x, 0);
            ctx.lineTo(x, 256);
            ctx.stroke();
        }

        // Horizontal panel seam
        ctx.strokeStyle = '#CBD5E1';
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        ctx.moveTo(0, 134);
        ctx.lineTo(256, 134);
        ctx.stroke();

        // Architectural emerald accent fascia stripe
        ctx.fillStyle = '#047857';
        ctx.fillRect(0, 14, 256, 12);

        // Subtle high clerestory windows
        ctx.fillStyle = '#334155';
        for (let x = 18; x < 240; x += 64) {
            ctx.fillRect(x, 42, 42, 26);
            ctx.fillStyle = '#BAE6FD';
            ctx.fillRect(x + 3, 45, 36, 20);
            ctx.fillStyle = '#334155';
        }

        const tex = new THREE.CanvasTexture(canvas);
        tex.colorSpace = THREE.SRGBColorSpace;
        tex.wrapS = THREE.RepeatWrapping;
        return tex;
    }

    makeParkingPlinthTexture() {
        const canvas = document.createElement('canvas');
        canvas.width = 512;
        canvas.height = 512;
        const ctx = canvas.getContext('2d');

        ctx.fillStyle = '#E2E8F0';
        ctx.fillRect(0, 0, 512, 512);

        // Concrete slab expansion grid
        ctx.strokeStyle = '#CBD5E1';
        ctx.lineWidth = 2;
        for (let i = 0; i <= 512; i += 64) {
            ctx.beginPath();
            ctx.moveTo(i, 0);
            ctx.lineTo(i, 512);
            ctx.stroke();
            ctx.beginPath();
            ctx.moveTo(0, i);
            ctx.lineTo(512, i);
            ctx.stroke();
        }

        // Loading dock apron & safety bay lines
        ctx.fillStyle = '#F8FAFC';
        [148, 256, 364].forEach(x => {
            ctx.fillRect(x - 3, 364, 6, 126);
        });

        // Emerald safety boundary stripe
        ctx.fillStyle = '#047857';
        ctx.fillRect(92, 348, 328, 9);

        // Subtle zebra safety markings at bay entrance
        ctx.fillStyle = '#F59E0B';
        for (let x = 110; x < 395; x += 28) {
            ctx.fillRect(x, 476, 14, 10);
        }

        const tex = new THREE.CanvasTexture(canvas);
        tex.colorSpace = THREE.SRGBColorSpace;
        return tex;
    }

    makeCorrugatedTexture(baseColor, ribColor, count) {
        const canvas = document.createElement('canvas');
        canvas.width = 256;
        canvas.height = 256;
        const ctx = canvas.getContext('2d');

        ctx.fillStyle = baseColor;
        ctx.fillRect(0, 0, 256, 256);

        const step = 256 / count;
        for (let i = 0; i < count; i++) {
            ctx.fillStyle = ribColor;
            ctx.fillRect(i * step, 0, step * 0.42, 256);
            ctx.fillStyle = 'rgba(255,255,255,0.12)';
            ctx.fillRect(i * step + step * 0.42, 0, step * 0.16, 256);
        }

        const tex = new THREE.CanvasTexture(canvas);
        tex.colorSpace = THREE.SRGBColorSpace;
        tex.wrapS = THREE.RepeatWrapping;
        tex.wrapT = THREE.RepeatWrapping;
        return tex;
    }

    makeRoofTileTexture(baseColor, warmHighlight, grooveColor) {
        const canvas = document.createElement('canvas');
        canvas.width = 256;
        canvas.height = 256;
        const ctx = canvas.getContext('2d');

        ctx.fillStyle = baseColor;
        ctx.fillRect(0, 0, 256, 256);

        // Horizontal terracotta tile courses
        for (let y = 0; y < 256; y += 22) {
            ctx.fillStyle = grooveColor;
            ctx.fillRect(0, y, 256, 3);
            ctx.fillStyle = warmHighlight;
            ctx.fillRect(0, y + 3, 256, 5);
        }
        // Vertical tile ribs
        for (let x = 0; x < 256; x += 18) {
            ctx.fillStyle = 'rgba(15, 23, 42, 0.12)';
            ctx.fillRect(x, 0, 2, 256);
            ctx.fillStyle = 'rgba(255, 255, 255, 0.08)';
            ctx.fillRect(x + 2, 0, 2, 256);
        }

        const tex = new THREE.CanvasTexture(canvas);
        tex.colorSpace = THREE.SRGBColorSpace;
        tex.wrapS = THREE.RepeatWrapping;
        tex.wrapT = THREE.RepeatWrapping;
        return tex;
    }

    makeShutterTexture() {
        const canvas = document.createElement('canvas');
        canvas.width = 256;
        canvas.height = 256;
        const ctx = canvas.getContext('2d');

        ctx.fillStyle = '#64748B';
        ctx.fillRect(0, 0, 256, 256);

        for (let y = 0; y < 256; y += 14) {
            ctx.fillStyle = '#475569';
            ctx.fillRect(0, y, 256, 5);
            ctx.fillStyle = '#94A3B8';
            ctx.fillRect(0, y + 5, 256, 2);
        }

        ctx.strokeStyle = '#334155';
        ctx.lineWidth = 14;
        ctx.strokeRect(0, 0, 256, 256);

        const tex = new THREE.CanvasTexture(canvas);
        tex.colorSpace = THREE.SRGBColorSpace;
        return tex;
    }

    makeSolarPanelTexture() {
        const canvas = document.createElement('canvas');
        canvas.width = 256;
        canvas.height = 256;
        const ctx = canvas.getContext('2d');

        ctx.fillStyle = '#0F172A';
        ctx.fillRect(0, 0, 256, 256);

        ctx.fillStyle = '#1E3A8A';
        const pad = 10;
        ctx.fillRect(pad, pad, 256 - pad * 2, 256 - pad * 2);

        ctx.strokeStyle = 'rgba(147, 197, 253, 0.6)';
        ctx.lineWidth = 2;
        for (let x = 16; x < 246; x += 38) {
            ctx.beginPath();
            ctx.moveTo(x, pad);
            ctx.lineTo(x, 256 - pad);
            ctx.stroke();
        }
        for (let y = 16; y < 246; y += 38) {
            ctx.beginPath();
            ctx.moveTo(pad, y);
            ctx.lineTo(256 - pad, y);
            ctx.stroke();
        }

        const tex = new THREE.CanvasTexture(canvas);
        tex.colorSpace = THREE.SRGBColorSpace;
        return tex;
    }

    makeSchoolCourtyardTexture() {
        const canvas = document.createElement('canvas');
        canvas.width = 512;
        canvas.height = 512;
        const ctx = canvas.getContext('2d');

        ctx.fillStyle = '#E2E8F0';
        ctx.fillRect(0, 0, 512, 512);

        // Central walkway
        ctx.fillStyle = '#CBD5E1';
        ctx.fillRect(216, 260, 80, 232);

        // Courtyard assembly court markings
        ctx.strokeStyle = '#94A3B8';
        ctx.lineWidth = 2;
        ctx.strokeRect(110, 286, 292, 108);

        // Front lawn beds
        ctx.fillStyle = '#15803D';
        ctx.fillRect(36, 412, 152, 66);
        ctx.fillRect(324, 412, 152, 66);

        ctx.strokeStyle = '#94A3B8';
        ctx.lineWidth = 3;
        ctx.strokeRect(36, 412, 152, 66);
        ctx.strokeRect(324, 412, 152, 66);

        const tex = new THREE.CanvasTexture(canvas);
        tex.colorSpace = THREE.SRGBColorSpace;
        return tex;
    }

    makeSchoolFacadeTexture() {
        const canvas = document.createElement('canvas');
        canvas.width = 512;
        canvas.height = 256;
        const ctx = canvas.getContext('2d');

        // Off-white plaster walls
        ctx.fillStyle = '#F8FAFC';
        ctx.fillRect(0, 0, 512, 256);

        // Inter-floor architectural slab band & plinth skirting
        ctx.fillStyle = '#E2E8F0';
        ctx.fillRect(0, 124, 512, 12);
        ctx.fillStyle = '#CBD5E1';
        ctx.fillRect(0, 240, 512, 16);

        const cols = 6;
        const margin = 24;
        const colW = (512 - margin * 2) / cols;

        [22, 148].forEach((rowY, floorIdx) => {
            for (let c = 0; c < cols; c++) {
                const wx = margin + c * colW + 9;
                const ww = colW - 18;
                const wh = 72;

                // Main double-glass entrance door on ground floor
                if (floorIdx === 1 && c === 3) {
                    ctx.fillStyle = '#1E293B';
                    ctx.fillRect(wx - 4, rowY + 4, ww + 8, 98);
                    ctx.fillStyle = '#60A5FA';
                    ctx.fillRect(wx + 2, rowY + 10, ww / 2 - 4, 86);
                    ctx.fillRect(wx + ww / 2 + 2, rowY + 10, ww / 2 - 4, 86);
                    ctx.fillStyle = 'rgba(255,255,255,0.35)';
                    ctx.fillRect(wx + 5, rowY + 14, 6, 74);
                    ctx.fillRect(wx + ww / 2 + 5, rowY + 14, 6, 74);
                    continue;
                }

                // Reflective blue-slate classroom windows with crisp mullions
                ctx.fillStyle = '#334155';
                ctx.fillRect(wx, rowY, ww, wh);
                ctx.fillStyle = '#93C5FD';
                ctx.fillRect(wx + 4, rowY + 4, ww / 2 - 6, wh - 8);
                ctx.fillRect(wx + ww / 2 + 2, rowY + 4, ww / 2 - 6, wh - 8);

                // Subtle daylight sky reflection streak
                ctx.fillStyle = 'rgba(248, 250, 252, 0.42)';
                ctx.fillRect(wx + 6, rowY + 6, ww / 2 - 12, 18);
                ctx.fillRect(wx + ww / 2 + 4, rowY + 6, ww / 2 - 12, 18);

                // Window sill
                ctx.fillStyle = '#94A3B8';
                ctx.fillRect(wx - 3, rowY + wh, ww + 6, 5);
            }
        });

        const tex = new THREE.CanvasTexture(canvas);
        tex.colorSpace = THREE.SRGBColorSpace;
        return tex;
    }

    createHippedRoofGeometry(width, height, depth, ridgeLen, ridgeAlongZ = false) {
        const hw = width / 2;
        const hd = depth / 2;
        const hr = Math.max(0.2, ridgeLen / 2);

        const fl = [-hw, 0, hd];
        const fr = [hw, 0, hd];
        const br = [hw, 0, -hd];
        const bl = [-hw, 0, -hd];

        const pos = [];
        const uvs = [];
        const addTri = (a, b, c, ua, ub, uc) => {
            pos.push(...a, ...b, ...c);
            uvs.push(...ua, ...ub, ...uc);
        };

        if (!ridgeAlongZ) {
            const rl = [-hr, height, 0];
            const rr = [hr, height, 0];
            addTri(fl, fr, rr, [0, 0], [2, 0], [1.6, 1]);
            addTri(fl, rr, rl, [0, 0], [1.6, 1], [0.4, 1]);
            addTri(br, bl, rl, [0, 0], [2, 0], [1.6, 1]);
            addTri(br, rl, rr, [0, 0], [1.6, 1], [0.4, 1]);
            addTri(fr, br, rr, [0, 0], [1, 0], [0.5, 1]);
            addTri(bl, fl, rl, [0, 0], [1, 0], [0.5, 1]);
            addTri(fl, bl, br, [0, 0], [0, 1], [1, 1]);
            addTri(fl, br, fr, [0, 0], [1, 1], [1, 0]);
        } else {
            const rf = [0, height, hr];
            const rb = [0, height, -hr];
            addTri(fr, br, rb, [0, 0], [2, 0], [1.6, 1]);
            addTri(fr, rb, rf, [0, 0], [1.6, 1], [0.4, 1]);
            addTri(bl, fl, rf, [0, 0], [2, 0], [1.6, 1]);
            addTri(bl, rf, rb, [0, 0], [1.6, 1], [0.4, 1]);
            addTri(fl, fr, rf, [0, 0], [1, 0], [0.5, 1]);
            addTri(br, bl, rb, [0, 0], [1, 0], [0.5, 1]);
            addTri(fl, bl, br, [0, 0], [0, 1], [1, 1]);
            addTri(fl, br, fr, [0, 0], [1, 1], [1, 0]);
        }

        const geo = new THREE.BufferGeometry();
        geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
        geo.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
        geo.computeVertexNormals();
        return geo;
    }

    createContactShadowPlane(width, depth, material, yOffset = 0.03) {
        const mesh = new THREE.Mesh(new THREE.PlaneGeometry(width, depth), material);
        mesh.rotation.x = -Math.PI / 2;
        mesh.position.y = yOffset;
        mesh.frustumCulled = false;
        return mesh;
    }

    /**
     * Build SPPG 3D Facility (procedural PBR + CanvasTexture, Y-up local meters).
     * Never fetches sppg-facility.glb.
     */
    createSppgInstance(sppg) {
        this.initSharedResources();
        const group = new THREE.Group();
        const m = this.sharedMaterials;

        const plinth = new THREE.Mesh(new THREE.BoxGeometry(26, 0.46, 22), m.sppgPlinth);
        plinth.position.set(0, 0.23, 0.5);
        group.add(plinth);

        const hall = new THREE.Mesh(new THREE.BoxGeometry(21, 7.6, 13.5), m.sppgWall);
        hall.position.set(0, 4.26, -1.6);
        group.add(hall);

        const trim = new THREE.Mesh(new THREE.BoxGeometry(21.4, 0.56, 13.9), m.sppgTrim);
        trim.position.set(0, 7.9, -1.6);
        group.add(trim);

        const roof = new THREE.Mesh(this.sharedGeometries.sppgRoof, m.sppgRoof);
        group.add(roof);

        const ridge = new THREE.Mesh(new THREE.BoxGeometry(22.2, 0.3, 0.72), m.sppgCanopy);
        ridge.position.set(0, 11.75, -1.6);
        group.add(ridge);

        // 2 reflective solar panels mounted on sunlit roof slope
        [-4.5, 4.5].forEach(sx => {
            const frame = new THREE.Mesh(new THREE.BoxGeometry(5.6, 0.22, 3.4), m.steel);
            frame.position.set(sx, 10.12, 1.9);
            frame.rotation.x = 0.45;
            const cells = new THREE.Mesh(new THREE.BoxGeometry(5.3, 0.24, 3.1), m.solar);
            cells.position.copy(frame.position);
            cells.position.y += 0.04;
            cells.rotation.x = 0.45;
            group.add(frame, cells);
        });

        // 2 stainless industrial exhaust ventilators
        [-5.2, 1.8].forEach(vx => {
            const stack = new THREE.Mesh(new THREE.CylinderGeometry(0.65, 0.8, 2.8, 12), m.steel);
            stack.position.set(vx, 10.4, -4.6);
            const cowl = new THREE.Mesh(new THREE.ConeGeometry(1.15, 0.82, 12), m.steel);
            cowl.position.set(vx, 12.12, -4.6);
            group.add(stack, cowl);
        });

        // Loading dock canopy + steel columns + dual roll-up shutter doors
        const canopy = new THREE.Mesh(new THREE.BoxGeometry(12.4, 0.46, 3.8), m.sppgCanopy);
        canopy.position.set(0, 5.2, 6.9);
        group.add(canopy);

        const supportL = new THREE.Mesh(new THREE.BoxGeometry(0.45, 4.8, 0.45), m.steel);
        supportL.position.set(-5.6, 2.68, 8.4);
        const supportR = supportL.clone();
        supportR.position.x = 5.6;
        group.add(supportL, supportR);

        [-3.0, 3.0].forEach(bx => {
            const shutter = new THREE.Mesh(new THREE.BoxGeometry(4.2, 4.1, 0.32), m.shutter);
            shutter.position.set(bx, 2.52, 5.18);
            group.add(shutter);
        });

        // Soft contact shadow
        group.add(this.createContactShadowPlane(31, 27, m.contactShadow, 0.03));

        // 3D Ground Halo Ring (Emerald #047857)
        const haloMat = new THREE.MeshBasicMaterial({
            color: 0x047857,
            transparent: true,
            opacity: 0.42,
            side: THREE.DoubleSide,
            depthWrite: false,
            polygonOffset: true,
            polygonOffsetFactor: -2,
            polygonOffsetUnits: -2,
        });
        const halo = new THREE.Mesh(new THREE.RingGeometry(17.5, 18.8, 48), haloMat);
        halo.rotation.x = -Math.PI / 2;
        halo.position.set(0, 0.1, 0.5);
        group.add(halo);

        tagPickTarget(group, { type: 'sppg', id: sppg.id, data: sppg });
        return { group, haloMat, haloMesh: halo };
    }

    /**
     * Build School 3D Complex (L-shaped 2-story, procedural PBR + CanvasTexture, Y-up local meters).
     * Never fetches school-building.glb.
     */
    createSchoolInstance(school) {
        this.initSharedResources();
        const group = new THREE.Group();
        const m = this.sharedMaterials;

        const yard = new THREE.Mesh(new THREE.BoxGeometry(27, 0.44, 23), m.schoolYard);
        yard.position.set(0, 0.22, 0.5);
        group.add(yard);

        const mainMats = [m.schoolWallPlain, m.schoolWallPlain, m.schoolWallPlain, m.schoolWallPlain, m.schoolFacade, m.schoolFacade];
        const mainWing = new THREE.Mesh(new THREE.BoxGeometry(23, 8.2, 8.4), mainMats);
        mainWing.position.set(0, 4.54, -5.0);
        group.add(mainWing);

        const mainEave = new THREE.Mesh(new THREE.BoxGeometry(23.8, 0.34, 9.2), m.schoolWallPlain);
        mainEave.position.set(0, 8.81, -5.0);
        group.add(mainEave);

        const sideMats = [m.schoolFacade, m.schoolFacade, m.schoolWallPlain, m.schoolWallPlain, m.schoolFacade, m.schoolWallPlain];
        const sideWing = new THREE.Mesh(new THREE.BoxGeometry(8.0, 6.2, 10.8), sideMats);
        sideWing.position.set(-7.5, 3.54, 4.6);
        group.add(sideWing);

        const sideEave = new THREE.Mesh(new THREE.BoxGeometry(8.8, 0.32, 11.4), m.schoolWallPlain);
        sideEave.position.set(-7.5, 6.8, 4.7);
        group.add(sideEave);

        const mainRoof = new THREE.Mesh(this.sharedGeometries.schoolMainRoof, m.schoolRoof);
        mainRoof.position.set(0, 9.0, -5.0);
        group.add(mainRoof);

        const sideRoof = new THREE.Mesh(this.sharedGeometries.schoolSideRoof, m.schoolRoof);
        sideRoof.position.set(-7.5, 6.98, 4.75);
        group.add(sideRoof);

        const mainRidge = new THREE.Mesh(new THREE.BoxGeometry(14.9, 0.28, 0.44), m.schoolRidge);
        mainRidge.position.set(0, 12.82, -5.0);
        group.add(mainRidge);

        const sideRidge = new THREE.Mesh(new THREE.BoxGeometry(0.42, 0.24, 3.5), m.schoolRidge);
        sideRidge.position.set(-7.5, 8.98, 4.75);
        group.add(sideRidge);

        // Pillared entrance portico canopy
        const portico = new THREE.Mesh(new THREE.BoxGeometry(6.8, 0.56, 3.2), m.schoolPortico);
        portico.position.set(2.8, 4.5, 0.7);
        group.add(portico);

        [0.1, 5.5].forEach(px => {
            const col = new THREE.Mesh(new THREE.CylinderGeometry(0.24, 0.28, 4.2, 10), m.steel);
            col.position.set(px, 2.44, 2.0);
            group.add(col);
        });

        // Courtyard flagpole (Merah-Putih)
        const pole = new THREE.Mesh(new THREE.CylinderGeometry(0.12, 0.18, 10.5, 8), m.steel);
        pole.position.set(4.5, 5.65, 6.2);
        const flagTop = new THREE.Mesh(new THREE.PlaneGeometry(1.9, 0.65), m.flagRed);
        flagTop.position.set(5.45, 10.45, 6.2);
        const flagBottom = new THREE.Mesh(new THREE.PlaneGeometry(1.9, 0.65), m.flagWhite);
        flagBottom.position.set(5.45, 9.8, 6.2);
        group.add(pole, flagTop, flagBottom);

        // Soft contact shadow
        group.add(this.createContactShadowPlane(31, 27, m.contactShadow, 0.03));

        // 3D Ground Halo Ring (Sky Slate #0284C7)
        const haloMat = new THREE.MeshBasicMaterial({
            color: 0x0284c7,
            transparent: true,
            opacity: 0.42,
            side: THREE.DoubleSide,
            depthWrite: false,
            polygonOffset: true,
            polygonOffsetFactor: -2,
            polygonOffsetUnits: -2,
        });
        const halo = new THREE.Mesh(new THREE.RingGeometry(17.8, 19.1, 48), haloMat);
        halo.rotation.x = -Math.PI / 2;
        halo.position.set(0, 0.1, 0.5);
        group.add(halo);

        tagPickTarget(group, { type: 'school', id: school.id, data: school });
        return { group, haloMat, haloMesh: halo };
    }

    /**
     * Load /models/mbg-van.glb strictly once into module memory cache,
     * auto-normalize orientation/scale, center pivot X/Z to (0, 0), and ground tires at y = 0.05.
     */
    async loadVanTemplate() {
        const shouldTryGlb = this.config?.available_models?.van !== false;
        if (!shouldTryGlb) return null;

        if (GLB_TEMPLATE_CACHE.has(VAN_MODEL_URL)) {
            return GLB_TEMPLATE_CACHE.get(VAN_MODEL_URL);
        }

        let promise = GLB_INFLIGHT_CACHE.get(VAN_MODEL_URL);
        if (!promise) {
            promise = this.gltfLoader.loadAsync(VAN_MODEL_URL).then(gltf => {
                const rawScene = gltf.scene;

                rawScene.traverse(child => {
                    if (child.isMesh) {
                        child.frustumCulled = false;
                        if (child.material) {
                            const mats = Array.isArray(child.material) ? child.material : [child.material];
                            mats.forEach(mat => {
                                if (mat.isMeshStandardMaterial || mat.isMeshPhysicalMaterial) {
                                    mat.metalness = Math.min(mat.metalness ?? 0.15, 0.35);
                                    mat.roughness = Math.max(mat.roughness ?? 0.48, 0.3);
                                    if (mat.map) mat.map.colorSpace = THREE.SRGBColorSpace;
                                    mat.needsUpdate = true;
                                }
                            });
                        }
                    }
                });

                const rawBox = new THREE.Box3().setFromObject(rawScene);
                const rawSize = new THREE.Vector3();
                rawBox.getSize(rawSize);

                const alignGroup = new THREE.Group();
                alignGroup.add(rawScene);

                // Ensure long axis aligns with +Z forward
                if (rawSize.x > rawSize.z * 1.15) {
                    rawScene.rotation.y += Math.PI / 2;
                }
                if (VAN_YAW_OFFSET_DEG !== 0) {
                    alignGroup.rotation.y += (VAN_YAW_OFFSET_DEG * Math.PI) / 180;
                }

                alignGroup.updateMatrixWorld(true);
                const orientedBox = new THREE.Box3().setFromObject(alignGroup);
                const orientedSize = new THREE.Vector3();
                orientedBox.getSize(orientedSize);

                const lengthAxis = Math.max(orientedSize.z, orientedSize.x, 0.001);
                const scaleFactor = VAN_TARGET_LENGTH_M / lengthAxis;

                const normalizedWrapper = new THREE.Group();
                normalizedWrapper.add(alignGroup);

                alignGroup.scale.multiplyScalar(scaleFactor);
                alignGroup.updateMatrixWorld(true);

                const scaledBox = new THREE.Box3().setFromObject(normalizedWrapper);
                const scaledCenter = new THREE.Vector3();
                scaledBox.getCenter(scaledCenter);

                // Center X/Z at (0,0) and ground bottom of tires at y = 0.05
                alignGroup.position.set(
                    -scaledCenter.x,
                    VAN_GROUND_Y - scaledBox.min.y,
                    -scaledCenter.z
                );
                normalizedWrapper.userData.isSharedTemplate = true;
                normalizedWrapper.userData.boundsSize = new THREE.Vector3();
                new THREE.Box3().setFromObject(normalizedWrapper).getSize(normalizedWrapper.userData.boundsSize);

                GLB_TEMPLATE_CACHE.set(VAN_MODEL_URL, normalizedWrapper);
                GLB_INFLIGHT_CACHE.delete(VAN_MODEL_URL);
                return normalizedWrapper;
            }).catch(err => {
                GLB_INFLIGHT_CACHE.delete(VAN_MODEL_URL);
                console.warn('MBG van GLB load fallback:', err?.message || err);
                return null;
            });

            GLB_INFLIGHT_CACHE.set(VAN_MODEL_URL, promise);
        }

        return promise;
    }

    /**
     * Create a complete live vehicle rig with:
     *  - Contact shadow oval at y = 0.03
     *  - Body sway group (for subtle cornering roll)
     *  - Headlight & dynamic brake light glow rig
     *  - Normalized /models/mbg-van.glb clone (or instant procedural fallback upgraded on load)
     */
    createVanRig(id = 'primary', meta = {}) {
        this.initSharedResources();

        const root = new THREE.Group();
        const bodyGroup = new THREE.Group();
        const modelHolder = new THREE.Group();

        const contactShadow = this.createContactShadowPlane(3.15, 6.7, this.sharedMaterials.vanShadow, 0.03);
        root.add(contactShadow);
        root.add(bodyGroup);
        bodyGroup.add(modelHolder);

        // Dynamic Headlights & Brake Lights (tasteful, crisp, non-neon)
        const headlightMat = new THREE.MeshBasicMaterial({
            color: 0xfef9c3,
            transparent: true,
            opacity: 0.9,
        });
        const headlightHaloMat = new THREE.MeshBasicMaterial({
            map: this.textures.headlightGlow,
            transparent: true,
            opacity: 0.42,
            depthWrite: false,
            side: THREE.DoubleSide,
        });

        const brakeMat = new THREE.MeshBasicMaterial({
            color: 0xdc2626,
            transparent: true,
            opacity: 0.58,
        });
        const brakeHaloMat = new THREE.MeshBasicMaterial({
            map: this.textures.brakeGlow,
            transparent: true,
            opacity: 0.14,
            depthWrite: false,
            side: THREE.DoubleSide,
        });

        const lightsGroup = new THREE.Group();
        const lampGeo = new THREE.BoxGeometry(0.28, 0.14, 0.06);
        const haloGeo = new THREE.PlaneGeometry(0.75, 0.52);
        const roadConeGeo = new THREE.PlaneGeometry(1.5, 2.4);

        // Front headlights (+Z)
        [-0.72, 0.72].forEach(lx => {
            const lens = new THREE.Mesh(lampGeo, headlightMat);
            lens.position.set(lx, 0.92, 2.82);
            const roadGlow = new THREE.Mesh(roadConeGeo, headlightHaloMat);
            roadGlow.rotation.x = -Math.PI / 2;
            roadGlow.position.set(lx * 0.85, 0.06, 3.85);
            lightsGroup.add(lens, roadGlow);
        });

        // Rear brake lights (-Z)
        [-0.78, 0.78].forEach(lx => {
            const lens = new THREE.Mesh(lampGeo, brakeMat);
            lens.position.set(lx, 0.94, -2.82);
            const halo = new THREE.Mesh(haloGeo, brakeHaloMat);
            halo.position.set(lx, 0.94, -2.88);
            halo.rotation.y = Math.PI;
            lightsGroup.add(lens, halo);
        });

        bodyGroup.add(lightsGroup);

        const pickTarget = { type: 'van', id, data: meta };

        const attachModel = model => {
            modelHolder.clear();
            modelHolder.add(model);
            tagPickTarget(root, pickTarget);
        };

        const cached = GLB_TEMPLATE_CACHE.get(VAN_MODEL_URL);
        attachModel(cached ? cached.clone() : this.buildProceduralVan());

        const rig = {
            id,
            root,
            bodyGroup,
            modelHolder,
            lightsGroup,
            brakeMat,
            brakeHaloMat,
            headlightHaloMat,
            pickTarget,
            brakingIntensity: 0,
            swayRad: 0,
            attachTemplate(template) {
                if (!template) return;
                attachModel(template.clone());
            },
            setBraking(isBraking, dt = 0.016) {
                const target = isBraking ? 1 : 0;
                const alpha = 1 - Math.exp(-10 * dt);
                this.brakingIntensity += (target - this.brakingIntensity) * alpha;
                const b = this.brakingIntensity;
                this.brakeMat.color.setHex(b > 0.35 ? 0xff2d2d : 0xb91c1c);
                this.brakeMat.opacity = 0.55 + b * 0.45;
                this.brakeHaloMat.opacity = 0.12 + b * 0.78;
            },
            setSway(targetSwayRad, dt = 0.016) {
                const clamped = Math.max(-0.065, Math.min(0.065, targetSwayRad));
                const alpha = 1 - Math.exp(-9 * dt);
                this.swayRad += (clamped - this.swayRad) * alpha;
                this.bodyGroup.rotation.z = this.swayRad;
            },
        };

        root.visible = false;
        return rig;
    }

    buildProceduralVan() {
        const van = new THREE.Group();

        const bodyWhite = new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.28, metalness: 0.08 });
        const emeraldBrand = new THREE.MeshStandardMaterial({ color: 0x047857, roughness: 0.34, metalness: 0.14 });
        const cabDarkEmerald = new THREE.MeshStandardMaterial({ color: 0x064e3b, roughness: 0.3, metalness: 0.2 });
        const darkGlass = new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.12, metalness: 0.78 });
        const chassisMat = new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.65, metalness: 0.35 });
        const chromeMat = new THREE.MeshStandardMaterial({ color: 0xcbd5e1, roughness: 0.22, metalness: 0.82 });
        const tireMat = new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.85, metalness: 0.05 });

        const chassis = new THREE.Mesh(new THREE.BoxGeometry(2.0, 0.32, 5.4), chassisMat);
        chassis.position.set(0, 0.56, 0);
        van.add(chassis);

        const cargo = new THREE.Mesh(new THREE.BoxGeometry(2.22, 1.98, 3.68), bodyWhite);
        cargo.position.set(0, 1.72, -0.75);
        van.add(cargo);

        const stripe = new THREE.Mesh(new THREE.BoxGeometry(2.26, 0.42, 3.72), emeraldBrand);
        stripe.position.set(0, 1.62, -0.75);
        van.add(stripe);

        const cab = new THREE.Mesh(new THREE.BoxGeometry(2.04, 1.64, 1.6), cabDarkEmerald);
        cab.position.set(0, 1.5, 1.85);
        van.add(cab);

        const windshield = new THREE.Mesh(new THREE.BoxGeometry(1.86, 0.78, 0.1), darkGlass);
        windshield.position.set(0, 1.84, 2.65);
        windshield.rotation.x = -0.22;
        van.add(windshield);

        const tireGeo = new THREE.CylinderGeometry(0.42, 0.42, 0.28, 12);
        tireGeo.rotateZ(Math.PI / 2);
        const rimGeo = new THREE.CylinderGeometry(0.22, 0.22, 0.3, 8);
        rimGeo.rotateZ(Math.PI / 2);

        [[-1.02, 0.42, 1.72], [1.02, 0.42, 1.72], [-1.04, 0.42, -1.52], [1.04, 0.42, -1.52]].forEach(([wx, wy, wz]) => {
            const wg = new THREE.Group();
            wg.add(new THREE.Mesh(tireGeo, tireMat), new THREE.Mesh(rimGeo, chromeMat));
            wg.position.set(wx, wy, wz);
            van.add(wg);
        });

        // Ground tires precisely at VAN_GROUND_Y (0.05)
        van.position.y = VAN_GROUND_Y;
        return van;
    }

    dispose() {
        Object.values(this.sharedMaterials).forEach(mat => mat?.dispose?.());
        Object.values(this.sharedGeometries).forEach(geo => geo?.dispose?.());
        Object.values(this.textures).forEach(tex => tex?.dispose?.());
        this.sharedMaterials = {};
        this.sharedGeometries = {};
        this.textures = {};
        this.texturesReady = false;
    }
}
