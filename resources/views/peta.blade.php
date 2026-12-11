@extends('layout.master')

@section('title', 'SIPDIRA - Sistem Informasi Peta Daerah Irigasi BWS Kalimantan I')
@section('hide_footer', true)

@push('styles')
<link rel="stylesheet" href="{{ asset('css/peta.css') }}?v={{ file_exists(public_path('css/peta.css')) ? filemtime(public_path('css/peta.css')) : time() }}">
<style>
    .modal-panduan-dialog {
        max-width: 860px;
    }
    .modal-panduan-content {
        max-height: calc(100vh - 48px);
        overflow: hidden;
        border: 1px solid #e2e5e9 !important;
        border-radius: 12px !important;
        box-shadow: 0 14px 40px rgba(15, 23, 42, .16) !important;
    }
    .modal-panduan-header {
        min-height: 76px;
        padding: 18px 26px;
        border-bottom: 1px solid #e5e7eb;
        background: #ffffff;
        color: #172033;
    }
    .modal-panduan-title {
        margin: 0;
        color: #172033;
        font-size: 18px;
        font-weight: 700;
        letter-spacing: -.2px;
    }
    .modal-panduan-subtitle {
        margin-top: 4px;
        color: #727c89;
        font-size: 11px;
        line-height: 1.5;
    }
    .modal-panduan-close {
        padding: 4px 8px;
        color: #687281;
        font-size: 22px;
        font-weight: 400;
        opacity: 1;
        text-shadow: none;
    }
    .modal-panduan-close:hover,
    .modal-panduan-close:focus {
        color: #172033;
        opacity: 1;
    }
    .modal-panduan-body {
        overflow-y: auto;
        padding: 20px 28px;
        color: #4b5563;
        font-size: 13px;
        line-height: 1.65;
    }
    .bws-modal-nav-capsule {
        display: flex;
        gap: 22px;
        margin: 0 0 18px;
        padding: 0;
        border: 0;
        border-bottom: 1px solid #e5e7eb;
    }
    .bws-modal-nav-capsule .nav-item {
        flex: 1;
        margin: 0;
    }
    .bws-modal-nav-capsule .nav-link {
        min-height: 42px;
        padding: 10px 4px !important;
        border: 0 !important;
        border-bottom: 2px solid transparent !important;
        border-radius: 0 !important;
        background: transparent !important;
        color: #727c89 !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        text-align: left;
        white-space: nowrap;
    }
    .bws-modal-nav-capsule .nav-link:hover,
    .bws-modal-nav-capsule .nav-link.active {
        background: transparent !important;
        color: #172033 !important;
        box-shadow: none !important;
    }
    .bws-modal-nav-capsule .nav-link.active {
        border-bottom-color: #a8833d !important;
    }
    .modal-panduan-content-area {
        min-height: 320px;
        font-size: 13px;
        line-height: 1.65;
    }
    .modal-panduan-section-heading {
        margin-bottom: 3px;
        color: #172033;
        font-size: 15px;
        font-weight: 700;
    }
    .modal-panduan-section-intro {
        color: #727c89;
        font-size: 12px;
    }
    #tab-peta .row > .col-md-6 {
        flex: 0 0 100%;
        max-width: 100%;
        margin-bottom: 0 !important;
    }
    .sipdira-legend-card {
        min-height: 0 !important;
        padding: 9px 0 !important;
        border: 0 !important;
        border-bottom: 1px solid #eceef0 !important;
        border-radius: 0 !important;
        background: #ffffff !important;
        box-shadow: none !important;
        transform: none !important;
    }
    #tab-peta .col-md-6:last-child .sipdira-legend-card {
        border-bottom: 0 !important;
    }
    .sipdira-legend-card .sipdira-swatch-box {
        display: none !important;
    }
    .sipdira-legend-card > div:last-child {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 18px;
        line-height: 1.5 !important;
    }
    .sipdira-legend-card .d-flex {
        display: contents !important;
    }
    .sipdira-legend-card strong {
        flex: 0 0 180px;
        color: #303a49 !important;
        font-size: 12px !important;
    }
    .sipdira-legend-card > div:last-child > span {
        flex: 1;
        color: #687281 !important;
        font-size: 11px !important;
    }
    .sipdira-legend-card .badge {
        flex: 0 0 106px;
        padding: 0 !important;
        background: transparent !important;
        color: #858d97 !important;
        font-size: 10px !important;
        font-weight: 500 !important;
        text-align: right;
    }
    #tab-filter .sipdira-step-card {
        align-items: flex-start;
        gap: 16px;
        padding: 12px 0 !important;
        border: 0 !important;
        border-bottom: 1px solid #eceef0 !important;
        border-left: 0 !important;
        border-radius: 0 !important;
        background: #ffffff !important;
    }
    #tab-filter .sipdira-step-card .badge {
        flex: 0 0 34px;
        padding: 0 !important;
        background: transparent !important;
        color: #8a6c2f !important;
        font-size: 10px !important;
        letter-spacing: .3px;
        text-align: left;
    }
    #tab-filter .sipdira-step-card .font-weight-bold {
        color: #303a49 !important;
        font-size: 12px !important;
    }
    #tab-filter .sipdira-step-card .text-secondary {
        margin-top: 3px !important;
        color: #687281 !important;
        font-size: 12px !important;
        line-height: 1.65;
    }
    #tab-popup .row > .col-md-4 {
        flex: 0 0 100%;
        max-width: 100%;
        margin-bottom: 0 !important;
    }
    #tab-popup .sipdira-feature-card {
        display: block !important;
        padding: 12px 0 !important;
        border: 0 !important;
        border-bottom: 1px solid #eceef0 !important;
        border-radius: 0 !important;
        background: #fff !important;
        text-align: left !important;
    }
    #tab-popup .sipdira-feature-card > div:first-child {
        display: none !important;
    }
    #tab-popup .sipdira-feature-card strong {
        color: #303a49 !important;
        font-size: 12px !important;
    }
    #tab-popup .sipdira-feature-card p {
        margin-top: 3px;
        color: #687281 !important;
        font-size: 12px !important;
        line-height: 1.65 !important;
    }
    .modal-panduan-tip {
        margin-top: 14px;
        padding: 10px 12px;
        border-left: 2px solid #b89a5a;
        background: #faf9f6;
        color: #596474;
        font-size: 11px;
        line-height: 1.6;
    }
    .modal-panduan-tip strong {
        color: #303a49;
    }
    .modal-panduan-footer {
        min-height: 62px;
        padding: 12px 28px;
        border-top: 1px solid #e5e7eb;
        background: #fff;
    }
    .modal-panduan-footer-note {
        color: #858d97;
        font-size: 10px;
    }
    .modal-panduan-button {
        min-height: 34px;
        padding: 7px 13px;
        border: 1px solid #d5dbe3;
        border-radius: 6px;
        background: #fff;
        color: #4b5563;
        font-size: 11px;
        font-weight: 600;
    }
    .modal-panduan-button:hover {
        background: #f7f8fa;
        color: #172033;
    }
    .modal-panduan-button-primary,
    .modal-panduan-button-primary:hover {
        border-color: #10143a;
        background: #10143a;
        color: #fff;
    }
    @media (max-width: 767.98px) {
        .modal-panduan-dialog {
            margin: 12px;
        }
        .modal-panduan-content {
            max-height: calc(100vh - 24px);
        }
        .modal-panduan-header {
            padding: 15px 18px;
        }
        .modal-panduan-body {
            padding: 16px 18px;
        }
        .bws-modal-nav-capsule {
            gap: 8px;
        }
        .bws-modal-nav-capsule .nav-link {
            min-height: 48px;
            padding: 7px 2px !important;
            font-size: 10px !important;
            white-space: normal;
        }
        .modal-panduan-content-area {
            min-height: 0;
        }
        .sipdira-legend-card > div:last-child {
            display: block;
        }
        .sipdira-legend-card strong {
            display: block;
            margin-bottom: 2px;
        }
        .sipdira-legend-card .badge {
            display: none;
        }
        .modal-panduan-footer {
            align-items: flex-start !important;
            flex-direction: column;
            gap: 10px;
            padding: 12px 18px;
        }
    }
    .sipdira-footer-right-links {
        margin-right: 0 !important;
    }
    .sipdira-footer-policy-link {
        color: #64748b !important;
        font-size: 13px !important;
        font-weight: 500 !important;
        text-decoration: none !important;
        background: transparent !important;
        border: none !important;
        padding: 4px 0 !important;
        box-shadow: none !important;
        transition: color 0.18s ease;
        display: inline-block;
    }
    .sipdira-footer-policy-link:hover {
        color: #10143a !important;
        text-decoration: underline !important;
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
        transform: none !important;
    }
    @media (max-width: 767.98px) {
        .sipdira-footer-right-links {
            margin-right: 0 !important;
            margin-top: 10px;
        }
    }

    /* Hero Card - Seamless, Clean & Borderless ala QROP (PU Navy & Gold Edition) */
    .bws-hero-card {
        background: linear-gradient(115deg, #10143a 0%, #161b4d 50%, #1c2364 100%) !important;
        border: 1px solid rgba(255, 255, 255, 0.08) !important;
        border-radius: 15px !important;
        box-shadow: 0 6px 20px rgba(16, 20, 58, 0.15) !important;
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
        padding: 27px 30px !important;
        margin-bottom: 25px !important;
    }
    .bws-dot-hero {
        width: 6px !important;
        height: 6px !important;
        background: #fad605 !important;
        box-shadow: none !important;
    }
    .bws-hero-title-accent {
        color: #fad605 !important;
    }
    .bws-hero-location {
        background: transparent !important;
        border: none !important;
        border-radius: 0 !important;
        padding: 0 !important;
        box-shadow: none !important;
        backdrop-filter: none !important;
    }
    .bws-location-icon-box {
        width: 44px !important;
        height: 44px !important;
        background: rgba(255, 255, 255, 0.12) !important;
        color: #ffffff !important;
        border-radius: 50% !important;
    }
    .bws-location-main-text {
        font-weight: 700;
        font-size: 14.5px;
        color: #ffffff;
        line-height: 1.3;
        letter-spacing: -0.2px;
    }
    .bws-location-sub-text {
        color: rgba(255, 255, 255, 0.72);
        font-size: 12px;
        line-height: 1.3;
    }

    /* Sembunyikan Bendera Attribution Leaflet */
    .leaflet-attribution-flag,
    .leaflet-control-attribution svg {
        display: none !important;
        width: 0 !important;
        height: 0 !important;
        visibility: hidden !important;
    }

    /* ══ FLOATING MAP TOOLS (PERSIS REFERENSI: GPS, HOME, FULLSCREEN) ══ */
    .bws-map-floating-tools {
        position: absolute;
        top: 96px; /* Spasi presisi 8px di bawah kontrol zoom Leaflet */
        left: 10px;
        z-index: 1000;
        display: flex;
        flex-direction: column;
        gap: 8px;
        pointer-events: auto;
    }
    .bws-map-tool-btn {
        width: 38px;
        height: 38px;
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid rgba(0, 0, 0, 0.08);
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #166534; /* Hijau tua elegan khas cartographic GIS seperti referensi */
        font-size: 15px;
        cursor: pointer;
        outline: none !important;
        transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
        padding: 0;
    }
    .bws-map-tool-btn:hover {
        background: #f8fafc;
        color: #10143a;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.14);
    }
    .bws-map-tool-btn:active {
        transform: scale(0.96);
    }

    /* Modern Squircle Leaflet Zoom Control */
    .leaflet-control-zoom {
        margin: 10px 0 0 10px !important;
    }
    .leaflet-bar {
        border: 1px solid rgba(0, 0, 0, 0.08) !important;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08) !important;
        border-radius: 12px !important;
        overflow: hidden !important;
    }
    .leaflet-bar a {
        width: 38px !important;
        height: 38px !important;
        line-height: 38px !important;
        color: #166534 !important;
        font-weight: 700 !important;
        background: #ffffff !important;
        border-bottom: 1px solid #f1f5f9 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1) !important;
    }
    .leaflet-bar a:last-child {
        border-bottom: none !important;
    }
    .leaflet-bar a.leaflet-control-zoom-in {
        font-size: 19px !important;
    }
    .leaflet-bar a.leaflet-control-zoom-out {
        font-size: 21px !important;
    }
    .leaflet-bar a:hover {
        background: #f8fafc !important;
        color: #10143a !important;
    }

    /* User GPS Location Marker Pulse Animation */
    .bws-user-pulse-marker {
        position: relative;
    }
    .bws-gps-dot {
        width: 14px;
        height: 14px;
        background: #2563eb;
        border: 2.5px solid #ffffff;
        border-radius: 50%;
        position: absolute;
        top: 5px;
        left: 5px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
        z-index: 2;
    }
    .bws-gps-pulse {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: rgba(37, 99, 235, 0.35);
        animation: bwsGpsPulseAnim 1.8s infinite ease-out;
    }
    @keyframes bwsGpsPulseAnim {
        0% { transform: scale(0.5); opacity: 1; }
        100% { transform: scale(2.2); opacity: 0; }
    }

    /* ══ MODE PERLUAS PETA PERSIS QROP (FIT 100% VIEWPORT, TANPA BISA DISCROLL) ══ */
    html.bws-no-scroll,
    body.bws-no-scroll {
        overflow: hidden !important;
        height: 100vh !important;
        max-height: 100vh !important;
    }

    .bws-qrop-page.bws-map-expanded {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        max-height: 100vh !important;
        overflow: hidden !important;
        padding: 10px 14px 10px 14px !important;
        background: #f1f5f9 !important;
        z-index: 9999 !important;
        display: flex !important;
        flex-direction: column !important;
        box-sizing: border-box !important;
    }

    .bws-qrop-page.bws-map-expanded .bws-hero-card,
    .bws-qrop-page.bws-map-expanded .bws-sidebar-card,
    .bws-qrop-page.bws-map-expanded #tentang-sipdira,
    .bws-qrop-page.bws-map-expanded .sipdira-about-section,
    .bws-qrop-page.bws-map-expanded .sipdira-clean-footer,
    .bws-qrop-page.bws-map-expanded #section-table,
    .bws-qrop-page.bws-map-expanded .sipdira-btn-back-top,
    .bws-qrop-page.bws-map-expanded .bws-scroll-top-btn {
        display: none !important;
    }

    .bws-qrop-page.bws-map-expanded .bws-qrop-workspace {
        flex: 1 1 100% !important;
        height: 100% !important;
        max-height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow: hidden !important;
    }

    .bws-qrop-page.bws-map-expanded .bws-map-container-column {
        flex: 1 1 100% !important;
        height: 100% !important;
        max-height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        overflow: hidden !important;
        background: #ffffff !important;
        border-radius: 14px !important;
        border: 2.5px solid #166534 !important; /* Border hijau cartographic persis gambar 1 QROP */
        box-shadow: 0 10px 30px rgba(16, 20, 58, 0.12) !important;
    }

    .bws-qrop-page.bws-map-expanded .bws-map-topbar {
        margin: 0 !important;
        padding: 9px 16px !important;
        background: #ffffff !important;
        border-bottom: 1px solid #e2e8f0 !important;
        border-radius: 12px 12px 0 0 !important;
        flex-shrink: 0 !important;
    }

    .bws-qrop-page.bws-map-expanded .bws-leaflet-card {
        flex: 1 1 auto !important;
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        border: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        overflow: hidden !important;
        position: relative !important;
    }

    .bws-qrop-page.bws-map-expanded #map {
        width: 100% !important;
        height: 100% !important;
        min-height: 0 !important;
    }

    .bws-qrop-page.bws-map-expanded .bws-map-footer-strip {
        margin: 0 !important;
        padding: 6px 16px !important;
        background: #f8fafc !important;
        border-top: 1px solid #e2e8f0 !important;
        border-radius: 0 0 12px 12px !important;
        flex-shrink: 0 !important;
    }

    /* ══ FLOATING LAYER CONTROL PANEL (PERSIS GAMBAR 2 REFERENSI QROP) ══ */
    .bws-floating-layer-panel {
        position: absolute;
        top: 12px;
        right: 12px;
        z-index: 1000;
        width: 228px;
        max-height: calc(100% - 24px);
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid rgba(0, 0, 0, 0.08);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12), 0 2px 6px rgba(0, 0, 0, 0.04);
        display: none; /* Default tertutup sesuai permintaan */
        flex-direction: column;
        overflow: hidden;
        pointer-events: auto;
        font-family: inherit;
        animation: bwsFadeSlideDown 0.2s ease-out;
    }
    @keyframes bwsFadeSlideDown {
        from { opacity: 0; transform: translateY(-6px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .bws-floating-layer-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 11px 14px 9px 14px;
        border-bottom: 1px solid #f1f5f9;
        background: #ffffff;
    }
    .bws-floating-layer-title {
        font-size: 13.5px;
        font-weight: 700;
        color: #1e293b;
        letter-spacing: -0.2px;
    }
    .bws-floating-layer-hide-btn {
        background: #ecfdf5;
        color: #15803d;
        border: 1px solid #d1fae5;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 8px;
        cursor: pointer;
        outline: none !important;
        transition: all 0.15s ease;
        line-height: 1.3;
    }
    .bws-floating-layer-hide-btn:hover {
        background: #dcfce7;
        color: #166534;
        border-color: #86efac;
    }
    .bws-floating-layer-body {
        padding: 10px 14px 14px 14px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        max-height: 390px;
    }
    /* Custom Scrollbar Persis Gambar 2 */
    .bws-floating-layer-body::-webkit-scrollbar {
        width: 6px;
    }
    .bws-floating-layer-body::-webkit-scrollbar-track {
        background: transparent;
    }
    .bws-floating-layer-body::-webkit-scrollbar-thumb {
        background: #94a3b8;
        border-radius: 6px;
    }
    .bws-floating-layer-body::-webkit-scrollbar-thumb:hover {
        background: #64748b;
    }
    .bws-layer-sec-item {
        display: flex;
        flex-direction: column;
    }
    .bws-layer-sec-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        cursor: pointer;
        padding: 4px 0 6px 0;
        user-select: none;
    }
    .bws-layer-sec-header span {
        font-size: 12.5px;
        font-weight: 700;
        color: #15803d; /* Hijau cartographic khas QROP */
        letter-spacing: -0.1px;
    }
    .bws-chevron-indicator {
        font-size: 11px;
        color: #64748b;
        transition: transform 0.2s ease;
    }
    .bws-layer-sec-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
        padding-top: 2px;
    }
    .bws-layer-item-row {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
        cursor: pointer;
        user-select: none;
    }
    .bws-layer-item-label {
        font-size: 12.5px;
        color: #334155;
        font-weight: 500;
        line-height: 1.3;
        transition: color 0.15s ease;
    }
    .bws-layer-item-row:hover .bws-layer-item-label {
        color: #0f172a;
    }
    .bws-floating-layer-divider {
        border-top: 1px solid #e2e8f0;
        margin: 10px 0;
    }

    /* Custom Radio Persis Gambar 2 (Lingkaran Hijau Elegan) */
    .bws-custom-radio {
        appearance: none;
        -webkit-appearance: none;
        width: 15px;
        height: 15px;
        border: 1.8px solid #94a3b8;
        border-radius: 50%;
        outline: none;
        margin: 0;
        cursor: pointer;
        display: grid;
        place-content: center;
        transition: border-color 0.15s ease;
        background: #ffffff;
        flex-shrink: 0;
    }
    .bws-custom-radio::before {
        content: "";
        width: 7px;
        height: 7px;
        border-radius: 50%;
        transform: scale(0);
        transition: 0.12s transform ease-in-out;
        background-color: #15803d;
    }
    .bws-custom-radio:checked {
        border-color: #15803d;
    }
    .bws-custom-radio:checked::before {
        transform: scale(1);
    }

    /* Custom Checkbox Persis Gambar 2 (Kotak Hijau Berisi Centang Putih) */
    .bws-custom-check {
        appearance: none;
        -webkit-appearance: none;
        width: 15px;
        height: 15px;
        border: 1.8px solid #94a3b8;
        border-radius: 4px;
        outline: none;
        margin: 0;
        cursor: pointer;
        display: grid;
        place-content: center;
        transition: all 0.15s ease;
        background: #ffffff;
        flex-shrink: 0;
    }
    .bws-custom-check:checked {
        background-color: #15803d;
        border-color: #15803d;
    }
    .bws-custom-check:checked::after {
        content: "✓";
        font-size: 10px;
        font-weight: 800;
        color: #ffffff;
        line-height: 1;
    }

    /* Tombol Toggle Melayang saat Panel Disembunyikan / Default Tertutup */
    .bws-layer-toggle-btn {
        position: absolute;
        top: 12px;
        right: 12px;
        z-index: 999;
        background: #ffffff;
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 12px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.10);
        padding: 7px 14px;
        font-size: 13px;
        font-weight: 700;
        color: #166534; /* Hijau cartographic persis gambar 2 */
        display: inline-flex; /* Default terbuka sebagai tombol pill tertutup */
        align-items: center;
        gap: 8px;
        cursor: pointer;
        outline: none !important;
        transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
        pointer-events: auto;
    }
    .bws-layer-toggle-btn i {
        font-size: 14px;
        color: #166534;
    }
    .bws-layer-toggle-btn:hover {
        background: #f8fafc;
        color: #10143a;
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.15);
    }
    .bws-layer-toggle-btn:active {
        transform: scale(0.97);
    }

    /* Inset panel dan tombol layer dari tepi kanvas pada ukuran peta apa pun. */
    .bws-leaflet-card .bws-floating-layer-panel,
    .bws-leaflet-card .bws-layer-toggle-btn {
        top: clamp(16px, 2vh, 28px);
        right: clamp(16px, 1.6vw, 28px);
    }
    .bws-leaflet-card .bws-floating-layer-panel {
        max-height: calc(100% - 56px);
    }
    @media (max-width: 767.98px) {
        .bws-leaflet-card .bws-floating-layer-panel,
        .bws-leaflet-card .bws-layer-toggle-btn {
            top: 14px;
            right: 14px;
        }
        .bws-leaflet-card .bws-floating-layer-panel {
            width: min(228px, calc(100% - 28px));
            max-height: calc(100% - 28px);
        }
    }

    /* Status Pill di Header Topbar */
    .bws-topbar-status-badge {
        font-size: 11.5px;
        font-weight: 600;
        color: #475569;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        padding: 4px 12px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .bws-pulse-status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background-color: #16a34a;
        box-shadow: 0 0 0 2px rgba(22, 163, 74, 0.2);
    }
