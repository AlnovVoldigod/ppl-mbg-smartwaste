import {
    GoogleMapEngine,
    attachQuotaBanner,
    renderMissingApiKeyState,
} from './GoogleMapEngine.js';
import { SURABAYA_SIDOARJO_DEFAULT } from './mbgMapLogic.js';

/**
 * Lightweight 2D Google Maps Coordinate Picker for SPPG/School forms
 * (ZERO Three.js / WebGLOverlayView bundle dependency).
 */
export async function initCoordinatePicker(rootElement) {
    if (!rootElement || rootElement.dataset.mbgPickerInitialized === '1') return;
    rootElement.dataset.mbgPickerInitialized = '1';

    attachQuotaBanner(rootElement);

    const mapEl = rootElement.querySelector('[data-map]');
    const latInput = rootElement.querySelector('[name=latitude]');
    const lngInput = rootElement.querySelector('[name=longitude]');
    const searchInput = rootElement.querySelector('[data-search]');
    const searchBtn = rootElement.querySelector('[data-search-button]');
    const clearBtn = rootElement.querySelector('[data-clear-coordinates]');
    const messageEl = rootElement.querySelector('[data-map-message]');
    const configScript = rootElement.querySelector('[data-picker-config]');

    if (!mapEl || !latInput || !lngInput) return;

    let pickerConfig = {};
    if (configScript) {
        try {
            pickerConfig = JSON.parse(configScript.textContent);
        } catch (_) {
            pickerConfig = {};
        }
    }

    // Fallback: fetch public /api/map-config if inline config was not rendered
    if (!pickerConfig.google_browser_key) {
        try {
            const resp = await fetch('/api/map-config', { headers: { Accept: 'application/json' } });
            if (resp.ok) {
                const remoteCfg = await resp.json();
                pickerConfig = { ...remoteCfg, ...pickerConfig };
            }
        } catch (_) {
            // Keep empty config to trigger graceful degraded state
        }
    }

    const initialLat = parseFloat(latInput.value) || SURABAYA_SIDOARJO_DEFAULT.center.lat;
    const initialLng = parseFloat(lngInput.value) || SURABAYA_SIDOARJO_DEFAULT.center.lng;
    const hasInitialCoords = Boolean(latInput.value && lngInput.value);

    const engine = new GoogleMapEngine(mapEl, {
        google_browser_key: pickerConfig.google_browser_key || '',
        google_map_id: pickerConfig.google_map_id || '',
        bounds: {
            center: [initialLat, initialLng],
            zoom: hasInitialCoords ? 15 : 12.2,
            sw: pickerConfig.bounds?.sw || [SURABAYA_SIDOARJO_DEFAULT.bounds.south, SURABAYA_SIDOARJO_DEFAULT.bounds.west],
            ne: pickerConfig.bounds?.ne || [SURABAYA_SIDOARJO_DEFAULT.bounds.north, SURABAYA_SIDOARJO_DEFAULT.bounds.east],
        },
    });

    if (!engine.hasApiKey()) {
        renderMissingApiKeyState(mapEl, true);
        if (messageEl) {
            messageEl.textContent = 'Kunci Google Maps belum dikonfigurasi. Anda tetap dapat memasukkan koordinat latitude & longitude secara manual.';
        }
        return;
    }

    const ready = await engine.init().catch(() => false);
    if (!ready) {
        renderMissingApiKeyState(mapEl, true);
        return;
    }

    // Keep coordinate picker strictly 2D top-down for pin placement accuracy
    engine.setMode('streets');
    // Compact nav controls: hide fullscreen button on form widget
    engine.utilityControlEl?.querySelector('[data-gmap-ctrl="fullscreen"]')?.classList.add('hidden');

    let pinMarker = null;

    function buildPinElement() {
        const pin = document.createElement('div');
        pin.className = 'flex flex-col items-center cursor-grab active:cursor-grabbing select-none';
        pin.innerHTML = `
            <span class="w-7 h-7 rounded-full bg-[#047857] border-2 border-white shadow-md flex items-center justify-center text-white">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                </svg>
            </span>
            <span class="w-[2px] h-2 bg-[#047857]"></span>
        `;
        return pin;
    }

    function updateInputs(lng, lat) {
        latInput.value = Number(lat).toFixed(6);
        lngInput.value = Number(lng).toFixed(6);
        if (messageEl) {
            messageEl.textContent = `Koordinat terpilih: ${Number(lat).toFixed(6)}, ${Number(lng).toFixed(6)}`;
        }
    }

    function placeOrMovePin(lat, lng) {
        if (!pinMarker) {
            pinMarker = engine.createCustomMarker({
                lat,
                lng,
                element: buildPinElement(),
                title: 'Pin Koordinat Lokasi',
                zIndex: 30,
                draggable: true,
                onDragEnd: pos => {
                    updateInputs(pos.lng, pos.lat);
                },
            });
        } else {
            pinMarker.setPosition({ lat, lng });
            pinMarker.setVisible(true);
        }
    }

    if (hasInitialCoords) {
        placeOrMovePin(initialLat, initialLng);
    }

    engine.addMapListener('click', e => {
        const lat = e.latLng?.lat?.();
        const lng = e.latLng?.lng?.();
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
        placeOrMovePin(lat, lng);
        updateInputs(lng, lat);
    });

    // Synchronize manual lat/lng input edits back to pin
    const syncFromInputs = () => {
        const lat = parseFloat(latInput.value);
        const lng = parseFloat(lngInput.value);
        if (Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
            placeOrMovePin(lat, lng);
            engine.flyTo([lng, lat], 15);
        }
    };
    latInput.addEventListener('change', syncFromInputs);
    lngInput.addEventListener('change', syncFromInputs);

    clearBtn?.addEventListener('click', () => {
        latInput.value = '';
        lngInput.value = '';
        pinMarker?.setVisible(false);
        if (messageEl) messageEl.textContent = 'Koordinat dihapus.';
    });

    const runAddressSearch = async () => {
        const query = searchInput?.value.trim() || '';
        if (!query) return;

        if (messageEl) messageEl.textContent = 'Mencari lokasi Surabaya–Sidoarjo via Google Maps...';

        const suggestions = await engine.searchGooglePlaces(query);
        const first = suggestions[0];
        if (!first) {
            if (messageEl) {
                messageEl.textContent = 'Alamat tidak ditemukan di Surabaya–Sidoarjo. Coba kata kunci jalan atau kecamatan.';
            }
            return;
        }

        const place = await engine.resolvePlacePrediction(first.placePrediction);
        if (place && Number.isFinite(place.lat) && Number.isFinite(place.lng)) {
            engine.flyTo([place.lng, place.lat], 16);
            placeOrMovePin(place.lat, place.lng);
            updateInputs(place.lng, place.lat);
            if (messageEl) {
                messageEl.textContent = `${place.name} (${place.lat.toFixed(6)}, ${place.lng.toFixed(6)})`;
            }
        } else if (messageEl) {
            messageEl.textContent = 'Pencarian alamat gagal. Klik peta atau isi koordinat manual.';
        }
    };

    if (searchBtn && searchInput) {
        searchBtn.addEventListener('click', runAddressSearch);
        searchInput.addEventListener('keydown', e => {
            if (e.key === 'Enter') {
                e.preventDefault();
                runAddressSearch();
            }
        });
    }
}
