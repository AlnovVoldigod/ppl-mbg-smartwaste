import * as THREE from 'three';
import { lngLatToLocalMeters } from './ThreeWorldEngine.js';

/**
 * Default Surabaya major arterial road centerlines (WGS84) so the 3D city has living
 * ambient traffic in Indonesia left-hand lanes even before an SPPG route is selected.
 */
const DEFAULT_SURABAYA_ARTERIALS = [
    // Jl. Raya Darmo -> Jl. Urip Sumoharjo -> Jl. Basuki Rahmat
    [
        [112.7393, -7.2950],
        [112.7401, -7.2886],
        [112.7406, -7.2820],
        [112.7413, -7.2746],
        [112.7417, -7.2682],
        [112.7426, -7.2624],
    ],
    // Jl. Panglima Sudirman -> Jl. Pemuda
    [
        [112.7440, -7.2749],
        [112.7448, -7.2696],
        [112.7453, -7.2654],
        [112.7506, -7.2659],
        [112.7554, -7.2666],
    ],
    // Jl. Ahmad Yani corridor (Surabaya Selatan -> Sidoarjo border)
    [
        [112.7346, -7.3052],
        [112.7324, -7.3168],
        [112.7302, -7.3292],
        [112.7286, -7.3435],
    ],
];

const TRAFFIC_CAR_PALETTE = [
    0xf8fafc, // Pearl White
    0xcbd5e1, // Metallic Silver
    0x475569, // Slate Charcoal
    0x1e3a5f, // Deep Navy
    0x94a3b8, // Titanium Grey
    0xe2e8f0, // Cool Silver
    0x334155, // Graphite
];

function mergeColoredParts(parts) {
    let totalVerts = 0;
    const expanded = parts.map(({ geometry, color }) => {
        const g = geometry.index ? geometry.toNonIndexed() : geometry.clone();
        if (!g.attributes.normal) g.computeVertexNormals();
        const count = g.attributes.position.count;
        totalVerts += count;
        return { g, count, col: new THREE.Color(color) };
    });

    const positions = new Float32Array(totalVerts * 3);
    const normals = new Float32Array(totalVerts * 3);
    const colors = new Float32Array(totalVerts * 3);

    let offset = 0;
    for (const { g, count, col } of expanded) {
        positions.set(g.attributes.position.array, offset * 3);
        normals.set(g.attributes.normal.array, offset * 3);
        for (let i = 0; i < count; i++) {
            const idx = (offset + i) * 3;
            colors[idx] = col.r;
            colors[idx + 1] = col.g;
            colors[idx + 2] = col.b;
        }
        offset += count;
        g.dispose();
    }

    const merged = new THREE.BufferGeometry();
    merged.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    merged.setAttribute('normal', new THREE.BufferAttribute(normals, 3));
    merged.setAttribute('color', new THREE.BufferAttribute(colors, 3));
    return merged;
}

/**
 * Convert raw [lng, lat] array into local-meter polyline structure with cumulative distances
 * and normalized forward/left vectors for fast sampling & ribbon building.
 */
function buildLocalPolyline(lngLatCoords = []) {
    if (!Array.isArray(lngLatCoords) || lngLatCoords.length < 2) return null;

    const pts = [];
    for (let i = 0; i < lngLatCoords.length; i++) {
        const c = lngLatCoords[i];
        if (!c || c.length < 2) continue;
        const p = lngLatToLocalMeters(c[0], c[1], 0);
        if (pts.length > 0) {
            const prev = pts[pts.length - 1];
            if (Math.hypot(p.x - prev.x, p.z - prev.z) < 0.25) continue;
        }
        pts.push(p);
    }

    if (pts.length < 2) return null;

    const cumDist = [0];
    let total = 0;
    for (let i = 1; i < pts.length; i++) {
        total += Math.hypot(pts[i].x - pts[i - 1].x, pts[i].z - pts[i - 1].z);
        cumDist.push(total);
    }

    return { pts, cumDist, totalMeters: Math.max(1, total) };
}

/**
 * Sample a local polyline at distanceMeters -> { x, z, tx, tz, leftX, leftZ, yawRad }.
 * In (x=East, y=Up, z=South):
 *   Forward tangent T = (tx, tz)
 *   Right vector R = (-tz, tx)  (check: North T=(0,-1) => R=(+1,0) East!)
 *   Left vector L (Indonesia left-hand lane) = (tz, -tx) (check: North T=(0,-1) => L=(-1,0) West!)
 */
function samplePolylineAtDist(poly, distMeters) {
    const d = Math.max(0, Math.min(poly.totalMeters, distMeters));
    const { pts, cumDist } = poly;

    let lo = 0;
    let hi = cumDist.length - 2;
    while (lo < hi) {
        const mid = (lo + hi + 1) >> 1;
        if (cumDist[mid] <= d) lo = mid;
        else hi = mid - 1;
    }

    const segStart = cumDist[lo];
    const segEnd = cumDist[lo + 1];
    const segLen = Math.max(0.001, segEnd - segStart);
    const t = Math.max(0, Math.min(1, (d - segStart) / segLen));

    const a = pts[lo];
    const b = pts[lo + 1];
    const tx = (b.x - a.x) / segLen;
    const tz = (b.z - a.z) / segLen;

    return {
        x: a.x + (b.x - a.x) * t,
        z: a.z + (b.z - a.z) * t,
        tx,
        tz,
        leftX: tz,
        leftZ: -tx,
        yawRad: Math.atan2(tx, tz),
    };
}

/**
 * Extract sub-polyline points strictly between startDist and endDist (meters).
 */
