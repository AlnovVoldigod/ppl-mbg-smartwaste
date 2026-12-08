@once
@vite(['resources/js/maps-gl.js'])

@if(!empty(config('maps.google.browser_key')))
<script async defer src="https://maps.googleapis.com/maps/api/js?key={{ config('maps.google.browser_key') }}&libraries=routes,geometry"></script>
@endif

<style>
.map-mode-btn.active {
    background-color: #047857 !important;
    color: #FFFFFF !important;
}
.maplibregl-popup-content {
    border-radius: 0.75rem !important;
    border: 1px solid #E2E8F0 !important;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12) !important;
    padding: 0 !important;
}
.maplibregl-ctrl-bottom-right {
    bottom: var(--mbg-nav-bottom, 0.75rem) !important;
    right: var(--mbg-nav-right, 0.75rem) !important;
    margin: 0 !important;
}
.maplibregl-ctrl-bottom-right .maplibregl-ctrl {
    margin: 0 !important;
}
.maplibregl-ctrl-top-right {
    top: 0.75rem !important;
    right: 0.75rem !important;
}
.maplibregl-ctrl-top-right .maplibregl-ctrl-attrib.maplibregl-compact:not(:hover):not(:focus-within) {
    width: 24px !important;
    height: 24px !important;
    padding: 0 !important;
    overflow: hidden;
    background: rgba(255, 255, 255, 0.88);
    backdrop-filter: blur(12px);
}
.mbg-nav-group {
    background-color: rgba(255, 255, 255, 0.88) !important;
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-color: rgba(226, 232, 240, 0.8) !important;
}
.mbg-map-root .mbg-layer-switcher {
    bottom: var(--mbg-switcher-bottom, 0.75rem);
}
.mbg-map-root [data-floating-dock-slot] {
    bottom: var(--mbg-dock-bottom, 0.75rem);
}
@media (min-width: 768px) {
    .mbg-map-root:has([data-sppg-drawer][data-drawer-open="true"]) [data-floating-dock-slot] {
        right: 20.5rem !important;
    }
    .mbg-map-root:has([data-sppg-drawer][data-drawer-open="true"]) [data-nav-follow-label] {
        display: none !important;
    }
    .mbg-map-root:has([data-sppg-drawer][data-drawer-open="true"]) [data-nav-follow-cam] {
        width: 2.5rem !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    .mbg-map-root:has([data-sppg-drawer][data-drawer-open="true"]) .maplibregl-ctrl-bottom-right,
    .mbg-map-root:has([data-sppg-drawer][data-drawer-open="true"]) .maplibregl-ctrl-top-right {
        right: 20.75rem !important;
    }
}
@media (min-width: 1536px) {
    .mbg-map-root:has([data-sppg-drawer][data-drawer-open="true"]) [data-nav-follow-label] {
        display: inline !important;
    }
    .mbg-map-root:has([data-sppg-drawer][data-drawer-open="true"]) [data-nav-follow-cam] {
        width: auto !important;
        padding-left: 0.625rem !important;
        padding-right: 0.625rem !important;
    }
}
</style>
@endonce
