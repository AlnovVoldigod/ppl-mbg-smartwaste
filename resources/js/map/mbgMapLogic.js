/**
 * Pure Geospatial, Traffic, Food-Safety SLA & Route Logic for MBG SmartWaste.
 * Zero DOM / Google Maps SDK runtime dependencies so all rules are deterministically unit-testable.
 */

export const SURABAYA_SIDOARJO_DEFAULT = Object.freeze({
    center: { lat: -7.2892, lng: 112.7344 },
    zoom: 12.5,
    tilt3d: 48,
    tilt3dFocus: 58,
    heading3d: -15,
    bounds: {
        south: -7.56,
        west: 112.50,
        north: -7.16,
        east: 112.86,
    },
});

export const SPEED_COLOR_MAP = Object.freeze({
    NORMAL: '#059669',
    SLOW: '#F59E0B',
    TRAFFIC_JAM: '#DC2626',
});

export function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

export function formatKmId(km) {
    return Number(km || 0).toFixed(1).replace('.', ',');
}

export function shortestAngleDelta(fromDeg, toDeg) {
    return ((((toDeg - fromDeg) % 360) + 540) % 360) - 180;
}

/**
 * Compute geodesic distance in meters between two [lng, lat] points.
 */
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

export function calculateDistanceKm(lat1, lon1, lat2, lon2) {
    return haversineMeters([lon1, lat1], [lon2, lat2]) / 1000;
}

/**
 * Compute forward azimuth bearing in degrees (0 = North, 90 = East) from p1 [lng, lat] to p2 [lng, lat].
 */
export function calculateBearing(p1, p2) {
    const toRad = d => (d * Math.PI) / 180;
    const toDeg = r => (r * 180) / Math.PI;
    const y = Math.sin(toRad(p2[0] - p1[0])) * Math.cos(toRad(p2[1]));
    const x =
        Math.cos(toRad(p1[1])) * Math.sin(toRad(p2[1])) -
        Math.sin(toRad(p1[1])) * Math.cos(toRad(p2[1])) * Math.cos(toRad(p2[0] - p1[0]));
    return (toDeg(Math.atan2(y, x)) + 360) % 360;
}

/**
 * Evaluate MBG Food-Safety SLA status based on ETA minutes and presence of long TRAFFIC_JAM segments.
 */
export function evaluateFoodSafetySla(durationMinutes, hasLongTrafficJam = false, alternatives = []) {
    const dur = Math.max(0, Math.round(Number(durationMinutes || 0)));
    let bestAltIndex = null;
    let bestSavings = 0;

    (alternatives || []).forEach((alt, idx) => {
        const altDur = Math.max(1, Math.round(Number(alt?.duration_minutes || 999)));
        const altJam = Boolean(alt?.has_long_traffic_jam);
        const diff = dur - altDur;
        if (diff > bestSavings || (hasLongTrafficJam && !altJam && bestAltIndex === null)) {
            bestSavings = Math.max(0, diff);
            bestAltIndex = idx;
        }
    });

    if (dur > 45 || hasLongTrafficJam) {
        return {
            level: 'risk',
            tone: 'rose',
            label: 'Risiko Penurunan Mutu/Suhu',
            recommend_alternative: bestAltIndex !== null,
            recommended_alternative_index: bestAltIndex,
            potential_savings_minutes: bestSavings,
            message: hasLongTrafficJam
                ? 'Segmen macet parah terdeteksi di jalur utama. Disarankan beralih ke rute alternatif tercepat.'
                : 'Estimasi tempuh melebihi 45 menit. Pertimbangkan rute alternatif agar mutu makanan tetap aman.',
        };
    }

    if (dur > 30) {
        return {
            level: 'monitor',
            tone: 'amber',
            label: 'Pantau — Lalu Lintas Padat',
            recommend_alternative: bestAltIndex !== null && bestSavings >= 3,
            recommended_alternative_index: bestSavings >= 3 ? bestAltIndex : null,
            potential_savings_minutes: bestSavings,
            message: 'Durasi tempuh 31–45 menit akibat kepadatan arus. Pantau pengiriman secara berkala.',
        };
    }

    return {
        level: 'safe',
        tone: 'emerald',
        label: 'Aman — Mutu Terjaga',
        recommend_alternative: false,
        recommended_alternative_index: null,
        potential_savings_minutes: 0,
        message: 'Estimasi tiba <= 30 menit. Suhu dan mutu pangan MBG dalam batas aman.',
    };
}

/**
 * Compute formatted WIB ETA from HH:MM departure input and duration in minutes.
 */
export function computeWibEta(departureHHMM, durationMinutes) {
    let baseHours = 7;
    let baseMinutes = 0;

    if (typeof departureHHMM === 'string' && /^\d{1,2}:\d{2}$/.test(departureHHMM.trim())) {
        const [h, m] = departureHHMM.trim().split(':').map(Number);
        if (Number.isFinite(h) && Number.isFinite(m)) {
            baseHours = Math.max(0, Math.min(23, h));
            baseMinutes = Math.max(0, Math.min(59, m));
        }
    }

    const totalMinutes = (baseHours * 60 + baseMinutes + Math.max(0, Math.round(Number(durationMinutes || 0)))) % (24 * 60);
    const outH = String(Math.floor(totalMinutes / 60)).padStart(2, '0');
    const outM = String(totalMinutes % 60).padStart(2, '0');

    return {
        hhmm: `${outH}:${outM}`,
        label: `${outH}:${outM} WIB`,
        totalMinutes,
    };
}

/**
 * Generate concise Indonesian delta label for alternative route info pills.
 */