function slicePolylinePoints(poly, startDist, endDist) {
    const s = Math.max(0, Math.min(poly.totalMeters, startDist));
    const e = Math.max(0, Math.min(poly.totalMeters, endDist));
    if (e - s < 0.8) return [];

    const out = [];
    const first = samplePolylineAtDist(poly, s);
    out.push({ x: first.x, z: first.z });

    for (let i = 1; i < poly.pts.length - 1; i++) {
        const cd = poly.cumDist[i];
        if (cd > s + 0.5 && cd < e - 0.5) {
            out.push({ x: poly.pts[i].x, z: poly.pts[i].z });
        }
    }

    const last = samplePolylineAtDist(poly, e);
    out.push({ x: last.x, z: last.z });
    return out;
}

/**
 * Build a crisp 3D elevated ribbon BufferGeometry (top surface + vertical beveled side skirts)
 * with clamped corner miters so tight turns never spike.
 */
function buildElevatedRibbonGeometry(points, widthMeters, topY, bottomY) {
    if (!points || points.length < 2) return null;

    const halfW = widthMeters * 0.5;
    const leftPts = [];
    const rightPts = [];

    for (let i = 0; i < points.length; i++) {
        const prev = points[Math.max(0, i - 1)];
        const curr = points[i];
        const next = points[Math.min(points.length - 1, i + 1)];

        let dx = next.x - prev.x;
        let dz = next.z - prev.z;
        const len = Math.hypot(dx, dz) || 1;
        dx /= len;
        dz /= len;

        // Left perpendicular (tz, -tx)
        const lx = dz;
        const lz = -dx;

        leftPts.push({ x: curr.x + lx * halfW, z: curr.z + lz * halfW });
        rightPts.push({ x: curr.x - lx * halfW, z: curr.z - lz * halfW });
    }

    const segCount = points.length - 1;
    // Top face (2 tris) + Left skirt (2 tris) + Right skirt (2 tris) = 6 tris = 18 verts per segment
    const includeSkirts = topY - bottomY > 0.04;
    const vertsPerSeg = includeSkirts ? 18 : 6;
    const positions = new Float32Array(segCount * vertsPerSeg * 3);
    const normals = new Float32Array(segCount * vertsPerSeg * 3);

    let pIdx = 0;
    const pushTri = (ax, ay, az, bx, by, bz, cx, cy, cz, nx, ny, nz) => {
        positions[pIdx] = ax; positions[pIdx + 1] = ay; positions[pIdx + 2] = az;
        normals[pIdx] = nx; normals[pIdx + 1] = ny; normals[pIdx + 2] = nz;
        pIdx += 3;

        positions[pIdx] = bx; positions[pIdx + 1] = by; positions[pIdx + 2] = bz;
        normals[pIdx] = nx; normals[pIdx + 1] = ny; normals[pIdx + 2] = nz;
        pIdx += 3;

        positions[pIdx] = cx; positions[pIdx + 1] = cy; positions[pIdx + 2] = cz;
        normals[pIdx] = nx; normals[pIdx + 1] = ny; normals[pIdx + 2] = nz;
        pIdx += 3;
    };

    for (let i = 0; i < segCount; i++) {
        const l0 = leftPts[i];
        const r0 = rightPts[i];
        const l1 = leftPts[i + 1];
        const r1 = rightPts[i + 1];

        // Top face (CCW viewed from +Y up)
        pushTri(l0.x, topY, l0.z, r0.x, topY, r0.z, r1.x, topY, r1.z, 0, 1, 0);
        pushTri(l0.x, topY, l0.z, r1.x, topY, r1.z, l1.x, topY, l1.z, 0, 1, 0);

        if (includeSkirts) {
            const sx = l1.x - l0.x;
            const sz = l1.z - l0.z;
            const sl = Math.hypot(sx, sz) || 1;
            const lnx = sz / sl;
            const lnz = -sx / sl;

            // Left vertical skirt
            pushTri(l0.x, bottomY, l0.z, l0.x, topY, l0.z, l1.x, topY, l1.z, lnx, 0, lnz);
            pushTri(l0.x, bottomY, l0.z, l1.x, topY, l1.z, l1.x, bottomY, l1.z, lnx, 0, lnz);

            // Right vertical skirt
            pushTri(r0.x, topY, r0.z, r0.x, bottomY, r0.z, r1.x, bottomY, r1.z, -lnx, 0, -lnz);
            pushTri(r0.x, topY, r0.z, r1.x, bottomY, r1.z, r1.x, topY, r1.z, -lnx, 0, -lnz);
        }
    }

    const geo = new THREE.BufferGeometry();
    geo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    geo.setAttribute('normal', new THREE.BufferAttribute(normals, 3));
    return geo;
}

/**
 * 3D Route Ribbon, Waypoint Beacons, Realistic Instanced 3D Ambient Traffic,
 * and Dynamic 3D Congestion Zones (Traffic Cones & Road Barriers).
 */
export class TrafficAndRoute3D {
    constructor(options = {}) {
        this.config = options.config || {};
        this.tier = options.tier || { isLowTier: false, maxTrafficVehicles: 35 };

        this.sceneGroup = null;
        this.routeGroup = new THREE.Group();
        this.beaconsGroup = new THREE.Group();
        this.congestionGroup = new THREE.Group();
        this.trafficGroup = new THREE.Group();

        // Active route polylines in local meters
        this.primaryPoly = null;
        this.altPolys = [];
        this.defaultPolys = DEFAULT_SURABAYA_ARTERIALS.map(buildLocalPolyline).filter(Boolean);

        // Route ribbon meshes
        this.upcomingCasingMesh = null;
        this.upcomingCoreMesh = null;
        this.traversedMesh = null;
        this.altMeshes = [];
        this.chevronMesh = null;
        this.chevronCount = 0;

        // Floating start/end 3D beacons
        this.startBeacon = null;
        this.endBeacon = null;

        // Dynamic traffic state
        this.trafficVehicles = [];
        this.carsInstancedMesh = null;
        this.brakesInstancedMesh = null;
        this.carGeo = null;
        this.carMat = null;
        this.brakeGeo = null;
        this.brakeMat = null;
        this.chevronGeo = null;
        this.chevronMat = null;

        // Congestion zone state (startFrac..endFrac along primary route)
        this.congestionZone = null; // { startFrac, endFrac, startDist, endDist, level: 'jammed' | 'moderate' }
        this.congestionRibbonMat = null;
        this.tomtomLevel = 'smooth'; // 'smooth' | 'moderate' | 'jammed'
        this.tomtomCheckedKey = null;

        // Progress split tracking
        this.vanProgress = 0;
        this.lastRibbonSplitDist = -100;
        this.lastRibbonWidthScale = 1;

        this.tmpObj = new THREE.Object3D();
        this.tmpColor = new THREE.Color();
    }

