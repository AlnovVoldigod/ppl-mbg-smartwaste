<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F3F2EE]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} — MBG SmartWaste</title>

    <!-- Pre-paint Sidebar Collapse & Motion Flags (Zero FOUC) -->
    <script>
        (function () {
            try {
                if (localStorage.getItem('mbg_sidebar_collapsed') === '1') {
                    document.documentElement.dataset.sidebarCollapsed = 'true';
                }
            } catch (_) {}
            var rm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!rm && typeof IntersectionObserver !== 'undefined') {
                document.documentElement.classList.add('mbg-motion-ready');
            }
        })();
    </script>

    <!-- Editorial & Technical Typography: Plus Jakarta Sans + Instrument Serif + JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Vite Core Styles & Motion Runtime (Strictly decoupled from 3D Map bundle) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Tailwind CSS CDN with Sovereign Ledger Tokens -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', '-apple-system', 'sans-serif'],
                        heading: ['"Plus Jakarta Sans"', '-apple-system', 'sans-serif'],
                        editorial: ['"Instrument Serif"', 'Georgia', 'serif'],
                        mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace'],
                    },
                    colors: {
                        chrome: '#F3F2EE',
                        paper: '#FFFFFF',
                        tint: '#F9F8F5',
                        hairline: '#E7E5DE',
                        ink: {
                            DEFAULT: '#141413',
                            secondary: '#575651',
                            muted: '#8C8A82',
                        },
                        pine: {
                            50: '#EDF5F1',
                            100: '#D4EAE0',
                            600: '#107055',
                            700: '#0D5C46',
                            800: '#094534',
                            900: '#0B1915',
                        }
                    },
                    boxShadow: {
                        subtle: '0 1px 2px rgba(20, 20, 19, 0.04)',
                        pill: '0 1px 2px rgba(20, 20, 19, 0.07), 0 0 0 0.5px rgba(20, 20, 19, 0.05)',
                        drawer: '-8px 0 36px rgba(20, 20, 19, 0.1)',
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Map Assets Slot (Untouched) -->
    @stack('map-head')

    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-full antialiased bg-[#FFFFFF] lg:bg-[#F3F2EE] text-[#141413]"
      x-data="{
          sidebarOpen: false,
          quickActionSheet: false,
          sidebarCollapsed: window.mbgSidebarCollapsed ? window.mbgSidebarCollapsed() : false,
          toggleCollapse() {
              this.sidebarCollapsed = window.mbgToggleSidebarCollapse(!this.sidebarCollapsed);
          }
      }"
      @keydown.escape.window="sidebarOpen = false; quickActionSheet = false">
<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[120] focus:bg-white focus:px-4 focus:py-2 focus:border focus:border-[#E7E5DE] focus:rounded-lg focus:shadow-md text-xs font-medium">Lewati ke konten utama</a>

@php
    $currentSection = match (true) {
        request()->routeIs('dashboard', 'productions.*', 'distributions.*', 'school-receipts.*') => 'Operasional',
        request()->routeIs('food-wastes.*', 'packaging-wastes.*') => 'Limbah & Wadah',
        request()->routeIs('recommendations.*', 'reports.*') => 'Analitik',
        request()->routeIs('sppgs.*', 'schools.*', 'menus.*', 'users.*') => 'Master Data',
        default => 'Portal',
    };
    $user = Auth::user();
@endphp

<div class="min-h-screen flex flex-col lg:flex-row">

    <!-- Mobile Off-Canvas Sidebar Backdrop -->
    <div x-show="sidebarOpen"
         x-cloak
         x-transition:enter="transition-opacity ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="sidebarOpen = false"
         class="fixed inset-0 bg-[#141413]/40 backdrop-blur-[3px] z-40 lg:hidden">
    </div>

    <!-- Quiet Architectural Rail Sidebar (Linear / Mercury Shell) -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="mbg-sidebar mbg-sheet-transition fixed inset-y-0 left-0 z-50 w-72 lg:w-[244px] bg-[#F3F2EE] text-[#575651] border-r border-[#E7E5DE] lg:border-r-0 transition-[transform,width] flex flex-col lg:sticky lg:top-0 lg:h-screen shadow-2xl lg:shadow-none flex-shrink-0">

        <!-- Brand Mark & Collapse Control -->
        <div class="mbg-sidebar-header h-16 flex items-center justify-between px-4 flex-shrink-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0 group">
                <div class="w-8 h-8 rounded-[9px] bg-[#141413] flex items-center justify-center text-white flex-shrink-0 shadow-xs relative overflow-hidden">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                    </svg>
                    <span class="absolute bottom-1 right-1 w-1.5 h-1.5 rounded-full bg-[#34D399]"></span>
                </div>
                <div class="mbg-sidebar-brand-text min-w-0">
                    <span class="text-[13.5px] font-semibold text-[#141413] tracking-[-0.025em] block leading-tight truncate">
                        MBG <span class="text-[#0D5C46]">SmartWaste</span>
                    </span>
                    <span class="text-[10px] font-mono text-[#8C8A82] tracking-tight block truncate">SBY &middot; SDA</span>
                </div>
            </a>

            <!-- Mobile Close -->
            <button type="button"
                    aria-label="Tutup menu navigasi"
                    @click="sidebarOpen = false"
                    class="lg:hidden btn-press w-9 h-9 flex items-center justify-center text-[#575651] hover:text-[#141413] hover:bg-[#E7E5DE]/70 rounded-lg">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>

            <!-- Desktop Collapse -->
            <button type="button"
                    @click="toggleCollapse()"
                    :title="sidebarCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'"
                    :aria-label="sidebarCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'"
                    class="hidden lg:inline-flex btn-press w-7 h-7 items-center justify-center rounded-lg text-[#8C8A82] hover:text-[#141413] hover:bg-[#E7E5DE]/80 transition-colors flex-shrink-0">
                <svg class="mbg-sidebar-collapse-icon w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.75 19.5l-7.5-7.5 7.5-7.5m-6 15L5.25 12l7.5-7.5"/>
                </svg>
            </button>
        </div>

        <!-- Quick Command Button inside Rail -->
        <div class="mbg-sidebar-brand-text px-3 pb-3">
            <button type="button"
                    @click="sidebarOpen = false; $dispatch('open-command-palette')"
                    class="btn-press w-full h-9 px-2.5 rounded-[10px] bg-white/80 hover:bg-white border border-[#E5E3DC] text-[#8C8A82] hover:text-[#141413] flex items-center justify-between gap-2 text-xs transition-colors shadow-[0_1px_1px_rgba(20,20,19,0.03)]">
                <span class="flex items-center gap-2 min-w-0">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <span class="truncate">Cari cepat...</span>
                </span>
                <kbd class="font-mono text-[10px] text-[#8C8A82] bg-[#F3F2EE] px-1.5 py-0.5 rounded border border-[#E5E3DC]">⌘K</kbd>
            </button>
        </div>

        <!-- Navigation Menu (Workflow-Frequency Grouped & Role-Scoped) -->
        <nav class="flex-1 overflow-y-auto overflow-x-hidden px-3 py-1 space-y-5" aria-label="Menu navigasi utama">

            <!-- 1. OPERASIONAL HARIAN -->
            <div>
                <p class="mbg-sidebar-section-title px-2.5 text-[10px] font-semibold tracking-[0.08em] text-[#8C8A82] uppercase mb-1.5">Operasional Harian</p>
                <div class="space-y-0.5">
                    @php $active = request()->routeIs('dashboard'); @endphp
                    <a href="{{ route('dashboard') }}"
                       @click="sidebarOpen = false"
                       class="mbg-sidebar-link group relative btn-press flex items-center gap-2.5 px-2.5 py-2 min-h-[42px] lg:min-h-[36px] rounded-[9px] text-[13px] transition-all {{ $active ? 'bg-white text-[#141413] font-semibold shadow-pill' : 'font-medium text-[#575651] hover:bg-[#EAE8E1]/80 hover:text-[#141413]' }}">
                        <svg class="w-4 h-4 flex-shrink-0 {{ $active ? 'text-[#0D5C46]' : 'text-[#8C8A82] group-hover:text-[#141413]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                        </svg>
                        <span class="mbg-sidebar-label truncate">Pusat Kendali</span>
                        <span x-show="sidebarCollapsed" role="tooltip" class="hidden lg:block pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 fixed left-[74px] px-2.5 py-1.5 rounded-lg bg-[#141413] text-white text-[11px] font-medium whitespace-nowrap shadow-lg z-[60]">Pusat Kendali</span>
                    </a>

                    @if($user->isAdmin() || $user->isSppg())
                        @php $active = request()->routeIs('productions.*'); @endphp
                        <a href="{{ route('productions.index') }}"
                           @click="sidebarOpen = false"
                           class="mbg-sidebar-link group relative btn-press flex items-center gap-2.5 px-2.5 py-2 min-h-[42px] lg:min-h-[36px] rounded-[9px] text-[13px] transition-all {{ $active ? 'bg-white text-[#141413] font-semibold shadow-pill' : 'font-medium text-[#575651] hover:bg-[#EAE8E1]/80 hover:text-[#141413]' }}">
                            <svg class="w-4 h-4 flex-shrink-0 {{ $active ? 'text-[#0D5C46]' : 'text-[#8C8A82] group-hover:text-[#141413]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.362 5.214A8.252 8.252 0 0112 21 8.25 8.25 0 016.038 7.048 8.287 8.287 0 009 9.6a8.983 8.983 0 013.361-6.867 8.21 8.21 0 003 2.48z" />
                            </svg>
                            <span class="mbg-sidebar-label truncate">Produksi Dapur</span>
                            <span x-show="sidebarCollapsed" role="tooltip" class="hidden lg:block pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 fixed left-[74px] px-2.5 py-1.5 rounded-lg bg-[#141413] text-white text-[11px] font-medium whitespace-nowrap shadow-lg z-[60]">Produksi Dapur</span>
                        </a>
                    @endif

                    @if($user->isAdmin() || $user->isSekolah())
                        @php $active = request()->routeIs('school-receipts.*'); @endphp
                        <a href="{{ route('school-receipts.index') }}"
                           @click="sidebarOpen = false"
                           class="mbg-sidebar-link group relative btn-press flex items-center gap-2.5 px-2.5 py-2 min-h-[42px] lg:min-h-[36px] rounded-[9px] text-[13px] transition-all {{ $active ? 'bg-white text-[#141413] font-semibold shadow-pill' : 'font-medium text-[#575651] hover:bg-[#EAE8E1]/80 hover:text-[#141413]' }}">
                            <svg class="w-4 h-4 flex-shrink-0 {{ $active ? 'text-[#0D5C46]' : 'text-[#8C8A82] group-hover:text-[#141413]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span class="mbg-sidebar-label truncate">Konfirmasi Penerimaan</span>
                            <span x-show="sidebarCollapsed" role="tooltip" class="hidden lg:block pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 fixed left-[74px] px-2.5 py-1.5 rounded-lg bg-[#141413] text-white text-[11px] font-medium whitespace-nowrap shadow-lg z-[60]">Konfirmasi Penerimaan</span>
                        </a>
                    @endif

                    @php $active = request()->routeIs('distributions.*'); @endphp
                    <a href="{{ route('distributions.index') }}"
                       @click="sidebarOpen = false"
                       class="mbg-sidebar-link group relative btn-press flex items-center gap-2.5 px-2.5 py-2 min-h-[42px] lg:min-h-[36px] rounded-[9px] text-[13px] transition-all {{ $active ? 'bg-white text-[#141413] font-semibold shadow-pill' : 'font-medium text-[#575651] hover:bg-[#EAE8E1]/80 hover:text-[#141413]' }}">
                        <svg class="w-4 h-4 flex-shrink-0 {{ $active ? 'text-[#0D5C46]' : 'text-[#8C8A82] group-hover:text-[#141413]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.25V4.5A2.25 2.25 0 0012 2.25H4.5A2.25 2.25 0 002.25 4.5v12a2.25 2.25 0 002.25 2.25M14.25 7.5h2.25" />
                        </svg>
                        <span class="mbg-sidebar-label truncate">Pelacakan Distribusi</span>
                        <span x-show="sidebarCollapsed" role="tooltip" class="hidden lg:block pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 fixed left-[74px] px-2.5 py-1.5 rounded-lg bg-[#141413] text-white text-[11px] font-medium whitespace-nowrap shadow-lg z-[60]">Pelacakan Distribusi</span>
                    </a>
                </div>
            </div>

            <!-- 2. TATA KELOLA LIMBAH -->
            <div>
                <p class="mbg-sidebar-section-title px-2.5 text-[10px] font-semibold tracking-[0.08em] text-[#8C8A82] uppercase mb-1.5">Tata Kelola Limbah</p>
                <div class="space-y-0.5">
                    @php $active = request()->routeIs('food-wastes.*'); @endphp
                    <a href="{{ route('food-wastes.index') }}"
                       @click="sidebarOpen = false"
                       class="mbg-sidebar-link group relative btn-press flex items-center gap-2.5 px-2.5 py-2 min-h-[42px] lg:min-h-[36px] rounded-[9px] text-[13px] transition-all {{ $active ? 'bg-white text-[#141413] font-semibold shadow-pill' : 'font-medium text-[#575651] hover:bg-[#EAE8E1]/80 hover:text-[#141413]' }}">
                        <svg class="w-4 h-4 flex-shrink-0 {{ $active ? 'text-[#0D5C46]' : 'text-[#8C8A82] group-hover:text-[#141413]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                        </svg>
                        <span class="mbg-sidebar-label truncate">Log Sisa Pangan</span>
                        <span x-show="sidebarCollapsed" role="tooltip" class="hidden lg:block pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 fixed left-[74px] px-2.5 py-1.5 rounded-lg bg-[#141413] text-white text-[11px] font-medium whitespace-nowrap shadow-lg z-[60]">Log Sisa Pangan</span>
                    </a>

                    @php $active = request()->routeIs('packaging-wastes.*'); @endphp
                    <a href="{{ route('packaging-wastes.index') }}"
                       @click="sidebarOpen = false"
                       class="mbg-sidebar-link group relative btn-press flex items-center gap-2.5 px-2.5 py-2 min-h-[42px] lg:min-h-[36px] rounded-[9px] text-[13px] transition-all {{ $active ? 'bg-white text-[#141413] font-semibold shadow-pill' : 'font-medium text-[#575651] hover:bg-[#EAE8E1]/80 hover:text-[#141413]' }}">
                        <svg class="w-4 h-4 flex-shrink-0 {{ $active ? 'text-[#0D5C46]' : 'text-[#8C8A82] group-hover:text-[#141413]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        <span class="mbg-sidebar-label truncate">Kemasan &amp; Wadah</span>
                        <span x-show="sidebarCollapsed" role="tooltip" class="hidden lg:block pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 fixed left-[74px] px-2.5 py-1.5 rounded-lg bg-[#141413] text-white text-[11px] font-medium whitespace-nowrap shadow-lg z-[60]">Kemasan &amp; Wadah</span>
                    </a>
                </div>
            </div>

            <!-- 3. ANALITIK & LAPORAN (Admin Only) -->
            @if($user->isAdmin())
            <div>
                <p class="mbg-sidebar-section-title px-2.5 text-[10px] font-semibold tracking-[0.08em] text-[#8C8A82] uppercase mb-1.5">Analitik &amp; Laporan</p>
                <div class="space-y-0.5">
                    @php $active = request()->routeIs('recommendations.*'); @endphp
                    <a href="{{ route('recommendations.index') }}"
                       @click="sidebarOpen = false"
                       class="mbg-sidebar-link group relative btn-press flex items-center gap-2.5 px-2.5 py-2 min-h-[42px] lg:min-h-[36px] rounded-[9px] text-[13px] transition-all {{ $active ? 'bg-white text-[#141413] font-semibold shadow-pill' : 'font-medium text-[#575651] hover:bg-[#EAE8E1]/80 hover:text-[#141413]' }}">
                        <svg class="w-4 h-4 flex-shrink-0 {{ $active ? 'text-[#0D5C46]' : 'text-[#8C8A82] group-hover:text-[#141413]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" />
                        </svg>
                        <span class="mbg-sidebar-label truncate">Rekomendasi Kuota</span>
                        <span x-show="sidebarCollapsed" role="tooltip" class="hidden lg:block pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 fixed left-[74px] px-2.5 py-1.5 rounded-lg bg-[#141413] text-white text-[11px] font-medium whitespace-nowrap shadow-lg z-[60]">Rekomendasi Kuota</span>
                    </a>

                    @php $active = request()->routeIs('reports.*'); @endphp
                    <a href="{{ route('reports.index') }}"
                       @click="sidebarOpen = false"
                       class="mbg-sidebar-link group relative btn-press flex items-center gap-2.5 px-2.5 py-2 min-h-[42px] lg:min-h-[36px] rounded-[9px] text-[13px] transition-all {{ $active ? 'bg-white text-[#141413] font-semibold shadow-pill' : 'font-medium text-[#575651] hover:bg-[#EAE8E1]/80 hover:text-[#141413]' }}">
                        <svg class="w-4 h-4 flex-shrink-0 {{ $active ? 'text-[#0D5C46]' : 'text-[#8C8A82] group-hover:text-[#141413]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                        <span class="mbg-sidebar-label truncate">Laporan &amp; Ekspor</span>
                        <span x-show="sidebarCollapsed" role="tooltip" class="hidden lg:block pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 fixed left-[74px] px-2.5 py-1.5 rounded-lg bg-[#141413] text-white text-[11px] font-medium whitespace-nowrap shadow-lg z-[60]">Laporan &amp; Ekspor</span>
                    </a>
                </div>
            </div>

            <!-- 4. MASTER DATA (Admin Only) -->
            <div>
                <p class="mbg-sidebar-section-title px-2.5 text-[10px] font-semibold tracking-[0.08em] text-[#8C8A82] uppercase mb-1.5">Master Data</p>
                <div class="space-y-0.5">
                    @php
                        $adminNav = [
                            ['route' => 'sppgs.index', 'match' => 'sppgs.*', 'label' => 'Fasilitas SPPG', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />'],
                            ['route' => 'schools.index', 'match' => 'schools.*', 'label' => 'Sekolah Penerima', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342" />'],
                            ['route' => 'menus.index', 'match' => 'menus.*', 'label' => 'Menu & Kemasan', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />'],
                            ['route' => 'users.index', 'match' => 'users.*', 'label' => 'Manajemen User & Role', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />'],
                        ];
                    @endphp
                    @foreach($adminNav as $nav)
                        @php $active = request()->routeIs($nav['match']); @endphp
                        <a href="{{ route($nav['route']) }}"
                           @click="sidebarOpen = false"
                           class="mbg-sidebar-link group relative btn-press flex items-center gap-2.5 px-2.5 py-2 min-h-[42px] lg:min-h-[36px] rounded-[9px] text-[13px] transition-all {{ $active ? 'bg-white text-[#141413] font-semibold shadow-pill' : 'font-medium text-[#575651] hover:bg-[#EAE8E1]/80 hover:text-[#141413]' }}">
                            <svg class="w-4 h-4 flex-shrink-0 {{ $active ? 'text-[#0D5C46]' : 'text-[#8C8A82] group-hover:text-[#141413]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">{!! $nav['icon'] !!}</svg>
                            <span class="mbg-sidebar-label truncate">{{ $nav['label'] }}</span>
                            <span x-show="sidebarCollapsed" role="tooltip" class="hidden lg:block pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 fixed left-[74px] px-2.5 py-1.5 rounded-lg bg-[#141413] text-white text-[11px] font-medium whitespace-nowrap shadow-lg z-[60]">{{ $nav['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
            @endif
        </nav>

        <!-- Rail Profile Footer -->
        <div class="p-3 border-t border-[#E5E3DC] flex-shrink-0">
            <div class="mbg-sidebar-footer-row flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-full bg-[#141413] text-white font-semibold flex items-center justify-center text-[11px] flex-shrink-0">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
                <div class="mbg-sidebar-label flex-1 min-w-0">
                    <p class="text-xs font-semibold text-[#141413] truncate leading-tight">{{ $user->name }}</p>
                    <p class="text-[10.5px] text-[#8C8A82] truncate mt-0.5">{{ $user->role_label }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Keluar" aria-label="Keluar" class="btn-press text-[#8C8A82] hover:text-[#C23030] p-1.5 rounded-lg hover:bg-[#E7E5DE]/80 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                    </button>
                </form>
            </div>
            @if($user->sppg)
                <p class="mbg-sidebar-unit-meta text-[10.5px] text-[#8C8A82] mt-2 pt-2 border-t border-[#E5E3DC]/80 truncate">{{ $user->sppg->name }}</p>
            @elseif($user->school)
                <p class="mbg-sidebar-unit-meta text-[10.5px] text-[#8C8A82] mt-2 pt-2 border-t border-[#E5E3DC]/80 truncate">{{ $user->school->name }}</p>
            @endif
        </div>
    </aside>

    <!-- Elevated Studio Paper Workspace Sheet -->
    <div class="flex-1 flex flex-col min-w-0 lg:py-2.5 lg:pr-2.5">
        <div class="sl-workspace flex-1 flex flex-col min-w-0 min-h-screen lg:min-h-[calc(100vh-1.25rem)] overflow-x-clip">

            <!-- Seamless Frosted Top Command Bar -->
            <header data-scroll-shadow="window" class="bg-white/95 backdrop-blur-md border-b border-[#EFECE5] sticky top-0 z-30 flex-shrink-0 lg:rounded-t-[18px]">
                <div class="px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between gap-3">
                    <!-- Left: Mobile Drawer Button & Crisp Breadcrumb -->
                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                        <button type="button"
                                aria-label="Buka menu navigasi"
                                :aria-expanded="sidebarOpen.toString()"
                                @click="sidebarOpen = true"
                                class="lg:hidden btn-press w-9 h-9 -ml-1.5 flex items-center justify-center rounded-lg text-[#575651] hover:bg-[#F3F2EE] hover:text-[#141413] flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                        </button>

                        <nav class="flex items-center gap-1.5 text-xs min-w-0" aria-label="Breadcrumb">
                            <span class="hidden sm:inline text-[#8C8A82] font-medium whitespace-nowrap">{{ $currentSection }}</span>
                            <span class="hidden sm:inline text-[#D4D1C7]">/</span>
                            <span class="font-semibold text-[#141413] truncate tracking-[-0.015em]">{{ $header ?? $title ?? 'MBG SmartWaste' }}</span>
                        </nav>
                    </div>

                    <!-- Right: Search Trigger + Region Telemetry + Minimalist Profile -->
                    <div class="flex items-center gap-2 sm:gap-3 flex-shrink-0">
                        <button type="button"
                                @click="$dispatch('open-command-palette')"
                                aria-label="Buka pencarian global"
                                class="lg:hidden btn-press w-9 h-9 inline-flex items-center justify-center rounded-lg text-[#575651] hover:bg-[#F3F2EE] hover:text-[#141413]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                            </svg>
                        </button>

                        <span class="hidden md:inline-flex items-center gap-1.5 text-[11px] font-mono text-[#575651] px-2.5 py-1 rounded-full bg-[#F9F8F5] border border-[#EBE9E2]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46] mbg-live-pulse"></span>
                            <span>Surabaya–Sidoarjo</span>
                        </span>

                        <!-- Minimalist Profile Menu -->
                        <div class="relative" x-data="{ profileOpen: false }" @keydown.escape.window="profileOpen = false">
                            <button type="button"
                                    @click="profileOpen = !profileOpen"
                                    :aria-expanded="profileOpen.toString()"
                                    aria-label="Menu profil pengguna"
                                    class="btn-press inline-flex items-center gap-2 h-8 pl-1 pr-2 rounded-full border border-[#E7E5DE] bg-white hover:bg-[#F9F8F5] transition-colors">
                                <span class="w-6 h-6 rounded-full bg-[#141413] text-white font-semibold flex items-center justify-center text-[10px] flex-shrink-0">
                                    {{ strtoupper(substr($user->name, 0, 2)) }}
                                </span>
                                <span class="hidden sm:block text-xs font-medium text-[#141413] max-w-[110px] truncate">{{ $user->name }}</span>
                                <svg class="w-3 h-3 text-[#8C8A82] transition-transform duration-150" :class="profileOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                                </svg>
                            </button>

                            <div x-show="profileOpen"
                                 x-cloak
                                 @click.away="profileOpen = false"
                                 x-transition:enter="mbg-sheet-transition"
                                 x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-120"
                                 x-transition:leave-start="opacity-100 scale-100"
                                 x-transition:leave-end="opacity-0 scale-95"
                                 class="absolute right-0 mt-2 w-60 bg-white rounded-xl border border-[#E7E5DE] shadow-[0_14px_32px_-8px_rgba(20,20,19,0.14)] py-1.5 z-50 origin-top-right">
                                <div class="px-3.5 py-2.5 border-b border-[#EFECE5]">
                                    <p class="text-xs font-semibold text-[#141413] truncate">{{ $user->name }}</p>
                                    <p class="text-[11px] text-[#8C8A82] truncate font-mono mt-0.5">{{ $user->email }}</p>
                                    <div class="mt-2 inline-flex items-center gap-1.5 text-[10.5px] font-medium text-[#0D5C46]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46]"></span>
                                        <span>{{ $user->role_label }}</span>
                                    </div>
                                    @if($user->sppg)
                                        <p class="text-[10.5px] text-[#575651] mt-1 truncate">{{ $user->sppg->name }}</p>
                                    @elseif($user->school)
                                        <p class="text-[10.5px] text-[#575651] mt-1 truncate">{{ $user->school->name }}</p>
                                    @endif
                                </div>

                                <div class="p-1.5 space-y-0.5">
                                    <a href="{{ route('dashboard') }}" @click="profileOpen = false" class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-medium text-[#575651] hover:bg-[#F9F8F5] hover:text-[#141413] transition-colors">
                                        <svg class="w-3.5 h-3.5 text-[#8C8A82]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
                                        <span>Pusat Kendali</span>
                                    </a>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="w-full flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-medium text-[#C23030] hover:bg-red-50/70 transition-colors text-left">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                                            <span>Keluar dari Portal</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Floating Toast Stack (Obsidian Editorial Toasts) -->
            <div class="fixed top-4 left-4 right-4 sm:left-auto sm:right-6 z-[95] flex flex-col items-center sm:items-end gap-2 sm:w-full sm:max-w-sm pointer-events-none" aria-live="polite">
                @if(session('success'))
                <div x-data="{ show: true, timer: null }"
                     x-init="timer = setTimeout(() => show = false, 4000)"
                     x-show="show"
                     x-cloak
                     x-transition:enter="mbg-sheet-transition"
                     x-transition:enter-start="opacity-0 -translate-y-2 sm:translate-y-0 sm:translate-x-4"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
                     x-transition:leave="transition ease-in duration-160"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0 -translate-y-2 sm:translate-x-4"
                     class="pointer-events-auto w-full bg-[#141413] text-white border border-white/10 rounded-xl shadow-[0_16px_36px_-8px_rgba(20,20,19,0.35)] overflow-hidden">
                    <div class="p-3.5 flex items-start gap-3">
                        <span class="w-5 h-5 rounded-full bg-[#0D5C46] text-emerald-200 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                        </span>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-semibold text-white">Tersimpan</p>
                            <p class="text-xs text-white/75 mt-0.5 leading-relaxed">{{ session('success') }}</p>
                        </div>
                        <button type="button" @click="show = false; clearTimeout(timer)" aria-label="Tutup notifikasi" class="text-white/40 hover:text-white p-1 rounded-lg">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div class="h-[2px] bg-white/10 w-full overflow-hidden">
                        <div class="h-full bg-[#34D399] animate-toast-progress"></div>
                    </div>
                </div>
                @endif

                @if(session('error'))
                <div x-data="{ show: true, timer: null }"
                     x-init="timer = setTimeout(() => show = false, 5000)"
                     x-show="show"
                     x-cloak
                     x-transition:enter="mbg-sheet-transition"
                     x-transition:enter-start="opacity-0 -translate-y-2 sm:translate-y-0 sm:translate-x-4"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
                     class="pointer-events-auto w-full bg-[#141413] text-white border border-red-500/30 rounded-xl shadow-[0_16px_36px_-8px_rgba(20,20,19,0.35)] overflow-hidden">
                    <div class="p-3.5 flex items-start gap-3">
                        <span class="w-5 h-5 rounded-full bg-[#C23030] text-white flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008z"/></svg>
                        </span>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-semibold text-white">Gagal Memproses</p>
                            <p class="text-xs text-white/75 mt-0.5 leading-relaxed">{{ session('error') }}</p>
                        </div>
                        <button type="button" @click="show = false; clearTimeout(timer)" aria-label="Tutup notifikasi" class="text-white/40 hover:text-white p-1 rounded-lg">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div class="h-[2px] bg-white/10 w-full overflow-hidden">
                        <div class="h-full bg-red-400 animate-toast-progress" style="animation-duration: 5000ms;"></div>
                    </div>
                </div>
                @endif

                @if($errors->any())
                <div x-data="{ show: true }"
                     x-show="show"
                     x-cloak
                     class="pointer-events-auto w-full bg-white border border-[#E7E5DE] border-l-[3px] border-l-[#C23030] rounded-xl shadow-xl p-3.5 animate-shake-x">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2 text-[#141413] font-semibold text-xs">
                            <span class="w-2 h-2 rounded-full bg-[#C23030]"></span>
                            Periksa kembali input Anda
                        </div>
                        <button type="button" @click="show = false" aria-label="Tutup notifikasi" class="text-[#8C8A82] hover:text-[#141413] p-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <ul class="list-disc list-inside text-[11px] text-[#575651] mt-2 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif
            </div>

            <!-- Main Content Canvas (Generous pb-28 on mobile for Floating Obsidian Dock) -->
            <main id="main-content" class="flex-1 px-4 sm:px-6 lg:px-8 py-6 sm:py-7 pb-28 lg:pb-10">
                @yield('content')
            </main>

            <!-- Quiet Architectural Footer -->
            <footer class="mt-auto mb-24 lg:mb-0 border-t border-[#EFECE5] px-4 sm:px-6 lg:px-8 py-3.5 text-[11px] text-[#8C8A82] flex flex-col sm:flex-row items-center justify-between gap-1.5 lg:rounded-b-[18px]">
                <p>&copy; {{ date('Y') }} <span class="text-[#141413] font-medium">MBG SmartWaste</span> &mdash; Monitoring Distribusi &amp; Mitigasi Limbah Pangan (SDG 12)</p>
                <p class="font-mono text-[10.5px]">Surabaya &ndash; Sidoarjo</p>
            </footer>

        </div>
    </div>
</div>

<!-- Floating Translucent Obsidian Mobile Dock (< 1024px) -->
<nav class="fixed bottom-3 inset-x-3 z-30 lg:hidden pb-safe pointer-events-none" aria-label="Navigasi cepat mobile">
    <div class="pointer-events-auto max-w-md mx-auto h-[62px] rounded-2xl bg-[#141413]/95 backdrop-blur-xl text-white border border-white/10 shadow-[0_14px_34px_-6px_rgba(20,20,19,0.45)] grid grid-cols-5 items-center px-1.5">
        @php $isDash = request()->routeIs('dashboard'); @endphp
        <a href="{{ route('dashboard') }}"
           class="btn-press min-h-[44px] min-w-[44px] flex flex-col items-center justify-center gap-0.5 text-[10px] transition-colors {{ $isDash ? 'text-white font-semibold' : 'text-white/70 hover:text-white' }}">
            <svg class="w-[19px] h-[19px]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/>
            </svg>
            <span class="truncate">Beranda</span>
            @if($isDash)<span class="w-1 h-1 rounded-full bg-[#34D399]"></span>@endif
        </a>

        @if($user->isSekolah())
            @php $isOps = request()->routeIs('school-receipts.*'); @endphp
            <a href="{{ route('school-receipts.index') }}"
               class="btn-press min-h-[44px] min-w-[44px] flex flex-col items-center justify-center gap-0.5 text-[10px] transition-colors {{ $isOps ? 'text-white font-semibold' : 'text-white/70 hover:text-white' }}">
                <svg class="w-[19px] h-[19px]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="truncate">Terima</span>
                @if($isOps)<span class="w-1 h-1 rounded-full bg-[#34D399]"></span>@endif
            </a>
        @else
            @php $isOps = request()->routeIs('distributions.*'); @endphp
            <a href="{{ route('distributions.index') }}"
               class="btn-press min-h-[44px] min-w-[44px] flex flex-col items-center justify-center gap-0.5 text-[10px] transition-colors {{ $isOps ? 'text-white font-semibold' : 'text-white/70 hover:text-white' }}">
                <svg class="w-[19px] h-[19px]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.25V4.5A2.25 2.25 0 0012 2.25H4.5A2.25 2.25 0 002.25 4.5v12a2.25 2.25 0 002.25 2.25M14.25 7.5h2.25"/>
                </svg>
                <span class="truncate">Distribusi</span>
                @if($isOps)<span class="w-1 h-1 rounded-full bg-[#34D399]"></span>@endif
            </a>
        @endif

        <!-- Center Tactile Pine Quick-Record Pill (+ Catat) -->
        <div class="flex items-center justify-center">
            <button type="button"
                    data-mobile-quick-action
                    @click="quickActionSheet = true; sidebarOpen = false"
                    aria-label="Buka menu catat cepat lapangan"
                    :aria-expanded="quickActionSheet.toString()"
                    class="btn-press min-h-[42px] px-3.5 rounded-xl bg-[#0D5C46] hover:bg-[#107055] text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.2)] inline-flex items-center justify-center gap-1 text-[11px] font-semibold tracking-tight transition-colors">
                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                </svg>
                <span>Catat</span>
            </button>
        </div>

        @php $isWaste = request()->routeIs('food-wastes.*'); @endphp
        <a href="{{ route('food-wastes.index') }}"
           class="btn-press min-h-[44px] min-w-[44px] flex flex-col items-center justify-center gap-0.5 text-[10px] transition-colors {{ $isWaste ? 'text-white font-semibold' : 'text-white/70 hover:text-white' }}">
            <svg class="w-[19px] h-[19px]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
            </svg>
            <span class="truncate">Limbah</span>
            @if($isWaste)<span class="w-1 h-1 rounded-full bg-[#34D399]"></span>@endif
        </a>

        <button type="button"
                @click="sidebarOpen = !sidebarOpen; quickActionSheet = false"
                :class="sidebarOpen ? 'text-white font-semibold' : 'text-white/70 hover:text-white'"
                class="btn-press min-h-[44px] min-w-[44px] flex flex-col items-center justify-center gap-0.5 text-[10px] transition-colors">
            <svg class="w-[19px] h-[19px]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
            </svg>
            <span class="truncate">Menu</span>
        </button>
    </div>
</nav>

<!-- Mobile Quick Action Bottom Sheet (Apple Sheet Physics, Role-Tailored) -->
<div x-show="quickActionSheet"
     x-cloak
     x-transition:enter="transition-opacity ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition-opacity ease-in duration-160"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-[72] lg:hidden flex items-end justify-center bg-[#141413]/45 backdrop-blur-[3px]"
     role="dialog"
     aria-modal="true"
     aria-label="Menu Catat Cepat Lapangan">
    <div x-show="quickActionSheet"
         x-transition:enter="mbg-sheet-transition"
         x-transition:enter-start="translate-y-full"
         x-transition:enter-end="translate-y-0"
         x-transition:leave="transition ease-in duration-180"
         x-transition:leave-start="translate-y-0"
         x-transition:leave-end="translate-y-full"
         @click.away="quickActionSheet = false"
         class="mbg-sheet-transition w-full bg-[#FFFFFF] rounded-t-[22px] border-t border-[#E7E5DE] shadow-2xl pb-safe">
        <div class="pt-3 pb-1 flex justify-center">
            <span class="w-9 h-1 rounded-full bg-[#D4D1C7]" aria-hidden="true"></span>
        </div>
        <div class="px-5 py-3 border-b border-[#EFECE5] flex items-center justify-between">
            <div>
                <h4 class="text-sm font-semibold text-[#141413] tracking-tight">Catat Cepat Lapangan</h4>
                <p class="text-[11px] text-[#8C8A82]">Pintasan harian untuk {{ $user->role_label }}</p>
            </div>
            <button type="button"
                    @click="quickActionSheet = false"
                    aria-label="Tutup menu catat cepat"
                    class="btn-press w-10 h-10 flex items-center justify-center rounded-xl text-[#8C8A82] hover:text-[#141413] hover:bg-[#F3F2EE]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-4 space-y-2">
            @if($user->isSppg())
                <a href="{{ route('productions.create') }}" @click="quickActionSheet = false"
                   class="sl-btn-primary btn-press min-h-[52px] px-4 py-3 rounded-xl flex items-center justify-between gap-3">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        <span class="text-xs font-semibold">Catat Produksi Hari Ini</span>
                    </span>
                    <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </a>
                <a href="{{ route('distributions.create') }}" @click="quickActionSheet = false"
                   class="sl-btn-secondary btn-press min-h-[52px] px-4 py-3 rounded-xl flex items-center justify-between gap-3">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 text-[#0D5C46] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.25V4.5A2.25 2.25 0 0012 2.25H4.5A2.25 2.25 0 002.25 4.5v12a2.25 2.25 0 002.25 2.25M14.25 7.5h2.25"/></svg>
                        <span class="text-xs font-medium">Buat Pengiriman ke Sekolah</span>
                    </span>
                    <svg class="w-4 h-4 text-[#8C8A82]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </a>
                <a href="{{ route('food-wastes.create') }}" @click="quickActionSheet = false"
                   class="sl-btn-secondary btn-press min-h-[52px] px-4 py-3 rounded-xl flex items-center justify-between gap-3">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 text-[#C23030] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/></svg>
                        <span class="text-xs font-medium">Catat Sisa Pangan Dapur + Foto</span>
                    </span>
                    <svg class="w-4 h-4 text-[#8C8A82]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </a>
                <a href="{{ route('packaging-wastes.index', ['verified' => '0']) }}" @click="quickActionSheet = false"
                   class="sl-btn-secondary btn-press min-h-[52px] px-4 py-3 rounded-xl flex items-center justify-between gap-3">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 text-[#0D5C46] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                        <span class="text-xs font-medium">Verifikasi Wadah Pulang</span>
                    </span>
                    <svg class="w-4 h-4 text-[#8C8A82]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </a>
            @elseif($user->isSekolah())
                <a href="{{ route('school-receipts.index', ['filter' => 'pending']) }}" @click="quickActionSheet = false"
                   class="sl-btn-primary btn-press min-h-[52px] px-4 py-3 rounded-xl flex items-center justify-between gap-3">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span class="text-xs font-semibold">Konfirmasi Penerimaan Makanan</span>
                    </span>
                    <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </a>
                <a href="{{ route('food-wastes.create') }}" @click="quickActionSheet = false"
                   class="sl-btn-secondary btn-press min-h-[52px] px-4 py-3 rounded-xl flex items-center justify-between gap-3">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 text-[#C23030] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/></svg>
                        <span class="text-xs font-medium">Catat Sisa Makanan + Foto</span>
                    </span>
                    <svg class="w-4 h-4 text-[#8C8A82]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </a>
                <a href="{{ route('packaging-wastes.index') }}" @click="quickActionSheet = false"
                   class="sl-btn-secondary btn-press min-h-[52px] px-4 py-3 rounded-xl flex items-center justify-between gap-3">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 text-[#0D5C46] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                        <span class="text-xs font-medium">Input Kemasan &amp; Pengembalian Wadah</span>
                    </span>
                    <svg class="w-4 h-4 text-[#8C8A82]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </a>
            @else
                <a href="{{ route('productions.create') }}" @click="quickActionSheet = false"
                   class="sl-btn-primary btn-press min-h-[52px] px-4 py-3 rounded-xl flex items-center justify-between gap-3">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        <span class="text-xs font-semibold">Catat Produksi Harian</span>
                    </span>
                    <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </a>
                <a href="{{ route('distributions.create') }}" @click="quickActionSheet = false"
                   class="sl-btn-secondary btn-press min-h-[52px] px-4 py-3 rounded-xl flex items-center justify-between gap-3">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 text-[#0D5C46] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.25V4.5A2.25 2.25 0 0012 2.25H4.5A2.25 2.25 0 002.25 4.5v12a2.25 2.25 0 002.25 2.25M14.25 7.5h2.25"/></svg>
                        <span class="text-xs font-medium">Buat Pengiriman Distribusi</span>
                    </span>
                    <svg class="w-4 h-4 text-[#8C8A82]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </a>
                <a href="{{ route('food-wastes.create') }}" @click="quickActionSheet = false"
                   class="sl-btn-secondary btn-press min-h-[52px] px-4 py-3 rounded-xl flex items-center justify-between gap-3">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 text-[#C23030] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                        <span class="text-xs font-medium">Catat Sisa Pangan + Foto</span>
                    </span>
                    <svg class="w-4 h-4 text-[#8C8A82]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </a>
                <a href="{{ route('recommendations.index') }}" @click="quickActionSheet = false"
                   class="sl-btn-secondary btn-press min-h-[52px] px-4 py-3 rounded-xl flex items-center justify-between gap-3">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 text-[#0D5C46] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941"/></svg>
                        <span class="text-xs font-medium">Tinjau Rekomendasi Kuota</span>
                    </span>
                    <svg class="w-4 h-4 text-[#8C8A82]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </a>
            @endif
        </div>
    </div>
</div>

<!-- 1. Global Command Palette (Ctrl+K / Cmd+K) -->
<div x-data="globalCommandPalette()"
     @keydown.window.ctrl.k.prevent="open()"
     @keydown.window.meta.k.prevent="open()"
     @open-command-palette.window="open()"
     @keydown.escape.window="if (isOpen) close()"
     x-show="isOpen"
     x-cloak
     x-transition:enter="transition ease-out duration-180"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-140"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-[75] flex items-start justify-center pt-16 sm:pt-24 px-4 bg-[#141413]/45 backdrop-blur-[3px]"
     role="dialog"
     aria-modal="true"
     aria-label="Pencarian Cepat MBG SmartWaste">
    <div x-show="isOpen"
         x-transition:enter="mbg-sheet-transition"
         x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-140"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         @click.away="close()"
         class="mbg-sheet-transition w-full max-w-xl bg-white rounded-2xl border border-[#E7E5DE] shadow-[0_24px_60px_-12px_rgba(20,20,19,0.28)] overflow-hidden">
        <div class="flex items-center gap-3 px-4 py-3.5 border-b border-[#EFECE5]">
            <svg class="w-4 h-4 text-[#0D5C46] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
            </svg>
            <input type="text"
                   x-ref="paletteInput"
                   x-model="query"
                   @input.debounce.180ms="fetchResults()"
                   @keydown.arrow-down.prevent="moveSelection(1)"
                   @keydown.arrow-up.prevent="moveSelection(-1)"
                   @keydown.enter.prevent="activateSelection()"
                   placeholder="Cari SPPG, Sekolah, Menu, #DIST, atau lompat ke modul..."
                   class="w-full text-sm text-[#141413] placeholder-[#8C8A82] bg-transparent border-none focus:outline-none focus:ring-0 p-0">
            <button type="button" @click="close()" class="px-2 py-0.5 text-[10px] font-mono text-[#8C8A82] bg-[#F3F2EE] border border-[#E7E5DE] rounded-md hover:text-[#141413]">
                ESC
            </button>
        </div>

        <div class="max-h-96 overflow-y-auto p-2 space-y-3">
            <template x-if="loading">
                <div class="space-y-2 p-2">
                    <div class="h-10 rounded-xl skeleton-shimmer"></div>
                    <div class="h-10 rounded-xl skeleton-shimmer"></div>
                    <div class="h-10 rounded-xl skeleton-shimmer"></div>
                </div>
            </template>

            <template x-if="!loading && flatItems.length === 0">
                <div class="py-10 text-center text-xs text-[#8C8A82]">
                    Tidak ditemukan hasil untuk "<span class="font-semibold text-[#141413]" x-text="query"></span>".
                </div>
            </template>

            <template x-if="!loading && flatItems.length > 0">
                <div class="space-y-3">
                    <template x-for="group in groups" :key="group.label">
                        <div x-show="group.items.length > 0">
                            <p class="px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-[#8C8A82]" x-text="group.label"></p>
                            <div class="space-y-0.5">
                                <template x-for="item in group.items" :key="item.type + '-' + item.title + '-' + item.url">
                                    <button type="button"
                                            @click="navigateTo(item)"
                                            @mouseenter="selectedIndex = item._flatIdx"
                                            :class="selectedIndex === item._flatIdx ? 'bg-[#F3F2EE] text-[#141413]' : 'text-[#575651] hover:bg-[#F9F8F5]'"
                                            class="w-full text-left px-3 py-2.5 rounded-xl flex items-center justify-between gap-3 text-xs transition-colors">
                                        <div class="min-w-0">
                                            <p class="font-semibold text-[#141413] truncate" x-text="item.title"></p>
                                            <p class="text-[11px] text-[#8C8A82] truncate" x-text="item.subtitle"></p>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-mono bg-white border border-[#E7E5DE] text-[#575651] flex-shrink-0 whitespace-nowrap tabular-nums" x-text="item.badge"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        <div class="px-4 py-2.5 bg-[#F9F8F5] border-t border-[#EFECE5] flex items-center justify-between text-[10.5px] font-mono text-[#8C8A82]">
            <span>&uarr;&darr; navigasi &middot; &crarr; buka</span>
            <span>ESC tutup</span>
        </div>
    </div>
</div>

<!-- 2. Global Distribution Detail Slide-Over Drawer (Desktop) / Sheet (Mobile) -->
<div x-data="distributionDetailDrawer()"
     @open-distribution-detail.window="open($event.detail.id)"
     @keydown.escape.window="if (isOpen) close()"
     x-show="isOpen"
     x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-160"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-[72] flex items-end md:items-stretch md:justify-end bg-[#141413]/40 backdrop-blur-[3px]"
     role="dialog"
     aria-modal="true"
     aria-label="Detail Distribusi">
    <div x-show="isOpen"
         x-transition:enter="mbg-sheet-transition"
         x-transition:enter-start="translate-y-full md:translate-y-0 md:translate-x-full"
         x-transition:enter-end="translate-y-0 md:translate-x-0"
         x-transition:leave="transition ease-in duration-180"
         x-transition:leave-start="translate-y-0 md:translate-x-0"
         x-transition:leave-end="translate-y-full md:translate-y-0 md:translate-x-full"
         @click.away="close()"
         class="mbg-sheet-transition w-full md:max-w-md bg-white max-h-[88vh] md:max-h-none md:h-full rounded-t-[22px] md:rounded-none border-t md:border-t-0 md:border-l border-[#E7E5DE] shadow-drawer flex flex-col">

        <div class="pt-3 pb-1 flex justify-center md:hidden flex-shrink-0">
            <span class="w-9 h-1 rounded-full bg-[#D4D1C7]"></span>
        </div>

        <div class="px-5 py-4 border-b border-[#EFECE5] flex items-center justify-between flex-shrink-0">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span class="text-sm font-semibold text-[#141413] tracking-tight">Rincian Pengiriman</span>
                    <span x-show="detail?.code" class="text-[10.5px] font-mono px-1.5 py-0.5 rounded bg-[#F3F2EE] text-[#575651] tabular-nums" x-text="detail?.code"></span>
                </div>
                <p class="text-[11px] text-[#8C8A82] mt-0.5 truncate" x-text="detail?.menu?.name || 'Memuat rincian...'"></p>
            </div>
            <button type="button" @click="close()" aria-label="Tutup panel detail" class="btn-press w-9 h-9 flex items-center justify-center rounded-xl text-[#8C8A82] hover:text-[#141413] hover:bg-[#F3F2EE]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-5 space-y-5 text-xs">
            <template x-if="loading">
                <div class="space-y-4">
                    <div class="h-24 rounded-xl skeleton-shimmer"></div>
                    <div class="h-16 rounded-xl skeleton-shimmer"></div>
                    <div class="h-44 rounded-xl skeleton-shimmer"></div>
                </div>
            </template>

            <template x-if="!loading && errorMsg">
                <div class="p-4 rounded-xl border border-red-200 bg-red-50/70 text-[#C23030] text-xs" x-text="errorMsg"></div>
            </template>

            <template x-if="!loading && detail">
                <div class="space-y-5">
                    <div class="p-4 rounded-xl bg-[#F9F8F5] border border-[#E7E5DE] space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-semibold uppercase tracking-[0.08em] text-[#8C8A82]">Rute Logistik</span>
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#141413]">
                                <span class="w-1.5 h-1.5 rounded-full"
                                      :class="detail.status === 'Diterima' ? 'bg-[#0D5C46]' : (detail.status === 'Dalam Perjalanan' ? 'bg-blue-600 mbg-live-pulse' : 'bg-[#8C8A82]')"></span>
                                <span x-text="detail.status"></span>
                            </span>
                        </div>
                        <div class="space-y-2.5">
                            <div>
                                <span class="text-[10px] font-mono uppercase text-[#8C8A82] block">Asal Dapur SPPG</span>
                                <strong class="text-xs font-semibold text-[#141413]" x-text="detail.sppg?.name || '-'"></strong>
                            </div>
                            <div class="border-t border-[#E7E5DE] pt-2.5">
                                <span class="text-[10px] font-mono uppercase text-[#8C8A82] block">Sekolah Tujuan</span>
                                <strong class="text-xs font-semibold text-[#141413]" x-text="detail.school?.name || '-'"></strong>
                                <span class="text-[10.5px] text-[#8C8A82] font-mono block tabular-nums mt-0.5" x-text="detail.school?.npsn ? 'NPSN ' + detail.school.npsn : ''"></span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 divide-x divide-[#E7E5DE] rounded-xl border border-[#E7E5DE] bg-white text-center tabular-nums">
                        <div class="p-3">
                            <span class="text-[10px] uppercase tracking-wider text-[#8C8A82] block">Dikirim</span>
                            <strong class="text-base font-semibold text-[#141413] mt-0.5 block" x-text="detail.sent_portions"></strong>
                        </div>
                        <div class="p-3">
                            <span class="text-[10px] uppercase tracking-wider text-[#8C8A82] block">Diterima</span>
                            <strong class="text-base font-semibold text-[#0D5C46] mt-0.5 block" x-text="detail.received_portions !== null ? detail.received_portions : '—'"></strong>
                        </div>
                        <div class="p-3">
                            <span class="text-[10px] uppercase tracking-wider text-[#8C8A82] block">Selisih</span>
                            <strong class="text-base font-semibold mt-0.5 block" :class="detail.discrepancy !== 0 ? 'text-[#C23030]' : 'text-[#141413]'" x-text="detail.received_portions !== null ? detail.discrepancy : '—'"></strong>
                        </div>
                    </div>

                    <div x-show="detail.packaging" class="p-3.5 rounded-xl border border-[#E7E5DE] bg-white flex items-center justify-between gap-2">
                        <div>
                            <span class="text-[10px] font-semibold uppercase tracking-[0.08em] text-[#8C8A82] block">Wadah &amp; Kemasan</span>
                            <span class="text-xs font-medium text-[#141413] mt-0.5 block tabular-nums"
                                  x-text="detail.packaging?.reusable_sent > 0 ? (detail.packaging.reusable_returned + ' / ' + detail.packaging.reusable_sent + ' ompreng kembali') : detail.menu?.packaging_type"></span>
                        </div>
                        <span class="px-2 py-0.5 rounded-md text-[10.5px] font-medium bg-[#EDF5F1] text-[#0D5C46] whitespace-nowrap"
                              x-text="detail.packaging?.return_status || '-'"></span>
                    </div>

                    <div>
                        <span class="text-[10px] font-semibold uppercase tracking-[0.08em] text-[#8C8A82] block mb-3.5">Jejak Operasional</span>
                        <ol class="relative border-l border-[#E7E5DE] ml-2 space-y-4">
                            <template x-for="step in detail.timeline" :key="step.step">
                                <li class="ml-5 relative">
                                    <span class="absolute -left-[25px] top-1 w-2.5 h-2.5 rounded-full border-2 border-white"
                                          :class="step.status === 'completed' ? 'bg-[#0D5C46]' : (step.status === 'current' ? 'bg-blue-600 ring-4 ring-blue-100' : 'bg-[#D4D1C7]')"></span>
                                    <div class="flex items-center justify-between gap-2">
                                        <h5 class="text-xs font-semibold text-[#141413]" x-text="step.title"></h5>
                                        <span class="text-[10px] font-mono text-[#8C8A82] tabular-nums" x-text="step.timestamp"></span>
                                    </div>
                                    <p class="text-[11px] text-[#575651] mt-0.5" x-text="step.detail"></p>
                                    <p class="text-[10px] text-[#8C8A82] mt-0.5" x-text="'Oleh ' + step.actor"></p>
                                </li>
                            </template>
                        </ol>
                    </div>

                    <div x-show="detail.discrepancy_notes" class="p-3.5 rounded-xl bg-[#F9F8F5] border-l-2 border-l-[#B45309] border border-[#E7E5DE] text-[#575651] text-[11px]">
                        <strong class="block font-semibold text-[#141413] mb-0.5">Catatan Penerimaan</strong>
                        <span x-text="detail.discrepancy_notes"></span>
                    </div>
                </div>
            </template>
        </div>

        <div x-show="!loading && detail" class="p-4 pb-safe border-t border-[#EFECE5] bg-[#F9F8F5] flex items-center gap-2.5 flex-shrink-0">
            <button type="button"
                    @click="focusOnMap()"
                    class="sl-btn-primary btn-press flex-1 min-h-[42px] inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs font-semibold rounded-[10px]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                </svg>
                <span>Fokus di Peta</span>
            </button>
            <a x-show="detail?.production_url" :href="detail?.production_url" class="sl-btn-secondary btn-press min-h-[42px] inline-flex items-center px-3.5 py-2 text-xs font-medium rounded-[10px]">
                Lihat Batch
            </a>
        </div>
    </div>
</div>

<!-- 3. Global Custom Confirmation Modal (Replaces native window.confirm()) -->
<div x-data="globalConfirmModal()"
     @open-confirm-modal.window="open($event.detail)"
     @keydown.escape.window="if (isOpen) cancel()"
     x-show="isOpen"
     x-cloak
     x-transition:enter="transition ease-out duration-180"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-140"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-[85] flex items-center justify-center p-4 bg-[#141413]/45 backdrop-blur-[3px]"
     role="dialog"
     aria-modal="true"
     aria-labelledby="confirm-modal-title">
    <div x-show="isOpen"
         x-transition:enter="mbg-sheet-transition"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-140"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         @click.away="cancel()"
         class="mbg-sheet-transition w-full max-w-md bg-white rounded-2xl border border-[#E7E5DE] shadow-[0_24px_60px_-12px_rgba(20,20,19,0.28)] overflow-hidden">
        <div class="p-6 flex items-start gap-3.5">
            <div class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0 border"
                 :class="tone === 'primary' ? 'bg-[#EDF5F1] text-[#0D5C46] border-[#D4EAE0]' : 'bg-red-50 text-[#C23030] border-red-100'">
                <svg x-show="tone === 'danger'" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                </svg>
                <svg x-show="tone === 'primary'" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <h4 id="confirm-modal-title" class="text-sm font-semibold text-[#141413] tracking-tight" x-text="title">Konfirmasi</h4>
                <p class="text-xs text-[#575651] mt-1.5 leading-relaxed" x-text="message"></p>
            </div>
        </div>
        <div class="px-6 py-3.5 bg-[#F9F8F5] border-t border-[#EFECE5] flex items-center justify-end gap-2">
            <button type="button" @click="cancel()" :disabled="isConfirming" class="sl-btn-secondary btn-press min-h-[40px] px-4 py-2 text-xs font-medium rounded-[10px] disabled:opacity-60">
                Batal
            </button>
            <button type="button"
                    @click="confirm()"
                    :disabled="isConfirming"
                    :class="[tone === 'primary' ? 'bg-[#0D5C46] hover:bg-[#094534]' : 'bg-[#C23030] hover:bg-[#A62424]', isConfirming ? 'opacity-80 cursor-wait' : '']"
                    class="btn-press min-h-[40px] inline-flex items-center justify-center gap-1.5 px-4 py-2 text-white text-xs font-semibold rounded-[10px] transition-colors">
                <svg x-show="isConfirming" x-cloak class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2.5"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span x-text="isConfirming ? 'Memproses...' : confirmText">Ya, Lanjutkan</span>
            </button>
        </div>
    </div>
</div>

<script>
window.mbgConfirmForm = function (event, options = {}) {
    const form = event.target.closest ? (event.target.closest('form') || event.target) : event.target;
    if (form && form.dataset && form.dataset.mbgConfirmed === '1') {
        delete form.dataset.mbgConfirmed;
        return true;
    }
    if (event && event.preventDefault) event.preventDefault();
    window.dispatchEvent(new CustomEvent('open-confirm-modal', {
        detail: {
            form,
            title: options.title || 'Konfirmasi Tindakan',
            message: options.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
            confirmText: options.confirmText || 'Ya, Lanjutkan',
            tone: options.tone || 'danger',
        }
    }));
    return false;
};

function globalCommandPalette() {
    return {
        isOpen: false,
        query: '',
        loading: false,
        groups: [],
        flatItems: [],
        selectedIndex: 0,
        open() {
            this.isOpen = true;
            this.fetchResults();
            this.$nextTick(() => this.$refs.paletteInput?.focus());
        },
        close() {
            this.isOpen = false;
        },
        async fetchResults() {
            this.loading = true;
            try {
                const res = await fetch('/api/command-search?q=' + encodeURIComponent(this.query), {
                    headers: { Accept: 'application/json' }
                });
                const data = await res.json();
                const flat = [];
                (data.groups || []).forEach(g => {
                    (g.items || []).forEach(item => {
                        item._flatIdx = flat.length;
                        flat.push(item);
                    });
                });
                this.groups = data.groups || [];
                this.flatItems = flat;
                this.selectedIndex = 0;
            } catch (e) {
                this.groups = [];
                this.flatItems = [];
            } finally {
                this.loading = false;
            }
        },
        moveSelection(delta) {
            if (this.flatItems.length === 0) return;
            this.selectedIndex = (this.selectedIndex + delta + this.flatItems.length) % this.flatItems.length;
        },
        activateSelection() {
            const target = this.flatItems[this.selectedIndex];
            if (target) this.navigateTo(target);
        },
        navigateTo(item) {
            this.close();
            if (item.url) {
                if (window.mbgRouteProgress) window.mbgRouteProgress.start();
                window.location.href = item.url;
            }
        }
    };
}

function distributionDetailDrawer() {
    return {
        isOpen: false,
        loading: false,
        detail: null,
        errorMsg: null,
        async open(distributionId) {
            this.isOpen = true;
            this.loading = true;
            this.detail = null;
            this.errorMsg = null;
            try {
                const res = await fetch(`/api/distributions/${distributionId}/detail`, {
                    headers: { Accept: 'application/json' }
                });
                if (!res.ok) throw new Error('Gagal memuat rincian pengiriman.');
                this.detail = await res.json();
            } catch (e) {
                this.errorMsg = e.message || 'Terjadi kesalahan saat mengambil data.';
            } finally {
                this.loading = false;
            }
        },
        close() {
            this.isOpen = false;
        },
        focusOnMap() {
            if (!this.detail) return;
            const hasOverviewMap = document.querySelector('[data-overview-map]');
            if (hasOverviewMap) {
                const id = this.detail.id;
                this.close();
                window.dispatchEvent(new CustomEvent('focus-distribution-on-map', { detail: { distributionId: id } }));
                hasOverviewMap.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else if (this.detail.map_focus_url) {
                if (window.mbgRouteProgress) window.mbgRouteProgress.start();
                window.location.href = this.detail.map_focus_url;
            }
        }
    };
}

function globalConfirmModal() {
    return {
        isOpen: false,
        isConfirming: false,
        targetForm: null,
        title: 'Konfirmasi',
        message: '',
        confirmText: 'Ya, Lanjutkan',
        tone: 'danger',
        init() {
            window.addEventListener('pageshow', () => {
                this.isConfirming = false;
            });
        },
        open(opts = {}) {
            this.targetForm = opts.form || null;
            this.title = opts.title || 'Konfirmasi';
            this.message = opts.message || '';
            this.confirmText = opts.confirmText || 'Ya, Lanjutkan';
            this.tone = opts.tone || 'danger';
            this.isConfirming = false;
            this.isOpen = true;
        },
        cancel() {
            if (this.isConfirming) return;
            this.isOpen = false;
            this.targetForm = null;
        },
        confirm() {
            if (this.isConfirming) return;
            const form = this.targetForm;
            this.isConfirming = true;
            this.targetForm = null;
            if (form) {
                form.dataset.mbgConfirmed = '1';
                if (window.mbgRouteProgress) window.mbgRouteProgress.start();
                form.submit();
            } else {
                this.isOpen = false;
                this.isConfirming = false;
            }
        }
    };
}
</script>

@stack('scripts')
</body>
</html>