</style>
@endpush

@section('konten')
<div class="bws-qrop-page">

    <!-- ============================================================ -->
    <!-- 1. KARTU BANNER HERO MEWAH (BERSIH & ELEGAN PERSIS QROP)     -->
    <!-- ============================================================ -->
    <div class="bws-hero-card">
        <div class="bws-hero-content">
            <div class="bws-hero-pretitle">
                <span class="bws-dot-hero"></span> DATA SPASIAL SIPDIRA &bull; BWS KALIMANTAN I
            </div>
            <h1 class="bws-hero-title">
                Peta Daerah Irigasi <span class="bws-hero-title-accent">&amp; Jaringan SDA.</span>
            </h1>
            <p class="bws-hero-desc">
                Temukan sebaran Daerah Irigasi, Jaringan Saluran, dan Bangunan Air di Kalimantan Barat dalam satu peta.
            </p>
        </div>
        <div class="bws-hero-location d-none d-md-flex align-items-center">
            <div class="bws-location-icon-box">
                <i class="fas fa-map-marker-alt"></i>
            </div>
            <div>
                <div class="bws-location-main-text">Kalimantan Barat</div>
                <div class="bws-location-sub-text">BWS Kalimantan I Pontianak</div>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- 2. WADAH UTAMA KONTEN: SIDEBAR + PETA SEJAJAR                -->
    <!-- ============================================================ -->
    <div class="bws-qrop-workspace">

        <!-- ── SIDEBAR KIRI (PERSIS GAMBAR 1 REFERENSI QROP) ── -->
        <aside class="bws-sidebar-card">

            <!-- Header Sidebar dengan Lingkaran Ikon -->
            <div class="bws-sidebar-header-qrop">
                <div class="bws-circle-icon">
                    <i class="fas fa-search"></i>
                </div>
                <div>
                    <h5 class="bws-sidebar-main-title">Pencarian Data Irigasi</h5>
                    <div class="bws-sidebar-main-sub">Cari berdasarkan nama daerah atau wilayah administratif.</div>
                </div>
            </div>

            <!-- Field 1: Cari Usaha atau Alamat / Pos Irigasi -->
            <div class="bws-field-block">
                <label class="bws-field-label">Cari Daerah Irigasi (DIR)</label>
                <div class="bws-input-container">
                    <input type="text"
                           class="form-control bws-text-input"
                           id="sidebarSearchInput"
                           placeholder="Ketik nama daerah atau lokasi irigasi..."
                           autocomplete="off"
                           onkeyup="handleSidebarSearch(this.value)">
                    <button type="button"
                            class="bws-clear-search-btn"
                            id="btnSidebarSearchClear"
                            onclick="clearSidebarSearch()"
                            title="Hapus pencarian">&times;</button>
                </div>
                <small class="bws-field-hint">Klik hasil pencarian untuk memfokuskan lokasi pada peta.</small>
                <!-- Dropdown Hasil Autocomplete -->
                <div id="sidebarSearchResults" class="bws-dropdown-results" style="display: none;"></div>
            </div>

            <!-- Field 2: Wilayah Kecamatan / Kabupaten -->
            <div class="bws-field-block">
                <label class="bws-field-label">Wilayah kabupaten</label>
                <div class="bws-select-container">
                    <i class="fas fa-map-marker-alt bws-pin-icon text-muted"></i>
                    <select class="form-control bws-select-input" id="selectFilterWilayah" onchange="handleFilterWilayah(this.value)">
                        <option value="all" selected>Semua kabupaten (Kalbar)</option>
                        <option value="sambas">Kabupaten Sambas / Pemangkat</option>
                        <option value="kubu_raya">Kabupaten Kubu Raya</option>
                        <option value="ketapang">Kabupaten Ketapang</option>
                    </select>
                </div>
            </div>

            <!-- Field 3: Tampilkan Kategori (KARTU IKON PASTEL ALA GAMBAR 1) -->
            <div class="bws-field-block">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <label class="bws-field-label mb-0">Tampilkan kategori</label>
                    <span class="bws-sublabel-link">Layer peta</span>
                </div>

                <div class="bws-category-stack">
                    <!-- 1. Lahan Baku (Hijau) -->
                    <div class="bws-category-row" onclick="toggleQropCheckbox('chkLayerBaku')">
                        <div class="bws-icon-pastel box-baku">
                            <i class="fas fa-seedling"></i>
                        </div>
                        <div class="bws-category-label-wrap">
                            <div class="bws-category-text">Lahan Baku</div>
                            <small class="text-muted">Daerah Irigasi Baku</small>
                        </div>
                        <div class="bws-check-wrap">
                            <input type="checkbox" id="chkLayerBaku" checked onchange="toggleCategoryLayer('baku', this.checked); event.stopPropagation();">
                            <span class="bws-green-badge"><i class="fas fa-check"></i></span>
                        </div>
                    </div>

                    <!-- 2. Lahan Fungsional (Biru) -->
                    <div class="bws-category-row" onclick="toggleQropCheckbox('chkLayerFungsional')">
                        <div class="bws-icon-pastel box-fungsional">
                            <i class="fas fa-water"></i>
                        </div>
                        <div class="bws-category-label-wrap">
                            <div class="bws-category-text">Lahan Fungsional</div>
                            <small class="text-muted">Aktif Teraliri Air</small>
                        </div>
                        <div class="bws-check-wrap">
                            <input type="checkbox" id="chkLayerFungsional" checked onchange="toggleCategoryLayer('fungsional', this.checked); event.stopPropagation();">
                            <span class="bws-green-badge"><i class="fas fa-check"></i></span>
                        </div>
                    </div>

                    <!-- 3. Lahan Potensial (Oranye) -->
                    <div class="bws-category-row" onclick="toggleQropCheckbox('chkLayerPotensial')">
                        <div class="bws-icon-pastel box-potensial">
                            <i class="fas fa-drafting-compass"></i>
                        </div>
                        <div class="bws-category-label-wrap">
                            <div class="bws-category-text">Lahan Potensial</div>
                            <small class="text-muted">Rencana Pengembangan</small>
                        </div>
                        <div class="bws-check-wrap">
                            <input type="checkbox" id="chkLayerPotensial" checked onchange="toggleCategoryLayer('potensial', this.checked); event.stopPropagation();">
                            <span class="bws-green-badge"><i class="fas fa-check"></i></span>
                        </div>
                    </div>

                    <!-- 4. Jaringan Saluran -->
                    <div class="bws-category-row" onclick="toggleQropCheckbox('chkLayerSaluran')">
                        <div class="bws-icon-pastel box-saluran">
                            <i class="fas fa-route"></i>
                        </div>
                        <div class="bws-category-label-wrap">
                            <div class="bws-category-text">Jaringan Saluran</div>
                            <small class="text-muted">Primer, Sekunder &amp; Tersier</small>
                        </div>
                        <div class="bws-check-wrap">
                            <input type="checkbox" id="chkLayerSaluran" onchange="toggleCategoryLayer('saluran', this.checked); event.stopPropagation();">
                            <span class="bws-green-badge"><i class="fas fa-check"></i></span>
                        </div>
                    </div>

                    <!-- 5. Bangunan Air -->
                    <div class="bws-category-row" onclick="toggleQropCheckbox('chkLayerBangunan')">
                        <div class="bws-icon-pastel box-bangunan">
                            <i class="fas fa-archway"></i>
                        </div>
                        <div class="bws-category-label-wrap">
                            <div class="bws-category-text">Bangunan Air</div>
                            <small class="text-muted">Bendung &amp; Pintu Air</small>
                        </div>
                        <div class="bws-check-wrap">
                            <input type="checkbox" id="chkLayerBangunan" onchange="toggleCategoryLayer('bangunan', this.checked); event.stopPropagation();">
                            <span class="bws-green-badge"><i class="fas fa-check"></i></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Field 4: Catatan Penggunaan (Persis Gambar 1) -->
            <div class="bws-note-box">
                <i class="fas fa-info-circle text-muted mr-2 mt-1"></i>
                <div class="small text-muted" style="line-height: 1.45;">
                    Klik ikon di peta untuk melihat info, luas, dan koordinat akurat daerah irigasi.
                </div>
            </div>

            <!-- Footer Instansi BWSK I -->
            <div class="bws-sidebar-bottom-footer mt-auto pt-3 border-top">
                <div class="text-muted" style="font-size: 11px;">
                    <div class="font-weight-bold text-dark">Balai Wilayah Sungai Kalimantan I</div>
                    <div>Pontianak &bull; Kementerian Pekerjaan Umum</div>
                </div>
            </div>

        </aside>

        <!-- ── AREA KANAN: PETA INTERAKTIF LUAS (PERSIS GAMBAR 1 QROP) ── -->
        <main class="bws-map-container-column">

            <!-- Header Peta Ramping (Breadcrumb Kiri) -->
            <div class="bws-map-topbar">
                <div class="d-flex align-items-center">
                    <span class="bws-dot-green-qrop"></span>
                    <span class="font-weight-bold text-dark ml-2" style="font-size: 13.5px;">Peta Daerah Irigasi</span>
                    <span class="text-muted mx-2">/</span>
                    <span class="text-muted small font-weight-bold" id="currentBreadcrumbLabel">Seluruh Kalimantan Barat</span>
                </div>
            </div>

            <!-- Card Peta Leaflet -->
            <div class="bws-leaflet-card">
                <div class="bws-map-loading" id="map-loading">
                    <i class="fas fa-spinner fa-spin text-primary"></i>
                    <span class="ml-2 font-weight-bold">Memuat koordinat spasial BWS Kalimantan I...</span>
                </div>
                <div id="map"></div>

                <!-- ══ FLOATING MAP TOOLS (PERSIS REFERENSI: GPS, HOME, FULLSCREEN) ══ -->
                <div class="bws-map-floating-tools">
                    <button type="button" class="bws-map-tool-btn" id="btnMapLocate" onclick="locateUserPosition()" title="Lokasi Saya (Deteksi GPS)">
                        <i class="fas fa-crosshairs" id="iconMapLocate"></i>
                    </button>
                    <button type="button" class="bws-map-tool-btn" id="btnMapHome" onclick="resetToKalbar()" title="Atur Ulang / Pusatkan ke Kalimantan Barat">
                        <i class="fas fa-home"></i>
                    </button>
                    <button type="button" class="bws-map-tool-btn" id="btnMapFullscreen" onclick="toggleMapFullscreen()" title="Layar Penuh Peta">
                        <i class="fas fa-expand" id="iconMapFullscreen"></i>
                    </button>
                </div>

                <!-- ══ TOMBOL TOGGLE PILIHAN LAYER (DEFAULT TERBUKA SEBAGAI TOMBOL TERTUTUP, PERSIS GAMBAR 2) ══ -->
                <button type="button" class="bws-layer-toggle-btn shadow-sm" id="btnOpenLayerPanel" onclick="toggleFloatingLayerPanel(true)" title="Buka Pilihan Layer">
                    <i class="fas fa-layer-group"></i>
                    <span>Pilihan layer</span>
                </button>

                <!-- ══ KARTU MELAYANG PILIHAN LAYER (DEFAULT TERTUTUP/TERSEMBUNYI) ══ -->
                <div class="bws-floating-layer-panel" id="floatingLayerPanel" style="display: none;">
                    <!-- Header Panel: Judul & Tombol Sembunyikan -->
                    <div class="bws-floating-layer-header">
                        <span class="bws-floating-layer-title">Pilihan layer</span>
                        <button type="button" class="bws-floating-layer-hide-btn" onclick="toggleFloatingLayerPanel(false)" title="Sembunyikan panel layer">
                            Sembunyikan
                        </button>
                    </div>

                    <!-- Isi Panel Layer Berkelompok -->
                    <div class="bws-floating-layer-body">
                        <!-- 1. Peta dasar -->
                        <div class="bws-layer-sec-item">
                            <div class="bws-layer-sec-header" onclick="toggleLayerSection('secListBasemap', this)">
                                <span>Peta dasar</span>
                                <i class="fas fa-caret-up bws-chevron-indicator"></i>
                            </div>
                            <div class="bws-layer-sec-list" id="secListBasemap">
                                <label class="bws-layer-item-row">
                                    <input type="radio" name="floating_basemap" value="sat" class="bws-custom-radio" onchange="switchBasemap('sat')">
                                    <span class="bws-layer-item-label">Google Satellite</span>
                                </label>
                                <label class="bws-layer-item-row">
                                    <input type="radio" name="floating_basemap" value="streets" class="bws-custom-radio" onchange="switchBasemap('streets')">
                                    <span class="bws-layer-item-label">Google Streets</span>
                                </label>
                                <label class="bws-layer-item-row">
                                    <input type="radio" name="floating_basemap" value="osm" class="bws-custom-radio" checked onchange="switchBasemap('osm')">
                                    <span class="bws-layer-item-label">OpenStreetMap</span>
                                </label>
                            </div>
                        </div>

                        <div class="bws-floating-layer-divider"></div>

                        <!-- 2. Kategori Layer Irigasi -->
                        <div class="bws-layer-sec-item">
                            <div class="bws-layer-sec-header" onclick="toggleLayerSection('secListIrigasi', this)">
                                <span>Data Spasial Irigasi</span>
                                <i class="fas fa-caret-up bws-chevron-indicator"></i>
                            </div>
                            <div class="bws-layer-sec-list" id="secListIrigasi">
                                <label class="bws-layer-item-row">
                                    <input type="checkbox" id="chkFloatingBaku" class="bws-custom-check" checked onchange="toggleCategoryLayer('baku', this.checked)">
                                    <span class="bws-layer-item-label">Lahan Baku</span>
                                </label>
                                <label class="bws-layer-item-row">
                                    <input type="checkbox" id="chkFloatingFungsional" class="bws-custom-check" checked onchange="toggleCategoryLayer('fungsional', this.checked)">
                                    <span class="bws-layer-item-label">Lahan Fungsional</span>
                                </label>
                                <label class="bws-layer-item-row">
                                    <input type="checkbox" id="chkFloatingPotensial" class="bws-custom-check" checked onchange="toggleCategoryLayer('potensial', this.checked)">
                                    <span class="bws-layer-item-label">Lahan Potensial</span>
                                </label>
                                <label class="bws-layer-item-row">
                                    <input type="checkbox" id="chkFloatingSaluran" class="bws-custom-check" onchange="toggleCategoryLayer('saluran', this.checked)">
                                    <span class="bws-layer-item-label">Jaringan Saluran</span>
                                </label>
                                <label class="bws-layer-item-row">
                                    <input type="checkbox" id="chkFloatingBangunan" class="bws-custom-check" onchange="toggleCategoryLayer('bangunan', this.checked)">
                                    <span class="bws-layer-item-label">Bangunan Air</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Strip Info Bawah Peta (Persis Gambar Referensi QROP) -->
            <div class="bws-map-footer-strip">
                <span class="bws-map-footer-left">
                    <span class="bws-pulse-dot mr-1"></span> Lokasi daerah irigasi ditandai pada peta.
                </span>
                <span class="bws-map-footer-right">
                    Geser untuk menjelajah &bull; Klik ikon untuk detail
                </span>
            </div>

        </main>

    </div>

    <!-- ============================================================ -->
    <!-- 3. TENTANG SIPDIRA & KRING LAYANAN (PERSIS GAMBAR REFERENSI) -->
    <!-- ============================================================ -->
    <section id="tentang-sipdira" class="sipdira-about-section">
        
        <div class="sipdira-about-grid">
            <!-- Kolom Kiri: Kartu Brand Kotak Modern (Persis Card Kiri QROP) -->
            <div class="sipdira-about-brand-col">
                <div class="sipdira-brand-about-card">
                    <div class="sipdira-about-logo-wrap">
                        <img src="{{ asset('img/logo-sipdira.svg') }}" alt="Logo SIPDIRA" class="sipdira-about-logo-img">
                    </div>
                    <div class="sipdira-about-brand-text">
                        <span class="sipdira-about-title-main">SIPDIRA</span>
                        <span class="sipdira-about-title-sub">SPASIAL</span>
                    </div>
                    <div class="sipdira-about-brand-caption">
                        SISTEM INFORMASI PETA DAERAH IRIGASI
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Teks Layanan & Accordion Panduan -->
            <div class="sipdira-about-text-col">
                <div class="sipdira-about-content">
                    <div class="sipdira-service-tag">TENTANG LAYANAN</div>
                    <h2 class="sipdira-about-headline">
                        Informasi spasial daerah irigasi,<br class="d-none d-lg-block">
                        lebih dekat dan mudah dipahami.
                    </h2>
                    <p class="sipdira-about-desc">
                        SIPDIRA Spasial (Sistem Informasi Peta Daerah Irigasi Berbasis Data Spasial) merupakan sistem informasi pemetaan geospasial Balai Wilayah Sungai Kalimantan I Pontianak, Direktorat Jenderal Sumber Daya Air. Halaman ini menyajikan peta sebaran daerah irigasi kewenangan pusat maupun provinsi, luasan fungsional dan potensial, jaringan saluran primer, sekunder, serta bangunan air penunjang ketahanan pangan Kalimantan Barat.
                    </p>

                    <!-- Accordion Cara Menggunakan Peta (Persis QROP) -->
                    <div class="sipdira-how-to-accordion">
                        <button class="sipdira-how-to-toggle collapsed" type="button" data-toggle="collapse" data-target="#collapseCaraPeta" aria-expanded="false" aria-controls="collapseCaraPeta">
                            <span>Cara menggunakan peta</span>
                            <i class="fas fa-chevron-down sipdira-chevron"></i>
                        </button>
                        <div class="collapse" id="collapseCaraPeta">
                            <div class="sipdira-how-to-body">
                                <ul class="sipdira-guide-steps">
                                    <li><strong>1. Cari Daerah Irigasi:</strong> Gunakan kotak pencarian pada sidebar kiri atau pilih wilayah kabupaten untuk memusatkan peta ke lokasi yang diinginkan.</li>
                                    <li><strong>2. Pilih Kategori Layer:</strong> Centang atau nonaktifkan layer data spasial seperti Lahan Baku, Lahan Fungsional, Lahan Potensial, Jaringan Saluran, dan Bangunan Air.</li>
                                    <li><strong>3. Interaksi dengan Peta:</strong> Klik ikon lokasi pada peta untuk melihat detail informasi teknis, luasan hektare, dan data hidrologi.</li>
                                    <li><strong>4. Mode Citra Satelit:</strong> Beralih ke citra satelit resolusi tinggi dengan mengklik tombol "Satelit" pada panel kontrol peta.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================================ -->
        <!-- 4. FOOTER RESMI KEDINASAN KEMENTERIAN PU (MODERN & TERPADU)  -->
        <!-- ============================================================ -->
        <footer class="bws-official-footer mt-5" id="kontak-layanan">
            <style>
                .bws-official-footer {
                    background: #ffffff;
                    border: 1px solid #e2e8f0;
                    border-radius: 16px;
                    padding: 36px 36px 20px;
                    box-shadow: 0 2px 14px rgba(15, 23, 42, 0.03);
                    border-top: 3.5px solid #10143a;
                }
                .bws-footer-main-grid {
                    display: grid;
                    grid-template-columns: 1.8fr 1fr 1.3fr;
                    gap: 36px;
                    padding-bottom: 28px;
                    border-bottom: 1px solid #f1f5f9;
                }
                @media (max-width: 992px) {
                    .bws-footer-main-grid {
                        grid-template-columns: 1fr;
                        gap: 24px;
                    }
                    .bws-official-footer {
                        padding: 24px 20px 16px;
                    }
                }
                .bws-footer-heading {
                    font-size: 13.5px;
                    font-weight: 800;
                    color: #0f172a;
                    letter-spacing: -0.2px;
                    margin-bottom: 14px;
                    display: flex;
                    align-items: center;
                    gap: 8px;
                }
                .bws-footer-links-list {
                    list-style: none;
                    padding: 0;
                    margin: 0;
                    display: flex;
                    flex-direction: column;
                    gap: 9px;
                }
                .bws-footer-links-list a {
                    color: #64748b;
                    font-size: 12.5px;
                    text-decoration: none;
                    transition: all 0.15s ease;
                    display: inline-flex;
                    align-items: center;
                    gap: 7px;
                }
                .bws-footer-links-list a:hover {
                    color: #10143a;
                    transform: translateX(2px);
                }
                .bws-footer-contact-item {
                    display: flex;
                    align-items: flex-start;
                    gap: 12px;
                    margin-bottom: 12px;
                    font-size: 12px;
                    color: #475569;
                    line-height: 1.5;
                }
                .bws-footer-contact-icon {
                    width: 30px;
                    height: 30px;
                    border-radius: 8px;
                    background: #f8fafc;
                    border: 1px solid #e2e8f0;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    flex-shrink: 0;
                    font-size: 12px;
                }
            </style>

            <div class="bws-footer-main-grid">
                <!-- Kolom 1: Identitas Kelembagaan Resmi BWSK I & Kementerian PU -->
                <div>
                    <div class="d-flex align-items-center mb-3" style="gap: 14px;">
                        <img src="{{ asset('img/logo-pu.svg') }}" alt="Logo PU" style="width: 44px; height: 44px; object-fit: contain;">
                        <div>
                            <div style="font-size: 16px; font-weight: 800; color: #10143a; line-height: 1.2;">
                                SIPDIRA <span style="color: #f59e0b;">SPASIAL</span>
                            </div>
                            <div style="font-size: 11px; font-weight: 700; color: #475569; letter-spacing: 0.3px;">
                                Balai Wilayah Sungai Kalimantan I Pontianak
                            </div>
                        </div>
                    </div>
                    <p style="font-size: 12px; color: #64748b; line-height: 1.6; margin-bottom: 14px;">
                        Sistem Informasi Peta Daerah Irigasi Berbasis Data Spasial di bawah Direktorat Jenderal Sumber Daya Air, Kementerian Pekerjaan Umum. Menyajikan inventarisasi geospasial jaringan irigasi, lahan baku, lahan fungsional, dan infrastruktur air penunjang ketahanan pangan di Provinsi Kalimantan Barat.
                    </p>
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <span class="badge" style="background: #10143a; color: #fad605; font-size: 10px; font-weight: 700; padding: 4px 9px; border-radius: 6px;">KEMENTERIAN PU</span>
                        <span class="badge" style="background: #f1f5f9; color: #334155; font-size: 10px; font-weight: 700; padding: 4px 9px; border-radius: 6px; border: 1px solid #e2e8f0;">DITJEN SDA</span>
                    </div>
                </div>

                <!-- Kolom 2: Tautan Terkait Kedinasan & Portal Resmi PU -->
                <div>
                    <h5 class="bws-footer-heading">
                        <i class="fas fa-external-link-alt text-primary" style="font-size: 12px;"></i> Tautan Terkait
                    </h5>
                    <ul class="bws-footer-links-list">
                        <li>
                            <a href="https://sda.pu.go.id/balai/bwskalimantan1" target="_blank" rel="noopener noreferrer" title="Portal Resmi Balai Wilayah Sungai Kalimantan I Pontianak">
                                <i class="fas fa-chevron-right text-muted" style="font-size: 9px;"></i> BWS Kalimantan I Pontianak
                                <i class="fas fa-external-link-alt ml-auto text-muted" style="font-size: 8px; opacity: 0.6;"></i>
                            </a>
                        </li>
                        <li>
                            <a href="https://pu.go.id" target="_blank" rel="noopener noreferrer" title="Portal Resmi Kementerian Pekerjaan Umum">
                                <i class="fas fa-chevron-right text-muted" style="font-size: 9px;"></i> Kementerian Pekerjaan Umum
                                <i class="fas fa-external-link-alt ml-auto text-muted" style="font-size: 8px; opacity: 0.6;"></i>
                            </a>
                        </li>
                        <li>
                            <a href="https://sda.pu.go.id" target="_blank" rel="noopener noreferrer" title="Direktorat Jenderal Sumber Daya Air">
                                <i class="fas fa-chevron-right text-muted" style="font-size: 9px;"></i> Ditjen Sumber Daya Air
                                <i class="fas fa-external-link-alt ml-auto text-muted" style="font-size: 8px; opacity: 0.6;"></i>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('kebijakan-privasi') }}" title="Kebijakan Privasi dan Tata Kelola Data Spasial SIPDIRA">
                                <i class="fas fa-shield-alt text-muted" style="font-size: 10px;"></i> Kebijakan Privasi Data Spasial
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Kolom 3: Kantor Balai & Komunikasi Resmi -->
                <div>
                    <h5 class="bws-footer-heading">
                        <i class="fas fa-building text-warning"></i> Kontak &amp; Kedinasan
                    </h5>
                    <div class="bws-footer-contact-item">
                        <div class="bws-footer-contact-icon text-danger">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <strong class="d-block text-dark">Alamat Kantor</strong>
                            <span>Jl. Achmad Sood No. 6, Kota Pontianak, Kalimantan Barat 78121</span>
                        </div>
                    </div>
                    <div class="bws-footer-contact-item">
                        <div class="bws-footer-contact-icon text-primary">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <div>
                            <strong class="d-block text-dark">Telepon Layanan</strong>
                            <a href="https://wa.me/6282144380839" target="_blank" rel="noopener noreferrer" class="text-secondary text-decoration-none" title="Hubungi via WhatsApp">+62 821-4438-0839</a>
                        </div>
                    </div>
                    <div class="bws-footer-contact-item">
                        <div class="bws-footer-contact-icon text-info">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <strong class="d-block text-dark">Email Kedinasan</strong>
                            <a href="mailto:bwsk1pontianak@pu.go.id" class="text-primary text-decoration-none font-weight-bold">
                                bwsk1pontianak@pu.go.id
                            </a>
                        </div>
                    </div>
                    <div class="mt-3 pt-2">
                        <a href="https://www.instagram.com/pu_sda_kalimantan1/" target="_blank" rel="noopener noreferrer" class="btn btn-sm d-inline-flex align-items-center shadow-xs" style="background: #ffffff; color: #be185d; border: 1.5px solid #f9a8d4; border-radius: 8px; font-size: 11.5px; font-weight: 700; padding: 6px 12px; gap: 7px; text-decoration: none;">
                            <i class="fab fa-instagram"></i>
                            <span>@pu_sda_kalimantan1</span>
                            <i class="fas fa-external-link-alt ml-1" style="font-size: 9px; opacity: 0.7;"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Baris Sub-Footer Hak Cipta -->
            <div class="d-flex flex-column flex-md-row align-items-center justify-content-between pt-3" style="font-size: 11.5px; color: #94a3b8; gap: 10px;">
                <div>
                    &copy; {{ date('Y') }} <strong>SIPDIRA SPASIAL</strong> &bull; Balai Wilayah Sungai Kalimantan I Pontianak. Hak Cipta Dilindungi.
                </div>
                <div class="d-flex align-items-center" style="gap: 16px;">
                    <a href="{{ route('kebijakan-privasi') }}" class="text-secondary text-decoration-none" style="font-size: 11.5px;">
                        Kebijakan Privasi
                    </a>
                    <span>&bull;</span>
                    <a href="#map" class="text-secondary text-decoration-none" style="font-size: 11.5px;">
                        Kembali ke Peta &uarr;
                    </a>
                </div>
            </div>
        </footer>

    </section>