    attachSceneGroup(group, tier) {
        this.sceneGroup = group;
        if (tier) this.tier = tier;

        this.sceneGroup.add(this.routeGroup);
        this.sceneGroup.add(this.beaconsGroup);
        this.sceneGroup.add(this.congestionGroup);
        this.sceneGroup.add(this.trafficGroup);

        this.initSharedAssets();
        this.spawnAmbientTraffic();
    }

    initSharedAssets() {
        if (this.carGeo) return;

        // 1. Low-poly 3D passenger/commercial car geometry (4.2m x 1.85m x 1.48m, +Z nose, grounded y=0.05)
        // Base body parts stay white so InstancedMesh.setColorAt cleanly tints the body paint
        const body = new THREE.BoxGeometry(1.82, 0.62, 4.15);
        body.translate(0, 0.58, 0);

        const cabin = new THREE.BoxGeometry(1.58, 0.56, 2.05);
        cabin.translate(0, 1.15, -0.18);

        const glass = new THREE.BoxGeometry(1.61, 0.36, 1.72);
        glass.translate(0, 1.14, -0.14);

        const wheelFL = new THREE.BoxGeometry(0.24, 0.44, 0.66); wheelFL.translate(-0.88, 0.27, 1.25);
        const wheelFR = new THREE.BoxGeometry(0.24, 0.44, 0.66); wheelFR.translate(0.88, 0.27, 1.25);
        const wheelRL = new THREE.BoxGeometry(0.24, 0.44, 0.66); wheelRL.translate(-0.88, 0.27, -1.25);
        const wheelRR = new THREE.BoxGeometry(0.24, 0.44, 0.66); wheelRR.translate(0.88, 0.27, -1.25);

        this.carGeo = mergeColoredParts([
            { geometry: body, color: 0xffffff },
            { geometry: cabin, color: 0xf1f5f9 },
            { geometry: glass, color: 0x1e293b },
            { geometry: wheelFL, color: 0x0f172a },
            { geometry: wheelFR, color: 0x0f172a },
            { geometry: wheelRL, color: 0x0f172a },
            { geometry: wheelRR, color: 0x0f172a },
        ]);
        [body, cabin, glass, wheelFL, wheelFR, wheelRL, wheelRR].forEach(g => g.dispose());

        this.carMat = new THREE.MeshStandardMaterial({
            vertexColors: true,
            roughness: 0.36,
            metalness: 0.16,
        });

        // 2. Dual rear brake lights bar for InstancedMesh (Draw Call #2)
        const bL = new THREE.BoxGeometry(0.34, 0.16, 0.08); bL.translate(-0.62, 0.66, -2.09);
        const bR = new THREE.BoxGeometry(0.34, 0.16, 0.08); bR.translate(0.62, 0.66, -2.09);
        this.brakeGeo = mergeColoredParts([
            { geometry: bL, color: 0xff2d2d },
            { geometry: bR, color: 0xff2d2d },
        ]);
        bL.dispose();
        bR.dispose();

        this.brakeMat = new THREE.MeshBasicMaterial({
            color: 0xff3b30,
        });

        // 3. 3D Chevron Arrow geometry pointing along +Z (elevated on route ribbon)
        const chevShape = new THREE.Shape();
        chevShape.moveTo(0, 1.15);
        chevShape.lineTo(1.1, -0.35);
        chevShape.lineTo(0.68, -0.68);
        chevShape.lineTo(0, 0.35);
        chevShape.lineTo(-0.68, -0.68);
        chevShape.lineTo(-1.1, -0.35);
        chevShape.closePath();

        this.chevronGeo = new THREE.ShapeGeometry(chevShape);
        this.chevronGeo.rotateX(Math.PI / 2); // Lie flat in XZ with tip pointing +Z
        this.chevronMat = new THREE.MeshBasicMaterial({
            color: 0xffffff,
            transparent: true,
            opacity: 0.92,
            side: THREE.DoubleSide,
            depthWrite: false,
            polygonOffset: true,
            polygonOffsetFactor: -3,
            polygonOffsetUnits: -3,
        });

        // Ribbon materials
        this.matUpcomingCasing = new THREE.MeshStandardMaterial({
            color: 0x064e3b,
            roughness: 0.45,
            metalness: 0.08,
        });
        this.matUpcomingCore = new THREE.MeshStandardMaterial({
            color: 0x059669,
            emissive: 0x047857,
            emissiveIntensity: 0.22,
            roughness: 0.35,
            metalness: 0.06,
        });
        this.matTraversed = new THREE.MeshStandardMaterial({
            color: 0x94a3b8,
            transparent: true,
            opacity: 0.78,
            roughness: 0.6,
            metalness: 0.04,
        });
        this.matAltCasing = new THREE.MeshStandardMaterial({
            color: 0xe2e8f0,
            roughness: 0.55,
        });
        this.matAltCore = new THREE.MeshStandardMaterial({
            color: 0x64748b,
            roughness: 0.48,
        });

        // Pre-allocate InstancedMeshes for ambient vehicles (strictly max 35 desktop / 12 mobile)
        const maxCars = this.tier.maxTrafficVehicles;
        this.carsInstancedMesh = new THREE.InstancedMesh(this.carGeo, this.carMat, maxCars);
        this.carsInstancedMesh.frustumCulled = false;

        this.brakesInstancedMesh = new THREE.InstancedMesh(this.brakeGeo, this.brakeMat, maxCars);
        this.brakesInstancedMesh.frustumCulled = false;

        this.trafficGroup.add(this.carsInstancedMesh, this.brakesInstancedMesh);
    }

