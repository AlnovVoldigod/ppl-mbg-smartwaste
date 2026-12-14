@include('partials.map-assets')

<div data-coordinate-picker class="space-y-3 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC]/70 p-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
        <label class="text-xs font-semibold text-[#0F172A]">Titik Koordinat Lokasi (Peta Interaktif)</label>
        <span class="text-[11px] text-[#64748B]">Klik peta atau geser pin penanda</span>
    </div>

    <!-- Search Location Input -->
    <div class="flex flex-col sm:flex-row gap-2">
        <div class="relative flex-1">
            <input data-search
                   type="search"
                   placeholder="Cari nama jalan, kelurahan, atau kecamatan di Surabaya / Sidoarjo..."
                   aria-label="Cari alamat lokasi"
                   class="w-full h-11 md:h-10 px-3.5 text-xs border border-[#E2E8F0] rounded-xl bg-white text-[#0F172A] focus:border-[#047857] focus:ring-2 focus:ring-[#047857]/15 focus:outline-none placeholder:text-slate-400 transition-all">
        </div>
        <button data-search-button
                type="button"
                class="btn-press h-11 md:h-10 px-4 text-xs font-semibold rounded-xl bg-white hover:bg-slate-100 text-[#0F172A] border border-[#E2E8F0] transition-colors inline-flex items-center justify-center gap-1.5 flex-shrink-0">
            <svg class="w-4 h-4 text-[#475569]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
            <span>Cari Alamat</span>
        </button>
    </div>

    <!-- Map Canvas -->
    <div class="relative rounded-xl overflow-hidden border border-[#E2E8F0] bg-slate-100">
        <div data-map style="height: 280px; z-index: 0" class="w-full" aria-label="Pilih lokasi pada peta interaktif"></div>
    </div>

    <p data-map-message class="text-[11px] text-[#64748B]" aria-live="polite">
        Klik sembarang area pada peta atau geser pin untuk memperbarui koordinat.
    </p>

    <!-- Synchronized Lat / Lng inputs -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
        <div>
            <label class="block text-[11px] font-semibold text-[#0F172A] mb-1.5">Garis Lintang (Latitude)</label>
            <input name="latitude"
                   type="number"
                   step="any"
                   min="-90"
                   max="90"
                   value="{{ old('latitude', $location->latitude ?? '') }}"
                   @error('latitude') aria-invalid="true" aria-describedby="latitude-error" @enderror
                   class="block w-full h-11 md:h-10 px-3.5 border {{ $errors->has('latitude') ? 'border-rose-400 bg-rose-50/20' : 'border-[#E2E8F0] bg-white' }} rounded-xl text-xs tabular-nums focus:border-[#047857] focus:ring-2 focus:ring-[#047857]/15 focus:outline-none transition-all">
            @error('latitude')
                <span id="latitude-error" class="block mt-1 text-[11px] text-rose-600" role="alert">{{ $message }}</span>
            @enderror
        </div>

        <div>
            <label class="block text-[11px] font-semibold text-[#0F172A] mb-1.5">Garis Bujur (Longitude)</label>
            <input name="longitude"
                   type="number"
                   step="any"
                   min="-180"
                   max="180"
                   value="{{ old('longitude', $location->longitude ?? '') }}"
                   @error('longitude') aria-invalid="true" aria-describedby="longitude-error" @enderror
                   class="block w-full h-11 md:h-10 px-3.5 border {{ $errors->has('longitude') ? 'border-rose-400 bg-rose-50/20' : 'border-[#E2E8F0] bg-white' }} rounded-xl text-xs tabular-nums focus:border-[#047857] focus:ring-2 focus:ring-[#047857]/15 focus:outline-none transition-all">
            @error('longitude')
                <span id="longitude-error" class="block mt-1 text-[11px] text-rose-600" role="alert">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="flex items-center justify-between pt-1">
        <button data-clear-coordinates
                type="button"
                class="btn-press min-h-[36px] text-[11px] font-semibold text-[#64748B] hover:text-rose-600 transition-colors">
            Hapus Koordinat Pin
        </button>
        <span class="text-[10px] text-[#64748B]">Cakupan Surabaya–Sidoarjo</span>
    </div>

    @php
        $pickerConfig = [
            'provider' => config('maps.provider', 'google'),
            'google_browser_key' => config('maps.google.browser_key'),
            'google_map_id' => config('maps.google.map_id'),
            'bounds' => config('maps.bounds.surabaya_sidoarjo'),
        ];
    @endphp
    <script type="application/json" data-picker-config>{!! json_encode($pickerConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
</div>
