@extends('admin.layout')

@section('title', 'Uji Coba & Pratinjau Peta Spasial Admin — BWS Kalimantan I')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="text-decoration-none">Admin</a>
    <span class="mx-2 text-muted">/</span>
    <a href="{{ route('admin.kelola-gis') }}" class="text-decoration-none">Master Data</a>
    <span class="mx-2 text-muted">/</span>
    <span class="text-dark font-weight-bold">Uji Coba Peta Spasial</span>
@endsection

@push('styles')
<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    .map-page-heading {
        background: linear-gradient(115deg, #10143a 0%, #171d50 62%, #202b68 100%);
        border-color: rgba(255, 255, 255, .12);
        box-shadow: 0 10px 26px rgba(16, 20, 58, .15);
        isolation: isolate;
        margin-bottom: 10px;
        min-height: 82px;
        padding-bottom: 10px;
        padding-top: 10px;
    }
    .map-page-heading::before {
        background: linear-gradient(180deg, #fad605, #f59e0b);
        width: 5px;
    }
    .map-page-heading::after {
        position: absolute;
        z-index: -1;
        top: -94px;
        right: 8%;
        width: 250px;
        height: 250px;
        border: 1px solid rgba(255, 255, 255, .08);
        border-radius: 50%;
        background: radial-gradient(circle, rgba(59, 130, 246, .16), rgba(59, 130, 246, 0) 68%);
        content: "";
        pointer-events: none;
    }
    .map-page-heading .admin-page-heading-main,
    .map-page-heading .admin-page-heading-copy { position: relative; z-index: 1; }
    .map-page-heading .admin-page-heading-eyebrow { color: #fbbf24; }
    .map-page-heading .admin-page-heading-title { color: #fff; }
    .map-page-heading .admin-page-heading-description { color: #dbe4f4; }

    .studio-workspace {
        display: grid;
        grid-template-columns: 285px minmax(0, 1fr);
        gap: 16px;
        align-items: stretch;
    }

    @media (max-width: 991.98px) {
        .studio-workspace {
            grid-template-columns: 1fr;
        }

        .studio-sidebar {
            height: clamp(320px, 44vh, 440px);
        }

        .studio-map-area {
            height: clamp(420px, 64vh, 620px);
        }
    }

    .studio-sidebar {
        height: clamp(540px, calc(100vh - 245px), 760px);
        display: flex;
        flex-direction: column;
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .studio-sidebar-header {
        padding: 12px 12px 10px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        flex-shrink: 0;
    }

    .studio-sidebar-body {
        flex: 1;
        min-height: 0;
        overflow-y: auto;
        padding: 9px;
        background: #ffffff;
    }

    .studio-sidebar-body::-webkit-scrollbar {
        width: 4px;
    }
    .studio-sidebar-body::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 6px;
    }

    /* ── KARTU DIREKTORI PENCARIAN (RAPI, PRESISI, TIDAK MENEMPEL) ── */
    .studio-file-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        padding: 8px 10px;
        margin-bottom: 7px;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        position: relative;
        cursor: pointer;
        border-left: 3.5px solid transparent;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .studio-file-card:hover {
        border-color: #3b82f6;
        border-left-color: #1d4ed8;
        box-shadow: 0 4px 14px rgba(29, 78, 216, 0.12);
        transform: translateY(-1px);
        background: #ffffff;
    }

    .studio-file-card.is-recent-upload {
        border-color: #a7f3d0;
        background: #fafdfb;
    }

    .badge-file-new {
        background: #ecfdf5;
        color: #059669;
        border: 1px solid #6ee7b7;
        font-size: 0.58rem;
        font-weight: 800;
        padding: 1.5px 4.5px;
        border-radius: 4px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        display: inline-flex;
        align-items: center;
        line-height: 1.1;
    }

    .file-card-title {
        font-size: 0.78rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .studio-file-card:hover .file-card-title {
        color: #1d4ed8 !important;
    }

    .studio-file-card:hover .file-arrow {
        color: #1d4ed8 !important;
        transform: translateX(2px);
    }

    .file-arrow {
        transition: transform 0.2s ease, color 0.2s ease;
    }

    .studio-file-card.selected-card {
        border-color: #1d4ed8 !important;
        border-left-color: #1d4ed8 !important;
        background: #eff6ff !important;
        box-shadow: 0 0 0 2px rgba(29, 78, 216, 0.2);
    }

    .studio-file-card.selected-card .file-card-title {
        color: #1d4ed8 !important;
    }

    .file-icon-box {
        width: 26px;
        height: 26px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.72rem;
        flex-shrink: 0;
    }
    .cat-icon-baku       { background: #ecfdf5; color: #059669; }
    .cat-icon-fungsional { background: #eff6ff; color: #1d4ed8; }
    .cat-icon-potensial  { background: #fffbeb; color: #d97706; }
    .cat-icon-saluran    { background: #f0f9ff; color: #0284c7; }
    .cat-icon-bangunan   { background: #fef2f2; color: #dc2626; }
    .cat-icon-ws_kapuas  { background: #f5f3ff; color: #7c3aed; }
    .cat-icon-custom     { background: #f1f5f9; color: #475569; }

    .category-pill {
        font-size: 0.61rem;
        font-weight: 700;
        padding: 1.5px 5px;
        border-radius: 4px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .cat-baku       { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
    .cat-fungsional { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .cat-potensial  { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
    .cat-saluran    { background: #f0f9ff; color: #0284c7; border: 1px solid #bae6fd; }
    .cat-bangunan   { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
    .cat-ws_kapuas  { background: #f5f3ff; color: #7c3aed; border: 1px solid #ddd6fe; }
    .cat-custom     { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }

    .studio-map-area {
        height: clamp(540px, calc(100vh - 245px), 760px);
        display: flex;
        flex-direction: column;
        position: relative;
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .studio-map-topbar {
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        min-height: 42px;
        padding: 7px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        z-index: 10;
    }

    /* ── KPI MINI CARDS (Ringkas & Sleek) ── */
    .kpi-mini-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 9px 12px;
        display: flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
        min-height: 60px;
        height: 100%;
    }
    .kpi-mini-icon {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.82rem;
        flex-shrink: 0;
    }
    .bg-primary-light { background: #eff6ff; }
    .bg-success-light { background: #ecfdf5; }
    .bg-warning-light { background: #fffbeb; }
    .kpi-mini-label {
        font-size: 0.67rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #64748b;
        letter-spacing: 0.3px;
        line-height: 1.1;
    }
    .kpi-mini-val {
        font-size: 0.95rem;
        font-weight: 800;
        line-height: 1.2;
    }
    .kpi-mini-unit {
        font-size: 0.7rem;
        font-weight: 500;
        color: #94a3b8;
    }

    #adminPreviewMap {
        flex: 1 1 auto;
        height: auto !important;
        min-height: 0 !important;
        width: 100% !important;
        position: relative;
        background: #f8fafc;
        z-index: 1;
    }

    .nimbul-badge {
        font-size: 0.7rem;
        font-weight: 800;
        padding: 3px 8px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .nimbul-success {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #86efac;
    }
    .nimbul-muted {
        background: #f1f5f9;
        color: #64748b;
        border: 1px solid #cbd5e1;
    }

    .focus-btn {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        border-radius: 6px;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 3px 8px;
        transition: all 0.15s ease;
    }
    .focus-btn:hover {
        background: #1d4ed8;
        color: #ffffff;
        border-color: #1d4ed8;
    }

    .layer-filter-btn {
        font-size: 0.68rem;
        font-weight: 700;
        padding: 4px 8px;
        border-radius: 7px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .layer-filter-btn.active {
        background: #1d4ed8;
        color: #ffffff;
        border-color: #1d4ed8;
    }

    /* ── TAB FILTER KATEGORI (Satu baris dan dapat digulir) ── */
    .layer-filter-scroll {
        scrollbar-width: none;
        -ms-overflow-style: none;
        display: flex;
        align-items: center;
        gap: 4px;
        overflow-x: auto;
        white-space: nowrap;
        flex-wrap: nowrap;
        padding-bottom: 2px;
        scroll-behavior: smooth;
    }

    .layer-filter-scroll::-webkit-scrollbar {
        display: none;
        width: 0;
        height: 0;
    }

    /* ── SWATCH WARNA & LEGENDA PETA GIS PROFESIONAL ── */
    .layer-swatch {
        width: 14px;
        height: 14px;
        border-radius: 3px;
        display: inline-block;
        flex-shrink: 0;
        margin: 0 4px 0 2px;
        vertical-align: middle;
    }
    .swatch-baku       { background: #10b981; border: 1.5px solid #059669; }
    .swatch-fungsional { background: #3b82f6; border: 1.5px solid #1d4ed8; }
    .swatch-potensial  { background: #f59e0b; border: 1.5px solid #d97706; }
    .swatch-saluran    { height: 4px; background: #0284c7; border-radius: 2px; width: 14px; }
    .swatch-bangunan   { width: 11px; height: 11px; border-radius: 50%; background: #dc2626; border: 1.5px solid #991b1b; }

    .leaflet-legend-box {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border: 1px solid rgba(226, 232, 240, 0.9);
        border-radius: 10px;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.12);
        font-family: 'Plus Jakarta Sans', sans-serif;
        overflow: hidden;
        margin-bottom: clamp(18px, 2vh, 30px) !important;
        margin-left: clamp(16px, 1.6vw, 28px) !important;
        font-size: 10.5px;
        color: #334155;
    }
    .leaflet-legend-header {
        background: #f8fafc;
        border-bottom: 1px solid #f1f5f9;
        padding: 5px 10px;
        font-weight: 700;
        font-size: 10.5px;
        color: #0f172a;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        user-select: none;
        transition: background 0.15s ease;
    }
    .leaflet-legend-header:hover {
        background: #f1f5f9;
    }
    .leaflet-legend-body {
        padding: 5px 10px 6px;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .legend-row {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 10.5px;
        font-weight: 600;
        color: #334155;
    }

    /* ── POPUP TABEL PROPERTI LEAFLET (Persis Gambar No. 2, Skala Dinamis Zoom In/Out) ── */
    .leaflet-popup {
        margin-bottom: 5px;
    }
    .leaflet-popup-content-wrapper {
        border-radius: 12px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.2);
        border: none;
        padding: 0;
        overflow: hidden;
        transform-origin: bottom center;
        transition: transform 0.18s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .leaflet-popup-tip-container {
        transform-origin: top center;
        transition: transform 0.18s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .leaflet-popup-content {
        margin: 0 !important;
        line-height: 1.35;
        width: min(var(--popup-card-width, 280px), calc(100vw - 48px));
        min-width: min(260px, calc(100vw - 48px));
        max-width: calc(100vw - 48px);
        box-sizing: border-box;
    }
    .popup-header {
        position: relative;
        background: #1d4ed8;
        color: #ffffff;
        padding: 7px 30px 7px 11px;
        font-weight: 700;
        font-size: 12px;
        display: flex;
        align-items: center;
        gap: 6px;
        border-top-left-radius: 12px;
        border-top-right-radius: 12px;
    }
    .popup-header i {
        font-size: 13px;
        color: #ffffff;
    }
    .popup-header span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }
    .leaflet-popup-close-button {
        display: none !important;
    }
    .popup-close-btn {
        position: absolute;
        z-index: 2;
        top: 9px;
        right: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        padding: 0;
        border: 1px solid rgba(255, 255, 255, .38);
        border-radius: 50%;
        background: rgba(15, 23, 42, .2);
        color: rgba(255, 255, 255, 0.85) !important;
        font-size: 18px;
        font-weight: 600;
        line-height: 1;
        cursor: pointer;
        transition: background .15s ease, color .15s ease;
    }
    .popup-close-btn:hover {
        background: rgba(15, 23, 42, .45);
        color: #ffffff !important;
    }
    .popup-body {
        padding: 9px 13px;
        max-height: min(42vh, 360px);
        overflow-y: auto;
        overflow-x: hidden;
        overscroll-behavior: contain;
        font-size: 11px;
        background: #ffffff;
    }
    .popup-body::-webkit-scrollbar {
        width: 3.5px;
    }
    .popup-body::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 4px;
    }
    .popup-table {
        margin: 0;
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .popup-table td {
        padding: 3.5px 2px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: top;
    }
    .popup-table tr:last-child td {
        border-bottom: none;
    }
    .popup-key {
        font-weight: 700;
        color: #64748b;
        font-size: 10.5px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        width: 34%;
        vertical-align: top;
        overflow-wrap: anywhere;
    }
    .popup-val {
        color: #1e293b;
        font-weight: 500;
        font-size: 11px;
        word-break: break-word;
        overflow-wrap: anywhere;
        text-align: left;
        vertical-align: top;
    }

    /* ── STIL TOMBOL HEADER STUDIO PETA (RAPI, PRESISI, NO-WRAP) ── */
    .bws-studio-btn {
        height: 32px;
        padding: 0 12px;
        border-radius: 8px;
        font-size: 0.77rem;
        font-weight: 700;
        letter-spacing: 0.1px;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        text-decoration: none !important;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        cursor: pointer;
        line-height: 1;
        flex-shrink: 0;
    }
    .bws-studio-btn-light {
        background: #ffffff;
        color: #1e293b;
        border: 1.5px solid #cbd5e1;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
    }
    .bws-studio-btn-light:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
    }
    .bws-studio-btn-outline {
        background: #ffffff;
        color: #334155;
        border: 1.5px solid #cbd5e1;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
    }
    .bws-studio-btn-outline:hover {
        background: #f1f5f9;
        border-color: #2563eb;
        color: #2563eb;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.1);
    }
    .bws-studio-btn-primary {
        background: linear-gradient(135deg, #10143a 0%, #1e2560 100%);
        color: #ffffff !important;
        border: 1.5px solid #fad605;
        box-shadow: 0 2px 8px rgba(16, 20, 58, 0.18);
    }
    .bws-studio-btn-primary:hover {
        background: linear-gradient(135deg, #181d52 0%, #252f7a 100%);
        color: #ffffff !important;
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(16, 20, 58, 0.25), 0 0 0 3px rgba(250, 214, 5, 0.25);
    }
    .bws-studio-btn:active {
        transform: scale(0.97);
    }

    /* ── LEAFLET CONTROL: MODERN, SLEEK, UNIFIED TOOLBAR (GAMBAR 2 DIRAPIKAN) ── */
    .leaflet-bar {
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.12) !important;
        background: #ffffff !important;
        overflow: hidden !important;
        margin-top: 10px !important;
        margin-left: 10px !important;
    }

    .leaflet-bar a {
        background: #ffffff !important;
        color: #1e293b !important;
        border: none !important;
        border-bottom: 1px solid #e2e8f0 !important;
        border-radius: 0 !important;
        width: 32px !important;
        height: 32px !important;
        line-height: 32px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        transition: all 0.15s ease !important;
        text-decoration: none !important;
        margin-bottom: 0 !important;
    }

    .leaflet-bar a:last-child {
        border-bottom: none !important;
    }

    .leaflet-bar a:hover {
        background: #f1f5f9 !important;
        color: #1d4ed8 !important;
        box-shadow: none !important;
        transform: none !important;
    }

    .leaflet-control-zoom a {
        font-size: 15px !important;
        font-weight: 700 !important;
    }

    .bws-map-toolbar {
        margin-top: 8px !important;
    }

    .bws-map-btn i {
        color: #334155 !important;
        font-size: 12.5px !important;
        transition: color 0.15s ease !important;
    }

    .bws-map-btn:hover i {
        color: #1d4ed8 !important;
    }

    /* ── PANEL PILIHAN LAYER (Proporsional & Ramping) ── */
    .leaflet-layer-panel {
        background: rgba(255, 255, 255, 0.97);
        border-radius: 12px;
        box-shadow: 0 6px 22px rgba(15,23,42,0.12), 0 2px 6px rgba(15,23,42,0.06);
        padding: 0;
        min-width: 192px;
        max-width: 210px;
        font-family: 'Plus Jakarta Sans', sans-serif;
        overflow: hidden;
        border: 1px solid #e2e8f0;
    }
    /* Inset custom Leaflet controls so they stay clear of the map frame. */
    .leaflet-top.leaflet-right .leaflet-control {
        margin-top: clamp(16px, 2vh, 28px) !important;
        margin-right: clamp(16px, 1.6vw, 28px) !important;
    }
    @media (max-width: 575.98px) {
        .leaflet-top.leaflet-right .leaflet-control {
            margin-top: 14px !important;
            margin-right: 14px !important;
        }
        .leaflet-legend-box {
            margin-bottom: 16px !important;
            margin-left: 14px !important;
        }
    }
    .layer-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 11px 7px;
        border-bottom: 1px solid #f1f5f9;
    }
    .layer-panel-header h6 {
        margin: 0;
        font-size: 0.78rem;
        font-weight: 700;
        color: #1e293b;
        letter-spacing: -0.1px;
    }
    .layer-panel-hide-btn {
        font-size: 0.68rem;
        font-weight: 700;
        color: #059669;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        border-radius: 20px;
        padding: 2px 9px;
        cursor: pointer;
        transition: all 0.15s ease;
        line-height: 1.35;
    }
    .layer-panel-hide-btn:hover {
        background: #059669;
        color: #fff;
        border-color: #059669;
    }
    .layer-panel-section {
        padding: 7px 11px 6px;
        border-bottom: 1px solid #f1f5f9;
    }
    .layer-panel-section:last-child {
        border-bottom: none;
        padding-bottom: 8px;
    }
    .layer-panel-section-title {
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.1px;
        color: #059669;
        margin-bottom: 5px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        cursor: pointer;
        user-select: none;
    }
    .layer-panel-section-title .toggle-arrow {
        font-size: 0.55rem;
        transition: transform 0.2s ease;
        color: #94a3b8;
    }
    .layer-panel-section-title.collapsed .toggle-arrow {
        transform: rotate(180deg);
    }
    .layer-panel-section-body {
        display: block;
    }
    .layer-panel-radio-row,
    .layer-panel-check-row {
        display: flex;
        align-items: center;
        gap: 7px;
        padding: 2.5px 3px;
        border-radius: 6px;
        cursor: pointer;
        transition: background 0.12s ease;
        font-size: 0.74rem;
        color: #334155;
        font-weight: 500;
        margin-bottom: 1px;
    }
    .layer-panel-radio-row:hover,
    .layer-panel-check-row:hover {
        background: #f8fafc;
        color: #059669;
    }
    .layer-panel-radio-row input[type="radio"] {
        accent-color: #059669;
        width: 13px;
        height: 13px;
        cursor: pointer;
        flex-shrink: 0;
    }
    .layer-panel-check-row input[type="checkbox"] {
        accent-color: #059669;
        width: 13px;
        height: 13px;
        cursor: pointer;
        flex-shrink: 0;
        border-radius: 4px;
    }

    /* ── TOGGLE BUTTON: PILL "Pilihan layer" (Gambar 1) ── */
    .leaflet-layer-btn-toggle {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.9);
        border-radius: 10px;
        height: 32px;
        padding: 0 12px 0 10px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.12);
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        font-size: 0.78rem;
        font-weight: 700;
        color: #059669;
        white-space: nowrap;
    }
    .leaflet-layer-btn-toggle:hover {
        background: #f0fdf4;
        border-color: #86efac;
        color: #047857;
        box-shadow: 0 4px 16px rgba(5, 150, 105, 0.18);
        transform: translateY(-1px);
    }
</style>
@endpush

@section('content')
@php
    if (!function_exists('formatDirTitle')) {
        function formatDirTitle($filename, $category = '') {
            $clean = preg_replace('/\.(geojson|json|zip)$/i', '', $filename);
            $clean = preg_replace('/_+/', ' ', $clean);
            $prefix = strtolower($category);
            if ($prefix && str_starts_with(strtolower($clean), $prefix)) {
                $clean = trim(substr($clean, strlen($prefix)));
            }
            $clean = trim($clean);
            if (stripos($clean, 'overlap') !== false) {
                $clean = str_ireplace('overlap', '(Overlap)', $clean);
            }
            if ($category === 'saluran') {
                $clean = 'Saluran ' . ucwords(strtolower($clean));
            } elseif ($category === 'bangunan') {
                $clean = 'Bangunan ' . ucwords(strtolower($clean));
            } else {
                if (!preg_match('/^(dir|d\.i\.r|ws|das)/i', $clean)) {
                    $clean = 'DIR ' . $clean;
                } else {
                    $clean = preg_replace('/^(dir|d\.i\.r)\s*/i', 'DIR ', $clean);
                }
                $clean = ucwords(strtolower($clean));
            }
            $clean = preg_replace('/\bDir\b/i', 'DIR', $clean);
            $clean = preg_replace('/\bWs\b/i', 'WS', $clean);
            $clean = preg_replace('/\bDas\b/i', 'DAS', $clean);
            return $clean;
        }
    }

    $catCounts = [
        'all' => count($allFiles),
        'baku' => 0,
        'fungsional' => 0,
        'potensial' => 0,
        'saluran' => 0,
        'bangunan' => 0,
        'custom' => 0,
    ];
    foreach ($allFiles as $f) {
        $c = $f['category'] ?? 'custom';
        if (isset($catCounts[$c])) {
            $catCounts[$c]++;
        } else {
            $catCounts['custom']++;
        }
    }
@endphp
<div class="anim-fade-in">

    <section class="admin-page-heading map-page-heading" aria-labelledby="adminPageTitle">
        <div class="admin-page-heading-main">
            <div class="admin-page-heading-copy">
                <div class="admin-page-heading-eyebrow">Peta Interaktif</div>
                <h1 class="admin-page-heading-title" id="adminPageTitle">Peta Spasial Daerah Irigasi</h1>
                <p class="admin-page-heading-description">Pemantauan dan pemeriksaan data spasial jaringan irigasi kewenangan BWS Kalimantan I Pontianak.</p>
            </div>
        </div>
    </section>

    <!-- Ringkasan data spasial -->
    <div class="row" id="kpiSummaryRow" style="margin-left: -8px; margin-right: -8px; margin-bottom: 4px;">
        <div class="col-md-6 mb-2 mb-md-0" style="padding-left: 8px; padding-right: 8px;">
            <div class="kpi-mini-card">
                <div class="kpi-mini-icon text-primary bg-primary-light">
                    <i class="fas fa-map"></i>
                </div>
                <div class="min-w-0">
                    <div class="kpi-mini-label">Total Berkas Spasial</div>
                    <div class="kpi-mini-val text-dark">{{ count($allFiles) }} <span class="kpi-mini-unit">Berkas</span></div>
                </div>
            </div>
        </div>

        <div class="col-md-6" style="padding-left: 8px; padding-right: 8px;">
            <div class="kpi-mini-card">
                <div class="kpi-mini-icon text-success bg-success-light">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="min-w-0">
                    <div class="kpi-mini-label">Layer Aktif di Peta</div>
                    <div class="kpi-mini-val text-success" id="counterLayerNimbul">0 <span class="kpi-mini-unit">Aktif</span></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Wadah Studio Uji Coba: 2 Kolom Terpisah Rapi (Sidebar Pencarian + Peta) -->
    <div class="studio-workspace">

            <!-- ── PANEL KIRI: PENCARIAN & DAFTAR DATA SPASIAL ── -->
            <div class="studio-sidebar" id="studioSidebarCol">
                
                <!-- Header Panel Pencarian -->
                <div class="studio-sidebar-header">
                    <!-- 1. Search Input File -->
                    <div class="position-relative mb-2">
                        <input type="text" 
                               id="inputSearchStudio" 
                               class="form-control form-control-sm" 
                               placeholder="Cari nama DIR / file GeoJSON..." 
                               onkeyup="filterStudioFiles(this.value)"
                               style="border-radius: 8px; padding-left: 30px; padding-right: 28px; font-size: 0.77rem; height: 32px; border-color: #cbd5e1;">
                        <i class="fas fa-search position-absolute text-muted" style="left: 10px; top: 10px; font-size: 0.75rem;"></i>
                        <button type="button" id="btnClearSearch" onclick="clearStudioSearch()" class="btn btn-link btn-sm position-absolute text-muted p-0" style="right: 8px; top: 6px; display: none; text-decoration: none;" title="Hapus teks pencarian">
                            <i class="fas fa-times-circle" style="font-size: 0.85rem;"></i>
                        </button>
                    </div>

                    <!-- 2. Filter Wilayah Kabupaten & Urutan Waktu Upload (Presisi & Rapi) -->
                    <div class="d-flex align-items-center mb-2" style="gap: 6px;">
                        <select id="selectStudioKabupaten" class="custom-select custom-select-sm" style="flex: 1; font-size: 0.72rem; height: 30px; border-radius: 7px; border-color: #cbd5e1;" onchange="filterByStudioKabupaten(this.value)">
                            <option value="all" selected>Semua Wilayah</option>
                            <option value="Sambas">Kab. Sambas</option>
                            <option value="Kubu Raya">Kab. Kubu Raya</option>
                            <option value="Ketapang">Kab. Ketapang</option>
                        </select>
                        <select id="selectStudioSorting" class="custom-select custom-select-sm font-weight-bold" style="flex: 1; font-size: 0.72rem; height: 30px; border-radius: 7px; border-color: #bfdbfe; background-color: #eff6ff; color: #1d4ed8;" onchange="changeStudioSorting(this.value)">
                            <option value="newest" selected>&#9201; Terbaru</option>
                            <option value="az">Nama A&rarr;Z</option>
                            <option value="za">Nama Z&rarr;A</option>
                        </select>
                    </div>

                    <!-- 3. Filter kategori satu baris -->
                    <div class="layer-filter-scroll">
                        <button type="button" class="layer-filter-btn active" data-cat="all" onclick="filterByCategory('all', this)">Semua ({{ $catCounts['all'] }})</button>
                        <button type="button" class="layer-filter-btn" data-cat="baku" onclick="filterByCategory('baku', this)">Baku ({{ $catCounts['baku'] }})</button>
                        <button type="button" class="layer-filter-btn" data-cat="fungsional" onclick="filterByCategory('fungsional', this)">Fungsional ({{ $catCounts['fungsional'] }})</button>
                        <button type="button" class="layer-filter-btn" data-cat="potensial" onclick="filterByCategory('potensial', this)">Potensial ({{ $catCounts['potensial'] }})</button>
                        <button type="button" class="layer-filter-btn" data-cat="saluran" onclick="filterByCategory('saluran', this)">Saluran ({{ $catCounts['saluran'] }})</button>
                        <button type="button" class="layer-filter-btn" data-cat="bangunan" onclick="filterByCategory('bangunan', this)">Bangunan ({{ $catCounts['bangunan'] }})</button>
                        <button type="button" class="layer-filter-btn" data-cat="custom" onclick="filterByCategory('custom', this)">Kustom ({{ $catCounts['custom'] }})</button>
                    </div>
                </div>

                <!-- Body Panel: List Card File Interaktif (Urut Waktu Terbaru, Rapi, Berjarak Nyaman) -->
                <div class="studio-sidebar-body" id="studioFileListContainer">
                    @forelse($allFiles as $file)
                    @php
                        $cleanTitle = formatDirTitle($file['name'], $file['category']);
                        $isRecent = !empty($file['is_recent']);
                    @endphp
                    <div class="studio-file-card {{ $isRecent ? 'is-recent-upload' : '' }}" 
                         data-filename="{{ $file['name'] }}" 
                         data-title="{{ strtolower($cleanTitle) }}" 
                         data-category="{{ $file['category'] }}" 
                         data-kabupaten="{{ $file['kabupaten'] ?? 'Kalbar' }}"
                         data-timestamp="{{ $file['timestamp'] ?? 0 }}"
                         onclick="selectFileLayer('{{ $file['name'] }}', event)" 
                         title="{{ $cleanTitle }} ({{ $file['name'] }}) - Diunggah: {{ $file['date'] }}">
                        
                        <!-- Baris 1: Judul Utama, Badge Baru, Kategori Pill, Arrow -->
                        <div class="d-flex align-items-center justify-content-between mb-1" style="gap: 6px;">
                            <div class="d-flex align-items-center" style="min-width: 0; flex: 1; gap: 7px;">
                                <div class="file-icon-box cat-icon-{{ $file['category'] }} flex-shrink-0">
                                    <i class="fas fa-map-marker-alt"></i>
                                </div>
                                <div class="file-card-title text-truncate font-weight-bold" title="{{ $cleanTitle }}">
                                    {{ $cleanTitle }}
                                </div>
                            </div>
                            <div class="d-flex align-items-center flex-shrink-0" style="gap: 4px;">
                                @if($isRecent)
                                <span class="badge-file-new">BARU</span>
                                @endif
                                <span class="category-pill cat-{{ $file['category'] }}">
                                    {{ strtoupper($file['category']) }}
                                </span>
                                <i class="fas fa-chevron-right text-muted file-arrow ml-1" style="font-size: 0.62rem;"></i>
                            </div>
                        </div>

                        <!-- Baris 2: Metadata (Waktu Upload, Ukuran File, Wilayah) - 1 Baris Presisi & Rapi -->
                        <div class="d-flex align-items-center justify-content-between text-muted" style="font-size: 0.67rem; padding-left: 33px; line-height: 1.2;">
                            <div class="text-truncate mr-1" style="white-space: nowrap;">
                                <span style="color: #475569;" title="Waktu upload">
                                    <i class="far fa-clock text-primary mr-1" style="font-size: 0.65rem;"></i>{{ $file['date'] }}
                                </span>
                                @if(!empty($file['kabupaten']) && $file['kabupaten'] !== 'Kalbar')
                                <span class="mx-1 text-muted opacity-50">&bull;</span>
                                <span class="font-weight-bold text-secondary">{{ $file['kabupaten'] }}</span>
                                @endif
                            </div>
                            <div class="flex-shrink-0 font-weight-medium" style="color: #64748b; font-size: 0.66rem;">
                                {{ $file['size'] }}
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="p-4 text-center text-muted">
                        <i class="fas fa-folder-open fa-2x mb-2 text-secondary opacity-50"></i>
                        <p class="mb-0 small">Belum ada file GeoJSON di server. Silakan upload file baru.</p>
                    </div>
                    @endforelse
                </div>

                <!-- Footer Sidebar: Kontrol Paginasi Berkas Spasial (10 Data per Halaman) -->
                <div id="studioPaginationContainer" class="p-2 border-top bg-light d-flex align-items-center justify-content-between" style="border-bottom-left-radius: 10px; font-size: 0.72rem;">
                    <div id="studioPageInfo" class="text-muted font-weight-bold" style="font-size: 0.68rem;">
                        1-10 dari {{ count($allFiles) }}
                    </div>
                    <div id="studioPageButtons" class="d-flex align-items-center" style="gap: 3px;">
                        <!-- Tombol Pagination dinamis lewat JavaScript -->
                    </div>
                </div>
            </div>

            <!-- ── PANEL KANAN: STUDIO PETA LEAFLET INTERAKTIF ── -->
            <div class="studio-map-area" id="studioMapCol">

                <!-- Map Studio Topbar -->
                <div class="studio-map-topbar">
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <span class="text-muted small d-none d-sm-inline" style="font-size: 0.74rem;">Koordinat Kursor:</span>
                        <code class="px-1.5 py-0.5 rounded bg-light border text-primary small font-weight-bold" id="cursorCoordDisplay" style="font-size: 0.74rem;">
                            -0.15000, 109.85000
                        </code>
                    </div>
                </div>

                <!-- Leaflet Map Container (Mengisi Ruang Panel Secara Presisi) -->
                <div id="adminPreviewMap" style="flex: 1; min-height: 0; width: 100%; position: relative; z-index: 1;"></div>

                <!-- Notification Toast Inside Map -->
                <div id="mapStudioToast" class="position-absolute shadow-lg border" style="bottom: 20px; right: 20px; z-index: 999; background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(8px); border-radius: 10px; padding: 8px 14px; font-size: 0.78rem; display: none;">
                    <i class="fas fa-info-circle text-primary mr-2"></i>
                    <span id="mapStudioToastMsg" class="font-weight-bold text-dark"></span>
                </div>
            </div>

    </div>

</div>

<!-- MODAL UPLOAD CEPAT DI DALAM STUDIO -->
<div class="modal fade" id="modalUploadStudio" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header py-3 px-4 text-white" style="background: #1d4ed8;">
                <h5 class="modal-title font-weight-bold" style="font-size: 1.05rem;">
                    <i class="fas fa-cloud-upload-alt mr-2"></i> Upload File Geospasial Baru
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formUploadStudio" action="{{ route('admin.upload') }}" method="POST" enctype="multipart/form-data" onsubmit="handleStudioGeojsonUpload(this, event)">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-info py-2 px-3 small border-0 mb-3" style="background: #eff6ff; color: #1e40af; border-radius: 8px;">
                        <i class="fas fa-info-circle mr-1"></i> File yang diupload akan langsung tersimpan di server dan siap diverifikasi di peta ini.
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark small mb-1">Pilih Kategori Spasial:</label>
                        <select name="kategori" class="form-control form-control-sm" style="border-radius: 8px;">
                            <option value="auto">Otomatis (Sesuai nama file)</option>
                            <option value="baku">Lahan Baku</option>
                            <option value="fungsional">Lahan Fungsional</option>
                            <option value="potensial">Lahan Potensial</option>
                            <option value="saluran">Jaringan Saluran</option>
                            <option value="bangunan">Bangunan Air</option>
                            <option value="custom">Layer Kustom</option>
                        </select>
                    </div>

                    <div class="form-group mb-2">
                        <label class="font-weight-bold text-dark small mb-1">Pilih Berkas (.zip Shapefile atau .geojson):</label>
                        <input type="file" id="inputUploadStudio" name="file_geojson[]" class="form-control-file border p-2 rounded" multiple required accept=".zip,.geojson,.json" style="font-size: 0.82rem;">
                        <small class="text-muted">Mendukung Shapefile (.zip) atau GeoJSON (.geojson/.json). Maksimal 50 MB per berkas dan 500 MB isi ZIP.</small>
                    </div>
                    <div id="studioUploadStatus" class="alert alert-info py-2 px-3 small mb-0" style="display:none;border-radius:8px;"></div>
                </div>
                <div class="modal-footer py-2.5 px-4 bg-light border-top">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="border-radius: 8px;">Batal</button>
                    <button type="submit" id="btnUploadStudio" class="btn btn-primary btn-sm font-weight-bold px-4" style="border-radius: 8px; background: #1d4ed8; border: none;">
                        <i class="fas fa-cloud-upload-alt mr-1"></i> Unggah Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/gis-upload.js') }}"></script>
<!-- Leaflet & Proj4js JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/proj4js/2.9.0/proj4.js"></script>

<script>
    // Inisialisasi Peta Leaflet Studio Admin
    var defaultKalbar = [-0.15, 109.85];
    var osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        crossOrigin: true,
        attribution: '&copy; OpenStreetMap | BWS Kalimantan I'
    });

    var satLayer = L.tileLayer('https://{s}.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
        maxZoom: 20,
        subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
        crossOrigin: true,
        attribution: '&copy; Google Maps Satelit | BWS Kalimantan I'
    });

    var adminMap = L.map('adminPreviewMap', {
        center: defaultKalbar,
        zoom: 8,
        layers: [osmLayer],
        zoomControl: true
    });
    window.leafletMap = adminMap;

    // Skala Peta
    L.control.scale({ imperial: false, metric: true, position: 'bottomleft' }).addTo(adminMap);

    // ── Google Streets Layer ──
    var streetsLayer = L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
        maxZoom: 20,
        subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
        crossOrigin: true,
        attribution: '&copy; Google Maps | BWS Kalimantan I'
    });

    // ── State basemap aktif ──
    var currentBasemap = 'osm'; // 'osm' | 'streets' | 'sat'

    function switchAdminBasemap(type) {
        [osmLayer, streetsLayer, satLayer].forEach(function(l) {
            if (adminMap.hasLayer(l)) adminMap.removeLayer(l);
        });
        currentBasemap = type;
        if (type === 'sat') {
            adminMap.addLayer(satLayer);
        } else if (type === 'streets') {
            adminMap.addLayer(streetsLayer);
        } else {
            adminMap.addLayer(osmLayer);
        }
        // Update radio di panel
        var radioOsm     = document.getElementById('radioOsm');
        var radioStreets = document.getElementById('radioStreets');
        var radioSat     = document.getElementById('radioSat');
        if (radioOsm)     radioOsm.checked     = (type === 'osm');
        if (radioStreets) radioStreets.checked  = (type === 'streets');
        if (radioSat)     radioSat.checked      = (type === 'sat');
        showStudioToast('Basemap diubah ke: ' + (type === 'sat' ? 'Google Satellite' : type === 'streets' ? 'Google Streets' : 'OpenStreetMap'));
    }

    var activePreviewFileName = null;

    function isCategoryCheckedInPanel(cat) {
        var mapId = {
            'baku': 'chkCatBaku',
            'fungsional': 'chkCatFungsional',
            'potensial': 'chkCatPotensial',
            'saluran': 'chkCatSaluran',
            'bangunan': 'chkCatBangunan'
        };
        var chkId = mapId[cat];
        if (!chkId) return false;
        var el = document.getElementById(chkId);
        return el ? el.checked : false;
    }

    // Bersihkan semua layer sementara yang kategorinya TIDAK dicentang di Layer Panel
    function cleanupTemporaryPreviewLayers(exceptFileName) {
        for (var fName in layerCollection) {
            if (!layerCollection.hasOwnProperty(fName)) continue;
            if (exceptFileName && fName === exceptFileName) continue;

            var entry = layerCollection[fName];
            if (entry && entry.layer && adminMap.hasLayer(entry.layer)) {
                if (!isCategoryCheckedInPanel(entry.category)) {
                    adminMap.removeLayer(entry.layer);
                    nimbulCount = Math.max(0, nimbulCount - 1);
                }
            }
        }
        updateNimbulCounter();
    }

    function resetAdminKalbar() {
        cleanupTemporaryPreviewLayers(null);
        activePreviewFileName = null;
        document.querySelectorAll('.studio-file-card').forEach(function(c) {
            c.classList.remove('selected-card');
        });
        adminMap.closePopup();
        adminMap.flyTo(defaultKalbar, 8, { duration: 1 });
        showStudioToast('Tampilan kamera diatur ulang ke seluruh Kalimantan Barat');
    }

    // ── UNIFIED MAP TOOLS CONTROL (Home, Locate, Fullscreen dalam 1 Toolbar Rapi) ──
    var MapToolsControl = L.Control.extend({
        options: { position: 'topleft' },
        onAdd: function(map) {
            var container = L.DomUtil.create('div', 'leaflet-bar leaflet-control bws-map-toolbar');

            // 1. Tombol Home (Reset Kalbar)
            var homeBtn = L.DomUtil.create('a', 'bws-tool-btn', container);
            homeBtn.href = '#';
            homeBtn.title = 'Reset tampilan ke Kalimantan Barat';
            homeBtn.setAttribute('role', 'button');
            homeBtn.innerHTML = '<i class="fas fa-home" style="font-size:13px;color:#334155;"></i>';
            L.DomEvent.on(homeBtn, 'click', function(e) {
                L.DomEvent.preventDefault(e);
                L.DomEvent.stopPropagation(e);
                resetAdminKalbar();
            });

            // 2. Tombol Geolokasi (Lokasi Saya)
            var locBtn = L.DomUtil.create('a', 'bws-tool-btn', container);
            locBtn.href = '#';
            locBtn.title = 'Lokasi saya sekarang';
            locBtn.setAttribute('role', 'button');
            locBtn.innerHTML = '<i class="fas fa-crosshairs" style="font-size:13px;color:#334155;"></i>';
            L.DomEvent.on(locBtn, 'click', function(e) {
                L.DomEvent.preventDefault(e);
                L.DomEvent.stopPropagation(e);
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(function(pos) {
                        var ll = [pos.coords.latitude, pos.coords.longitude];
                        adminMap.flyTo(ll, 13, { duration: 1.2 });
                        L.marker(ll).addTo(adminMap).bindPopup('<b>Posisi Anda</b>').openPopup();
                        showStudioToast('Lokasi ditemukan: ' + ll[0].toFixed(5) + ', ' + ll[1].toFixed(5));
                    }, function() {
                        showStudioToast('Gagal mendapatkan lokasi. Izin lokasi mungkin diblokir.');
                    });
                } else {
                    showStudioToast('Browser tidak mendukung geolokasi.');
                }
            });

            // 3. Tombol Layar Penuh (Fullscreen)
            var fsBtn = L.DomUtil.create('a', 'bws-tool-btn', container);
            fsBtn.href = '#';
            fsBtn.title = 'Layar penuh';
            fsBtn.setAttribute('role', 'button');
            fsBtn.innerHTML = '<i class="fas fa-expand" style="font-size:12px;color:#334155;" id="fsIcon"></i>';
            var isFs = false;
            L.DomEvent.on(fsBtn, 'click', function(e) {
                L.DomEvent.preventDefault(e);
                L.DomEvent.stopPropagation(e);
                var mapEl = document.getElementById('adminPreviewMap');
                if (!isFs) {
                    if (mapEl.requestFullscreen) mapEl.requestFullscreen();
                    else if (mapEl.webkitRequestFullscreen) mapEl.webkitRequestFullscreen();
                    document.getElementById('fsIcon').className = 'fas fa-compress';
                    isFs = true;
                } else {
                    if (document.exitFullscreen) document.exitFullscreen();
                    else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
                    document.getElementById('fsIcon').className = 'fas fa-expand';
                    isFs = false;
                }
            });

            return container;
        }
    });
    new MapToolsControl().addTo(adminMap);

    // ── PANEL PILIHAN LAYER (Gambar 1 & Gambar 2: Menjadi 1 Kesatuan Toggle) ──
    var LayerPanelControl = L.Control.extend({
        options: { position: 'topright' },
        _visible: false,
        onAdd: function(map) {
            var self = this;
            var wrapper = L.DomUtil.create('div', 'leaflet-layer-wrapper');
            wrapper.style.cssText = 'position: relative;';

            // ── 1. Tombol Pill Saat Tertutup (Gambar 1) ──
            var toggleBtn = L.DomUtil.create('div', 'leaflet-layer-btn-toggle', wrapper);
            toggleBtn.id = 'btnToggleLayerPanel';
            toggleBtn.title = 'Buka Pilihan Layer';
            toggleBtn.innerHTML =
                '<i class="fas fa-layer-group" style="color:#059669;font-size:15px;"></i>' +
                '<span style="color:#059669;font-weight:700;font-size:0.86rem;letter-spacing:-0.2px;">Pilihan layer</span>';
            toggleBtn.style.display = 'inline-flex';

            // ── 2. Panel Saat Terbuka (Gambar 2) ──
            var panel = L.DomUtil.create('div', 'leaflet-layer-panel', wrapper);
            panel.id = 'adminLayerPanel';
            panel.style.cssText = 'width:248px;display:none;';

            panel.innerHTML =
                '<div class="layer-panel-header">' +
                    '<div style="display:flex;align-items:center;gap:8px;">' +
                        '<i class="fas fa-layer-group" style="color:#059669;font-size:15px;"></i>' +
                        '<h6 style="margin:0;font-size:0.9rem;font-weight:700;color:#1e293b;">Pilihan layer</h6>' +
                    '</div>' +
                    '<button type="button" class="layer-panel-hide-btn" id="btnHideLayerPanel" title="Sembunyikan Panel">Sembunyikan</button>' +
                '</div>' +
                // Peta Dasar
                '<div class="layer-panel-section">' +
                    '<div class="layer-panel-section-title" id="sectionPetaDasar" onclick="toggleLayerSection(this,\'bodyPetaDasar\')">' +
                        'Peta dasar <span class="toggle-arrow">&#9650;</span>' +
                    '</div>' +
                    '<div class="layer-panel-section-body" id="bodyPetaDasar">' +
                        '<label class="layer-panel-radio-row">' +
                            '<input type="radio" name="basemapAdmin" id="radioSat" value="sat" onchange="switchAdminBasemap(\'sat\')"> Google Satellite' +
                        '</label>' +
                        '<label class="layer-panel-radio-row">' +
                            '<input type="radio" name="basemapAdmin" id="radioStreets" value="streets" onchange="switchAdminBasemap(\'streets\')"> Google Streets' +
                        '</label>' +
                        '<label class="layer-panel-radio-row">' +
                            '<input type="radio" name="basemapAdmin" id="radioOsm" value="osm" onchange="switchAdminBasemap(\'osm\')" checked> OpenStreetMap' +
                        '</label>' +
                    '</div>' +
                '</div>' +
                // Data Spasial Irigasi
                '<div class="layer-panel-section">' +
                    '<div class="layer-panel-section-title" id="sectionDataSpasial" onclick="toggleLayerSection(this,\'bodyDataSpasial\')">' +
                        'Data Spasial Irigasi <span class="toggle-arrow">&#9650;</span>' +
                    '</div>' +
                    '<div class="layer-panel-section-body" id="bodyDataSpasial">' +
                        '<label class="layer-panel-check-row"><input type="checkbox" id="chkCatBaku" checked onchange="toggleCategoryLayer(\'baku\',this.checked)"> <span class="layer-swatch swatch-baku"></span> Lahan Baku</label>' +
                        '<label class="layer-panel-check-row"><input type="checkbox" id="chkCatFungsional" checked onchange="toggleCategoryLayer(\'fungsional\',this.checked)"> <span class="layer-swatch swatch-fungsional"></span> Lahan Fungsional</label>' +
                        '<label class="layer-panel-check-row"><input type="checkbox" id="chkCatPotensial" checked onchange="toggleCategoryLayer(\'potensial\',this.checked)"> <span class="layer-swatch swatch-potensial"></span> Lahan Potensial</label>' +
                        '<label class="layer-panel-check-row"><input type="checkbox" id="chkCatSaluran" onchange="toggleCategoryLayer(\'saluran\',this.checked)"> <span class="layer-swatch swatch-saluran"></span> Jaringan Saluran</label>' +
                        '<label class="layer-panel-check-row"><input type="checkbox" id="chkCatBangunan" onchange="toggleCategoryLayer(\'bangunan\',this.checked)"> <span class="layer-swatch swatch-bangunan"></span> Bangunan Air</label>' +
                    '</div>' +
                '</div>';

            // Stop propagasi klik agar tidak mengganggu peta
            L.DomEvent.disableClickPropagation(wrapper);
            L.DomEvent.disableScrollPropagation(wrapper);

            // Fungsi Buka Panel (Ganti tombol pill dengan kotak panel)
            function showPanel() {
                self._visible = true;
                toggleBtn.style.display = 'none';
                panel.style.display = 'block';
            }

            // Fungsi Tutup Panel (Ganti kotak panel dengan tombol pill)
            function hidePanel() {
                self._visible = false;
                panel.style.display = 'none';
                toggleBtn.style.display = 'inline-flex';
            }

            // Klik pada tombol pill untuk membuka
            L.DomEvent.on(toggleBtn, 'click', function(e) {
                L.DomEvent.preventDefault(e);
                L.DomEvent.stopPropagation(e);
                showPanel();
            });

            // Klik tombol "Sembunyikan" di header untuk menutup
            setTimeout(function() {
                var hideBtn = document.getElementById('btnHideLayerPanel');
                if (hideBtn) {
                    L.DomEvent.on(hideBtn, 'click', function(e) {
                        L.DomEvent.preventDefault(e);
                        L.DomEvent.stopPropagation(e);
                        hidePanel();
                    });
                }
            }, 100);

            return wrapper;
        }
    });
    new LayerPanelControl().addTo(adminMap);

    // ── LEGENDA SIMBOLOGI PETA (Leaflet Custom Control di Bawah Kiri) ──
    var LegendControl = L.Control.extend({
        options: { position: 'bottomleft' },
        onAdd: function(map) {
            var container = L.DomUtil.create('div', 'leaflet-legend-box');
            container.id = 'mapLegendControl';
            container.innerHTML =
                '<div class="leaflet-legend-header" onclick="toggleMapLegend(this)" title="Klik untuk melipat / membuka legenda">' +
                    '<span><i class="fas fa-th-list text-primary mr-1"></i> Legenda Peta</span>' +
                    '<span class="legend-arrow" style="font-size:9px;">&#9650;</span>' +
                '</div>' +
                '<div class="leaflet-legend-body" id="legendBodyBox">' +
                    '<div class="legend-row"><span class="layer-swatch swatch-baku"></span> Lahan Baku</div>' +
                    '<div class="legend-row"><span class="layer-swatch swatch-fungsional"></span> Lahan Fungsional</div>' +
                    '<div class="legend-row"><span class="layer-swatch swatch-potensial"></span> Lahan Potensial</div>' +
                    '<div class="legend-row"><span class="layer-swatch swatch-saluran"></span> Jaringan Saluran</div>' +
                    '<div class="legend-row"><span class="layer-swatch swatch-bangunan"></span> Bangunan Air</div>' +
                '</div>';
            L.DomEvent.disableClickPropagation(container);
            L.DomEvent.disableScrollPropagation(container);
            return container;
        }
    });
    new LegendControl().addTo(adminMap);

    function toggleMapLegend(headerEl) {
        var body = document.getElementById('legendBodyBox');
        var arrow = headerEl.querySelector('.legend-arrow');
        if (body) {
            var isHidden = body.style.display === 'none';
            body.style.display = isHidden ? 'flex' : 'none';
            if (arrow) arrow.innerHTML = isHidden ? '&#9650;' : '&#9660;';
        }
    }

    // ── Kursor Koordinat ──
    adminMap.on('mousemove', function(e) {
        var coordEl = document.getElementById('cursorCoordDisplay');
        if (coordEl) {
            coordEl.innerText = e.latlng.lat.toFixed(5) + ', ' + e.latlng.lng.toFixed(5);
        }
    });

    // ── Skala Dinamis Popup Card saat Zoom In & Zoom Out & Update Zoom Display ──
    function updatePopupScale() {
        var z = adminMap.getZoom();
        var zEl = document.getElementById('zoomLevelDisplay');
        if (zEl) zEl.innerText = z + 'x';
        var width = Math.max(280, Math.min(380, 280 + ((z - 8) * 12.5)));
        adminMap.getContainer().style.setProperty('--popup-card-width', Math.round(width) + 'px');
    }

    adminMap.on('zoom', updatePopupScale);
    adminMap.on('zoomend', function() {
        updatePopupScale();
        updateAllLayerStylesByZoom();
        if (adminMap._popup && adminMap._popup.isOpen()) adminMap._popup.update();
    });
    adminMap.on('popupopen', function() {
        setTimeout(updatePopupScale, 20);
    });
    updatePopupScale();

    // ── Toggle Section Panel Layer (expand/collapse) ──
    function toggleLayerSection(titleEl, bodyId) {
        var body = document.getElementById(bodyId);
        if (!body) return;
        var isHidden = body.style.display === 'none';
        body.style.display = isHidden ? 'block' : 'none';
        titleEl.classList.toggle('collapsed', !isHidden);
    }

    // ── Toggle Semua Layer per Kategori (dari Panel) ──
    function toggleCategoryLayer(cat, show) {
        if (layerVisibilityBeforeFileSelection) {
            adminMap.closePopup();
            restoreLayerVisibilityAfterFileSelection();
        }
        for (var fName in layerCollection) {
            if (!layerCollection.hasOwnProperty(fName)) continue;
            // Cari kategori dari fileDataList
            var fileObj = fileDataList.find(function(f) { return f.name === fName; });
            if (fileObj && fileObj.category === cat) {
                var entry = layerCollection[fName];
                if (show) {
                    if (!adminMap.hasLayer(entry.layer)) {
                        adminMap.addLayer(entry.layer);
                        nimbulCount++;
                    }
                } else {
                    if (adminMap.hasLayer(entry.layer)) {
                        adminMap.removeLayer(entry.layer);
                        nimbulCount = Math.max(0, nimbulCount - 1);
                    }
                }
                // Sync checkbox individu di sidebar
                var chkEl = document.getElementById('chk_' + hashStr(fName));
                if (chkEl) chkEl.checked = show;
                var card = document.querySelector('[data-filename="' + fName + '"]');
                if (card) {
                    if (show) card.classList.remove('inactive');
                    else card.classList.add('inactive');
                }
            }
        }
        updateNimbulCounter();
        showStudioToast((show ? 'Menampilkan' : 'Menyembunyikan') + ' layer kategori: ' + cat);
    }

    function hashStr(str) {
        var hash = 0;
        for (var i = 0; i < str.length; i++) {
            var c = str.charCodeAt(i);
            hash = ((hash << 5) - hash) + c;
            hash = hash & hash;
        }
        return 'h' + Math.abs(hash);
    }

    // Koleksi Layer Leaflet per File
    var layerCollection = {};
    var fileDataList = {!! json_encode($allFiles) !!};
    var nimbulCount = 0;
    var layerVisibilityBeforeFileSelection = null;

    function updateActiveLayerCount() {
        nimbulCount = Object.keys(layerCollection).filter(function(fileName) {
            var entry = layerCollection[fileName];
            return entry && adminMap.hasLayer(entry.layer);
        }).length;
        updateNimbulCounter();
    }

    function restoreLayerVisibilityAfterFileSelection() {
        if (!layerVisibilityBeforeFileSelection) return;
        var previousVisibility = layerVisibilityBeforeFileSelection;
        layerVisibilityBeforeFileSelection = null;
        Object.keys(previousVisibility).forEach(function(fileName) {
            var entry = layerCollection[fileName];
            if (!entry) return;
            if (previousVisibility[fileName] && !adminMap.hasLayer(entry.layer)) adminMap.addLayer(entry.layer);
            else if (!previousVisibility[fileName] && adminMap.hasLayer(entry.layer)) adminMap.removeLayer(entry.layer);
        });
        updateActiveLayerCount();
    }

    adminMap.on('popupclose', restoreLayerVisibilityAfterFileSelection);
    window._pendingHighlightFile = new URLSearchParams(window.location.search).get('highlight');

    // Palet Warna Kategori (Adaptif sesuai level Zoom agar peta dasar tetap terbaca rapi saat zoom in)
    function getCategoryStyle(category, zoom) {
        var z = (typeof zoom === 'number') ? zoom : (adminMap ? adminMap.getZoom() : 8);
        var polyFillOpacity = (z >= 15) ? 0.08 : (z >= 13) ? 0.14 : (z >= 11) ? 0.24 : 0.35;
        var polyWeight      = (z >= 15) ? 2.5  : (z >= 13) ? 2.2  : (z >= 11) ? 2.0  : 1.5;
        var saluranWeight   = (z >= 15) ? 4.0  : (z >= 12) ? 2.8  : 1.8;
        var saluranOpacity  = (z >= 15) ? 0.95 : (z >= 12) ? 0.88 : 0.75;
        var bangunanRadius  = (z >= 15) ? 8    : (z >= 12) ? 6    : 4;
        var bangunanWeight  = (z >= 15) ? 2.5  : (z >= 12) ? 2.0  : 1.5;

        switch(category) {
            case 'baku':
                return { color: '#059669', fillColor: '#10b981', fillOpacity: polyFillOpacity, weight: polyWeight };
            case 'fungsional':
                return { color: '#1d4ed8', fillColor: '#3b82f6', fillOpacity: polyFillOpacity, weight: polyWeight };
            case 'potensial':
                return { color: '#d97706', fillColor: '#f59e0b', fillOpacity: polyFillOpacity, weight: polyWeight };
            case 'saluran':
                return { color: '#0284c7', weight: saluranWeight, opacity: saluranOpacity };
            case 'bangunan':
                return { color: '#dc2626', fillColor: '#f87171', fillOpacity: 0.9, radius: bangunanRadius, weight: bangunanWeight };
            case 'ws_kapuas':
                return { color: '#7c3aed', fillColor: '#8b5cf6', fillOpacity: Math.min(0.18, polyFillOpacity), weight: 1.5 };
            default:
                return { color: '#475569', fillColor: '#94a3b8', fillOpacity: polyFillOpacity, weight: polyWeight };
        }
    }

    function updateAllLayerStylesByZoom() {
        var z = adminMap.getZoom();
        Object.keys(layerCollection).forEach(function(fname) {
            var item = layerCollection[fname];
            if (!item || !item.layer || !adminMap.hasLayer(item.layer)) return;
            var st = getCategoryStyle(item.category, z);
            if (typeof item.layer.setStyle === 'function') {
                item.layer.setStyle(st);
            }
            if (item.category === 'bangunan' && typeof item.layer.eachLayer === 'function') {
                item.layer.eachLayer(function(sub) {
                    if (typeof sub.setRadius === 'function') sub.setRadius(st.radius || 6);
                });
            }
        });
    }

    if (typeof proj4 !== 'undefined') {
        proj4.defs('EPSG:32649', '+proj=utm +zone=49 +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:32749', '+proj=utm +zone=49 +south +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:32648', '+proj=utm +zone=48 +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:32748', '+proj=utm +zone=48 +south +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:54034', '+proj=cea +lat_ts=0 +lon_0=0 +x_0=0 +y_0=0 +datum=WGS84 +units=m +no_defs');
    }

    function previewProjectCoord(x, y, wkid) {
        if (typeof x !== 'number' || typeof y !== 'number' || isNaN(x) || isNaN(y)) return [x, y];
        if (Math.abs(x) <= 180 && Math.abs(y) <= 90) return [x, y];
        try {
            var wkidStr = String(wkid || '');
            if (wkid === 54034 || wkidStr.indexOf('54034') !== -1) {
                return proj4('EPSG:54034', 'EPSG:4326', [x, y]);
            }
            if (typeof proj4 !== 'undefined') {
                if (wkid === 3857 || wkidStr.indexOf('3857') !== -1) return proj4('EPSG:3857', 'EPSG:4326', [x, y]);
                if (wkid === 32649 || wkidStr.indexOf('32649') !== -1) return proj4('EPSG:32649', 'EPSG:4326', [x, y]);
                if (wkid === 32749 || wkidStr.indexOf('32749') !== -1) return proj4('EPSG:32749', 'EPSG:4326', [x, y]);
                if (wkid && proj4.defs['EPSG:' + wkid]) return proj4('EPSG:' + wkid, 'EPSG:4326', [x, y]);
                if (x > 100000 && x < 1000000) {
                    var utmCodes = [32648, 32748, 32649, 32749];
                    for (var i = 0; i < utmCodes.length; i++) {
                        var candidate = proj4('EPSG:' + utmCodes[i], 'EPSG:4326', [x, y]);
                        if (candidate[0] >= 106 && candidate[0] <= 116 && candidate[1] >= -5 && candidate[1] <= 4) return candidate;
                    }
                }
            }
        } catch (e) {}
        if (Math.abs(x) >= 5000000 && Math.abs(x) <= 20000000 && Math.abs(y) <= 2000000) {
            return [(x / 6378137.0) * (180.0 / Math.PI), (2.0 * Math.atan(Math.exp(y / 6378137.0)) - (Math.PI / 2.0)) * (180.0 / Math.PI)];
        }
        return [x, y];
    }

    function previewTransformCoords(coords, geomType, wkid) {
        if (!coords) return coords;
        if (geomType === 'Point') return previewProjectCoord(coords[0], coords[1], wkid);
        if (geomType === 'LineString' || geomType === 'MultiPoint') return coords.map(function(c) { return previewProjectCoord(c[0], c[1], wkid); });
        if (geomType === 'Polygon' || geomType === 'MultiLineString') return coords.map(function(r) { return r.map(function(c) { return previewProjectCoord(c[0], c[1], wkid); }); });
        if (geomType === 'MultiPolygon') return coords.map(function(p) { return p.map(function(r) { return r.map(function(c) { return previewProjectCoord(c[0], c[1], wkid); }); }); });
        return coords;
    }

    function normalizePreviewGeoJson(data) {
        if (!data) return null;
        if (data.type === 'Feature') {
            data = { type: 'FeatureCollection', features: [data], crs: data.crs, spatialReference: data.spatialReference };
        } else if (data.type && data.type !== 'FeatureCollection' && data.type !== 'Feature' &&
            (data.coordinates || data.geometries)) {
            data = { type: 'FeatureCollection', features: [{ type: 'Feature', properties: {}, geometry: data }], crs: data.crs, spatialReference: data.spatialReference };
        }
        var wkid = null;
        if (data.crs && data.crs.properties && data.crs.properties.name) wkid = String(data.crs.properties.name);
        else if (data.spatialReference) wkid = data.spatialReference.wkid || data.spatialReference.latestWkid;

        var isGeoJsonFeatureCollection = data.type === 'FeatureCollection' &&
            Array.isArray(data.features) &&
            data.features.every(function(feature) {
                return feature && feature.type === 'Feature' &&
                    (feature.geometry === null ||
                        (feature.geometry && typeof feature.geometry.type === 'string' &&
                            (Array.isArray(feature.geometry.coordinates) ||
                                (feature.geometry.type === 'GeometryCollection' && Array.isArray(feature.geometry.geometries)))));
            });

        if (isGeoJsonFeatureCollection) {
            data.features.forEach(function(f) {
                if (f.geometry && f.geometry.type === 'GeometryCollection') {
                    f.geometry.geometries = f.geometry.geometries.map(function(geometry) {
                        if (!geometry || !geometry.coordinates) return geometry;
                        return { type: geometry.type, coordinates: previewTransformCoords(geometry.coordinates, geometry.type, wkid) };
                    });
                } else if (f.geometry && f.geometry.coordinates) {
                    f.geometry.coordinates = previewTransformCoords(f.geometry.coordinates, f.geometry.type, wkid);
                }
            });
            return data;
        }
        if (!data.features || !Array.isArray(data.features)) return null;

        var geomType = data.geometryType;
        var gj = { type: 'FeatureCollection', features: [] };
        data.features.forEach(function(f, idx) {
            if (!f.geometry) return;
            var geom = null;
            if (geomType === 'esriGeometryPoint' || (f.geometry.x !== undefined && f.geometry.y !== undefined)) {
                var pt = previewProjectCoord(f.geometry.x, f.geometry.y, wkid);
                geom = { type: 'Point', coordinates: [pt[0], pt[1]] };
            } else if (geomType === 'esriGeometryPolyline' || f.geometry.paths) {
                var paths = f.geometry.paths || [];
                if (paths.length === 1) geom = { type: 'LineString', coordinates: paths[0].map(function(c) { return previewProjectCoord(c[0], c[1], wkid); }) };
                else if (paths.length > 1) geom = { type: 'MultiLineString', coordinates: paths.map(function(p) { return p.map(function(c) { return previewProjectCoord(c[0], c[1], wkid); }); }) };
            } else if (geomType === 'esriGeometryPolygon' || f.geometry.rings) {
                var rings = f.geometry.rings || [];
                if (rings.length > 0) geom = { type: 'Polygon', coordinates: rings.map(function(r) { return r.map(function(c) { return previewProjectCoord(c[0], c[1], wkid); }); }) };
            }
            if (geom) {
                gj.features.push({
                    type: 'Feature',
                    id: (f.attributes && (f.attributes.FID || f.attributes.OBJECTID)) ? (f.attributes.FID || f.attributes.OBJECTID) : idx,
                    geometry: geom,
                    properties: f.attributes || {}
                });
            }
        });
        return gj;
    }

    // Memuat File GeoJSON ke Peta secara Asinkron (Mengembalikan Promise untuk antrean bertahap)
    function loadGeojsonFile(fileObj, retryCount) {
        var fileName = fileObj.name;
        var category = fileObj.category;
        retryCount = retryCount || 0;

        return fetch('/geojson-data/' + encodeURIComponent(fileName))
            .then(function(res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function(rawData) {
                var data = normalizePreviewGeoJson(rawData);
                if (!data || !data.features || data.features.length === 0) {
                    return;
                }

                var style = getCategoryStyle(category);
                var firstFeatureLayer = null;
                var samplePopupHtml = '';
                var geoLayer = L.geoJSON(data, {
                    style: function() { return style; },
                    pointToLayer: function(feature, latlng) {
                        return L.circleMarker(latlng, style);
                    },
                    onEachFeature: function(feature, layer) {
                        var props = feature.properties || {};
                        var catThemes = {
                            baku:       { bg: '#059669', label: 'LAHAN BAKU', icon: 'fa-seedling' },
                            fungsional: { bg: '#2563eb', label: 'LAHAN FUNGSIONAL', icon: 'fa-water' },
                            potensial:  { bg: '#d97706', label: 'LAHAN POTENSIAL', icon: 'fa-drafting-compass' },
                            saluran:    { bg: '#0284c7', label: 'JARINGAN SALURAN', icon: 'fa-route' },
                            bangunan:   { bg: '#dc2626', label: 'BANGUNAN AIR', icon: 'fa-archway' },
                            ws_kapuas:  { bg: '#0891b2', label: 'WS KAPUAS', icon: 'fa-tint' }
                        };
                        var theme = catThemes[category] || { bg: '#10143a', label: 'LAYER SPASIAL', icon: 'fa-layer-group' };

                        var rawCleanName = String(fileName || '')
                            .replace(/\.(json|geojson)$/i, '')
                            .replace(/^(Baku|Fungsional|Potensial|Bangunan|Saluran|WS)_/i, '')
                            .replace(/_+OVERLAP.*$/i, '')
                            .replace(/_/g, ' ')
                            .replace(/\s+/g, ' ')
                            .trim();
                        var dirVal = String(props.D_I_R || props.NAMOBJ || props.Name || props.Nomenklatu || props.Nm_Dat_Das || '').trim();
                        var cardTitle = dirVal || rawCleanName || fileName;

                        var popupHtml = '<div class="popup-header" style="background:' + theme.bg + ';display:block;padding:10px 14px;">' +
                            '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:4px;">' +
                                '<span style="font-size:0.65rem;font-weight:800;letter-spacing:0.6px;background:rgba(255,255,255,0.22);padding:2px 8px;border-radius:999px;color:#fff;"><i class="fas ' + theme.icon + '" style="margin-right:4px;"></i>' + theme.label + '</span>' +
                            '</div>' +
                            '<button type="button" class="popup-close-btn" onclick="adminMap.closePopup()" aria-label="Tutup kartu peta" title="Tutup">&times;</button>' +
                            '<div style="font-size:0.9rem;font-weight:800;color:#fff;line-height:1.25;">' + cardTitle + '</div>' +
                            '<div style="font-size:0.68rem;color:rgba(255,255,255,0.78);margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="' + fileName + '">' + fileName + '</div>' +
                        '</div>';
                        popupHtml += '<div class="popup-body"><table class="popup-table">';

                        if (category === 'saluran' || category === 'bangunan') {
                            for (var key in props) {
                                if (props.hasOwnProperty(key)) {
                                    var val = props[key];
                                    if (val !== undefined && val !== null && String(val).trim() !== '') {
                                        popupHtml += '<tr><td class="popup-key">' + key + '</td><td class="popup-val">' + val + '</td></tr>';
                                    }
                                }
                            }
                        } else {
                            var fidVal = (props.FID !== undefined && props.FID !== null && String(props.FID).trim() !== '') ? String(props.FID).trim() : '';
                            var rawLuas = props.LUAS_HA ?? props.Luas_Ha ?? props.LUAS_BAKU ?? props.Luas_Baku ?? props.LUAS ?? props.LUASAN;
                            var luasVal = (rawLuas !== undefined && rawLuas !== null && String(rawLuas).trim() !== '' && !isNaN(Number(rawLuas)))
                                ? Number(rawLuas).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' Ha'
                                : '';
                            var kewenanganVal = String(props.KEWENANGAN || props.Kewenangan || props.Kewenagan || '').trim();
                            var kabupatenVal = String(props.KABUPATEN || props.Kabupaten || '').trim();
                            var provinsiVal = String(props.PROVINSI || props.Provinsi || '').trim();

                            var coordVal = '';
                            var centerPt = null;
                            if (typeof layer.getLatLng === 'function') {
                                centerPt = layer.getLatLng();
                            } else if (typeof layer.getBounds === 'function') {
                                var lb = layer.getBounds();
                                if (lb && lb.isValid && lb.isValid()) centerPt = lb.getCenter();
                            }
                            if (centerPt && !isNaN(centerPt.lat) && !isNaN(centerPt.lng)) {
                                coordVal = centerPt.lat.toFixed(5) + ', ' + centerPt.lng.toFixed(5);
                            } else if (props.Koord_Y && props.Koord_X) {
                                coordVal = props.Koord_Y + ', ' + props.Koord_X;
                            } else if (props.Y && props.X) {
                                coordVal = props.Y + ', ' + props.X;
                            }

                            var dirDisplay = dirVal || rawCleanName;
                            if (fidVal)        popupHtml += '<tr><td class="popup-key">FID</td><td class="popup-val">' + fidVal + '</td></tr>';
                            if (dirDisplay)    popupHtml += '<tr><td class="popup-key">DIR</td><td class="popup-val"><b>' + dirDisplay + '</b></td></tr>';
                            if (luasVal)       popupHtml += '<tr><td class="popup-key">Luas (Ha)</td><td class="popup-val">' + luasVal + '</td></tr>';
                            if (kewenanganVal) popupHtml += '<tr><td class="popup-key">Kewenangan</td><td class="popup-val">' + kewenanganVal + '</td></tr>';
                            if (kabupatenVal)  popupHtml += '<tr><td class="popup-key">Kabupaten</td><td class="popup-val">' + kabupatenVal + '</td></tr>';
                            if (provinsiVal)   popupHtml += '<tr><td class="popup-key">Provinsi</td><td class="popup-val">' + provinsiVal + '</td></tr>';
                            if (coordVal)      popupHtml += '<tr><td class="popup-key">Titik Koordinat</td><td class="popup-val"><code>' + coordVal + '</code></td></tr>';
                        }

                        popupHtml += '</table></div>';
                        layer.bindPopup(popupHtml, { maxWidth: 420, minWidth: 280, autoPanPadding: [24, 24] });

                        if (!firstFeatureLayer) {
                            firstFeatureLayer = layer;
                            samplePopupHtml = popupHtml;
                        }

                        // Hover effect
                        layer.on('mouseover', function() {
                            if (typeof layer.setStyle === 'function') {
                                var curStyle = getCategoryStyle(category, adminMap.getZoom());
                                layer.setStyle({ weight: (curStyle.weight || 2) + 1.5, fillOpacity: Math.min(0.45, (curStyle.fillOpacity || 0.15) + 0.12) });
                            }
                        });
                        layer.on('mouseout', function() {
                            if (typeof layer.setStyle === 'function') {
                                layer.setStyle(getCategoryStyle(category, adminMap.getZoom()));
                            }
                        });
                    }
                });

                // Saluran dan bangunan air aktifkan manual agar peta awal tidak terlalu padat.
                var isDefaultActive = ['baku', 'fungsional', 'potensial'].indexOf(category) !== -1;
                if (isDefaultActive) {
                    if (layerVisibilityBeforeFileSelection) {
                        // Pertahankan keadaan normal saat isolasi file sedang aktif.
                        layerVisibilityBeforeFileSelection[fileName] = true;
                    } else {
                        adminMap.addLayer(geoLayer);
                        nimbulCount++;
                    }
                }

                layerCollection[fileName] = {
                    layer: geoLayer,
                    firstLayer: firstFeatureLayer,
                    popupHtml: samplePopupHtml,
                    bounds: geoLayer.getBounds(),
                    featureCount: data.features.length,
                    category: category
                };

                updateNimbulCounter();

                if (window._pendingHighlightFile && window._pendingHighlightFile === fileName) {
                    window._pendingHighlightFile = null;
                    setTimeout(function() { selectFileLayer(fileName); }, 200);
                }
            })
            .catch(function(err) {
                if (retryCount < 1) {
                    return new Promise(function(resolve) {
                        setTimeout(function() {
                            resolve(loadGeojsonFile(fileObj, retryCount + 1));
                        }, 450);
                    });
                }
                console.warn('Gagal memuat GeoJSON ' + fileName, err);
            });
    }

    function updateNimbulCounter() {
        var el = document.getElementById('counterLayerNimbul');
        if (el) {
            el.innerHTML = nimbulCount + ' <span class="text-muted" style="font-size:0.75rem;">Aktif</span>';
        }
        var elTop = document.getElementById('activeLayerTopDisplay');
        if (elTop) {
            elTop.innerText = nimbulCount;
        }
    }

    // Toggle Muncul / Sembunyikan Layer
    function toggleLayer(fileName, checked) {
        if (layerVisibilityBeforeFileSelection) {
            adminMap.closePopup();
            restoreLayerVisibilityAfterFileSelection();
        }
        var card = document.querySelector('[data-filename="' + fileName + '"]');
        if (card) {
            if (checked) card.classList.remove('inactive');
            else card.classList.add('inactive');
        }

        var entry = layerCollection[fileName];
        if (!entry) return;

        if (checked) {
            adminMap.addLayer(entry.layer);
            nimbulCount++;
        } else {
            adminMap.removeLayer(entry.layer);
            nimbulCount = Math.max(0, nimbulCount - 1);
        }
        updateNimbulCounter();
    }

    // ── KLIK FILE DI SIDEBAR (Pencarian / List): Arahkan ke peta & buka popup card (Gambar No. 2) ──
    function selectFileLayer(fileName, event) {
        var entry = layerCollection[fileName];
        if (!entry) {
            showStudioToast('Layer ' + fileName + ' sedang dimuat...');
            return;
        }

        if (layerVisibilityBeforeFileSelection) {
            adminMap.closePopup();
            restoreLayerVisibilityAfterFileSelection();
        }

        // 0. Bersihkan layer sementara sebelumnya jika kategorinya TIDAK dicentang di panel
        cleanupTemporaryPreviewLayers(fileName);
        activePreviewFileName = fileName;

        // Simpan visibilitas checkbox, lalu isolasi file terpilih agar poligon DIR kategori
        // lain dengan nama sama tidak menumpuk di atasnya.
        layerVisibilityBeforeFileSelection = {};
        Object.keys(layerCollection).forEach(function(layerFileName) {
            var layerEntry = layerCollection[layerFileName];
            layerVisibilityBeforeFileSelection[layerFileName] = adminMap.hasLayer(layerEntry.layer);
            if (layerFileName !== fileName && adminMap.hasLayer(layerEntry.layer)) {
                adminMap.removeLayer(layerEntry.layer);
            }
        });

        // 1. Jika layer belum aktif di peta, aktifkan otomatis
        if (!adminMap.hasLayer(entry.layer)) {
            adminMap.addLayer(entry.layer);
        }
        updateActiveLayerCount();

        // 2. Beri efek seleksi aktif di card sidebar
        document.querySelectorAll('.studio-file-card').forEach(function(c) {
            c.classList.remove('selected-card');
        });
        var activeCard = document.querySelector('[data-filename="' + fileName + '"]');
        if (activeCard) {
            activeCard.classList.add('selected-card');
            activeCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        // 3. Pastikan warna layer langsung sesuai kategorinya (mis. biru untuk saluran, tanpa kedip kuning)
        if (entry.layer && typeof entry.layer.setStyle === 'function') {
            entry.layer.setStyle(getCategoryStyle(entry.category || 'baku'));
        }

        // 4. Arahkan peta langsung ke koordinat file tersebut secara proporsional & akurat
        if (entry.bounds && entry.bounds.isValid()) {
            var isSinglePoint = (entry.featureCount === 1) || 
                                (entry.bounds.getNorthEast().lat === entry.bounds.getSouthWest().lat && 
                                 entry.bounds.getNorthEast().lng === entry.bounds.getSouthWest().lng);
            if (isSinglePoint) {
                adminMap.flyTo(entry.bounds.getCenter(), 14, { duration: 0.5 });
            } else {
                // Tampilkan seluruh sebaran titik atau poligon secara proporsional di layar
                adminMap.fitBounds(entry.bounds, { padding: [60, 60], maxZoom: 13, duration: 0.5 });
            }
        }

        // 5. Buka popup card di posisi fitur setelah kamera selesai bergerak
        setTimeout(function() {
            var targetLayer = entry.firstLayer;
            if (!targetLayer && entry.layer && entry.layer.eachLayer) {
                entry.layer.eachLayer(function(l) {
                    if (!targetLayer) targetLayer = l;
                });
            }
            if (targetLayer && typeof targetLayer.openPopup === 'function') {
                targetLayer.openPopup();
            } else if (entry.bounds && entry.bounds.isValid() && entry.popupHtml) {
                adminMap.openPopup(entry.popupHtml, entry.bounds.getCenter());
            }
            updatePopupScale();
        }, 550);

        showStudioToast('Menampilkan data spasial: ' + fileName);
    }

    // Kompatibilitas fungsi fokus
    function focusLayer(fileName) {
        selectFileLayer(fileName);
    }

    // ── SISTEM PAGINASI & FILTER DIREKTORI BERKAS SPASIAL (10 Data per Halaman) ──
    var studioCurrentPage = 1;
    var studioPageSize = 10;
    var studioFilteredCards = [];
    var studioCurrentKabupaten = 'all';
    var studioCurrentSort = 'newest';

    function filterByStudioKabupaten(kab) {
        studioCurrentKabupaten = kab;
        studioCurrentPage = 1;
        updateStudioPagination();
    }

    function changeStudioSorting(sortVal) {
        studioCurrentSort = sortVal;
        studioCurrentPage = 1;
        updateStudioPagination();
    }

    function updateStudioPagination() {
        var container = document.getElementById('studioFileListContainer');
        var cards = Array.from(document.querySelectorAll('.studio-file-card'));
        var activeCatBtn = document.querySelector('.layer-filter-btn.active');
        var currentCat = activeCatBtn ? (activeCatBtn.getAttribute('data-cat') || 'all') : 'all';
        var keyword = (document.getElementById('inputSearchStudio') ? document.getElementById('inputSearchStudio').value : '').toLowerCase().trim();

        // 1. Filter Berdasarkan Keyword, Kategori, dan Kabupaten
        studioFilteredCards = cards.filter(function(card) {
            var title = (card.getAttribute('data-title') || '').toLowerCase();
            var fName = (card.getAttribute('data-filename') || '').toLowerCase();
            var cCat = card.getAttribute('data-category') || '';
            var cKab = card.getAttribute('data-kabupaten') || 'Kalbar';

            var matchesKey = (!keyword || fName.includes(keyword) || title.includes(keyword));
            var matchesCat = (currentCat === 'all' || cCat === currentCat);
            var matchesKab = (studioCurrentKabupaten === 'all' || cKab === studioCurrentKabupaten);

            return matchesKey && matchesCat && matchesKab;
        });

        // 2. Pengurutan Dinamis: Default 'newest' (Jam Upload Paling Baru di Urutan No. 1)
        studioFilteredCards.sort(function(a, b) {
            if (studioCurrentSort === 'newest') {
                var timeA = parseInt(a.getAttribute('data-timestamp') || '0', 10);
                var timeB = parseInt(b.getAttribute('data-timestamp') || '0', 10);
                return timeB - timeA; // Jam & tanggal paling baru berada di paling atas
            } else if (studioCurrentSort === 'az') {
                var titleA = (a.getAttribute('data-title') || '').toLowerCase();
                var titleB = (b.getAttribute('data-title') || '').toLowerCase();
                return titleA.localeCompare(titleB);
            } else if (studioCurrentSort === 'za') {
                var titleA = (a.getAttribute('data-title') || '').toLowerCase();
                var titleB = (b.getAttribute('data-title') || '').toLowerCase();
                return titleB.localeCompare(titleA);
            }
            return 0;
        });

        // Susun ulang posisi elemen fisik di DOM sesuai urutan hasil sort
        if (container) {
            studioFilteredCards.forEach(function(c) {
                container.appendChild(c);
            });
        }

        var totalItems = studioFilteredCards.length;
        var totalPages = Math.ceil(totalItems / studioPageSize) || 1;
        if (studioCurrentPage > totalPages) studioCurrentPage = totalPages;
        if (studioCurrentPage < 1) studioCurrentPage = 1;

        // Sembunyikan semua card terlebih dahulu
        cards.forEach(function(c) { c.style.display = 'none'; });

        // Tampilkan hanya berkas pada halaman aktif
        var startIdx = (studioCurrentPage - 1) * studioPageSize;
        var endIdx = Math.min(startIdx + studioPageSize, totalItems);

        for (var i = startIdx; i < endIdx; i++) {
            if (studioFilteredCards[i]) {
                studioFilteredCards[i].style.display = '';
            }
        }

        // Update Counter Badge Berkas
        var badge = document.getElementById('searchCountBadge');
        if (badge) {
            badge.innerText = totalItems + ' Berkas';
            badge.className = keyword ? 'badge badge-primary px-2 py-1' : 'badge badge-light border text-muted px-2 py-1';
        }

        // Update Info Teks Paginasi
        var infoEl = document.getElementById('studioPageInfo');
        if (infoEl) {
            if (totalItems === 0) {
                infoEl.innerText = '0 dari 0 berkas';
            } else {
                infoEl.innerText = (startIdx + 1) + '-' + endIdx + ' dari ' + totalItems;
            }
        }

        // Render Tombol Navigasi Paginasi
        var btnContainer = document.getElementById('studioPageButtons');
        if (btnContainer) {
            var html = '';
            var prevDisabled = (studioCurrentPage === 1);
            html += '<button type="button" class="btn btn-xs ' + (prevDisabled ? 'btn-light text-muted border-0' : 'btn-outline-primary') + ' py-0 px-1.5" style="font-size:0.68rem; height:24px; min-width:24px; border-radius:5px;" onclick="gotoStudioPage(' + (studioCurrentPage - 1) + ')" ' + (prevDisabled ? 'disabled' : '') + ' title="Halaman Sebelumnya"><i class="fas fa-chevron-left"></i></button>';

            var maxButtons = 5;
            var startPage = Math.max(1, studioCurrentPage - 2);
            var endPage = Math.min(totalPages, startPage + maxButtons - 1);
            if (endPage - startPage < maxButtons - 1) {
                startPage = Math.max(1, endPage - maxButtons + 1);
            }

            for (var p = startPage; p <= endPage; p++) {
                var isCurrent = (p === studioCurrentPage);
                html += '<button type="button" class="btn btn-xs ' + (isCurrent ? 'btn-primary shadow-xs' : 'btn-light border') + ' py-0 px-2 font-weight-bold" style="font-size:0.68rem; height:24px; min-width:24px; border-radius:5px;' + (isCurrent ? 'background:#1d4ed8; border-color:#1d4ed8;' : '') + '" onclick="gotoStudioPage(' + p + ')">' + p + '</button>';
            }

            var nextDisabled = (studioCurrentPage === totalPages);
            html += '<button type="button" class="btn btn-xs ' + (nextDisabled ? 'btn-light text-muted border-0' : 'btn-outline-primary') + ' py-0 px-1.5" style="font-size:0.68rem; height:24px; min-width:24px; border-radius:5px;" onclick="gotoStudioPage(' + (studioCurrentPage + 1) + ')" ' + (nextDisabled ? 'disabled' : '') + ' title="Halaman Selanjutnya"><i class="fas fa-chevron-right"></i></button>';

            btnContainer.innerHTML = html;
        }
    }

    function gotoStudioPage(p) {
        studioCurrentPage = p;
        updateStudioPagination();
        var list = document.getElementById('studioFileListContainer');
        if (list) list.scrollTop = 0;
    }

    // Filter Pencarian Teks Dinamis
    function filterStudioFiles(q) {
        var keyword = q.toLowerCase().trim();
        var clearBtn = document.getElementById('btnClearSearch');
        if (clearBtn) clearBtn.style.display = keyword ? 'block' : 'none';

        studioCurrentPage = 1;
        updateStudioPagination();

        // Jika ada layer preview sementara (kategori tidak dicentang di panel) dan user mencari kata kunci baru yang tidak cocok, bersihkan
        if (activePreviewFileName && keyword) {
            var activeCard = document.querySelector('[data-filename="' + activePreviewFileName + '"]');
            var cardTitle = activeCard ? (activeCard.getAttribute('data-title') || '').toLowerCase() : '';
            var cardFname = activePreviewFileName.toLowerCase();
            if (!cardTitle.includes(keyword) && !cardFname.includes(keyword)) {
                var prevEntry = layerCollection[activePreviewFileName];
                if (prevEntry && !isCategoryCheckedInPanel(prevEntry.category)) {
                    cleanupTemporaryPreviewLayers(null);
                    activePreviewFileName = null;
                    if (activeCard) activeCard.classList.remove('selected-card');
                    adminMap.closePopup();
                }
            }
        }
    }

    // Tombol Hapus / Reset Pencarian
    function clearStudioSearch() {
        var input = document.getElementById('inputSearchStudio');
        if (input) {
            input.value = '';
            filterStudioFiles('');
            input.focus();
        }
        cleanupTemporaryPreviewLayers(null);
        activePreviewFileName = null;
        document.querySelectorAll('.studio-file-card').forEach(function(c) {
            c.classList.remove('selected-card');
        });
        adminMap.closePopup();
    }

    // Filter Kategori Tab
    function filterByCategory(cat, btnEl) {
        var buttons = document.querySelectorAll('.layer-filter-btn');
        buttons.forEach(function(b) { b.classList.remove('active'); });
        btnEl.classList.add('active');
        btnEl.setAttribute('data-cat', cat);

        studioCurrentPage = 1;
        updateStudioPagination();
    }

    function showStudioToast(msg) {
        var toast = document.getElementById('mapStudioToast');
        var toastMsg = document.getElementById('mapStudioToastMsg');
        if (toast && toastMsg) {
            toastMsg.innerText = msg;
            toast.style.display = 'block';
            clearTimeout(window._toastTimer);
            window._toastTimer = setTimeout(function() {
                toast.style.display = 'none';
            }, 3500);
        }
    }

    // Helper MD5 Sederhana untuk ID Elemen
    function md5(string) {
        var hash = 0;
        for (var i = 0; i < string.length; i++) {
            var char = string.charCodeAt(i);
            hash = ((hash << 5) - hash) + char;
            hash = hash & hash;
        }
        return 'h' + Math.abs(hash);
    }

    // Inisialisasi dan Memuat Seluruh Data Spasial saat Halaman Siap
    function initStudioMap() {
        updateStudioPagination();
        if (!adminMap) return;
        adminMap.invalidateSize();
        setTimeout(function() {
            if (adminMap) adminMap.invalidateSize();
        }, 200);
        setTimeout(function() {
            if (adminMap) adminMap.invalidateSize();
        }, 600);
        if (Array.isArray(fileDataList) && fileDataList.length > 0) {
            // Prioritaskan kategori 'baku' terlebih dahulu, lalu muat bertahap 2 file per giliran agar aman di hosting InfinityFree
            var sortedQueue = fileDataList.slice().sort(function(a, b) {
                if (a.category === 'baku' && b.category !== 'baku') return -1;
                if (a.category !== 'baku' && b.category === 'baku') return 1;
                return 0;
            });
            var qIdx = 0;
            var completedCount = 0;
            var concurrency = 2;
            function fitInitialSpatialLayers() {
                if (window._pendingHighlightFile || activePreviewFileName) return;

                var bounds = L.latLngBounds();
                Object.keys(layerCollection).forEach(function(fileName) {
                    var entry = layerCollection[fileName];
                    if (entry && ['baku', 'fungsional', 'potensial', 'saluran', 'bangunan'].indexOf(entry.category) !== -1 &&
                        adminMap.hasLayer(entry.layer) && entry.bounds && entry.bounds.isValid()) {
                        bounds.extend(entry.bounds);
                    }
                });

                if (bounds.isValid()) {
                    adminMap.fitBounds(bounds, { padding: [50, 50], maxZoom: 10 });
                }
            }
            function runNextInQueue() {
                if (qIdx >= sortedQueue.length) return;
                var item = sortedQueue[qIdx++];
                Promise.resolve(loadGeojsonFile(item, 0)).finally(function() {
                    completedCount++;
                    if (completedCount === sortedQueue.length) fitInitialSpatialLayers();
                    runNextInQueue();
                });
            }
            for (var c = 0; c < Math.min(concurrency, sortedQueue.length); c++) {
                runNextInQueue();
            }
        }
    }

    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        setTimeout(initStudioMap, 150);
    } else {
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(initStudioMap, 150);
        });
    }

    // Tangani perubahan ukuran jendela (responsif)
    window.addEventListener('resize', function() {
        if (adminMap) adminMap.invalidateSize();
    });

    async function handleStudioGeojsonUpload(form, event) {
        event.preventDefault();
        var input = document.getElementById('inputUploadStudio');
        var button = document.getElementById('btnUploadStudio');
        var status = document.getElementById('studioUploadStatus');
        var files = Array.prototype.slice.call(input.files || []);

        if (files.length === 0) {
            status.className = 'alert alert-danger py-2 px-3 small mb-0';
            status.textContent = 'Pilih setidaknya satu berkas untuk diunggah.';
            status.style.display = 'block';
            return;
        }

        button.disabled = true;
        status.className = 'alert alert-info py-2 px-3 small mb-0';
        status.style.display = 'block';

        try {
            var result = await window.uploadGeojsonInBatches(
                form.action,
                form.querySelector('input[name="_token"]').value,
                form.querySelector('select[name="kategori"]').value,
                files.map(function(file) { return { file: file, name: file.name }; }),
                function(batch, totalBatches) {
                    status.textContent = 'Mengunggah kelompok ' + batch + ' dari ' + totalBatches + '...';
                }
            );

            if (result.pending) {
                status.className = 'alert alert-warning py-2 px-3 small mb-0';
                status.textContent = result.message || (result.submitted.length + ' berkas menunggu verifikasi Superadmin.');
                var submissionsLink = document.createElement('a');
                submissionsLink.href = '{{ route("admin.submissions.index") }}';
                submissionsLink.className = 'alert-link ml-1';
                submissionsLink.textContent = 'Lihat status pengiriman';
                status.appendChild(submissionsLink);
                button.disabled = false;
                return;
            }

            if (result.uploaded.length === 0 && result.skipped.length > 0) {
                status.className = 'alert alert-info py-2 px-3 small mb-0';
                status.textContent = result.message || (result.skipped.length + ' file duplikat dilewati; tidak ada file baru.');
                button.disabled = false;
                return;
            }

            if (result.uploaded.length === 0) {
                throw new Error(result.message || 'Server tidak mengaktifkan satu pun berkas yang dikirim.');
            }

            var previewUrl = '{{ route("admin.preview-peta") }}' +
                '?highlight=' + encodeURIComponent(result.uploaded[0]);
            status.className = 'alert alert-success py-2 px-3 small mb-0';
            status.textContent = result.message || (result.uploaded.length + ' berkas berhasil aktif.');
            var previewLink = document.createElement('a');
            previewLink.href = previewUrl;
            previewLink.className = 'alert-link ml-1';
            previewLink.textContent = 'Buka peta';
            status.appendChild(previewLink);
            button.disabled = false;
        } catch (error) {
            status.className = 'alert alert-danger py-2 px-3 small mb-0';
            status.textContent = error.message || 'Unggahan gagal diproses oleh server.';
            button.disabled = false;
        }
    }
</script>
@endpush