    /**
     * Load active primary & alternative routes into true 3D elevated ribbons,
     * floating start/end beacons, and corridor ambient traffic.
     */
    setRoutes(routeData, zoom = 15) {
        this.clearRouteMeshes();
        this.clearCongestion();

        const primaryCoords = routeData?.primary?.coordinates || [];
        this.primaryPoly = buildLocalPolyline(primaryCoords);
        this.altPolys = (routeData?.alternatives || [])
            .map(a => buildLocalPolyline(a?.coordinates || []))
            .filter(Boolean);

        this.vanProgress = 0;
        this.lastRibbonSplitDist = -100;

        if (!this.primaryPoly) {
            this.spawnAmbientTraffic();
            return;
        }

        const widthScale = this.computeRibbonWidthScale(zoom);
        this.lastRibbonWidthScale = widthScale;

        // Build alternative 3D route ribbons
        this.altPolys.forEach(altPoly => {
            const casingGeo = buildElevatedRibbonGeometry(altPoly.pts, 4.6 * widthScale, 0.25, 0.05);
            const coreGeo = buildElevatedRibbonGeometry(altPoly.pts, 3.2 * widthScale, 0.30, 0.24);
            if (casingGeo && coreGeo) {
                const casingMesh = new THREE.Mesh(casingGeo, this.matAltCasing);
                const coreMesh = new THREE.Mesh(coreGeo, this.matAltCore);
                casingMesh.frustumCulled = false;
                coreMesh.frustumCulled = false;
                this.routeGroup.add(casingMesh, coreMesh);
                this.altMeshes.push(casingMesh, coreMesh);
            }
        });

        // Build primary 3D ribbon at full length initially
        this.rebuildPrimarySplitRibbon(0, widthScale);

        // Allocate directional 3D chevron pool
        const chevronSpacing = 34;
        const count = Math.max(4, Math.min(180, Math.floor(this.primaryPoly.totalMeters / chevronSpacing)));
        this.chevronCount = count;
        this.chevronMesh = new THREE.InstancedMesh(this.chevronGeo, this.chevronMat, count);
        this.chevronMesh.frustumCulled = false;
        this.routeGroup.add(this.chevronMesh);

        // Build 3D floating start (SPPG) & destination (School) beacons
        const startPt = this.primaryPoly.pts[0];
        const endPt = this.primaryPoly.pts[this.primaryPoly.pts.length - 1];
        this.buildWaypointBeacons(startPt, endPt);

        // Query TomTom Flow API if key configured to sync real traffic state
        this.sampleTomTomTraffic(primaryCoords);

        // Re-spawn 3D ambient traffic cleanly along the active route + alternatives
        this.spawnAmbientTraffic();
    }

    computeRibbonWidthScale(zoom) {
        const z = Math.max(12.5, Math.min(19, zoom || 15));
        if (z >= 16.5) return 1.0;
        return Math.min(2.6, 1.0 + (16.5 - z) * 0.38);
    }

    rebuildPrimarySplitRibbon(splitDistMeters, widthScale) {
        if (!this.primaryPoly) return;

        if (this.upcomingCasingMesh) {
            this.routeGroup.remove(this.upcomingCasingMesh);
            this.upcomingCasingMesh.geometry.dispose();
            this.upcomingCasingMesh = null;
        }
        if (this.upcomingCoreMesh) {
            this.routeGroup.remove(this.upcomingCoreMesh);
            this.upcomingCoreMesh.geometry.dispose();
            this.upcomingCoreMesh = null;
        }
        if (this.traversedMesh) {
            this.routeGroup.remove(this.traversedMesh);
            this.traversedMesh.geometry.dispose();
            this.traversedMesh = null;
        }

        // Clean gap right underneath mbg-van.glb footprint when moving so tires at y=0.05 never clip the ribbon
        const gapHalf = splitDistMeters > 2 ? 4.4 : 0;
        const traversedEnd = Math.max(0, splitDistMeters - gapHalf);
        const upcomingStart = Math.min(this.primaryPoly.totalMeters, splitDistMeters + gapHalf);

        if (traversedEnd > 1.5) {
            const travPts = slicePolylinePoints(this.primaryPoly, 0, traversedEnd);
            const travGeo = buildElevatedRibbonGeometry(travPts, 3.3 * widthScale, 0.20, 0.05);
            if (travGeo) {
                this.traversedMesh = new THREE.Mesh(travGeo, this.matTraversed);
                this.traversedMesh.frustumCulled = false;
                this.routeGroup.add(this.traversedMesh);
            }
        }

        if (this.primaryPoly.totalMeters - upcomingStart > 1.2) {
            const upPts = slicePolylinePoints(this.primaryPoly, upcomingStart, this.primaryPoly.totalMeters);
            const casingGeo = buildElevatedRibbonGeometry(upPts, 4.4 * widthScale, 0.41, 0.06);
            const coreGeo = buildElevatedRibbonGeometry(upPts, 2.85 * widthScale, 0.45, 0.40);
            if (casingGeo && coreGeo) {
                this.upcomingCasingMesh = new THREE.Mesh(casingGeo, this.matUpcomingCasing);
                this.upcomingCoreMesh = new THREE.Mesh(coreGeo, this.matUpcomingCore);
                this.upcomingCasingMesh.frustumCulled = false;
                this.upcomingCoreMesh.frustumCulled = false;
                this.routeGroup.add(this.upcomingCasingMesh, this.upcomingCoreMesh);
            }
        }

        this.lastRibbonSplitDist = splitDistMeters;
    }

