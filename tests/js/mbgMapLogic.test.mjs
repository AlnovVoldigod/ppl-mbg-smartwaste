import test from 'node:test';
import assert from 'node:assert/strict';
import {
    SURABAYA_SIDOARJO_DEFAULT,
    buildSyntheticDetourRoute,
    calculateBearing,
    calculateDistanceKm,
    computeAlternativeTimeDeltaLabel,
    computeWibEta,
    evaluateFoodSafetySla,
    filterLocalUnits,
    formatKmId,
    getDeliveryStatusForSchool,
    haversineMeters,
    resolveZoomAdaptiveVanScale,
    shortestAngleDelta,
    splitPolylineByProgress,
} from '../../resources/js/map/mbgMapLogic.js';

test('SURABAYA_SIDOARJO_DEFAULT uses Surabaya-Sidoarjo operational center and zoom', () => {
    assert.equal(SURABAYA_SIDOARJO_DEFAULT.center.lat, -7.2892);
    assert.equal(SURABAYA_SIDOARJO_DEFAULT.center.lng, 112.7344);
    assert.equal(SURABAYA_SIDOARJO_DEFAULT.zoom, 12.5);
});

test('evaluateFoodSafetySla classifies <=30 min as Aman, 31-45 min as Pantau, >45 min or long jam as Risiko', () => {
    const safe = evaluateFoodSafetySla(24, false, []);
    assert.equal(safe.level, 'safe');
    assert.equal(safe.label, 'Aman — Mutu Terjaga');
    assert.equal(safe.recommend_alternative, false);

    const monitor = evaluateFoodSafetySla(38, false, [{ duration_minutes: 31, has_long_traffic_jam: false }]);
    assert.equal(monitor.level, 'monitor');
    assert.equal(monitor.label, 'Pantau — Lalu Lintas Padat');
    assert.equal(monitor.recommend_alternative, true);
    assert.equal(monitor.recommended_alternative_index, 0);
    assert.equal(monitor.potential_savings_minutes, 7);

    const riskByDuration = evaluateFoodSafetySla(52, false, [{ duration_minutes: 36, has_long_traffic_jam: false }]);
    assert.equal(riskByDuration.level, 'risk');
    assert.equal(riskByDuration.label, 'Risiko Penurunan Mutu/Suhu');
    assert.equal(riskByDuration.recommend_alternative, true);
    assert.equal(riskByDuration.potential_savings_minutes, 16);

    const riskByJam = evaluateFoodSafetySla(26, true, [{ duration_minutes: 29, has_long_traffic_jam: false }]);
    assert.equal(riskByJam.level, 'risk');
    assert.equal(riskByJam.recommend_alternative, true);
    assert.equal(riskByJam.recommended_alternative_index, 0);
});

test('computeWibEta calculates WIB arrival time accurately including midnight rollover', () => {
    assert.equal(computeWibEta('07:30', 22).label, '07:52 WIB');
    assert.equal(computeWibEta('23:50', 25).label, '00:15 WIB');
    assert.equal(computeWibEta('invalid', 15).label, '07:15 WIB');
});

test('computeAlternativeTimeDeltaLabel formats faster, slower, and equal alternatives', () => {
    assert.equal(computeAlternativeTimeDeltaLabel(28, 22), 'Lebih cepat 6 mnt');
    assert.equal(computeAlternativeTimeDeltaLabel(20, 24), '+4 mnt');
    assert.equal(computeAlternativeTimeDeltaLabel(20, 20), 'Waktu sama');
});

test('geodesic math: haversineMeters, calculateDistanceKm, calculateBearing, shortestAngleDelta', () => {
    const distM = haversineMeters([112.7344, -7.2892], [112.7521, -7.2575]);
    assert.ok(distM > 3800 && distM < 4200, `Expected ~4020m, got ${distM}`);

    const distKm = calculateDistanceKm(-7.2892, 112.7344, -7.2575, 112.7521);
    assert.ok(Math.abs(distKm - distM / 1000) < 0.001);

    const northBearing = calculateBearing([112.7344, -7.29], [112.7344, -7.28]);
    assert.ok(northBearing < 1 || northBearing > 359);

    const eastBearing = calculateBearing([112.73, -7.29], [112.74, -7.29]);
    assert.ok(Math.abs(eastBearing - 90) < 1);

    assert.equal(shortestAngleDelta(350, 10), 20);
    assert.equal(shortestAngleDelta(10, 350), -20);
    assert.equal(formatKmId(4.25), '4,3');
});

test('splitPolylineByProgress splits traveled and remaining segments accurately', () => {
    const line = [
        [112.73, -7.29],
        [112.74, -7.29],
        [112.75, -7.29],
    ];
    const mid = splitPolylineByProgress(line, 0.5);
    assert.ok(Math.abs(mid.position[0] - 112.74) < 0.0005);
    assert.ok(mid.traveled.length >= 2);
    assert.ok(mid.remaining.length >= 2);

    const start = splitPolylineByProgress(line, 0);
    assert.deepEqual(start.position, line[0]);

    const end = splitPolylineByProgress(line, 1);
    assert.deepEqual(end.position, line[2]);
});

test('buildSyntheticDetourRoute generates a valid smooth detour route', () => {
    const coords = Array.from({ length: 12 }, (_, i) => [112.73 + i * 0.002, -7.29 + i * 0.001]);
    const detour = buildSyntheticDetourRoute(
        { coordinates: coords, distance_km: 3.5, duration_minutes: 12, steps: [] },
        0.25,
        0.55
    );
    assert.ok(detour);
    assert.ok(detour.coordinates.length > coords.length);
    assert.equal(detour.has_long_traffic_jam, false);
    assert.equal(detour.traffic_segments[0].speed, 'NORMAL');
});

test('filterLocalUnits performs database-first filtering with zero external calls', () => {
    const sppgs = [
        { id: 1, name: 'SPPG Wonokromo', address: 'Jl. Diponegoro, Surabaya' },
        { id: 2, name: 'SPPG Waru', address: 'Kec. Waru, Sidoarjo' },
    ];
    const schools = [
        { id: 10, name: 'SDN Ketintang 1', address: 'Ketintang, Surabaya', student_quota: 420 },
    ];

    assert.equal(filterLocalUnits(sppgs, schools, 'waru', 'all').length, 1);
    assert.equal(filterLocalUnits(sppgs, schools, '', 'sppg').length, 2);
    assert.equal(filterLocalUnits(sppgs, schools, 'ketintang', 'school')[0].type, 'school');
    assert.equal(filterLocalUnits(sppgs, schools, 'ketintang', 'sppg').length, 0);
});

test('getDeliveryStatusForSchool and resolveZoomAdaptiveVanScale return expected values', () => {
    const deliveries = [
        { id: 1, school: { id: 10 }, status: 'Dalam Perjalanan' },
        { id: 2, school: { id: 11 }, status: 'Diterima' },
    ];
    assert.equal(getDeliveryStatusForSchool(deliveries, 10), 'Dalam Perjalanan');
    assert.equal(getDeliveryStatusForSchool(deliveries, 99), null);

    const scaleClose = resolveZoomAdaptiveVanScale(18);
    const scaleMid = resolveZoomAdaptiveVanScale(14);
    const scaleFar = resolveZoomAdaptiveVanScale(11);
    assert.ok(scaleClose < scaleMid && scaleMid < scaleFar);
});
