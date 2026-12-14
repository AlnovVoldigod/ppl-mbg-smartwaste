import 'maplibre-gl/dist/maplibre-gl.css';
import maplibregl from 'maplibre-gl';

const PHOTON_SURABAYA_BBOX = '112.45,-7.62,112.95,-7.08';

/**
 * Lightweight 2D Coordinate Picker for SPPG/School forms (ZERO Three.js bundle dependency).
 */
export function initCoordinatePicker(rootElement) {
    if (!rootElement || rootElement.dataset.mbgPickerInitialized === '1') return;
    rootElement.dataset.mbgPickerInitialized = '1';

    const mapEl = rootElement.querySelector('[data-map]');
    const latInput = rootElement.querySelector('[name=latitude]');
    const lngInput = rootElement.querySelector('[name=longitude]');
    const searchInput = rootElement.querySelector('[data-search]');
    const searchBtn = rootElement.querySelector('[data-search-button]');
    const clearBtn = rootElement.querySelector('[data-clear-coordinates]');
    const messageEl = rootElement.querySelector('[data-map-message]');

    if (!mapEl || !latInput || !lngInput) return;

    const initialLat = parseFloat(latInput.value) || -7.3160;
    const initialLng = parseFloat(lngInput.value) || 112.7480;
    const hasInitialCoords = Boolean(latInput.value && lngInput.value);

    const map = new maplibregl.Map({
        container: mapEl,
        style: {
            version: 8,
            sources: {
                osm: {
                    type: 'raster',
                    tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
                    tileSize: 256,
                    maxzoom: 19,
                    attribution: '&copy; OpenStreetMap contributors',
                },
            },
            layers: [{ id: 'osm-picker', type: 'raster', source: 'osm', minzoom: 0, maxzoom: 20 }],
        },
        center: [initialLng, initialLat],
        zoom: hasInitialCoords ? 14 : 11.4,
    });

    map.addControl(new maplibregl.NavigationControl({ showCompass: true }), 'bottom-right');

    const marker = new maplibregl.Marker({ draggable: true, color: '#047857' }).setLngLat([initialLng, initialLat]);
    if (hasInitialCoords) marker.addTo(map);

    function updateInputs(lng, lat) {
        latInput.value = lat.toFixed(6);
        lngInput.value = lng.toFixed(6);
        if (messageEl) messageEl.textContent = `Koordinat terpilih: ${lat.toFixed(6)}, ${lng.toFixed(6)}`;
    }

    marker.on('dragend', () => {
        const lngLat = marker.getLngLat();
        updateInputs(lngLat.lng, lngLat.lat);
    });

    map.on('click', e => {
        marker.setLngLat(e.lngLat);
        if (!marker._map) marker.addTo(map);
        updateInputs(e.lngLat.lng, e.lngLat.lat);
    });

    clearBtn?.addEventListener('click', () => {
        latInput.value = '';
        lngInput.value = '';
        marker.remove();
        if (messageEl) messageEl.textContent = 'Koordinat dihapus.';
    });

    if (searchBtn && searchInput) {
        searchBtn.addEventListener('click', () => {
            const query = searchInput.value.trim();
            if (!query) return;

            if (messageEl) messageEl.textContent = 'Mencari lokasi Surabaya–Sidoarjo...';

            fetch(`https://photon.komoot.io/api/?q=${encodeURIComponent(query)}&bbox=${PHOTON_SURABAYA_BBOX}&limit=1&lat=-7.316&lon=112.748`)
                .then(r => r.json())
                .then(geojson => {
                    const feat = geojson?.features?.[0];
                    if (feat?.geometry?.coordinates) {
                        const [lng, lat] = feat.geometry.coordinates;
                        map.flyTo({ center: [lng, lat], zoom: 15 });
                        marker.setLngLat([lng, lat]);
                        if (!marker._map) marker.addTo(map);
                        updateInputs(lng, lat);
                    } else if (messageEl) {
                        messageEl.textContent = 'Alamat tidak ditemukan. Coba kata kunci nama jalan atau kecamatan.';
                    }
                })
                .catch(() => {
                    if (messageEl) messageEl.textContent = 'Pencarian alamat gagal. Klik peta atau isi koordinat manual.';
                });
        });
    }
}