export function computeAlternativeTimeDeltaLabel(primaryMinutes, altMinutes) {
    const diff = Math.round(Number(altMinutes || 0)) - Math.round(Number(primaryMinutes || 0));
    if (diff < 0) {
        return `Lebih cepat ${Math.abs(diff)} mnt`;
    }
    if (diff > 0) {
        return `+${diff} mnt`;
    }
    return 'Waktu sama';
}

/**
 * Split a [lng, lat] route polyline into traveled (behind van) and remaining segments at a fractional progress [0..1].
 */
export function splitPolylineByProgress(coords, progress) {
    if (!Array.isArray(coords) || coords.length < 2) {
        return { traveled: [], remaining: coords || [], position: null, bearing: 0 };
    }

    const clamped = Math.max(0, Math.min(1, Number(progress || 0)));
    const cum = [0];
    let total = 0;
    for (let i = 1; i < coords.length; i++) {
        total += haversineMeters(coords[i - 1], coords[i]);
        cum.push(total);
    }

    if (total <= 0.01 || clamped <= 0) {
        return {
            traveled: [coords[0]],
            remaining: coords.slice(),
            position: coords[0],
            bearing: calculateBearing(coords[0], coords[1]),
        };
    }

    if (clamped >= 1) {
        const last = coords[coords.length - 1];
        return {
            traveled: coords.slice(),
            remaining: [last],
            position: last,
            bearing: calculateBearing(coords[coords.length - 2], last),
        };
    }

    const target = clamped * total;
    let idx = 0;
    while (idx < cum.length - 2 && cum[idx + 1] < target) {
        idx++;
    }

    const segStart = cum[idx];
    const segLen = Math.max(0.01, cum[idx + 1] - segStart);
    const t = Math.max(0, Math.min(1, (target - segStart) / segLen));

    const p1 = coords[idx];
    const p2 = coords[idx + 1];
    const pos = [p1[0] + (p2[0] - p1[0]) * t, p1[1] + (p2[1] - p1[1]) * t];

    return {
        traveled: [...coords.slice(0, idx + 1), pos],
        remaining: [pos, ...coords.slice(idx + 1)],
        position: pos,
        bearing: calculateBearing(p1, p2),
    };
}

/**
 * Synthesize a clean bypass detour around a congested segment when testing reroute confirmation.
 */
export function buildSyntheticDetourRoute(primaryRoute, startFrac, endFrac) {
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

    const detourCoords = [...coords.slice(0, sIdx + 1), ...detourBridge, ...coords.slice(eIdx)];
    const durationMin = Math.max(1, Math.round(Number(primaryRoute.duration_minutes || 8) + 2));

    return {
        name: 'Rute Alternatif Bebas Macet',
        coordinates: detourCoords,
        lat_lngs: detourCoords.map(c => [c[1], c[0]]),
        distance_km: Number((Number(primaryRoute.distance_km || 2) * 1.07).toFixed(2)),
        duration_minutes: durationMin,
        static_duration_minutes: durationMin,
        traffic_delay_minutes: 0,
        has_long_traffic_jam: false,
        traffic_segments: [
            {
                speed: 'NORMAL',
                status: 'smooth',
                color: SPEED_COLOR_MAP.NORMAL,
                label: 'Arus Lancar',
                coordinates: detourCoords,
            },
        ],
        steps: primaryRoute.steps || [],
        food_safety_sla: evaluateFoodSafetySla(durationMin, false),
    };
}

/**
 * Database-first local filter for SPPG and Schools (0 Google API billing cost).
 */
export function filterLocalUnits(sppgs, schools, rawQuery = '', filterMode = 'all') {
    const q = String(rawQuery || '').trim().toLowerCase();
    const matches = [];

    if (filterMode === 'all' || filterMode === 'sppg') {
        (sppgs || []).forEach(s => {
            if (
                !q ||
                s.name?.toLowerCase().includes(q) ||
                s.address?.toLowerCase().includes(q)
            ) {
                matches.push({
                    type: 'sppg',
                    item: s,
                    title: s.name || 'Dapur SPPG',
                    subtitle: s.address || 'Fasilitas Dapur SPPG',
                });
            }
        });
    }

    if (filterMode === 'all' || filterMode === 'school') {
        (schools || []).forEach(sch => {
            if (
                !q ||
                sch.name?.toLowerCase().includes(q) ||
                sch.address?.toLowerCase().includes(q)
            ) {
                matches.push({
                    type: 'school',
                    item: sch,
                    title: sch.name || 'Sekolah Penerima',
                    subtitle: sch.student_quota
                        ? `Kuota: ${Number(sch.student_quota).toLocaleString('id-ID')} siswa`
                        : sch.address || 'Sekolah MBG',
                });
            }
        });
    }

    return matches;
}

/**
 * Resolve today's active delivery status badge for a school marker.
 */
export function getDeliveryStatusForSchool(deliveries, schoolId) {
    if (!Array.isArray(deliveries) || schoolId === undefined || schoolId === null) return null;
    const match = deliveries.find(d => d?.school && String(d.school.id) === String(schoolId));
    return match?.status || null;
}

/**
 * Compute zoom-adaptive physical scale multiplier for the 3D MBG delivery van so it remains
 * clearly readable across zoom levels 11–20 without dominating street intersections.
 */
export function resolveZoomAdaptiveVanScale(zoom) {
    const z = Number.isFinite(zoom) ? zoom : 15;
    // At zoom 17.5 -> ~1.6x real meters; zooming out boosts scale gently so van remains visible
    const scale = Math.pow(2, Math.max(0, 17.5 - z) * 0.55) * 1.45;
    return Math.max(1.0, Math.min(18.0, Number(scale.toFixed(3))));
}
