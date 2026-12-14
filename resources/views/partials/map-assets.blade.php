@once
@vite(['resources/js/maps-gl.js'])

<style>
.map-mode-btn.active {
    background-color: #047857 !important;
    color: #FFFFFF !important;
}
.mbg-map-root .gm-style-iw-c {
    border-radius: 0.75rem !important;
    border: 1px solid #E2E8F0 !important;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12) !important;
    padding: 0 !important;
}
.mbg-map-root .gm-style-iw-d {
    overflow: visible !important;
    padding: 0 !important;
}
.mbg-map-root .gm-style-iw-chr {
    display: none !important;
}
.mbg-gmap-nav-controls {
    bottom: var(--mbg-nav-bottom, 1.85rem) !important;
    right: var(--mbg-nav-right, 0.75rem) !important;
}
.mbg-nav-group {
    background-color: rgba(255, 255, 255, 0.88) !important;
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-color: rgba(226, 232, 240, 0.8) !important;
}
.mbg-map-root .mbg-layer-switcher {
    bottom: var(--mbg-switcher-bottom, 2.25rem);
}
.mbg-map-root [data-floating-dock-slot] {
    bottom: var(--mbg-dock-bottom, 1.85rem);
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
    .mbg-map-root:has([data-sppg-drawer][data-drawer-open="true"]) .mbg-gmap-nav-controls {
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
