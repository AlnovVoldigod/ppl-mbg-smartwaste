@include('partials.map-assets')

@php
    $resolvedMapData = $mapData ?? [];
    if (!isset($resolvedMapData['config'])) {
        $resolvedMapData['config'] = [
            'provider' => config('maps.provider', 'google'),
            'google_browser_key' => config('maps.google.browser_key'),
            'google_map_id' => config('maps.google.map_id'),
            'openfreemap' => config('maps.openfreemap'),
            'photon_base_url' => config('maps.photon.base_url'),
            'tomtom_key' => config('maps.tomtom.api_key'),
            'maptiler_key' => config('maps.maptiler.api_key'),
            'ors_enabled' => !empty(config('maps.ors.api_key')),
            'available_models' => [
                'van' => file_exists(public_path('models/mbg-van.glb')),
            ],
            'bounds' => config('maps.bounds.surabaya_sidoarjo'),
        ];
    }
@endphp

<div data-overview-map class="mbg-map-root relative flex flex-col w-full h-full">

    <div class="relative w-full rounded-xl overflow-hidden border border-[#E2E8F0] bg-slate-100 flex-1 min-h-[404px] sm:min-h-[480px] lg:min-h-[520px]">

        <!-- Google Maps Platform Canvas Container (Triggers Dynamic Import Only When Present) -->
        <div id="mbg-map-container" data-map-container class="w-full h-full min-h-[404px] sm:min-h-[480px] lg:min-h-[520px] z-0" aria-label="Peta Operasional Distribusi MBG Surabaya–Sidoarjo"></div>

        <!-- 1. TOP-LEFT: Single Clean Search Bar + 3 Quick Filter Chips (Light Frosted Glass) -->
        <div data-map-search-zone class="absolute top-3 left-3 z-30 w-[calc(100%-1.5rem)] max-w-[300px] sm:w-72">
            <div class="relative">
                <div class="mbg-frosted-glass flex items-center h-10 rounded-xl pl-3 pr-1 focus-within:ring-2 focus-within:ring-[#047857]/30 focus-within:border-[#047857] transition-all">
                    <svg class="w-4 h-4 text-slate-400 flex-shrink-0 mr-2" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input
                        type="text"
                        data-map-search-input
                        placeholder="Cari SPPG, sekolah, atau jalan..."
                        aria-label="Cari SPPG, sekolah, atau jalan"
                        class="w-full bg-transparent text-xs text-[#0F172A] placeholder-slate-400 focus:outline-none border-none p-0"
                    />
                    <button type="button" data-map-search-clear aria-label="Bersihkan pencarian" class="hidden w-10 h-10 min-w-[40px] min-h-[40px] flex items-center justify-center text-slate-400 hover:text-slate-700 rounded-lg">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- 3 Compact Quick Filters -->
                <div class="mt-1.5 flex items-center gap-1.5" role="group" aria-label="Filter tipe lokasi">
                    <button type="button" data-search-filter="all" class="btn-press min-h-[40px] min-w-[40px] px-3 rounded-lg text-[11px] font-semibold border transition-colors bg-[#047857] text-white border-[#047857] shadow-xs">
                        Semua
                    </button>
                    <button type="button" data-search-filter="sppg" class="mbg-frosted-glass btn-press min-h-[40px] min-w-[40px] px-3 rounded-lg text-[11px] font-semibold transition-colors text-[#475569] hover:bg-white">
                        SPPG
                    </button>
                    <button type="button" data-search-filter="school" class="mbg-frosted-glass btn-press min-h-[40px] min-w-[40px] px-3 rounded-lg text-[11px] font-semibold transition-colors text-[#475569] hover:bg-white">
                        Sekolah
                    </button>
                </div>

                <!-- Autocomplete Results Dropdown -->
                <div data-map-search-dropdown class="mbg-frosted-glass hidden absolute top-11 left-0 right-0 rounded-xl shadow-xl max-h-60 overflow-y-auto z-50">
                    <div data-map-search-results class="divide-y divide-slate-100"></div>
                </div>
            </div>
        </div>

        <!-- Traffic Reroute Prompt (Light Frosted Glass) -->
        <div data-reroute-card class="mbg-frosted-glass hidden absolute top-[108px] left-3 z-30 w-64 border-l-4 border-l-amber-500 rounded-xl shadow-xl p-3 space-y-2 animate-fade-up">
            <div class="flex items-start gap-2.5">
                <div class="w-7 h-7 rounded-md bg-amber-100 text-amber-700 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                </div>
                <div>
                    <h5 class="text-xs font-bold text-[#0F172A]">Kemacetan Terdeteksi</h5>
                    <p data-reroute-savings class="text-[11px] text-[#475569] mt-0.5 leading-normal"></p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" data-reroute-accept class="btn-press flex-1 min-h-[40px] px-2.5 bg-[#047857] hover:bg-[#065F46] text-white text-xs font-semibold rounded-lg transition-colors">
                    Alihkan Rute
                </button>
                <button type="button" data-reroute-decline class="btn-press min-h-[40px] min-w-[40px] px-2.5 bg-slate-100 hover:bg-slate-200 text-[#0F172A] text-[11px] font-medium rounded-lg transition-colors whitespace-nowrap">
                    Tetap di Rute Awal
                </button>
            </div>
        </div>

        <!-- 2. BOTTOM-LEFT: Compact Layer Selector Popover (Light Frosted Glass) -->
        <div data-layer-switcher class="mbg-layer-switcher absolute left-3 z-30">
            <!-- Popover Menu -->
            <div data-layer-expander-panel class="mbg-frosted-glass hidden absolute bottom-full left-0 mb-2 w-48 rounded-xl shadow-lg p-1.5 space-y-0.5 z-40">
                <p class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-[#64748B] font-heading">Tampilan Peta</p>
                <button type="button" data-mode-streets class="map-mode-btn btn-press w-full min-h-[40px] px-2.5 rounded-lg text-left text-xs font-medium text-[#475569] hover:bg-slate-100 flex items-center justify-between transition-colors">
                    <span class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded bg-slate-200 border border-slate-300 flex-shrink-0"></span>
                        <span>Peta Jalan</span>
                    </span>
                    <svg data-mode-check="streets" class="hidden w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                </button>
                <button type="button" data-mode-satellite class="map-mode-btn btn-press w-full min-h-[40px] px-2.5 rounded-lg text-left text-xs font-medium text-[#475569] hover:bg-slate-100 flex items-center justify-between transition-colors">
                    <span class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded bg-emerald-900 border border-emerald-700 flex-shrink-0"></span>
                        <span>Satelit Hybrid</span>
                    </span>
                    <svg data-mode-check="satellite" class="hidden w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                </button>
                <button type="button" data-mode-3d class="map-mode-btn active btn-press w-full min-h-[40px] px-2.5 rounded-lg text-left text-xs font-medium text-[#475569] hover:bg-slate-100 flex items-center justify-between transition-colors">
                    <span class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded bg-teal-700 border border-teal-600 flex-shrink-0"></span>
                        <span>Mode 3D</span>
                    </span>
                    <svg data-mode-check="buildings3d" class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                </button>

                <div class="my-1 border-t border-[#E2E8F0]"></div>

                <button type="button" role="switch" aria-checked="false" data-toggle-traffic class="btn-press w-full min-h-[40px] px-2.5 rounded-lg text-left text-xs font-medium text-[#0F172A] hover:bg-slate-100 flex items-center justify-between transition-colors">
                    <span>Lalu Lintas</span>
                    <span data-traffic-track class="relative inline-flex h-5 w-9 items-center rounded-full bg-slate-300 transition-colors">
                        <span data-traffic-knob class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow-xs transition-transform translate-x-1"></span>
                    </span>
                </button>
            </div>

            <!-- Single Clean Trigger Button (Light Frosted Glass) -->
            <button type="button" data-layer-expander-btn aria-expanded="false" class="mbg-frosted-glass btn-press h-10 min-w-[40px] min-h-[40px] inline-flex items-center gap-2 px-3 rounded-xl hover:border-[#CBD5E1] transition-all">
                <svg class="w-4 h-4 text-[#047857] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.429 9.75L2.25 12l4.179 2.25m0-4.5l5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0l4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0l-5.571 3-5.571-3"/>
                </svg>
                <span data-layer-active-label class="text-xs font-semibold text-[#0F172A] whitespace-nowrap">Mode 3D</span>
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5"/></svg>
            </button>
        </div>

        <!-- 3. BOTTOM-CENTER: Sleek Single-Row Contextual Action Dock (Light Frosted Glass) -->
        <div data-floating-dock-slot class="pointer-events-none absolute inset-x-3 z-[35] flex justify-center">
            <div data-floating-dock class="mbg-frosted-glass pointer-events-auto hidden relative max-w-full w-fit rounded-xl shadow-lg px-1.5 sm:px-2 py-1.5 text-xs">
                <!-- Slim Progress Hairline Track -->
                <div class="absolute inset-x-3 top-0 h-[2px] rounded-full bg-slate-100 overflow-hidden">
                    <div data-sim-progress class="h-full bg-[#047857] transition-all duration-150" style="width: 0%;"></div>
                </div>

                <div class="flex items-center justify-between gap-1 sm:gap-1.5 flex-nowrap">
                    <!-- Play / Pause Primary Button -->
                    <button type="button" data-sim-play class="btn-press min-h-[40px] min-w-[40px] inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-3 rounded-lg bg-[#047857] hover:bg-[#065F46] text-white text-[11px] sm:text-xs font-semibold transition-colors whitespace-nowrap">
                        <svg data-sim-play-icon class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                        <svg data-sim-pause-icon class="w-3.5 h-3.5 flex-shrink-0 hidden" fill="currentColor" viewBox="0 0 24 24"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
                        <span data-sim-play-label>Mulai</span>
                    </button>

                    <!-- Speed Cycle Chip (1x -> 2x -> 5x) -->
                    <button type="button" data-sim-speed-cycle title="Ubah kecepatan simulasi" class="btn-press w-10 h-10 min-w-[40px] min-h-[40px] inline-flex items-center justify-center rounded-lg bg-slate-100 hover:bg-slate-200 text-[#0F172A] font-semibold tabular-nums transition-colors flex-shrink-0">
                        1x
                    </button>

                    <!-- Follow-Cam Button (compact icon under tight drawer-open widths, full label when spacious) -->
                    <button type="button" data-nav-follow-cam title="Ikuti pergerakan armada" class="btn-press w-10 h-10 lg:w-auto min-h-[40px] min-w-[40px] inline-flex items-center justify-center gap-1.5 lg:px-2.5 rounded-lg border border-[#E2E8F0] hover:bg-slate-100 text-[#0F172A] font-medium transition-colors whitespace-nowrap flex-shrink-0">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                        </svg>
                        <span data-nav-follow-label class="hidden lg:inline">Ikuti Armada</span>
                    </button>

                    <!-- Lainnya (...) Compact Overflow Dropdown -->
                    <div class="relative flex-shrink-0">
                        <button type="button" data-dock-more-btn aria-label="Menu kontrol lainnya" aria-expanded="false" title="Lainnya" class="btn-press w-10 h-10 min-w-[40px] min-h-[40px] inline-flex items-center justify-center rounded-lg border border-[#E2E8F0] hover:bg-slate-100 text-[#475569] transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM12.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM18.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/>
                            </svg>
                        </button>

                        <div data-dock-more-menu class="hidden absolute bottom-full right-0 mb-2 w-56 max-w-[calc(100vw-2rem)] bg-white border border-[#E2E8F0] rounded-xl shadow-xl p-1.5 space-y-0.5 z-50 text-xs">
                            <button type="button" data-sim-reset class="w-full min-h-[40px] px-2.5 rounded-lg text-left font-medium text-[#0F172A] hover:bg-slate-50 flex items-center gap-2 transition-colors">
                                <svg class="w-4 h-4 text-[#475569] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                                <span>Ulangi Rute</span>
                            </button>
                            <button type="button" data-sim-traffic-btn class="w-full min-h-[40px] px-2.5 rounded-lg text-left font-medium text-amber-800 hover:bg-amber-50 flex items-center gap-2 transition-colors">
                                <svg class="w-4 h-4 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                                <span class="whitespace-nowrap">Uji Alih Rute Macet</span>
                            </button>
                            <button type="button" data-toggle-realtime class="w-full min-h-[40px] px-2.5 rounded-lg text-left font-medium text-[#0F172A] hover:bg-slate-50 flex items-center justify-between transition-colors">
                                <span class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-[#047857]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 100-18 9 9 0 000 18z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 15a3 3 0 100-6 3 3 0 000 6z"/></svg>
                                    <span>Mode Live GPS</span>
                                </span>
                                <span data-realtime-indicator class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">Sim</span>
                            </button>
                            <button type="button" data-broadcast-gps class="w-full min-h-[40px] px-2.5 rounded-lg text-left font-medium text-[#0F172A] hover:bg-slate-50 flex items-center justify-between transition-colors">
                                <span class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.348 14.651a3.75 3.75 0 010-5.303m5.304 0a3.75 3.75 0 010 5.303m-7.425 2.122a6.75 6.75 0 010-9.546m9.546 0a6.75 6.75 0 010 9.546M12 12h.008v.008H12V12z"/></svg>
                                    <span>Siarkan GPS</span>
                                </span>
                                <span data-broadcast-badge class="mbg-live-pulse hidden w-2 h-2 rounded-full bg-rose-500 text-rose-500"></span>
                            </button>
                            <button type="button" data-toggle-isochrone class="w-full min-h-[40px] px-2.5 rounded-lg text-left font-medium text-[#0F172A] hover:bg-slate-50 flex items-center gap-2 transition-colors">
                                <svg class="w-4 h-4 text-[#047857]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Area 15 Menit</span>
                            </button>
                            <div class="my-1 border-t border-[#E2E8F0]"></div>
                            <button type="button" data-dock-close class="w-full min-h-[40px] px-2.5 rounded-lg text-left font-medium text-rose-600 hover:bg-rose-50 flex items-center gap-2 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span>Tutup Simulasi</span>
                            </button>
                        </div>
                    </div>

                    <!-- Compact Tabular Telemetry Readout -->
                    <div class="text-[10.5px] sm:text-[11px] text-[#475569] font-medium tabular-nums whitespace-nowrap pl-1.5 pr-1 border-l border-slate-200">
                        <span class="hidden sm:inline">Sisa </span><strong data-sim-dist-remaining class="text-[#0F172A]">--</strong> &bull; <strong data-sim-eta-countdown class="text-[#047857]">-- mnt</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. ROUTE & SCHEDULE PANEL: Right Slide-Over Drawer / Collapsible Bottom Sheet (Apple Sheet Physics) -->
        <div data-sppg-drawer
             data-drawer-open="false"
             data-sheet-expanded="false"
             class="mbg-route-drawer mbg-sheet-transition absolute z-40 inset-x-0 bottom-0 top-auto max-h-[73%] rounded-t-2xl border-t border-[#E2E8F0] translate-y-full md:inset-y-0 md:right-0 md:left-auto md:top-0 md:bottom-auto md:max-h-none md:w-80 md:rounded-none md:border-t-0 md:border-l md:translate-y-0 md:translate-x-full bg-white shadow-drawer transition-transform flex flex-col">

            <!-- Mobile Bottom-Sheet Drag/Toggle Handle + Compact Unified Header -->
            <div class="px-3.5 py-2.5 border-b border-[#E2E8F0] bg-[#F8FAFC] md:rounded-none rounded-t-2xl flex items-center justify-between gap-2 flex-shrink-0">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-7 h-7 rounded-lg bg-[#047857] text-white flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                    </div>
                    <div class="min-w-0">
                        <span class="text-xs font-bold text-[#0F172A] font-heading block truncate">Rute & Jadwal</span>
                        <span data-drawer-mini-summary class="md:hidden text-[10px] text-[#64748B] truncate block">Pilih & atur pengiriman</span>
                    </div>
                </div>

                <div class="flex items-center gap-1 flex-shrink-0">
                    <!-- Mobile Expand / Collapse Bottom Sheet Button -->
                    <button type="button" data-sheet-toggle aria-label="Buka atau lipat rincian rute" aria-expanded="false" class="md:hidden w-10 h-10 min-w-[40px] min-h-[40px] inline-flex items-center justify-center text-[#475569] hover:text-[#0F172A] hover:bg-slate-200/60 rounded-lg transition-colors">
                        <svg data-sheet-chevron class="w-4 h-4 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5"/></svg>
                    </button>

                    <!-- Close Panel Button -->
                    <button type="button" data-drawer-close aria-label="Tutup panel rute" class="w-10 h-10 min-w-[40px] min-h-[40px] inline-flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/50 rounded-lg transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <!-- Scrollable Body (Hidden on mobile while collapsed; always shown on md+) -->
            <div data-drawer-body class="hidden md:block p-4 flex-1 min-h-0 overflow-y-auto space-y-4 text-xs">
                <div class="p-3 rounded-lg bg-slate-50 border border-[#E2E8F0] space-y-1.5">
                    <h4 data-drawer-sppg-name class="font-bold text-[#0F172A] text-sm font-heading">-</h4>
                    <p data-drawer-sppg-address class="text-[11px] text-[#475569] leading-relaxed">-</p>
                    <div class="pt-2 border-t border-slate-200 flex items-center justify-between text-[11px]">
                        <span class="text-[#64748B]">Kapasitas Harian:</span>
                        <strong data-drawer-sppg-capacity class="font-semibold text-[#0F172A] tabular-nums">-</strong>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#0F172A] mb-1.5">Sekolah Tujuan</label>
                    <select data-drawer-school-select class="w-full min-h-[40px] p-2.5 rounded-lg border border-[#E2E8F0] bg-white text-xs text-[#0F172A] focus:border-[#047857] focus:ring-1 focus:ring-[#047857]">
                        <option value="">-- Pilih Sekolah Penerima --</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#0F172A] mb-1.5">Jam Keberangkatan (WIB)</label>
                    <input data-drawer-departure-time type="time" class="w-full min-h-[40px] p-2 rounded-lg border border-[#E2E8F0] bg-white text-xs font-mono tabular-nums text-[#0F172A] focus:border-[#047857] focus:ring-1 focus:ring-[#047857]">
                </div>

                <div data-drawer-metrics class="hidden space-y-3 pt-3 border-t border-[#E2E8F0]">
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="p-2.5 rounded-lg border border-[#E2E8F0] bg-slate-50">
                            <span class="text-[10px] text-[#64748B] block">Jarak Tempuh</span>
                            <strong data-drawer-distance class="text-sm font-bold text-[#0F172A] tabular-nums">-</strong>
                        </div>
                        <div class="p-2.5 rounded-lg border border-[#E2E8F0] bg-slate-50">
                            <span class="text-[10px] text-[#64748B] block">Durasi</span>
                            <strong data-drawer-duration class="text-sm font-bold text-[#0F172A] tabular-nums block">-</strong>
                            <span data-drawer-traffic-delay class="hidden mt-0.5 inline-flex items-center px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold tabular-nums"></span>
                        </div>
                    </div>

                    <div class="p-2.5 rounded-lg border border-emerald-200 bg-emerald-50/70">
                        <span class="text-[10px] text-emerald-800 block font-medium">Estimasi Waktu Tiba (ETA)</span>
                        <strong data-drawer-eta class="text-base font-bold text-[#047857] tabular-nums">-</strong>
                    </div>

                    <!-- Indikator SLA Mutu & Keamanan Pangan MBG -->
                    <div data-drawer-sla-box class="hidden p-2.5 rounded-lg border border-emerald-200 bg-emerald-50/70 space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#475569] font-heading whitespace-nowrap">SLA Mutu Pangan</span>
                            <span data-drawer-sla-badge class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#047857] text-white">Aman</span>
                        </div>
                        <p data-drawer-sla-message class="text-[11px] leading-snug text-emerald-900"></p>
                        <button type="button" data-drawer-sla-alt-btn class="hidden btn-press w-full min-h-[36px] px-2.5 rounded-lg bg-[#047857] hover:bg-[#065F46] text-white text-[11px] font-semibold transition-colors">
                            Beralih ke Rute Alternatif
                        </button>
                    </div>

                    <div class="flex items-center justify-between text-xs py-1 border-b border-slate-100">
                        <span class="text-[#64748B]">Muatan Porsi:</span>
                        <strong data-drawer-portions class="font-semibold text-[#0F172A] tabular-nums">-</strong>
                    </div>
                    <div class="flex items-center justify-between text-xs py-1 border-b border-slate-100">
                        <span class="text-[#64748B]">Status:</span>
                        <span data-drawer-status class="font-semibold text-[#047857]">-</span>
                    </div>
                    <div class="flex items-center justify-between text-xs py-1">
                        <span class="text-[#64748B]">Sumber Rute:</span>
                        <span data-drawer-routing-source class="inline-flex items-center px-1.5 py-0.5 rounded border border-slate-200 bg-slate-100 text-slate-700 text-[10px] font-semibold">-</span>
                    </div>

                    <div data-drawer-steps-container class="hidden pt-3 border-t border-[#E2E8F0] space-y-2">
                        <span class="text-[10px] font-bold text-[#64748B] uppercase tracking-wider font-heading block">Petunjuk Arah</span>
                        <div data-drawer-steps-list class="max-h-52 overflow-y-auto divide-y divide-slate-100 border border-[#E2E8F0] rounded-lg bg-white"></div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script type="application/json" data-map-data>{!! json_encode($resolvedMapData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
</div>
