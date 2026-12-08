(() => {
    const valid = (lat, lng) => lat !== '' && lng !== '' && lat != null && lng != null && Number.isFinite(Number(lat)) && Number.isFinite(Number(lng)) && Math.abs(Number(lat)) <= 90 && Math.abs(Number(lng)) <= 180;
    const point = (lat, lng) => [Number(lat), Number(lng)];
    const tile = (map, message) => {
        const error = 'Sebagian peta dasar tidak tersedia. Periksa koneksi internet atau pilih layer lain.';
        const osm = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors', maxZoom: 19
        });
        const imagery = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            attribution: 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar Geographics, and the GIS User Community', maxZoom: 19
        });
        [osm, imagery].forEach(layer => layer.on('tileerror', () => {
            if (map.hasLayer(layer)) message.textContent = error;
        }));
        map.on('baselayerchange', () => { if (message.textContent === error) message.textContent = ''; });
        osm.addTo(map);
        L.control.layers({ 'OpenStreetMap': osm, 'Esri World Imagery': imagery }).addTo(map);
    };
    const label = (title, detail) => { const box = document.createElement('div'); const strong = document.createElement('strong'); strong.textContent = title || 'Lokasi'; box.append(strong); if (detail) { box.append(document.createElement('br'), document.createTextNode(detail)); } return box; };
    function picker(root) {
        const lat = root.querySelector('[name=latitude]'), lng = root.querySelector('[name=longitude]'), message = root.querySelector('[data-map-message]');
        let map, marker, controller, request = 0;
        const cancelSearch = () => { request++; if (controller) controller.abort(); controller = null; };
        const wrap = value => ((value + 180) % 360 + 360) % 360 - 180;
        const set = (a, b, move = false, write = true) => {
            if (!valid(a, b)) return;
            const p = point(a, b);
            if (write) { lat.value = p[0].toFixed(6); lng.value = p[1].toFixed(6); }
            if (!map) return;
            if (marker) marker.setLatLng(p);
            else marker = L.marker(p, { draggable: true }).addTo(map).on('dragend', () => {
                cancelSearch(); const position = marker.getLatLng(); set(position.lat, wrap(position.lng)); message.textContent = 'Lokasi dipilih pada peta.';
            });
            if (move) map.setView(p, 15);
        };
        const clearMarker = () => { if (marker) { map.removeLayer(marker); marker = null; } };
        [lat, lng].forEach(input => input.addEventListener('input', () => {
            cancelSearch();
            message.textContent = 'Koordinat diubah secara manual.';
            if (valid(lat.value, lng.value)) set(lat.value, lng.value, true, false);
            else clearMarker();
        }));
        root.querySelector('[data-clear-coordinates]').addEventListener('click', () => {
            cancelSearch(); lat.value = ''; lng.value = ''; clearMarker();
            message.textContent = 'Koordinat telah dihapus.'; lat.focus();
        });
        if (!window.L) { message.textContent = 'Peta tidak tersedia. Masukkan koordinat secara manual.'; return; }
        map = L.map(root.querySelector('[data-map]')).setView(valid(lat.value, lng.value) ? point(lat.value, lng.value) : [-7.35, 112.73], valid(lat.value, lng.value) ? 14 : 10); tile(map, message);
        if (valid(lat.value, lng.value)) set(lat.value, lng.value, false, false);
        map.on('click', e => { cancelSearch(); set(e.latlng.lat, wrap(e.latlng.lng)); message.textContent = 'Lokasi dipilih pada peta.'; });
        root.querySelector('[data-search-button]').addEventListener('click', async () => {
            cancelSearch();
            const q = root.querySelector('[data-search]').value.trim();
            if (!q) { message.textContent = 'Masukkan alamat untuk mencari lokasi.'; return; }
            const current = request, searchController = new AbortController();
            controller = searchController;
            let timedOut = false;
            const timeout = setTimeout(() => { timedOut = true; searchController.abort(); }, 10000);
            message.textContent = 'Mencari lokasi…';
            try {
                const url = new URL('https://nominatim.openstreetmap.org/search');
                url.search = new URLSearchParams({ q, format: 'jsonv2', limit: '1', countrycodes: 'id' });
                const response = await fetch(url, { signal: searchController.signal });
                if (!response.ok) throw Error();
                const results = await response.json();
                if (current !== request || searchController.signal.aborted) return;
                if (!results.length || !valid(results[0].lat, results[0].lon)) { message.textContent = 'Lokasi tidak ditemukan. Pilih pin atau masukkan koordinat manual.'; return; }
                set(results[0].lat, results[0].lon, true); message.textContent = results[0].display_name;
            } catch (_) {
                if (current !== request) return;
                message.textContent = timedOut ? 'Pencarian terlalu lama. Coba lagi atau masukkan koordinat manual.' : 'Pencarian tidak tersedia. Pilih pin atau masukkan koordinat manual.';
            } finally { clearTimeout(timeout); if (controller === searchController) controller = null; }
        });
    }
    function overview(root) {
        const message = root.querySelector('[data-map-message]');
        const list = root.querySelector('[data-route-list]');
        const detail = root.querySelector('[data-route-detail]');
        let data;
        try { data = JSON.parse(root.querySelector('[data-map-data]').textContent); } catch (_) { message.textContent = 'Data peta tidak tersedia.'; return; }
        if (!window.L) { message.textContent = 'Peta tidak tersedia saat offline.'; return; }
        const map = L.map(root.querySelector('[data-map]')).setView([-7.35, 112.73], 10);
        tile(map, message);
        map.attributionControl.addAttribution('Rute &copy; <a href="https://project-osrm.org/">OSRM</a>');
        const markers = Array.isArray(data.markers) ? data.markers : [
            ...(data.sppgs || []).map(item => ({ ...item, type: 'sppg' })),
            ...(data.schools || []).map(item => ({ ...item, type: 'school' }))
        ];
        const routes = Array.isArray(data.routes) ? data.routes : (data.deliveries || []).map(item => ({ ...item, from: item.sppg, to: item.school }));
        const bounds = [];
        markers.forEach(item => {
            if (!valid(item.latitude, item.longitude)) return;
            const p = point(item.latitude, item.longitude);
            bounds.push(p);
            const type = item.type === 'sppg' ? 'SPPG' : 'Sekolah';
            L.circleMarker(p, { radius: item.type === 'sppg' ? 8 : 6, color: item.type === 'sppg' ? '#059669' : '#2563eb', fillOpacity: .85 }).addTo(map).bindPopup(label(item.name, [type, item.detail || item.address].filter(Boolean).join(' · ')));
        });
        if (bounds.length) map.fitBounds(bounds, { padding: [30, 30], maxZoom: 13 });
        else message.textContent = 'Belum ada lokasi berkoordinat pada data yang ditampilkan.';
        let layer, vehicle, frame, request = 0;
        const motion = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };
        const stop = () => { if (frame) cancelAnimationFrame(frame); frame = null; if (layer) map.removeLayer(layer); if (vehicle) map.removeLayer(vehicle); layer = vehicle = null; };
        const available = routes.filter(route => valid(route.from?.latitude, route.from?.longitude) && valid(route.to?.latitude, route.to?.longitude));
        if (!available.length) list.textContent = 'Tidak ada rute dengan koordinat lengkap.';
        available.forEach((route, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'block w-full text-left text-xs rounded-lg border border-slate-200 px-3 py-2 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-500';
            button.textContent = `${route.from.name || 'SPPG'} → ${route.to.name || 'Sekolah'}${route.id != null ? ` (#${route.id})` : ` (${index + 1})`}`;
            button.setAttribute('aria-pressed', 'false');
            list.append(button);
            button.addEventListener('click', async () => {
                const current = ++request;
                stop();
                list.querySelectorAll('button').forEach(item => item.setAttribute('aria-pressed', String(item === button)));
                const a = point(route.from.latitude, route.from.longitude), b = point(route.to.latitude, route.to.longitude);
                const info = [route.status ? `Status: ${route.status}` : 'Status: tidak tersedia', route.portions != null ? `Porsi: ${route.portions}` : 'Porsi: tidak tersedia'];
                detail.textContent = `${info.join(' · ')} · Memuat rute OSRM…`;
                try {
                    const response = await fetch(`https://router.project-osrm.org/route/v1/driving/${a[1]},${a[0]};${b[1]},${b[0]}?overview=full&geometries=geojson`);
                    if (!response.ok) throw Error();
                    const json = await response.json(), result = json.routes?.[0];
                    if (!result || result.geometry?.type !== 'LineString' || !Array.isArray(result.geometry.coordinates) || result.geometry.coordinates.length < 2 || !Number.isFinite(result.distance) || !Number.isFinite(result.duration)) throw Error();
                    if (current !== request) return;
                    layer = L.geoJSON(result.geometry, { style: { color: '#059669', weight: 4 } }).addTo(map);
                    map.fitBounds(layer.getBounds(), { padding: [30, 30], maxZoom: 14 });
                    detail.textContent = `${info.join(' · ')} · ${(result.distance / 1000).toFixed(1)} km · ETA ${Math.round(result.duration / 60)} menit (OSRM)`;
                    if (route.status === 'Dalam Perjalanan') {
                        const coords = result.geometry.coordinates.map(p => [p[1], p[0]]);
                        vehicle = L.circleMarker(coords[0], { radius: 8, color: '#b45309', fillColor: '#f59e0b', fillOpacity: 1 }).addTo(map).bindPopup(label('Kendaraan simulasi', 'Bukan posisi aktual')).bindTooltip('Simulasi, bukan posisi aktual');
                        detail.textContent += ' · Kendaraan simulasi, bukan posisi aktual';
                        if (!motion.matches) {
                            const start = performance.now();
                            const animate = now => {
                                if (motion.matches) { frame = null; return; }
                                const progress = ((now - start) % 20000) / 20000 * (coords.length - 1);
                                const i = Math.floor(progress), t = progress - i;
                                vehicle.setLatLng([coords[i][0] + (coords[i + 1][0] - coords[i][0]) * t, coords[i][1] + (coords[i + 1][1] - coords[i][1]) * t]);
                                frame = requestAnimationFrame(animate);
                            };
                            frame = requestAnimationFrame(animate);
                        }
                    }
                } catch (_) {
                    if (current !== request) return;
                    layer = L.polyline([a, b], { color: '#94a3b8', dashArray: '6 6' }).addTo(map);
                    map.fitBounds(layer.getBounds(), { padding: [30, 30], maxZoom: 14 });
                    detail.textContent = `${info.join(' · ')} · Rute OSRM tidak tersedia. Garis putus-putus hanya perkiraan langsung; jarak dan ETA tidak tersedia.`;
                }
            });
        });
    }
    document.querySelectorAll('[data-coordinate-picker]').forEach(picker);
    document.querySelectorAll('[data-overview-map]').forEach(overview);
})();
