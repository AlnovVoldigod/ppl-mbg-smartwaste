/**
 * Backward-compatibility re-export shim.
 * The unified 3D WebGL engine now lives in ThreeWorldEngine.js.
 */
export {
    ThreeWorldEngine as ThreeAssetLayer,
    ThreeWorldEngine,
    ORIGIN_LNG,
    ORIGIN_LAT,
    ORIGIN_METER_SCALE,
    lngLatToLocalMeters,
    shortestAngleDelta,
    detectPerformanceTier,
    detectLowTierDevice,
} from './ThreeWorldEngine.js';
