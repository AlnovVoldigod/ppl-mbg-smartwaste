import * as THREE from 'three';
import { lngLatToLocalMeters } from './ThreeWorldEngine.js';

const EMPTY_FC = { type: 'FeatureCollection', features: [] };

/**
 * Merge multiple BufferGeometries with solid per-part vertex colors into 1 BufferGeometry
 * so complex low-poly trees or street lamps draw in strictly 1 InstancedMesh draw call.
 */
function mergeVertexColoredGeometries(parts) {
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

function seededRand(seed) {
    const x = Math.sin(seed * 12.9898 + 78.233) * 43758.5453;
    return x - Math.floor(x);
}

/**
 * Manages the surrounding 3D urban architecture & environment across Surabaya-Sidoarjo:
 *  1. MapLibre Architectural 3D Building Extrusions (Apple Maps / Mapbox Standard daylight palette,
 *     site clearance around SPPG/School, desktop hover highlight #A7F3D0, click info queries).
 *  2. Soft daylight natural water (Kali Mas) & park contrast + synchronized sun lighting & sky.
 *  3. Instanced 3D Low-Poly Urban Trees (1 Draw Call) around SPPG, Schools, and route corridors.
 *  4. Instanced 3D Ultra-Slender Street Lamps (1 Draw Call) on active route corridor at zoom >= 16.
 */
export class UrbanEnvironmentLayer {
    constructor(options = {}) {
        this.tier = options.tier || {
            isLowTier: false,
            treeDensityFactor: 1.0,
            enableStreetLamps: true,
            enableBuildingHover: true,
        };

        this.map = null;
        this.currentMode = 'buildings3d';
        this.siteExclusionGeoJson = null;

        // Interactive building hover state
        this.lastHoverTs = 0;
        this.hoveredFeatureSig = null;
        this.lastSkyPitchHigh = null;

        // Three.js scene integration
        this.sceneGroup = null;
        this.treesMesh = null;
        this.streetLampsMesh = null;
        this.treeGeo = null;
        this.treeMat = null;
        this.lampGeo = null;
        this.lampMat = null;

        this.sppgSites = [];
        this.schoolSites = [];
        this.corridorTreePlacements = [];
        this.lampPlacements = [];
        this.lastAppliedBuildingScale = -1;

        this.tmpObj = new THREE.Object3D();
        this.tmpColor = new THREE.Color();
    }

    attachMap(map) {
        this.map = map;
    }

    attachSceneGroup(group, tier) {
        this.sceneGroup = group;
        if (tier) this.tier = tier;
        this.ensureSharedThreeAssets();
        this.rebuildTreesMesh();
        this.rebuildStreetLampsMesh();
    }

    setSiteExclusionsFromRaw(sppgs = [], schools = []) {
        const features = [];
        [...sppgs, ...schools].forEach(pt => {
            const lat = parseFloat(pt.latitude);
            const lng = parseFloat(pt.longitude);
            if (!lat || !lng) return;
            features.push({
                type: 'Feature',
                properties: {},
                geometry: { type: 'Point', coordinates: [lng, lat] },
            });
        });
        this.siteExclusionGeoJson = features.length > 0
            ? { type: 'FeatureCollection', features }
            : null;
    }

    /**
     * Configure MapLibre style layers: natural water/park contrast, daylight sun light,
     * architectural height-tiered 3D buildings, site clearance, and sky horizon blend.
     */
    setupMapLayers(mode = 'buildings3d') {
        this.currentMode = mode;
        if (!this.map) return;

        this.applyNaturalContrast();
        this.setupExtruded3DBuildings();
        this.applyUnifiedDaylightLight();
        this.syncAtmosphereForPitch(true);
    }

    applyUnifiedDaylightLight() {
        if (!this.map) return;
        try {
            // Synchronized with ThreeWorldEngine DirectionalLight (azimuth ~210 deg SW daylight)
            // Soft intensity keeps shaded architectural facades crisp & airy (Apple Maps daylight)
            this.map.setLight({
                anchor: 'map',
                color: '#FFFBEB',
                intensity: 0.34,
                position: [1.35, 210, 44],
            });
        } catch (_) {}
    }

    syncAtmosphereForPitch(force = false) {
        if (!this.map || typeof this.map.setSky !== 'function') return;
        const pitch = this.map.getPitch();
        const isHighPitch = this.currentMode === 'buildings3d' && pitch > 40;
        if (!force && this.lastSkyPitchHigh === isHighPitch) return;
        this.lastSkyPitchHigh = isHighPitch;

        try {
            this.map.setSky({
                'sky-color': '#DCEEFF',
                'sky-horizon-blend': isHighPitch ? 0.52 : 0.24,
                'horizon-color': '#F8FAFC',
                'horizon-fog-blend': isHighPitch ? 0.6 : 0.18,
                'fog-color': '#F1F5F9',
                'fog-ground-blend': isHighPitch ? 0.38 : 0.08,
                'atmosphere-blend': ['interpolate', ['linear'], ['zoom'], 10, 0.72, 16, 0.4],
            });
        } catch (_) {}
    }

    /**
     * Harmonize waterways (Kali Mas) & city parks/green spaces with the 3D daylight palette.
     */
    applyNaturalContrast() {
        if (!this.map || this.currentMode !== 'buildings3d') return;
        const style = this.map.getStyle();
        if (!style?.layers) return;

        style.layers.forEach(layer => {
            if (layer.type !== 'fill') return;
            const srcLayer = layer['source-layer'] || '';
            const id = (layer.id || '').toLowerCase();

            try {
                if (srcLayer === 'water' || id.includes('water')) {
                    this.map.setPaintProperty(layer.id, 'fill-color', '#BAE6FD');
                } else if (
                    srcLayer === 'park' ||
                    (srcLayer === 'landcover' && (id.includes('grass') || id.includes('wood') || id.includes('green'))) ||
                    (srcLayer === 'landuse' && (id.includes('park') || id.includes('grass') || id.includes('cemetery')))
                ) {
                    this.map.setPaintProperty(layer.id, 'fill-color', '#D1FAE5');
                }
            } catch (_) {}
        });
    }

    /**
     * Architectural Height-Tiered 3D Building Extrusions:
     *  - < 10m (residential): #F1EFEA (warm off-white)
     *  - 10-25m (commercial/office): #DFE5ED (limestone slate)
     *  - > 25m (high-rise): #CBD5E1 -> #94A3B8 (architectural glass tint)
     *  - Vertical gradient + opacity 0.94 + SPPG/School clearance radius (36m)
     */
    setupExtruded3DBuildings() {
        if (!this.map || this.currentMode !== 'buildings3d') return;
        if (this.map.getLayer('mbg-3d-buildings')) return;

        const style = this.map.getStyle();
        if (!style?.sources) return;

        const vectorEntry = Object.entries(style.sources).find(([, s]) => s && s.type === 'vector');
        if (!vectorEntry) return;

        const [vectorSourceName] = vectorEntry;
        const layers = style.layers || [];
        const firstSymbolLayer = layers.find(l => l.type === 'symbol' && l.layout && l.layout['text-field']);

        try {
            // Hide default flat/gray style 3D buildings so ours is the single clean architectural layer
            ['building-3d', 'building_3d', '3d-buildings'].forEach(id => {
                if (this.map.getLayer(id)) {
                    this.map.setLayoutProperty(id, 'visibility', 'none');
                }
            });

            const layerDef = {
                id: 'mbg-3d-buildings',
                source: vectorSourceName,
                'source-layer': 'building',
                type: 'fill-extrusion',
                minzoom: 13.0,
                paint: {
                    'fill-extrusion-color': [
                        'interpolate',
                        ['linear'],
                        ['coalesce', ['get', 'render_height'], ['get', 'height'], 10],
                        0, '#F1EFEA',
                        9.9, '#F1EFEA',
                        10, '#DFE5ED',
                        25, '#CBD5E1',
                        65, '#B0C0D4',
                    ],
                    'fill-extrusion-height': [
                        'interpolate',
                        ['linear'],
                        ['zoom'],
                        13.0, 0,
                        13.8, ['coalesce', ['get', 'render_height'], ['get', 'height'], 10],
                    ],
                    'fill-extrusion-base': [
                        'interpolate',
                        ['linear'],
                        ['zoom'],
                        13.0, 0,
                        13.8, ['coalesce', ['get', 'render_min_height'], ['get', 'min_height'], 0],
                    ],
                    'fill-extrusion-opacity': 0.94,
                    'fill-extrusion-vertical-gradient': true,
                },
            };

            if (this.siteExclusionGeoJson) {
                layerDef.filter = ['>', ['distance', this.siteExclusionGeoJson], 36];
            }

            this.map.addLayer(layerDef, firstSymbolLayer ? firstSymbolLayer.id : undefined);

            if (!this.map.getSource('mbg-building-hover-src')) {
                this.map.addSource('mbg-building-hover-src', { type: 'geojson', data: EMPTY_FC });
            }
            if (!this.map.getLayer('mbg-3d-buildings-highlight')) {
                this.map.addLayer(
                    {
                        id: 'mbg-3d-buildings-highlight',
                        type: 'fill-extrusion',
                        source: 'mbg-building-hover-src',
                        paint: {
                            'fill-extrusion-color': '#A7F3D0',
                            'fill-extrusion-height': ['get', 'height'],
                            'fill-extrusion-base': ['get', 'base'],
                            'fill-extrusion-opacity': 0.95,
                            'fill-extrusion-vertical-gradient': true,
                        },
                    },
                    firstSymbolLayer ? firstSymbolLayer.id : undefined
                );
            }
        } catch (err) {
            console.warn('3D city extrusion unavailable in current style:', err);
        }
    }

    handleBuildingHoverMove(e) {
        if (!this.tier.enableBuildingHover || !this.map) return;
        if (this.currentMode !== 'buildings3d' || !this.map.getLayer('mbg-3d-buildings')) return;

        const now = performance.now();
        if (now - this.lastHoverTs < 36) return;
        this.lastHoverTs = now;

        let features = [];
        try {
            features = this.map.queryRenderedFeatures(e.point, { layers: ['mbg-3d-buildings'] });
        } catch (_) {
            return;
        }

        const src = this.map.getSource('mbg-building-hover-src');
        if (!features.length) {
            this.clearBuildingHover();
            return;
        }

        const feat = features[0];
        this.map.getCanvas().style.cursor = 'pointer';

        const sig = `${feat.id ?? ''}-${feat.properties?.render_height ?? ''}-${feat.geometry?.coordinates?.[0]?.[0]?.[0] ?? ''}`;
        if (this.hoveredFeatureSig === sig) return;
        this.hoveredFeatureSig = sig;

        if (src && feat.geometry) {
            const height = Number(feat.properties?.render_height ?? feat.properties?.height ?? 10);
            const base = Number(feat.properties?.render_min_height ?? feat.properties?.min_height ?? 0);
            src.setData({
                type: 'Feature',
                properties: { height, base },
                geometry: feat.geometry,
            });
        }
    }

    clearBuildingHover() {
        if (this.hoveredFeatureSig === null) return;
        this.hoveredFeatureSig = null;
        if (this.map) {
            this.map.getCanvas().style.cursor = '';
            const src = this.map.getSource('mbg-building-hover-src');
            if (src) src.setData(EMPTY_FC);
        }
    }

    queryBuildingAtPoint(point) {
        if (!this.map || this.currentMode !== 'buildings3d' || !this.map.getLayer('mbg-3d-buildings')) {
            return null;
        }
        try {
            const features = this.map.queryRenderedFeatures(point, { layers: ['mbg-3d-buildings'] });
            if (!features.length) return null;
            const feat = features[0];
            const props = feat.properties || {};
            const name = props['name:id'] || props['name:latin'] || props.name || null;
            const height = Math.max(4, Math.round(Number(props.render_height ?? props.height ?? 10)));
            return {
                name,
                heightMeters: height,
                category: props.building || props.class || null,
            };
        } catch (_) {
            return null;
        }
    }

    /* =====================================================================
     * 3D Instanced Vegetation (1 Draw Call) & High-Zoom Street Lamps (1 Draw Call)
     * ===================================================================== */

    ensureSharedThreeAssets() {
        if (this.treeGeo && this.lampGeo) return;

        const seg = this.tier.isLowTier ? 5 : 7;

        // 1. Merged vertex-colored low-poly tree (trunk + lower matte green + upper bright leaf tier)
        const trunk = new THREE.CylinderGeometry(0.22, 0.34, 2.3, seg);
        trunk.translate(0, 1.15, 0);

        const lowerCrown = new THREE.ConeGeometry(1.85, 3.3, seg);
        lowerCrown.translate(0, 3.35, 0);

        const upperCrown = new THREE.ConeGeometry(1.38, 2.75, seg);
        upperCrown.translate(0, 4.95, 0);

        this.treeGeo = mergeVertexColoredGeometries([
            { geometry: trunk, color: 0x78350f },
            { geometry: lowerCrown, color: 0x15803d },
            { geometry: upperCrown, color: 0x22c55e },
        ]);
        trunk.dispose();
        lowerCrown.dispose();
        upperCrown.dispose();

        this.treeMat = new THREE.MeshStandardMaterial({
            vertexColors: true,
            roughness: 0.78,
            metalness: 0.02,
        });

        // 2. Merged ultra-slender architectural street lamp (pole + curved arm + luminaire head)
        const pole = new THREE.CylinderGeometry(0.08, 0.13, 7.2, 6);
        pole.translate(0, 3.6, 0);

        const arm = new THREE.BoxGeometry(0.1, 0.1, 1.55);
        arm.translate(0, 7.1, 0.7);

        const head = new THREE.BoxGeometry(0.32, 0.12, 0.62);
        head.translate(0, 7.02, 1.4);

        this.lampGeo = mergeVertexColoredGeometries([
            { geometry: pole, color: 0x64748b },
            { geometry: arm, color: 0x94a3b8 },
            { geometry: head, color: 0xfef9c3 },
        ]);
        pole.dispose();
        arm.dispose();
        head.dispose();

        this.lampMat = new THREE.MeshStandardMaterial({
            vertexColors: true,
            roughness: 0.38,
            metalness: 0.42,
        });
    }

    syncFacilitySites(sppgSites = [], schoolSites = []) {
        this.sppgSites = sppgSites;
        this.schoolSites = schoolSites;
        this.rebuildTreesMesh();
    }

    /**
     * Populate roadside low-poly trees + selective street lamps along the active route corridor.
     */
    syncRouteCorridor(routeCoords = []) {
        this.corridorTreePlacements = [];
        this.lampPlacements = [];

        if (!Array.isArray(routeCoords) || routeCoords.length < 2) {
            this.rebuildTreesMesh();
            this.rebuildStreetLampsMesh();
            return;
        }

        const pts = routeCoords.map(([lng, lat]) => lngLatToLocalMeters(lng, lat, 0));
        const treeSpacing = this.tier.treeDensityFactor < 0.75 ? 95 : 46;
        const lampSpacing = 74;

        let treeAcc = 24;
        let lampAcc = 32;
        let seedIdx = 1;

        const isNearFacility = (x, z) => {
            for (const s of this.sppgSites) {
                const dx = x - s.x;
                const dz = z - s.z;
                if (dx * dx + dz * dz < 28 * 28) return true;
            }
            for (const s of this.schoolSites) {
                const dx = x - s.x;
                const dz = z - s.z;
                if (dx * dx + dz * dz < 28 * 28) return true;
            }
            return false;
        };

        for (let i = 0; i < pts.length - 1; i++) {
            const a = pts[i];
            const b = pts[i + 1];
            const dx = b.x - a.x;
            const dz = b.z - a.z;
            const segLen = Math.hypot(dx, dz);
            if (segLen < 0.5) continue;

            const tx = dx / segLen;
            const tz = dz / segLen;
            // Right perpendicular in (x=East, z=South)
            const rx = -tz;
            const rz = tx;

            // Place corridor roadside trees
            let d = treeAcc;
            while (d <= segLen && this.corridorTreePlacements.length < (this.tier.isLowTier ? 60 : 160)) {
                const bx = a.x + tx * d;
                const bz = a.z + tz * d;
                const side = seedIdx % 2 === 0 ? 1 : -1;
                const lateral = 11.5 + seededRand(seedIdx * 3.1) * 4.5;
                const px = bx + rx * side * lateral;
                const pz = bz + rz * side * lateral;

                if (!isNearFacility(px, pz)) {
                    this.corridorTreePlacements.push({
                        x: px,
                        z: pz,
                        scale: 0.78 + seededRand(seedIdx * 7.3) * 0.45,
                        rotY: seededRand(seedIdx * 11.7) * Math.PI * 2,
                        tint: 0.88 + seededRand(seedIdx * 5.9) * 0.2,
                    });
                }

                seedIdx++;
                d += treeSpacing;
            }
            treeAcc = d - segLen;

            // Place ultra-slender corridor street lamps (desktop high-zoom only)
            if (this.tier.enableStreetLamps) {
                let ld = lampAcc;
                while (ld <= segLen && this.lampPlacements.length < 110) {
                    const bx = a.x + tx * ld;
                    const bz = a.z + tz * ld;
                    const side = this.lampPlacements.length % 2 === 0 ? 1 : -1;
                    const lateral = 6.2;
                    const px = bx + rx * side * lateral;
                    const pz = bz + rz * side * lateral;

                    if (!isNearFacility(px, pz)) {
                        // Rotate arm (+Z local) to point inward toward the road centerline
                        const toRoadX = -rx * side;
                        const toRoadZ = -rz * side;
                        const rotY = Math.atan2(toRoadX, toRoadZ);
                        this.lampPlacements.push({ x: px, z: pz, rotY });
                    }
                    ld += lampSpacing;
                }
                lampAcc = ld - segLen;
            }
        }

        this.rebuildTreesMesh();
        this.rebuildStreetLampsMesh();
    }

    rebuildTreesMesh() {
        if (!this.sceneGroup) return;
        this.ensureSharedThreeAssets();

        if (this.treesMesh) {
            this.sceneGroup.remove(this.treesMesh);
            this.treesMesh = null;
        }

        const sppgOffsets = this.tier.treeDensityFactor < 0.75
            ? [[-14.8, 8.8, 0.98], [14.8, 8.8, 0.92]]
            : [[-14.8, 8.8, 1.05], [14.8, 8.8, 0.96], [-15.0, -5.8, 0.9], [15.0, -5.8, 1.02], [0.5, 12.6, 0.86]];

        const schoolOffsets = this.tier.treeDensityFactor < 0.75
            ? [[15.2, 8.8, 1.0], [-15.2, -9.2, 0.9]]
            : [[15.2, 8.8, 1.04], [-15.2, -9.2, 0.92], [15.2, -9.0, 0.88], [14.8, 2.0, 1.0], [-15.2, 1.8, 0.86]];

        this.facilityTreeBindings = [];
        let seed = 101;

        this.sppgSites.forEach(site => {
            sppgOffsets.forEach(([ox, oz, sc]) => {
                this.facilityTreeBindings.push({
                    site,
                    ox,
                    oz,
                    scale: sc,
                    rotY: seededRand(seed++) * Math.PI * 2,
                    tint: 0.9 + seededRand(seed++) * 0.18,
                });
            });
        });

        this.schoolSites.forEach(site => {
            schoolOffsets.forEach(([ox, oz, sc]) => {
                this.facilityTreeBindings.push({
                    site,
                    ox,
                    oz,
                    scale: sc,
                    rotY: seededRand(seed++) * Math.PI * 2,
                    tint: 0.9 + seededRand(seed++) * 0.18,
                });
            });
        });

        const totalCount = this.facilityTreeBindings.length + this.corridorTreePlacements.length;
        if (totalCount === 0) return;

        // Single InstancedMesh draw call for ALL city, yard & corridor 3D trees
        const mesh = new THREE.InstancedMesh(this.treeGeo, this.treeMat, totalCount);
        mesh.frustumCulled = false;

        let idx = 0;
        for (const item of this.facilityTreeBindings) {
            this.tmpColor.setRGB(item.tint, Math.min(1.06, item.tint + 0.04), item.tint);
            mesh.setColorAt(idx++, this.tmpColor);
        }
        for (const item of this.corridorTreePlacements) {
            this.tmpColor.setRGB(item.tint, Math.min(1.06, item.tint + 0.03), item.tint);
            mesh.setColorAt(idx++, this.tmpColor);
        }
        if (mesh.instanceColor) mesh.instanceColor.needsUpdate = true;

        this.treesMesh = mesh;
        this.sceneGroup.add(mesh);
        this.lastAppliedBuildingScale = -1;
    }

    rebuildStreetLampsMesh() {
        if (!this.sceneGroup) return;
        this.ensureSharedThreeAssets();

        if (this.streetLampsMesh) {
            this.sceneGroup.remove(this.streetLampsMesh);
            this.streetLampsMesh = null;
        }

        if (!this.tier.enableStreetLamps || this.lampPlacements.length === 0) return;

        const mesh = new THREE.InstancedMesh(this.lampGeo, this.lampMat, this.lampPlacements.length);
        mesh.frustumCulled = false;

        for (let i = 0; i < this.lampPlacements.length; i++) {
            const p = this.lampPlacements[i];
            this.tmpObj.position.set(p.x, 0.02, p.z);
            this.tmpObj.rotation.set(0, p.rotY, 0);
            this.tmpObj.scale.setScalar(1);
            this.tmpObj.updateMatrix();
            mesh.setMatrixAt(i, this.tmpObj.matrix);
        }
        mesh.instanceMatrix.needsUpdate = true;
        mesh.visible = false; // Enabled automatically when zoom >= 16

        this.streetLampsMesh = mesh;
        this.sceneGroup.add(mesh);
    }

    /**
     * Update instanced tree transforms when zoom changes & toggle street lamps at zoom >= 16.
     */
    updateThreeProps(zoom, buildingScale = 1) {
        if (this.streetLampsMesh) {
            this.streetLampsMesh.visible = Boolean(this.tier.enableStreetLamps && zoom >= 16.0);
        }

        if (!this.treesMesh) return;
        const clampedCorridorScale = Math.max(0.85, Math.min(1.45, buildingScale * 0.72));
        if (Math.abs(buildingScale - this.lastAppliedBuildingScale) < 0.015) return;
        this.lastAppliedBuildingScale = buildingScale;

        let idx = 0;
        for (const item of this.facilityTreeBindings) {
            this.tmpObj.position.set(
                item.site.x + item.ox * buildingScale,
                0.04,
                item.site.z + item.oz * buildingScale
            );
            this.tmpObj.rotation.set(0, item.rotY, 0);
            this.tmpObj.scale.setScalar(item.scale * buildingScale);
            this.tmpObj.updateMatrix();
            this.treesMesh.setMatrixAt(idx++, this.tmpObj.matrix);
        }

        for (const item of this.corridorTreePlacements) {
            this.tmpObj.position.set(item.x, 0.04, item.z);
            this.tmpObj.rotation.set(0, item.rotY, 0);
            this.tmpObj.scale.setScalar(item.scale * clampedCorridorScale);
            this.tmpObj.updateMatrix();
            this.treesMesh.setMatrixAt(idx++, this.tmpObj.matrix);
        }

        this.treesMesh.instanceMatrix.needsUpdate = true;
    }

    disposeThreeProps() {
        if (this.treesMesh && this.sceneGroup) {
            this.sceneGroup.remove(this.treesMesh);
        }
        if (this.streetLampsMesh && this.sceneGroup) {
            this.sceneGroup.remove(this.streetLampsMesh);
        }
        this.treesMesh = null;
        this.streetLampsMesh = null;
        this.treeGeo?.dispose?.();
        this.treeMat?.dispose?.();
        this.lampGeo?.dispose?.();
        this.lampMat?.dispose?.();
        this.treeGeo = null;
        this.treeMat = null;
        this.lampGeo = null;
        this.lampMat = null;
        this.corridorTreePlacements = [];
        this.lampPlacements = [];
    }
}