    buildWaypointBeacons(startPt, endPt) {
        this.clearBeacons();

        const makeBeacon = (pt, hexColor) => {
            const group = new THREE.Group();
            group.position.set(pt.x, 0, pt.z);

            const stemMat = new THREE.MeshBasicMaterial({
                color: hexColor,
                transparent: true,
                opacity: 0.62,
                depthWrite: false,
            });
            const stem = new THREE.Mesh(new THREE.CylinderGeometry(0.16, 0.28, 22, 8), stemMat);
            stem.position.y = 13.5;

            const headMat = new THREE.MeshStandardMaterial({
                color: hexColor,
                emissive: hexColor,
                emissiveIntensity: 0.28,
                roughness: 0.22,
                metalness: 0.18,
            });
            const head = new THREE.Mesh(new THREE.OctahedronGeometry(2.1, 0), headMat);
            head.position.y = 26.5;

            const ringMat = new THREE.MeshBasicMaterial({
                color: 0xffffff,
                transparent: true,
                opacity: 0.9,
                side: THREE.DoubleSide,
            });
            const ring = new THREE.Mesh(new THREE.TorusGeometry(2.8, 0.24, 8, 24), ringMat);
            ring.rotation.x = Math.PI / 2;
            ring.position.y = 26.5;

            group.add(stem, head, ring);
            group.traverse(o => { o.frustumCulled = false; });
            return { group, head, ring, baseY: 26.5 };
        };

        this.startBeacon = makeBeacon(startPt, 0x047857);
        this.endBeacon = makeBeacon(endPt, 0x0284c7);
        this.beaconsGroup.add(this.startBeacon.group, this.endBeacon.group);
    }

    /**
     * Trigger a 3D Congestion Zone on [startFrac, endFrac] of the primary route,
     * complete with glowing red road segment, 3D orange-white Traffic Cones, and 3D Road Barrier!
     */
    setCongestionZone(startFrac, endFrac, level = 'jammed') {
        this.clearCongestion();
        if (!this.primaryPoly) return;

        const sf = Math.max(0.05, Math.min(0.88, startFrac));
        const ef = Math.max(sf + 0.08, Math.min(0.96, endFrac));
        const startDist = sf * this.primaryPoly.totalMeters;
        const endDist = ef * this.primaryPoly.totalMeters;

        this.congestionZone = { startFrac: sf, endFrac: ef, startDist, endDist, level };

        const jamPts = slicePolylinePoints(this.primaryPoly, startDist, endDist);
        if (jamPts.length < 2) return;

        const widthScale = this.lastRibbonWidthScale || 1;
        const jamColor = level === 'moderate' ? 0xf59e0b : 0xdc2626;
        const jamBorder = level === 'moderate' ? 0x92400e : 0x7f1d1d;

        const borderGeo = buildElevatedRibbonGeometry(jamPts, 5.8 * widthScale, 0.47, 0.08);
        const coreGeo = buildElevatedRibbonGeometry(jamPts, 3.8 * widthScale, 0.50, 0.45);

        const borderMat = new THREE.MeshStandardMaterial({ color: jamBorder, roughness: 0.45 });
        const coreMat = new THREE.MeshStandardMaterial({
            color: jamColor,
            emissive: jamColor,
            emissiveIntensity: 0.35,
            roughness: 0.32,
        });
        this.congestionRibbonMat = coreMat;

        if (borderGeo && coreGeo) {
            const borderMesh = new THREE.Mesh(borderGeo, borderMat);
            const coreMesh = new THREE.Mesh(coreGeo, coreMat);
            borderMesh.frustumCulled = false;
            coreMesh.frustumCulled = false;
            this.congestionGroup.add(borderMesh, coreMesh);
        }

        // Spawn 3D Traffic Cones & Road Barrier at the front/head of the congestion zone
        const barrierSample = samplePolylineAtDist(this.primaryPoly, startDist + Math.min(28, (endDist - startDist) * 0.25));
        this.build3DCongestionBarriers(barrierSample);
    }

    build3DCongestionBarriers(sample) {
        const group = new THREE.Group();
        // Place across the route & forward left lane so both ambient cars & MBG van encounter it cleanly
        group.position.set(
            sample.x + sample.leftX * 0.9,
            0.05,
            sample.z + sample.leftZ * 0.9
        );
        group.rotation.y = sample.yawRad;

        // Orange/White striped barrier board texture
        const bCanvas = document.createElement('canvas');
        bCanvas.width = 128;
        bCanvas.height = 32;
        const ctx = bCanvas.getContext('2d');
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, 128, 32);
        ctx.fillStyle = '#DC2626';
        for (let x = -32; x < 160; x += 28) {
            ctx.beginPath();
            ctx.moveTo(x, 0);
            ctx.lineTo(x + 14, 0);
            ctx.lineTo(x + 2, 32);
            ctx.lineTo(x - 12, 32);
            ctx.closePath();
            ctx.fill();
        }
        const stripeTex = new THREE.CanvasTexture(bCanvas);
        stripeTex.colorSpace = THREE.SRGBColorSpace;