</div>

<!-- MODAL KONTAK RESMI BWS KALIMANTAN I (BERSIH & PROFESIONAL) -->
<div class="modal fade" id="modalKontakResmi" tabindex="-1" role="dialog" aria-labelledby="modalKontakLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
            <div class="modal-header text-white px-4 py-3" style="background: linear-gradient(135deg, #10143a 0%, #1a1c54 100%); border-bottom: 3.5px solid #f59e0b;">
                <div class="d-flex align-items-center">
                    <div class="mr-3 d-flex align-items-center justify-content-center bg-white shadow-xs" style="width: 42px; height: 42px; border-radius: 10px; border: 1.5px solid #fad605; padding: 4px;">
                        <img src="{{ asset('img/logo-pu.svg') }}" alt="Logo PU" style="width: 100%; height: 100%; object-fit: contain;">
                    </div>
                    <div>
                        <h6 class="modal-title font-weight-bold text-white mb-0" id="modalKontakLabel" style="font-size: 1.05rem; letter-spacing: 0.3px;">
                            Kontak &amp; Layanan Resmi
                        </h6>
                        <small style="color: rgba(255, 255, 255, 0.88); font-size: 0.76rem;">
                            Balai Wilayah Sungai Kalimantan I Pontianak
                        </small>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.85; text-shadow: none;">
                    <span aria-hidden="true" style="font-size: 1.4rem;">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3 d-flex align-items-start">
                    <div class="mr-3 text-primary mt-1" style="font-size: 16px; width: 22px; text-align: center;"><i class="fas fa-map-marker-alt text-danger"></i></div>
                    <div>
                        <strong class="d-block text-dark font-weight-bold" style="font-size: 13.5px;">Alamat Kantor</strong>
                        <div class="text-muted small" style="line-height: 1.45;">Jl. Achmad Sood No. 6, Kota Pontianak, Kalimantan Barat 78121</div>
                    </div>
                </div>
                <div class="mb-3 d-flex align-items-start">
                    <div class="mr-3 text-primary mt-1" style="font-size: 16px; width: 22px; text-align: center;"><i class="fas fa-phone-alt text-primary"></i></div>
                    <div>
                        <strong class="d-block text-dark font-weight-bold" style="font-size: 13.5px;">Telepon / WhatsApp Layanan</strong>
                        <div class="text-muted small"><a href="https://wa.me/6282144380839" target="_blank" rel="noopener noreferrer" class="text-secondary text-decoration-none">+62 821-4438-0839</a></div>
                    </div>
                </div>
                <div class="mb-3 d-flex align-items-start">
                    <div class="mr-3 text-primary mt-1" style="font-size: 16px; width: 22px; text-align: center;"><i class="fas fa-envelope text-info"></i></div>
                    <div>
                        <strong class="d-block text-dark font-weight-bold" style="font-size: 13.5px;">Email Kedinasan</strong>
                        <div class="text-muted small"><a href="mailto:bwsk1pontianak@pu.go.id" class="text-primary font-weight-bold">bwsk1pontianak@pu.go.id</a></div>
                    </div>
                </div>
                <div class="mb-4 d-flex align-items-start">
                    <div class="mr-3 text-primary mt-1" style="font-size: 16px; width: 22px; text-align: center;"><i class="far fa-clock text-warning"></i></div>
                    <div>
                        <strong class="d-block text-dark font-weight-bold" style="font-size: 13.5px;">Jam Layanan Publik</strong>
                        <div class="text-muted small">Senin - Jumat: 08.00 - 16.00 WIB</div>
                    </div>
                </div>
                <div class="pt-3 border-top d-flex justify-content-between" style="gap: 10px;">
                    <a href="https://wa.me/6282144380839" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success font-weight-bold flex-fill py-2 d-flex align-items-center justify-content-center shadow-xs" style="border-radius: 10px; gap: 6px;">
                        <i class="fab fa-whatsapp font-weight-bold" style="font-size: 15px;"></i> WhatsApp BWS
                    </a>
                    <a href="https://www.instagram.com/pu_sda_kalimantan1/" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-danger font-weight-bold flex-fill py-2 d-flex align-items-center justify-content-center" style="border-radius: 10px; gap: 6px;">
                        <i class="fab fa-instagram" style="font-size: 15px;"></i> @pu_sda_kalimantan1
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PETUNJUK PENGGUNAAN WEBGIS (Resmi & Profesional) -->
<div class="modal fade" id="modalPanduanAplikasi" tabindex="-1" role="dialog" aria-labelledby="modalPanduanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-panduan-dialog" role="document">
        <div class="modal-content modal-panduan-content">
            <div class="modal-header modal-panduan-header">
                <div>
                    <h5 class="modal-title modal-panduan-title" id="modalPanduanLabel">Panduan penggunaan WebGIS</h5>
                    <div class="modal-panduan-subtitle">Balai Wilayah Sungai Kalimantan I · Direktorat Jenderal Sumber Daya Air</div>
                </div>
                <button type="button" class="close modal-panduan-close" data-dismiss="modal" aria-label="Tutup panduan">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            
            <div class="modal-body modal-panduan-body">
                <ul class="nav nav-pills bws-modal-nav-capsule mb-3" id="pills-tab-panduan" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="tab-peta-link" data-toggle="pill" href="#tab-peta" role="tab" aria-controls="tab-peta" aria-selected="true">
                            01 &nbsp; Lapisan peta
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="tab-filter-link" data-toggle="pill" href="#tab-filter" role="tab" aria-controls="tab-filter" aria-selected="false">
                            02 &nbsp; Pencarian
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="tab-popup-link" data-toggle="pill" href="#tab-popup" role="tab" aria-controls="tab-popup" aria-selected="false">
                            03 &nbsp; Informasi peta
                        </a>
                    </li>
                </ul>

                <div class="tab-content modal-panduan-content-area" id="pills-tabContent">
                    
                    <!-- TAB 1: LAPISAN PETA -->
                    <div class="tab-pane fade show active" id="tab-peta" role="tabpanel">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div>
                                <div class="modal-panduan-section-heading">Kategori data spasial</div>
                                <small class="modal-panduan-section-intro">Keterangan singkat untuk setiap jenis data yang ditampilkan pada peta.</small>
                            </div>
                            <span class="modal-panduan-section-intro">
                                6 kategori
                            </span>
                        </div>
                        
                        <div class="row">
                            <!-- 1. Lahan Baku -->
                            <div class="col-md-6 mb-2">
                                <div class="sipdira-legend-card p-2 rounded border bg-light d-flex align-items-center h-100">
                                    <div class="sipdira-swatch-box mr-2 d-flex align-items-center justify-content-center shadow-xs" style="width: 38px; height: 38px; border-radius: 8px; background: rgba(16, 185, 129, 0.15); border: 2px solid #10b981; color: #047857; font-size: 15px; flex-shrink: 0;">
                                        <i class="fas fa-vector-square"></i>
                                    </div>
                                    <div style="flex: 1; line-height: 1.35;">
                                        <div class="d-flex align-items-center justify-content-between mb-0.5">
                                            <strong style="color: #065f46; font-size: 12.5px;">Lahan Baku</strong>
                                            <span class="badge px-1.5 py-0.5 text-white" style="background: #10b981; font-size: 9.5px; border-radius: 4px;">Poligon Hijau</span>
                                        </div>
                                        <span class="text-muted" style="font-size: 11.5px;">Area sawah yang tercatat dalam cakupan daerah irigasi.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Lahan Fungsional -->
                            <div class="col-md-6 mb-2">
                                <div class="sipdira-legend-card p-2 rounded border bg-light d-flex align-items-center h-100">
                                    <div class="sipdira-swatch-box mr-2 d-flex align-items-center justify-content-center shadow-xs" style="width: 38px; height: 38px; border-radius: 8px; background: rgba(37, 99, 235, 0.15); border: 2px solid #2563eb; color: #1d4ed8; font-size: 15px; flex-shrink: 0;">
                                        <i class="fas fa-water"></i>
                                    </div>
                                    <div style="flex: 1; line-height: 1.35;">
                                        <div class="d-flex align-items-center justify-content-between mb-0.5">
                                            <strong style="color: #1e40af; font-size: 12.5px;">Lahan Fungsional</strong>
                                            <span class="badge px-1.5 py-0.5 text-white" style="background: #2563eb; font-size: 9.5px; border-radius: 4px;">Poligon Biru</span>
                                        </div>
                                        <span class="text-muted" style="font-size: 11.5px;">Area yang saat ini memperoleh layanan irigasi.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Lahan Potensial -->
                            <div class="col-md-6 mb-2">
                                <div class="sipdira-legend-card p-2 rounded border bg-light d-flex align-items-center h-100">
                                    <div class="sipdira-swatch-box mr-2 d-flex align-items-center justify-content-center shadow-xs" style="width: 38px; height: 38px; border-radius: 8px; background: rgba(245, 158, 11, 0.15); border: 2px solid #f59e0b; color: #b45309; font-size: 15px; flex-shrink: 0;">
                                        <i class="fas fa-draw-polygon"></i>
                                    </div>
                                    <div style="flex: 1; line-height: 1.35;">
                                        <div class="d-flex align-items-center justify-content-between mb-0.5">
                                            <strong style="color: #92400e; font-size: 12.5px;">Lahan Potensial</strong>
                                            <span class="badge px-1.5 py-0.5 text-dark font-weight-bold" style="background: #fad605; font-size: 9.5px; border-radius: 4px;">Poligon Kuning</span>
                                        </div>
                                        <span class="text-muted" style="font-size: 11.5px;">Area yang berpotensi dikembangkan untuk layanan irigasi.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Jaringan Saluran -->
                            <div class="col-md-6 mb-2">
                                <div class="sipdira-legend-card p-2 rounded border bg-light d-flex align-items-center h-100">
                                    <div class="sipdira-swatch-box mr-2 d-flex align-items-center justify-content-center shadow-xs" style="width: 38px; height: 38px; border-radius: 8px; background: rgba(6, 182, 212, 0.15); border: 2px solid #06b6d4; color: #0891b2; font-size: 15px; flex-shrink: 0;">
                                        <i class="fas fa-route"></i>
                                    </div>
                                    <div style="flex: 1; line-height: 1.35;">
                                        <div class="d-flex align-items-center justify-content-between mb-0.5">
                                            <strong style="color: #0e7490; font-size: 12.5px;">Jaringan Saluran</strong>
                                            <span class="badge px-1.5 py-0.5 text-white" style="background: #0891b2; font-size: 9.5px; border-radius: 4px;">Garis Cyan</span>
                                        </div>
                                        <span class="text-muted" style="font-size: 11.5px;">Jaringan saluran primer, sekunder, dan tersier.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- 5. Bangunan Air -->
                            <div class="col-md-6 mb-2">
                                <div class="sipdira-legend-card p-2 rounded border bg-light d-flex align-items-center h-100">
                                    <div class="sipdira-swatch-box mr-2 d-flex align-items-center justify-content-center shadow-xs" style="width: 38px; height: 38px; border-radius: 8px; background: rgba(234, 88, 12, 0.15); border: 2px solid #ea580c; color: #c2410c; font-size: 15px; flex-shrink: 0;">
                                        <i class="fas fa-landmark"></i>
                                    </div>
                                    <div style="flex: 1; line-height: 1.35;">
                                        <div class="d-flex align-items-center justify-content-between mb-0.5">
                                            <strong style="color: #9a3412; font-size: 12.5px;">Bangunan Air (SDA)</strong>
                                            <span class="badge px-1.5 py-0.5 text-white" style="background: #ea580c; font-size: 9.5px; border-radius: 4px;">Titik Oranye</span>
                                        </div>
                                        <span class="text-muted" style="font-size: 11.5px;">Lokasi pintu air, bendung, gorong-gorong, dan pos hidrologi.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. Batas Wilayah Kerja DIR (Penyempurna Grid 3x2) -->
                            <div class="col-md-6 mb-2">
                                <div class="sipdira-legend-card p-2 rounded border bg-light d-flex align-items-center h-100">
                                    <div class="sipdira-swatch-box mr-2 d-flex align-items-center justify-content-center shadow-xs" style="width: 38px; height: 38px; border-radius: 8px; background: rgba(99, 102, 241, 0.15); border: 2px solid #6366f1; color: #4f46e5; font-size: 15px; flex-shrink: 0;">
                                        <i class="fas fa-map-marked-alt"></i>
                                    </div>
                                    <div style="flex: 1; line-height: 1.35;">
                                        <div class="d-flex align-items-center justify-content-between mb-0.5">
                                            <strong style="color: #4338ca; font-size: 12.5px;">Batas Wilayah DIR</strong>
                                            <span class="badge px-1.5 py-0.5 text-white" style="background: #6366f1; font-size: 9.5px; border-radius: 4px;">Garis Ungu</span>
                                        </div>
                                        <span class="text-muted" style="font-size: 11.5px;">Batas wilayah daerah irigasi dalam kewenangan BWS.</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: PENCARIAN & FILTER -->
                    <div class="tab-pane fade" id="tab-filter" role="tabpanel">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div>
                                <div class="font-weight-bold" style="color: #10143a; font-size: 14px;">
                                    Pencarian dan filter wilayah
                                </div>
                                <small class="text-muted">Gunakan fitur berikut untuk menemukan data yang diperlukan.</small>
                            </div>
                            <span class="modal-panduan-section-intro">
                                3 langkah
                            </span>
                        </div>

                        <div class="row">
                            <!-- Langkah 1 -->
                            <div class="col-12 mb-2">
                                <div class="sipdira-step-card p-2.5 rounded border bg-light d-flex align-items-start" style="padding: 10px 14px; border-left: 4px solid #1a1c54 !important;">
                                    <span class="badge mr-3 px-2 py-1 font-weight-bold" style="background: #1a1c54; color: #fad605; font-size: 10.5px; border-radius: 6px; letter-spacing: 0.5px;">01</span>
                                    <div style="flex: 1;">
                                        <div class="font-weight-bold text-dark" style="font-size: 13px;">
                                         Cari daerah irigasi
                                        </div>
                                        <div class="text-secondary" style="font-size: 12px; margin-top: 2px;">
                                        Ketik nama daerah irigasi pada kolom <em>“Cari Daerah Irigasi (DIR)”</em>, lalu pilih hasil yang sesuai untuk memusatkan peta pada lokasi tersebut.
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Langkah 2 -->
                            <div class="col-12 mb-2">
                                <div class="sipdira-step-card p-2.5 rounded border bg-light d-flex align-items-start" style="padding: 10px 14px; border-left: 4px solid #2563eb !important;">
                                    <span class="badge mr-3 px-2 py-1 font-weight-bold" style="background: #2563eb; color: #ffffff; font-size: 10.5px; border-radius: 6px; letter-spacing: 0.5px;">02</span>
                                    <div style="flex: 1;">
                                        <div class="font-weight-bold text-dark" style="font-size: 13px;">
                                        Saring berdasarkan kabupaten
                                        </div>
                                        <div class="text-secondary" style="font-size: 12px; margin-top: 2px;">
                                        Pilih kabupaten pada filter wilayah untuk membatasi data yang ditampilkan. Pilih <em>Semua Wilayah</em> untuk melihat seluruh cakupan.
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Langkah 3 -->
                            <div class="col-12 mb-1">
                                <div class="sipdira-step-card p-2.5 rounded border bg-light d-flex align-items-start" style="padding: 10px 14px; border-left: 4px solid #10b981 !important;">
                                    <span class="badge mr-3 px-2 py-1 font-weight-bold" style="background: #10b981; color: #ffffff; font-size: 10.5px; border-radius: 6px; letter-spacing: 0.5px;">03</span>
                                    <div style="flex: 1;">
                                        <div class="font-weight-bold text-dark" style="font-size: 13px;">
                                        Atur lapisan yang terlihat
                                        </div>
                                        <div class="text-secondary" style="font-size: 12px; margin-top: 2px;">
                                        Gunakan kotak centang pada bagian <em>Tampilkan kategori</em> untuk menampilkan atau menyembunyikan jenis data pada peta.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 3: INTERAKSI & DETAIL (Terminologi Resmi & Jelas) -->
                    <div class="tab-pane fade" id="tab-popup" role="tabpanel">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div>
                                <div class="font-weight-bold" style="color: #10143a; font-size: 14px;">
                                    Navigasi dan informasi peta
                                </div>
                                <small class="text-muted">Gunakan fitur berikut untuk meninjau lokasi dan informasi yang tersedia.</small>
                            </div>
                            <span class="modal-panduan-section-intro">
                                Peta interaktif
                            </span>
                        </div>

                        <div class="row">
                            <!-- Fitur 1 -->
                            <div class="col-md-4 mb-2">
                                <div class="sipdira-feature-card p-3 rounded border bg-light h-100 d-flex flex-column text-center">
                                    <div class="mb-2 mx-auto d-flex align-items-center justify-content-center shadow-xs" style="width: 44px; height: 44px; border-radius: 12px; background: rgba(26, 28, 84, 0.1); color: #1a1c54; font-size: 19px;">
                                        <i class="fas fa-crosshairs"></i>
                                    </div>
                                    <strong style="color: #10143a; font-size: 13px; margin-bottom: 4px;">Menggeser dan memperbesar peta</strong>
                                    <p class="text-muted mb-0" style="font-size: 11.5px; line-height: 1.45;">
                                        Seret peta untuk melihat area lain. Gunakan tombol <strong>+</strong> atau <strong>−</strong> untuk mengatur tingkat pembesaran.
                                    </p>
                                </div>
                            </div>

                            <!-- Fitur 2 -->
                            <div class="col-md-4 mb-2">
                                <div class="sipdira-feature-card p-3 rounded border bg-light h-100 d-flex flex-column text-center">
                                    <div class="mb-2 mx-auto d-flex align-items-center justify-content-center shadow-xs" style="width: 44px; height: 44px; border-radius: 12px; background: rgba(37, 99, 235, 0.1); color: #2563eb; font-size: 19px;">
                                        <i class="fas fa-window-restore"></i>
                                    </div>
                                    <strong style="color: #1e40af; font-size: 13px; margin-bottom: 4px;">Melihat informasi objek</strong>
                                    <p class="text-muted mb-0" style="font-size: 11.5px; line-height: 1.45;">
                                        Pilih objek pada peta untuk melihat informasi yang tersedia, seperti nama daerah irigasi, luas, atau jenis saluran.
                                    </p>
                                </div>
                            </div>

                            <!-- Fitur 3 -->
                            <div class="col-md-4 mb-2">
                                <div class="sipdira-feature-card p-3 rounded border bg-light h-100 d-flex flex-column text-center">
                                    <div class="mb-2 mx-auto d-flex align-items-center justify-content-center shadow-xs" style="width: 44px; height: 44px; border-radius: 12px; background: rgba(245, 158, 11, 0.15); color: #b45309; font-size: 19px;">
                                        <i class="fas fa-layer-group"></i>
                                    </div>
                                    <strong style="color: #92400e; font-size: 13px; margin-bottom: 4px;">Memilih peta dasar</strong>
                                    <p class="text-muted mb-0" style="font-size: 11.5px; line-height: 1.45;">
                                        Pilih peta dasar atau citra satelit dari menu layer untuk menyesuaikan tampilan wilayah.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-panduan-tip">
                    <strong>Catatan:</strong> Gunakan tampilan layar penuh untuk memperluas area peta.
                </div>
            </div>

            <div class="modal-footer modal-panduan-footer d-flex align-items-center justify-content-between">
                <small class="modal-panduan-footer-note">
                    Data spasial BWS Kalimantan I
                </small>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <button type="button" class="btn modal-panduan-button d-none" id="btnPanduanPrev">
                        Sebelumnya
                    </button>
                    <button type="button" class="btn modal-panduan-button modal-panduan-button-primary" id="btnPanduanNext">
                        <span id="btnPanduanNextText">Berikutnya: Pencarian</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/proj4js/2.9.0/proj4.js"></script>
<script>
    window.availableTypes = {!! json_encode($availableTypes ?? ['baku'=>true,'fungsional'=>true,'potensial'=>true,'saluran'=>true,'bangunan'=>true,'custom'=>false]) !!};
    window.geojsonFiles   = {!! json_encode($geojsonFiles ?? []) !!};
    window.lokasiData     = {!! json_encode($lokasi ?? []) !!};
    window.canManageGis   = {{ Auth::check() ? 'true' : 'false' }};

    function toggleQropCheckbox(chkId) {
        var chk = document.getElementById(chkId);
        if (chk) {
            chk.checked = !chk.checked;
            var cat = chkId.replace('chkLayer', '').toLowerCase();
            if (typeof toggleCategoryLayer === 'function') {
                toggleCategoryLayer(cat, chk.checked);
            }
        }
    }
</script>
<script src="{{ asset('js/peta-map.js') }}?v={{ file_exists(public_path('js/peta-map.js')) ? filemtime(public_path('js/peta-map.js')) : time() }}"></script>
<script>
    // ============================================================
    // WIZARD NAVIGASI PANDUAN PENGGUNAAN (STEP-BY-STEP MODAL)
    // ============================================================
    $(function() {
        var panduanTabs = ['#tab-peta-link', '#tab-filter-link', '#tab-popup-link'];
        var currentStep = 0;

        function updateWizardUI(step) {
            currentStep = step;
            if (step === 0) {
                $('#btnPanduanPrev').addClass('d-none');
                $('#btnPanduanNextText').text('Berikutnya: Pencarian');
                $('#btnPanduanNext').data('action', 'next');
            } else if (step === 1) {
                $('#btnPanduanPrev').removeClass('d-none');
                $('#btnPanduanNextText').text('Berikutnya: Informasi peta');
                $('#btnPanduanNext').data('action', 'next');
            } else if (step === 2) {
                $('#btnPanduanPrev').removeClass('d-none');
                $('#btnPanduanNextText').text('Selesai');
                $('#btnPanduanNext').data('action', 'finish');
            }
        }

        $('#pills-tab-panduan a[data-toggle="pill"]').on('shown.bs.tab', function(e) {
            var targetId = $(e.target).attr('id');
            var idx = panduanTabs.indexOf('#' + targetId);
            if (idx !== -1) {
                updateWizardUI(idx);
            }
        });

        $('#btnPanduanNext').on('click', function() {
            if ($(this).data('action') === 'finish') {
                $('#modalPanduanAplikasi').modal('hide');
            } else {
                var next = currentStep + 1;
                if (next < panduanTabs.length) {
                    $(panduanTabs[next]).tab('show');
                }
            }
        });

        $('#btnPanduanPrev').on('click', function() {
            var prev = currentStep - 1;
            if (prev >= 0) {
                $(panduanTabs[prev]).tab('show');
            }
        });

        $('#modalPanduanAplikasi').on('show.bs.modal', function() {
            $(panduanTabs[0]).tab('show');
            updateWizardUI(0);
        });
    });
</script>
@endpush