        const barrierMat = new THREE.MeshStandardMaterial({ map: stripeTex, roughness: 0.4 });
        const legMat = new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.55, metalness: 0.4 });
        const coneOrangeMat = new THREE.MeshStandardMaterial({ color: 0xf97316, roughness: 0.42 });
        const coneWhiteMat = new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.35 });

        // Road barricade board
        const board = new THREE.Mesh(new THREE.BoxGeometry(3.2, 0.62, 0.16), barrierMat);
        board.position.set(0, 1.05, 0);
        const legL = new THREE.Mesh(new THREE.BoxGeometry(0.14, 1.35, 0.6), legMat);
        legL.position.set(-1.35, 0.68, 0);
        const legR = legL.clone();
        legR.position.x = 1.35;
        group.add(board, legL, legR);

        // 4 Traffic Cones flanking the barrier
        const coneGeo = new THREE.ConeGeometry(0.32, 0.95, 8);
        const bandGeo = new THREE.CylinderGeometry(0.16, 0.22, 0.22, 8);
        const baseGeo = new THREE.BoxGeometry(0.68, 0.08, 0.68);

        [[-1.8, -0.6], [-0.7, -1.3], [0.7, -1.3], [1.8, -0.6]].forEach(([cx, cz]) => {
            const cone = new THREE.Mesh(coneGeo, coneOrangeMat);
            cone.position.set(cx, 0.52, cz);
            const band = new THREE.Mesh(bandGeo, coneWhiteMat);
            band.position.set(cx, 0.58, cz);
            const cBase = new THREE.Mesh(baseGeo, legMat);
            cBase.position.set(cx, 0.04, cz);
            group.add(cone, band, cBase);
        });

        // Subtle overhead warning diamond floating cleanly above the barricade
        const warnMat = new THREE.MeshStandardMaterial({
            color: 0xdc2626,
            emissive: 0xdc2626,
            emissiveIntensity: 0.42,
            roughness: 0.25,
        });
        const warnMarker = new THREE.Mesh(new THREE.OctahedronGeometry(0.95, 0), warnMat);
        warnMarker.position.set(0, 3.8, 0);
        group.userData.warnMarker = warnMarker;
        group.add(warnMarker);

        group.traverse(o => { o.frustumCulled = false; });
        this.congestionGroup.add(group);
    }

    clearCongestion() {
        this.congestionZone = null;
        this.congestionRibbonMat = null;
        while (this.congestionGroup.children.length > 0) {
            const child = this.congestionGroup.children[0];
            this.congestionGroup.remove(child);
            child.traverse(o => {
                if (o.isMesh) {
                    o.geometry?.dispose?.();
                    if (o.material?.map) o.material.map.dispose();
                    o.material?.dispose?.();
                }
            });
        }
    }

    /**
     * Optional TomTom Real-Time Traffic Flow sampling when TOMTOM_API_KEY is active in .env.
     */
    sampleTomTomTraffic(coords) {
        const key = this.config?.tomtom_key;
        if (!key || !coords?.length) {
            this.tomtomLevel = 'smooth';
            return;
        }
        const mid = coords[Math.floor(coords.length * 0.5)];
        const cacheKey = `${mid[0].toFixed(3)},${mid[1].toFixed(3)}`;
        if (this.tomtomCheckedKey === cacheKey) return;
        this.tomtomCheckedKey = cacheKey;

        const url = `https://api.tomtom.com/traffic/services/4/flowSegmentData/relative0/10/json?point=${mid[1].toFixed(5)},${mid[0].toFixed(5)}&key=${encodeURIComponent(key)}`;
        fetch(url)
            .then(r => (r.ok ? r.json() : null))
            .then(json => {
                const seg = json?.flowSegmentData;
                if (!seg?.freeFlowSpeed) return;
                const ratio = Number(seg.currentSpeed || seg.freeFlowSpeed) / Math.max(1, Number(seg.freeFlowSpeed));
                if (ratio < 0.42) {
                    this.tomtomLevel = 'jammed';
                    if (!this.congestionZone) {
                        this.setCongestionZone(0.38, 0.62, 'jammed');
                    }
                } else if (ratio < 0.72) {
                    this.tomtomLevel = 'moderate';
                } else {
                    this.tomtomLevel = 'smooth';
                }
            })
            .catch(() => {});
    }

    /**
     * Spawn low-poly 3D ambient traffic vehicles distributed across active route + alternatives
     * (or Surabaya default arterials when no route is active), respecting desktop/mobile budgets
     * and Indonesia left-hand lane offsets.
     */
    spawnAmbientTraffic() {
        this.trafficVehicles = [];
        const maxCars = this.tier.maxTrafficVehicles;

        const pools = [];
        if (this.primaryPoly) {
            pools.push({ poly: this.primaryPoly, isPrimary: true, weight: 0.7 });
            this.altPolys.slice(0, 1).forEach(ap => pools.push({ poly: ap, isPrimary: false, weight: 0.3 }));
        } else {
            this.defaultPolys.forEach(dp => pools.push({ poly: dp, isPrimary: false, weight: 1 / this.defaultPolys.length }));
        }

        if (pools.length === 0) return;

        for (let i = 0; i < maxCars; i++) {
            const poolIdx = pools.length === 1
                ? 0
                : i < Math.round(maxCars * pools[0].weight)
                    ? 0
                    : 1 + ((i) % (pools.length - 1));
            const pool = pools[poolIdx];
            const dir = i % 2 === 0 ? 1 : -1; // Bidirectional Indonesia left-hand lanes
            const frac = ((i * 0.6180339887) % 1); // Golden-ratio even spacing along corridor

            this.trafficVehicles.push({
                poly: pool.poly,
                isPrimary: pool.isPrimary,
                dir,
                dist: frac * pool.poly.totalMeters,
                baseSpeedMps: 10.5 + (i % 5) * 1.4, // ~38-58 km/h realistic urban speed
                currentSpeedMps: 11.0,
                laneOffsetMeters: 2.55,
                scale: 0.92 + (i % 3) * 0.08,
                braking: false,
            });

            const colorHex = TRAFFIC_CAR_PALETTE[i % TRAFFIC_CAR_PALETTE.length];
            this.tmpColor.setHex(colorHex);
            this.carsInstancedMesh?.setColorAt(i, this.tmpColor);
        }

        if (this.carsInstancedMesh?.instanceColor) {
            this.carsInstancedMesh.instanceColor.needsUpdate = true;
        }
    }

    /**
     * Evaluate traffic physics at the MBG van's current progress along the primary route.
     * Used by SimulationController to slow the van, ignite red brake lights, and prompt rerouting.
     */
    evaluateVanTraffic(progress) {
        if (!this.congestionZone) {
            const baseMult = this.tomtomLevel === 'moderate' ? 0.68 : 1.0;
            return { speedMultiplier: baseMult, braking: false, approachingJam: false, inJam: false };
        }

        const { startFrac, endFrac, level } = this.congestionZone;
        const approachStart = Math.max(0, startFrac - 0.1);

        if (progress >= startFrac && progress <= endFrac) {
            return {
                speedMultiplier: level === 'moderate' ? 0.42 : 0.14,
                braking: true,
                approachingJam: true,
                inJam: true,
            };
        }

        if (progress >= approachStart && progress < startFrac) {
            const t = (progress - approachStart) / Math.max(0.01, startFrac - approachStart);
            return {
                speedMultiplier: 1.0 - t * 0.72,
                braking: t > 0.25,
                approachingJam: true,
                inJam: false,
            };
        }

        return { speedMultiplier: 1.0, braking: false, approachingJam: false, inJam: false };
    }

    updateVanProgress(progress) {
        this.vanProgress = Math.max(0, Math.min(1, progress || 0));
    }

    /**
     * Per-frame update called from ThreeWorldEngine.render().
     * Returns true if continuous animation frames are actively needed.
     */
    update(dt, clockSec, zoom, { ambientActive = true, simulationActive = false, vanScale = 1 } = {}) {
        const widthScale = this.computeRibbonWidthScale(zoom);

        // 1. Update primary 3D ribbon split behind/ahead of van
        if (this.primaryPoly) {
            const splitDist = this.vanProgress * this.primaryPoly.totalMeters;
            if (
                Math.abs(splitDist - this.lastRibbonSplitDist) > 1.8 ||
                Math.abs(widthScale - this.lastRibbonWidthScale) > 0.08
            ) {
                this.lastRibbonWidthScale = widthScale;
                this.rebuildPrimarySplitRibbon(splitDist, widthScale);
            }

            // 2. Animate 3D Directional Chevrons flowing from SPPG -> School
            if (this.chevronMesh && this.chevronCount > 0) {
                const spacing = this.primaryPoly.totalMeters / this.chevronCount;
                const flowSpeed = simulationActive ? 26 : 12;
                const phase = ambientActive || simulationActive ? (clockSec * flowSpeed) % spacing : 0;
                const minVisibleDist = splitDist + (splitDist > 2 ? 4.5 : 1.0);
                const chevScale = Math.max(0.75, widthScale * 0.92);

                for (let i = 0; i < this.chevronCount; i++) {
                    const d = i * spacing + phase;
                    if (d < minVisibleDist || d > this.primaryPoly.totalMeters - 4) {
                        this.tmpObj.position.set(0, -100, 0);
                        this.tmpObj.scale.setScalar(0.0001);
                    } else {
                        const s = samplePolylineAtDist(this.primaryPoly, d);
                        this.tmpObj.position.set(s.x, 0.50, s.z);
                        this.tmpObj.rotation.set(0, s.yawRad, 0);
                        this.tmpObj.scale.setScalar(chevScale);
                    }
                    this.tmpObj.updateMatrix();
                    this.chevronMesh.setMatrixAt(i, this.tmpObj.matrix);
                }
                this.chevronMesh.instanceMatrix.needsUpdate = true;
            }
        }

        // 3. Animate 3D Floating Beacons (gentle daylight bob + zoom-readable scale)
        const beaconScale = Math.max(0.85, Math.min(2.1, widthScale * 0.95));
        [this.startBeacon, this.endBeacon].forEach((b, idx) => {
            if (!b) return;
            const bob = Math.sin(clockSec * 2.1 + idx * Math.PI) * 0.9;
            b.group.scale.setScalar(beaconScale);
            b.head.position.y = b.baseY + bob;
            b.head.rotation.y = clockSec * 0.9 + idx;
            b.ring.position.y = b.baseY + bob;
        });

        // 4. Animate 3D Congestion Zone pulse & floating warning diamond
        if (this.congestionZone && this.congestionRibbonMat) {
            this.congestionRibbonMat.emissiveIntensity = 0.25 + 0.22 * (0.5 + 0.5 * Math.sin(clockSec * 4.2));
            this.congestionGroup.children.forEach(c => {
                if (c.userData?.warnMarker) {
                    c.userData.warnMarker.rotation.y = clockSec * 1.8;
                    c.userData.warnMarker.position.y = 3.8 + Math.sin(clockSec * 3.5) * 0.35;
                }
            });
        }

        // 5. Update Realistic 3D Ambient Traffic Physics (InstancedMesh)
        const activeTraffic = this.trafficVehicles.length > 0 && (ambientActive || simulationActive);
        if (this.carsInstancedMesh && this.brakesInstancedMesh) {
            const carScaleMult = Math.max(1.18, Math.min(2.5, vanScale * 0.78));
            const maxCars = this.tier.maxTrafficVehicles;

            // Pre-check spacing along same poly & dir for realistic bunching behind jams
            for (let i = 0; i < maxCars; i++) {
                const v = this.trafficVehicles[i];
                if (!v) {
                    this.tmpObj.position.set(0, -100, 0);
                    this.tmpObj.scale.setScalar(0.0001);
                    this.tmpObj.updateMatrix();
                    this.carsInstancedMesh.setMatrixAt(i, this.tmpObj.matrix);
                    this.brakesInstancedMesh.setMatrixAt(i, this.tmpObj.matrix);
                    continue;
                }

                // Determine segment traffic speed multiplier
                let targetMult = this.tomtomLevel === 'moderate' ? 0.58 : 1.0;
                let braking = false;

                if (v.isPrimary && v.dir === 1 && this.congestionZone) {
                    const frac = v.dist / v.poly.totalMeters;
                    const { startFrac, endFrac, level } = this.congestionZone;
                    if (frac >= startFrac - 0.05 && frac <= endFrac) {
                        targetMult = level === 'moderate' ? 0.36 : 0.05;
                        braking = true;
                    } else if (frac >= startFrac - 0.14 && frac < startFrac - 0.05) {
                        targetMult = 0.4;
                        braking = true;
                    }
                }

                // Car-following headway check so vehicles never overlap in jams
                for (let j = 0; j < this.trafficVehicles.length; j++) {
                    if (i === j) continue;
                    const other = this.trafficVehicles[j];
                    if (other.poly !== v.poly || other.dir !== v.dir) continue;
                    const gap = (other.dist - v.dist) * v.dir;
                    if (gap > 0 && gap < 11.5 * carScaleMult) {
                        targetMult = Math.min(targetMult, gap < 7.5 * carScaleMult ? 0.02 : 0.32);
                        braking = true;
                    }
                }

                if (activeTraffic && dt > 0) {
                    const targetSpeed = v.baseSpeedMps * targetMult;
                    const accel = targetSpeed < v.currentSpeedMps ? 8.5 : 3.2;
                    v.currentSpeedMps += (targetSpeed - v.currentSpeedMps) * (1 - Math.exp(-accel * dt));
                    v.dist += v.dir * v.currentSpeedMps * dt;

                    if (v.dist > v.poly.totalMeters) v.dist -= v.poly.totalMeters;
                    if (v.dist < 0) v.dist += v.poly.totalMeters;
                }
                v.braking = braking || v.currentSpeedMps < v.baseSpeedMps * 0.35;

                const sample = samplePolylineAtDist(v.poly, v.dist);
                // Indonesia Left-Hand Traffic:
                //   dir = +1 drives in left lane (+leftX, +leftZ)
                //   dir = -1 drives opposite, so ITS left lane is (-leftX, -leftZ)
                const laneSign = v.dir === 1 ? 1 : -1;
                const px = sample.x + sample.leftX * v.laneOffsetMeters * laneSign;
                const pz = sample.z + sample.leftZ * v.laneOffsetMeters * laneSign;
                const yaw = v.dir === 1 ? sample.yawRad : sample.yawRad + Math.PI;

                this.tmpObj.position.set(px, 0.05, pz);
                this.tmpObj.rotation.set(0, yaw, 0);
                this.tmpObj.scale.setScalar(v.scale * carScaleMult);
                this.tmpObj.updateMatrix();
                this.carsInstancedMesh.setMatrixAt(i, this.tmpObj.matrix);

                if (v.braking) {
                    this.brakesInstancedMesh.setMatrixAt(i, this.tmpObj.matrix);
                } else {
                    this.tmpObj.position.set(0, -100, 0);
                    this.tmpObj.scale.setScalar(0.0001);
                    this.tmpObj.updateMatrix();
                    this.brakesInstancedMesh.setMatrixAt(i, this.tmpObj.matrix);
                }
            }

            this.carsInstancedMesh.instanceMatrix.needsUpdate = true;
            this.brakesInstancedMesh.instanceMatrix.needsUpdate = true;
        }

        return Boolean(activeTraffic || (this.primaryPoly && (ambientActive || simulationActive)));
    }

    clearBeacons() {
        while (this.beaconsGroup.children.length > 0) {
            const c = this.beaconsGroup.children[0];
            this.beaconsGroup.remove(c);
            c.traverse(o => {
                if (o.isMesh) {
                    o.geometry?.dispose?.();
                    o.material?.dispose?.();
                }
            });
        }
        this.startBeacon = null;
        this.endBeacon = null;
    }

    clearRouteMeshes() {
        if (this.upcomingCasingMesh) {
            this.routeGroup.remove(this.upcomingCasingMesh);
            this.upcomingCasingMesh.geometry.dispose();
            this.upcomingCasingMesh = null;
        }
        if (this.upcomingCoreMesh) {
            this.routeGroup.remove(this.upcomingCoreMesh);
            this.upcomingCoreMesh.geometry.dispose();
            this.upcomingCoreMesh = null;
        }
        if (this.traversedMesh) {
            this.routeGroup.remove(this.traversedMesh);
            this.traversedMesh.geometry.dispose();
            this.traversedMesh = null;
        }
        this.altMeshes.forEach(m => {
            this.routeGroup.remove(m);
            m.geometry.dispose();
        });
        this.altMeshes = [];
        if (this.chevronMesh) {
            this.routeGroup.remove(this.chevronMesh);
            this.chevronMesh = null;
            this.chevronCount = 0;
        }
        this.clearBeacons();
    }

    clearAll() {
        this.primaryPoly = null;
        this.altPolys = [];
        this.clearRouteMeshes();
        this.clearCongestion();
        this.spawnAmbientTraffic();
    }

    dispose() {
        this.clearRouteMeshes();
        this.clearCongestion();
        if (this.carsInstancedMesh) this.trafficGroup.remove(this.carsInstancedMesh);
        if (this.brakesInstancedMesh) this.trafficGroup.remove(this.brakesInstancedMesh);

        [
            this.carGeo,
            this.carMat,
            this.brakeGeo,
            this.brakeMat,
            this.chevronGeo,
            this.chevronMat,
            this.matUpcomingCasing,
            this.matUpcomingCore,
            this.matTraversed,
            this.matAltCasing,
            this.matAltCore,
        ].forEach(res => res?.dispose?.());

        this.trafficVehicles = [];
    }
}
