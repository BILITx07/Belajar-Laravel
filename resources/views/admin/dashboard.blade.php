@extends('admin.layout')

@section('title', 'Dashboard Eksekutif WebGIS — BWS Kalimantan I')

@push('styles')
<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    /* ── STIL KARTU STATISTIK EKSEKUTIF BERSIH & MEWAH (MINIMALIS SOFT CARD) ── */
    .siperisda-card {
        background: #ffffff;
        border-radius: 22px;
        color: #1e293b;
        position: relative;
        overflow: hidden;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
        border: 1px solid #e7e5df;
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 126px;
    }

    .siperisda-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        border-color: #cbd5e1;
        background: #ffffff;
    }

    .siperisda-body {
        padding: 16px 18px 12px;
        position: relative;
        z-index: 2;
    }

    .siperisda-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 8px;
    }

    .siperisda-icon-box {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #f1f5f9;
        color: #334155;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
        transition: transform 0.2s ease;
    }

    .siperisda-card:hover .siperisda-icon-box {
        transform: scale(1.08);
    }

    .siperisda-value {
        font-size: 1.75rem;
        font-weight: 800;
        line-height: 1.15;
        letter-spacing: -0.5px;
        color: #0f172a;
        margin-bottom: 2px;
    }

    .siperisda-unit {
        font-size: 0.82rem;
        font-weight: 600;
        color: #64748b;
        margin-left: 3px;
    }

    .siperisda-label {
        font-size: 0.78rem;
        font-weight: 600;
        letter-spacing: 0.2px;
        color: #64748b;
    }

    .siperisda-footer {
        background: #f8fafc;
        border-top: 1px solid #f1f5f9;
        padding: 7px 18px;
        font-size: 0.73rem;
        font-weight: 600;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: space-between;
        z-index: 2;
    }

    .siperisda-footer i {
        font-size: 0.75rem;
        color: #94a3b8;
        transition: transform 0.2s ease;
    }

    .siperisda-card:hover .siperisda-footer i {
        transform: translateX(2px);
        color: #10143a;
    }

    /* ── STIL KARTU GRAFIK & KONTEN ── */
    .dashboard-panel-card {
        background: #ffffff;
        border-radius: 22px;
        border: 1px solid #e7e5df;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
        overflow: hidden;
        margin-bottom: 24px;
    }

    .panel-card-header {
        padding: 16px 20px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #ffffff;
    }

    .panel-card-title {
        font-size: 0.98rem;
        font-weight: 700;
        color: #1e293b;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .panel-card-body {
        padding: 20px;
    }

    /* Map Dashboard Preview */
    #map-preview {
        height: 380px;
        width: 100%;
        border-radius: 8px;
        z-index: 10;
    }

    /* Region focus button */
    .btn-focus-pill {
        border-radius: 20px;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 4px 12px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        transition: all 0.2s;
    }

    .btn-focus-pill:hover,
    .btn-focus-pill.active {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }

    /* ── TOMBOL AKSI CEPAT BUKA PETA SPASIAL (HEADER DASHBOARD) ── */
    .bws-header-map-btn {
        background: linear-gradient(135deg, #10143a 0%, #1e2560 100%);
        color: #ffffff !important;
        border: 1.5px solid #fad605;
        border-radius: 20px;
        padding: 6px 16px 6px 14px;
        height: 38px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.82rem;
        letter-spacing: 0.2px;
        text-decoration: none !important;
        box-shadow: 0 4px 14px rgba(16, 20, 58, 0.18), inset 0 1px 0 rgba(255, 255, 255, 0.15);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        cursor: pointer;
    }
    .bws-header-map-btn:hover {
        background: linear-gradient(135deg, #181d52 0%, #252f7a 100%);
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(16, 20, 58, 0.26), 0 0 0 3px rgba(250, 214, 5, 0.25);
        border-color: #fad605;
        color: #ffffff !important;
    }
    .bws-header-map-btn:active {
        transform: scale(0.98);
    }
    .bws-map-btn-icon {
        color: #fad605;
        font-size: 0.95rem;
        filter: drop-shadow(0 1px 2px rgba(0,0,0,0.3));
    }
    .bws-map-btn-badge {
        background: rgba(250, 214, 5, 0.18);
        color: #fad605;
        border: 1px solid rgba(250, 214, 5, 0.4);
        padding: 2px 7px;
        border-radius: 10px;
        font-size: 0.65rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .bws-map-btn-arrow {
        font-size: 0.72rem;
        color: rgba(255, 255, 255, 0.75);
        transition: transform 0.2s ease;
    }
    .bws-header-map-btn:hover .bws-map-btn-arrow {
        transform: translateX(3px);
        color: #ffffff;
    }

    .dashboard-intro {
        margin-bottom: 18px;
    }

    .dashboard-page .admin-main-container {
        margin: 0 auto;
        max-width: 1600px;
        padding: 24px clamp(20px, 3vw, 48px) 40px;
        width: 100%;
    }

    .dashboard-page .bws-topbar-primary {
        border-bottom: 1px solid #e8edf4;
        height: 84px;
        min-height: 84px;
        padding: 0 24px;
    }

    .dashboard-page #adminLiveClockBadge,
    .dashboard-page .bws-topbar-primary .bws-action-icon[title="Layar Penuh"] {
        display: none !important;
    }

    .dashboard-page .anim-fade-in {
        display: flex;
        flex-direction: column;
    }

    .dashboard-page .dashboard-intro { order: 1; }
    .dashboard-page .dashboard-banner { order: 2; }
    .dashboard-page .dashboard-primary-metrics { order: 3; }
    .dashboard-page .dashboard-map-row { order: 4; }
    .dashboard-page .dashboard-table-panel { order: 5; }
    .dashboard-page .dashboard-analytics-row { order: 6; }

    @media (min-width: 992px) {
        .dashboard-page .bws-sidebar {
            width: 285px;
        }

        .dashboard-page .admin-main-body {
            margin-left: 285px;
        }

        .dashboard-page .bws-sidebar-collapsed .bws-sidebar {
            width: 72px;
        }

        .dashboard-page .bws-sidebar-collapsed .admin-main-body {
            margin-left: 72px;
        }
    }

    .dashboard-eyebrow {
        color: #64748b;
        font-size: 0.68rem;
        font-weight: 800;
        letter-spacing: 1.15px;
        margin-bottom: 6px;
    }

    .dashboard-intro h1 {
        color: #0f172a;
        font-size: clamp(1.35rem, 2vw, 1.65rem);
        font-weight: 800;
        letter-spacing: -0.5px;
        margin: 0;
    }

    .dashboard-primary-metrics .col-xl-3 {
        margin-bottom: 14px;
    }

    .dashboard-primary-metrics .siperisda-card {
        min-height: 112px;
    }

    .dashboard-section-row {
        margin-bottom: 16px;
    }

    .dashboard-panel-card {
        border-radius: 14px;
        box-shadow: 0 3px 14px rgba(15, 23, 42, 0.045);
    }

    .dashboard-panel-card .panel-card-header {
        min-height: 62px;
        padding: 14px 18px;
    }

    .dashboard-panel-card .panel-card-title {
        color: #0f172a;
        font-size: 0.88rem;
    }

    .dashboard-map-panel #map-preview {
        height: 355px;
        border-radius: 10px;
    }

    .dashboard-donut-panel .panel-card-body {
        padding: 14px 17px;
    }

    .dashboard-donut-panel .dashboard-donut-chart {
        height: 205px;
        position: relative;
        width: 100%;
    }

    .dashboard-secondary-metrics {
        align-items: center;
        background: #f8fafc;
        border: 1px solid #edf1f5;
        border-radius: 9px;
        display: flex;
        justify-content: space-between;
        margin-top: 12px;
        padding: 10px 12px;
    }

    .dashboard-secondary-metrics span {
        color: #64748b;
        display: block;
        font-size: 0.65rem;
    }

    .dashboard-secondary-metrics strong {
        color: #0f172a;
        display: block;
        font-size: 0.86rem;
        margin-top: 2px;
    }

    .dashboard-secondary-metrics a {
        color: #1d4ed8;
        font-size: 0.68rem;
        font-weight: 700;
    }

    .dashboard-activity-list {
        max-height: 350px;
        overflow-y: auto;
    }

    .dashboard-table-panel .dir-pagination-footer {
        align-items: center;
        display: flex;
        gap: 14px !important;
        justify-content: flex-end !important;
        min-height: 50px;
        padding: 9px 18px !important;
    }

    .dashboard-table-panel #dirTablePageInfo {
        font-size: 0.72rem !important;
        margin: 0;
        white-space: nowrap;
    }

    .dashboard-table-panel #dirTablePaginationButtons {
        gap: 4px !important;
    }

    .dashboard-table-panel #dirTablePaginationButtons > button {
        align-items: center;
        border-radius: 8px !important;
        display: inline-flex;
        height: 30px !important;
        justify-content: center;
        margin: 0;
        min-width: 30px !important;
        padding: 0 !important;
        width: 30px !important;
    }

    @media (max-width: 767.98px) {
        .dashboard-page .admin-main-container {
            padding: 20px 16px 32px;
        }

        .dashboard-page .bws-topbar-primary {
            padding: 0 14px;
        }

        .dashboard-page .bws-topbar-breadcrumb {
            font-size: 0.65rem;
        }

        .dashboard-map-panel #map-preview {
            height: 300px;
        }
    }

    @media (max-width: 575.98px) {
        .dashboard-table-panel .dir-pagination-footer {
            flex-direction: column;
            gap: 8px !important;
            justify-content: center !important;
            padding: 10px 12px !important;
        }
    }
</style>
@endpush

@section('content')
<div class="anim-fade-in">
    <div class="dashboard-intro d-flex flex-column flex-md-row align-items-md-center justify-content-between" style="gap: 12px;">
        <div>
            <div class="dashboard-eyebrow">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</div>
            <h1>Selamat datang, {{ Auth::user()->name }}</h1>
            <p class="text-muted small mb-0 mt-1">Ringkasan kondisi daerah irigasi dan data spasial Kalimantan Barat.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
            <a href="{{ route('admin.export-rekap') }}" class="btn btn-sm font-weight-bold shadow-sm" style="background:#ffffff;color:#10143a;border:1px solid #cbd5e1;border-radius:10px;padding:8px 14px;">
                <i class="fas fa-file-excel text-success mr-1"></i> Ekspor Rekap Data
            </a>
            <a href="{{ Auth::user()->isSuperAdmin() ? route('admin.kelola-gis') : route('admin.submissions.index') }}" class="btn btn-sm font-weight-bold text-white shadow-sm" style="background:#10143a;border-radius:10px;padding:8px 14px;">
                <i class="fas {{ Auth::user()->isSuperAdmin() ? 'fa-layer-group' : 'fa-cloud-upload-alt' }} text-warning mr-1"></i>
                {{ Auth::user()->isSuperAdmin() ? 'Kelola Data GIS' : 'Upload & Status File' }}
            </a>
        </div>
    </div>

    <!-- Flash Alerts -->
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius: 10px; border-left: 4px solid #10b981;">
        <div class="d-flex align-items-center">
            <i class="fas fa-check-circle mr-2 text-success fa-lg"></i>
            <div><strong>Berhasil!</strong> {{ session('success') }}</div>
        </div>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius: 10px; border-left: 4px solid #ef4444;">
        <div class="d-flex align-items-center">
            <i class="fas fa-exclamation-triangle mr-2 text-danger fa-lg"></i>
            <div><strong>Gagal!</strong> {{ session('error') }}</div>
        </div>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    @endif

    <section class="dashboard-banner" aria-label="Ringkasan kondisi data">
        <div class="dashboard-banner-copy">
            <span class="dashboard-banner-badge">DATA SPASIAL TERHUBUNG</span>
            <h2>Kondisi irigasi Kalimantan Barat</h2>
            <p>Pantau cakupan data dan sebaran daerah irigasi dari satu tampilan.</p>
        </div>
        <div class="dashboard-banner-meta">
            <span>Cakupan wilayah</span>
            <strong>{{ count($lokasi) }} Daerah Irigasi</strong>
        </div>
    </section>

    @if(!Auth::user()->isSuperAdmin() && !empty($mySubmissionStats))
    <!-- Ringkasan Pengajuan Saya (Khusus Staff Admin) -->
    <div class="dashboard-panel-card mb-4" style="order: 2;">
        <div class="panel-card-header flex-wrap" style="gap: 10px;">
            <div>
                <h5 class="panel-card-title"><i class="fas fa-paper-plane text-primary"></i> Ringkasan Pengajuan File Saya</h5>
                <small class="text-muted" style="font-size: 0.72rem;">Pantau status berkas spasial yang Anda ajukan ke Superadmin.</small>
            </div>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <a href="{{ route('admin.submissions.index', ['tab' => 'active_files']) }}" class="btn btn-sm btn-outline-secondary font-weight-bold" style="border-radius:8px;font-size:0.76rem;">
                    <i class="fas fa-folder-open mr-1"></i> Lihat File Aktif
                </a>
                <a href="{{ route('admin.submissions.index') }}" class="btn btn-sm font-weight-bold text-white" style="background:#10143a;border-radius:8px;font-size:0.76rem;">
                    <i class="fas fa-cloud-upload-alt text-warning mr-1"></i> Kelola Pengajuan
                </a>
            </div>
        </div>
        <div class="panel-card-body p-3">
            <div class="row text-center">
                <div class="col-4">
                    <div class="p-2 rounded" style="background:#fffbeb;">
                        <div class="font-weight-bold text-warning" style="font-size:1.35rem;">{{ $mySubmissionStats['pending'] }}</div>
                        <div class="small font-weight-bold text-muted">Menunggu Review</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-2 rounded" style="background:#ecfdf5;">
                        <div class="font-weight-bold text-success" style="font-size:1.35rem;">{{ $mySubmissionStats['approved'] }}</div>
                        <div class="small font-weight-bold text-muted">Disetujui</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-2 rounded" style="background:#fef2f2;">
                        <div class="font-weight-bold text-danger" style="font-size:1.35rem;">{{ $mySubmissionStats['rejected'] }}</div>
                        <div class="small font-weight-bold text-muted">Ditolak</div>
                    </div>
                </div>
            </div>
            @if(!empty($mySubmissionStats['latest_rejected']))
            <div class="mt-3 p-2 px-3 rounded d-flex flex-wrap align-items-center justify-content-between" style="background:#fef2f2;border:1px solid #fecaca;gap:8px;font-size:0.8rem;">
                <div class="text-danger">
                    <i class="fas fa-exclamation-circle mr-1"></i>
                    <strong>Ditolak terbaru ({{ $mySubmissionStats['latest_rejected']->original_name }}):</strong>
                    {{ $mySubmissionStats['latest_rejected']->rejection_reason }}
                </div>
                <a href="{{ route('admin.submissions.index', ['status' => 'rejected']) }}" class="btn btn-xs btn-danger font-weight-bold" style="border-radius:6px;padding:3px 10px;font-size:0.73rem;">
                    Upload Revisi
                </a>
            </div>
            @endif
        </div>
    </div>
    @endif

    <!-- Metrik utama -->
    <div class="row dashboard-primary-metrics">
        <div class="col-xl-3 col-md-6 col-6">
            <a href="{{ Auth::user()->isSuperAdmin() ? route('admin.kelola-gis') : route('admin.submissions.index') }}" class="text-decoration-none text-reset d-block h-100" title="{{ Auth::user()->isSuperAdmin() ? 'Klik untuk Kelola & Upload File Spasial' : 'Klik untuk Ajukan File Spasial Baru' }}">
                <div class="siperisda-card h-100">
                    <div class="siperisda-body">
                        <div class="siperisda-card-top">
                            <span class="siperisda-label">Total Spasial</span>
                            <div class="siperisda-icon-box">
                                <i class="fas fa-layer-group"></i>
                            </div>
                        </div>
                        <div class="siperisda-value">{{ $stats['total_files'] ?? count($geojsonFiles) }}</div>
                    </div>
                    <div class="siperisda-footer">
                        <span>File GeoJSON &amp; SHP</span>
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-xl-3 col-md-6 col-6">
            <div class="siperisda-card h-100">
                <div class="siperisda-body">
                    <div class="siperisda-card-top">
                        <span class="siperisda-label">Lahan Baku</span>
                        <div class="siperisda-icon-box">
                            <i class="fas fa-vector-square"></i>
                        </div>
                    </div>
                    <div class="siperisda-value">{{ str_replace(' Ha', '', $statistik['total_luas_baku'] ?? '24.500') }}<span class="siperisda-unit">Ha</span></div>
                </div>
                <div class="siperisda-footer">
                    <span>Siap Tanam (DIR)</span>
                    <i class="fas fa-check-circle text-success"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-6">
            <div class="siperisda-card h-100">
                <div class="siperisda-body">
                    <div class="siperisda-card-top">
                        <span class="siperisda-label">Lahan Fungsional</span>
                        <div class="siperisda-icon-box">
                            <i class="fas fa-water"></i>
                        </div>
                    </div>
                    <div class="siperisda-value">{{ str_replace(' Ha', '', $statistik['total_luas_fung'] ?? '18.200') }}<span class="siperisda-unit">Ha</span></div>
                </div>
                <div class="siperisda-footer">
                    <span>Teraliri Air Irigasi</span>
                    <i class="fas fa-tint text-primary"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 col-6">
            <div class="siperisda-card h-100">
                <div class="siperisda-body">
                    <div class="siperisda-card-top">
                        <span class="siperisda-label">Daerah Irigasi</span>
                        <div class="siperisda-icon-box">
                            <i class="fas fa-map-marked-alt"></i>
                        </div>
                    </div>
                    <div class="siperisda-value">{{ $statistik['total_dir'] ?? 14 }}<span class="siperisda-unit">DIR</span></div>
                </div>
                <div class="siperisda-footer">
                    <span>Kewenangan BWSK I</span>
                    <i class="fas fa-landmark text-warning"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row dashboard-section-row dashboard-map-row">
        <div class="col-xl-8 col-lg-7 mb-3 mb-lg-0">
            <div class="dashboard-panel-card dashboard-map-panel h-100 mb-0">
                <div class="panel-card-header flex-wrap" style="gap: 10px;">
                    <div>
                        <h5 class="panel-card-title"><i class="fas fa-map text-success"></i> Sebaran Spasial Daerah Irigasi</h5>
                        <small class="text-muted" style="font-size: 0.7rem;">Pilih wilayah untuk melihat lokasi pada peta.</small>
                    </div>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                        <button type="button" class="btn-focus-pill" onclick="panToRegion(-1.8, 110.0, 8, this)">Ketapang</button>
                        <button type="button" class="btn-focus-pill" onclick="panToRegion(-0.4, 109.5, 9, this)">Kubu Raya</button>
                        <button type="button" class="btn-focus-pill" onclick="panToRegion(1.3, 109.3, 9, this)">Sambas</button>
                        <button type="button" class="btn-focus-pill active" onclick="panToRegion(0.0, 109.8, 7, this)">Semua</button>
                    </div>
                </div>
                <div class="panel-card-body p-2">
                    <div id="map-preview"></div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-lg-5">
            <div class="dashboard-panel-card dashboard-donut-panel h-100 mb-0">
                <div class="panel-card-header">
                    <div>
                        <h5 class="panel-card-title"><i class="fas fa-chart-pie text-warning"></i> Komposisi Layer</h5>
                        <small class="text-muted" style="font-size: 0.7rem;">Distribusi data spasial terdaftar</small>
                    </div>
                    <span class="badge badge-light border text-muted px-2 py-1 small">{{ $stats['total_files'] ?? count($geojsonFiles) }} File</span>
                </div>
                <div class="panel-card-body">
                    <div class="dashboard-donut-chart"><canvas id="chartKategoriGIS"></canvas></div>
                    <div class="row no-gutters text-muted border-top pt-2" style="font-size: 0.7rem;">
                        <div class="col-6 mb-1"><span class="badge badge-dot mr-1" style="background:#059669;width:8px;height:8px;display:inline-block;border-radius:50%;"></span> Baku: <strong>{{ $stats['categories']['baku'] ?? 0 }}</strong></div>
                        <div class="col-6 mb-1"><span class="badge badge-dot mr-1" style="background:#1d4ed8;width:8px;height:8px;display:inline-block;border-radius:50%;"></span> Fungsional: <strong>{{ $stats['categories']['fungsional'] ?? 0 }}</strong></div>
                        <div class="col-6 mb-1"><span class="badge badge-dot mr-1" style="background:#f59e0b;width:8px;height:8px;display:inline-block;border-radius:50%;"></span> Potensial: <strong>{{ $stats['categories']['potensial'] ?? 0 }}</strong></div>
                        <div class="col-6 mb-1"><span class="badge badge-dot mr-1" style="background:#0284c7;width:8px;height:8px;display:inline-block;border-radius:50%;"></span> Saluran: <strong>{{ $stats['categories']['saluran'] ?? 0 }}</strong></div>
                        <div class="col-6 mb-1"><span class="badge badge-dot mr-1" style="background:#0d9488;width:8px;height:8px;display:inline-block;border-radius:50%;"></span> Bangunan: <strong>{{ $stats['categories']['bangunan'] ?? 0 }}</strong></div>
                        <div class="col-6 mb-1"><span class="badge badge-dot mr-1" style="background:#64748b;width:8px;height:8px;display:inline-block;border-radius:50%;"></span> WS Kapuas: <strong>{{ $stats['categories']['ws_kapuas'] ?? 0 }}</strong></div>
                    </div>
                    <div class="dashboard-secondary-metrics">
                        <div><span>Infrastruktur</span><strong>{{ ($stats['categories']['saluran'] ?? 0) + ($stats['categories']['bangunan'] ?? 0) }} objek</strong></div>
                        <div class="text-right">
                            <span>Petugas</span>
                            @if(Auth::check() && Auth::user()->isSuperAdmin())
                                <a href="{{ route('users.index') }}">{{ $totalUsers ?? 0 }} akun · Kelola</a>
                            @else
                                <strong>{{ $totalUsers ?? 0 }} akun</strong>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row dashboard-section-row dashboard-analytics-row">
        <div class="{{ Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->role === 'superadmin') ? 'col-xl-7 col-lg-6' : 'col-12' }} mb-3 mb-lg-0">
            <div class="dashboard-panel-card h-100 mb-0">
                <div class="panel-card-header">
                    <div>
                        <h5 class="panel-card-title"><i class="fas fa-chart-bar text-primary"></i> Luas Baku, Fungsional &amp; Potensial per Kabupaten</h5>
                        <small class="text-muted" style="font-size: 0.7rem;">Luas potensial dihitung dari properti Luas_Ha pada file GeoJSON potensial.</small>
                    </div>
                    <span class="badge badge-light border text-muted px-2 py-1 small">Hektare</span>
                </div>
                <div class="panel-card-body">
                    <div style="position: relative; height: 250px; width: 100%;"><canvas id="chartLuasPerKabupaten"></canvas></div>
                    <div class="d-flex align-items-center justify-content-center mt-2 pt-2 border-top flex-wrap" style="gap: 16px; font-size: 0.7rem;">
                        <span class="d-flex align-items-center"><span style="width:10px;height:10px;background:#10b981;border-radius:3px;display:inline-block;margin-right:6px;"></span> Lahan Baku</span>
                        <span class="d-flex align-items-center"><span style="width:10px;height:10px;background:#2563eb;border-radius:3px;display:inline-block;margin-right:6px;"></span> Lahan Fungsional</span>
                        <span class="d-flex align-items-center"><span style="width:10px;height:10px;background:#f59e0b;border-radius:3px;display:inline-block;margin-right:6px;"></span> Lahan Potensial (GeoJSON)</span>
                    </div>
                </div>
            </div>
        </div>

        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->role === 'superadmin'))
        <div class="col-xl-5 col-lg-6">
            <div class="dashboard-panel-card h-100 mb-0">
                <div class="panel-card-header">
                    <div>
                        <h5 class="panel-card-title"><i class="fas fa-history text-info"></i> Aktivitas Terbaru</h5>
                        <small class="text-muted" style="font-size: 0.7rem;">Catatan aktivitas petugas sistem</small>
                    </div>
                    <a href="{{ route('admin.activity-logs') }}" class="small font-weight-bold text-primary">Semua log &raquo;</a>
                </div>
                <div class="panel-card-body p-0 dashboard-activity-list">
                    <div class="list-group list-group-flush" style="font-size: 0.8rem;">
                        @forelse($recentActivities as $act)
                            @php
                                $badgeStyle = match($act['action'] ?? 'update') {
                                    'upload' => ['bg' => '#ecfdf5', 'color' => '#059669', 'icon' => 'fa-cloud-upload-alt', 'label' => 'Upload'],
                                    'delete' => ['bg' => '#fef2f2', 'color' => '#dc2626', 'icon' => 'fa-trash-alt', 'label' => 'Hapus'],
                                    'rename' => ['bg' => '#fffbeb', 'color' => '#d97706', 'icon' => 'fa-pen', 'label' => 'Ubah'],
                                    default  => ['bg' => '#eff6ff', 'color' => '#2563eb', 'icon' => 'fa-database', 'label' => 'Update']
                                };
                            @endphp
                            <div class="list-group-item d-flex align-items-start px-3 py-3 border-bottom">
                                <div class="rounded-circle d-flex align-items-center justify-content-center mr-3 flex-shrink-0 mt-1" style="width:32px;height:32px;background:{{ $badgeStyle['bg'] }};color:{{ $badgeStyle['color'] }};font-size:13px;">
                                    <i class="fas {{ $badgeStyle['icon'] }}"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <span class="font-weight-bold text-dark" style="font-size:0.8rem;">{{ $act['user'] ?? 'Petugas' }}</span>
                                        <span class="badge font-weight-bold px-2 py-1" style="background:{{ $badgeStyle['bg'] }};color:{{ $badgeStyle['color'] }};font-size:0.65rem;border-radius:6px;">{{ $badgeStyle['label'] }}</span>
                                    </div>
                                    <div class="text-secondary small mb-1" style="line-height:1.35;font-size:0.75rem;">{{ $act['description'] ?? '-' }}</div>
                                    <div class="text-muted" style="font-size:0.68rem;"><i class="far fa-clock mr-1"></i>{{ \Carbon\Carbon::parse($act['time'])->locale('id')->diffForHumans() }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="p-4 text-center text-muted small"><i class="fas fa-check-circle text-success mr-1"></i> Belum ada aktivitas tercatat.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- ═══ 4. TABEL REKAPITULASI EKSEKUTIF DAERAH IRIGASI (STANDAR BWS KALIMANTAN I) ═══ -->
    <div class="dashboard-panel-card dashboard-table-panel">
        <div class="panel-card-header d-flex flex-column flex-sm-row justify-content-between align-items-sm-center" style="gap: 12px;">
            <div>
                <h5 class="panel-card-title mb-1">
                    <i class="fas fa-chart-line text-primary"></i>
                    <span>Rekapitulasi Eksekutif Daerah Irigasi (DIR) BWS Kalimantan I</span>
                </h5>
                <small class="text-muted" style="font-size: 0.78rem;">
                    Inventarisasi luasan baku, fungsional, dan status operasional di Kalimantan Barat dari data spasial GeoJSON terverifikasi
                </small>
            </div>
            <div class="d-inline-flex align-items-center flex-shrink-0" style="gap: 6px; padding: 4px 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 9999px;">
                <label for="dirTablePageSize" class="text-muted font-weight-bold mb-0" style="font-size: 0.74rem;">Tampilkan</label>
                <select id="dirTablePageSize" class="custom-select custom-select-sm border-0 bg-transparent font-weight-bold text-dark" style="width: 56px; font-size: 0.76rem; height: 26px; padding: 0 18px 0 6px; cursor: pointer; box-shadow: none;" onchange="changeDirTablePageSize(this.value)">
                    <option value="5">5</option>
                    <option value="10" selected>10</option>
                    <option value="25">25</option>
                </select>
                <span class="text-muted" style="font-size: 0.74rem;">entri</span>
            </div>
        </div>
        <div class="p-3 p-md-4">
            <div class="table-responsive" style="border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff; overflow-x: auto;">
                <table class="table table-hover align-middle mb-0" id="rekapDirTable" style="font-size: 0.85rem;">
                    <thead style="background: #f8fafc; color: #475569; font-weight: 700; border-bottom: 2px solid #e2e8f0;">
                        <tr>
                            <th width="5%" class="text-center border-top-0">No.</th>
                            <th width="8%" class="text-center border-top-0">Kode</th>
                            <th width="31%" class="border-top-0">Nama Daerah Irigasi (DIR)</th>
                            <th width="16%" class="border-top-0">Wilayah Kabupaten</th>
                            <th width="14%" class="text-right border-top-0">Luas Baku</th>
                            <th width="14%" class="text-right border-top-0">Luas Fungsional</th>
                            <th width="12%" class="text-center border-top-0">Status</th>
                        </tr>
                    </thead>
                <tbody id="rekapDirTableBody">
                    @php
                        $sumBaku = 0;
                        $sumFung = 0;
                    @endphp
                    @forelse($lokasi as $idx => $item)
                        @php
                            $baku = (float) ($item['luas_baku'] ?? 0);
                            $fung = (float) ($item['luas_fung'] ?? 0);
                            $sumBaku += $baku;
                            $sumFung += $fung;

                            $kabBadgeStyle = match($item['kabupaten'] ?? '') {
                                'Sambas'    => ['bg' => '#eff6ff', 'color' => '#1d4ed8', 'border' => '#bfdbfe'],
                                'Kubu Raya' => ['bg' => '#fef2f2', 'color' => '#dc2626', 'border' => '#fecaca'],
                                'Ketapang'  => ['bg' => '#f0fdf4', 'color' => '#15803d', 'border' => '#bbf7d0'],
                                default     => ['bg' => '#f8fafc', 'color' => '#475569', 'border' => '#e2e8f0']
                            };
                        @endphp
                        <tr class="rekap-dir-row">
                            <td class="text-center text-muted font-weight-bold">{{ $idx + 1 }}</td>
                            <td class="text-center">
                                <span class="badge badge-light border text-monospace font-weight-bold text-dark px-1.5 py-1" style="font-size: 0.72rem; border-radius: 5px;">
                                    {{ $item['kode'] ?? 'DIR' }}
                                </span>
                            </td>
                            <td>
                                <div class="font-weight-bold text-dark" style="font-size: 0.86rem;">
                                    {{ $item['nama'] ?? '-' }}
                                </div>
                                <span class="text-muted small" style="font-size: 0.72rem;">
                                    <i class="fas fa-map-pin text-danger mr-1"></i>{{ number_format($item['lat'] ?? 0, 4) }}, {{ number_format($item['lng'] ?? 0, 4) }}
                                </span>
                            </td>
                            <td>
                                <span class="badge font-weight-bold px-2 py-1" style="background: {{ $kabBadgeStyle['bg'] }}; color: {{ $kabBadgeStyle['color'] }}; border: 1px solid {{ $kabBadgeStyle['border'] }}; border-radius: 6px; font-size: 0.73rem;">
                                    Kab. {{ $item['kabupaten'] ?? '-' }}
                                </span>
                            </td>
                            <td class="text-right font-weight-bold text-dark">
                                {{ number_format($baku, 0, ',', '.') }} <span class="text-muted font-weight-normal small">Ha</span>
                            </td>
                            <td class="text-right font-weight-bold" style="color: #059669;">
                                {{ number_format($fung, 0, ',', '.') }} <span class="text-muted font-weight-normal small">Ha</span>
                            </td>
                            <td class="text-center">
                                <span class="badge badge-success px-2 py-1 font-weight-bold shadow-xs" style="font-size: 0.7rem; border-radius: 6px;">
                                    <i class="fas fa-check-circle mr-1"></i> Aktif Terairi
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Belum ada data daerah irigasi terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($lokasi) > 0)
                <tfoot style="background: #f8fafc; font-weight: 800; border-top: 2px solid #cbd5e1; color: #0f172a;">
                    <tr>
                        <td colspan="4" class="text-uppercase" style="letter-spacing: 0.2px; font-size: 0.76rem;">
                            <i class="fas fa-calculator text-primary mr-1"></i> Total Keseluruhan ({{ count($lokasi) }} Daerah Irigasi Kewenangan BWS Kalimantan I)
                        </td>
                        <td class="text-right" style="font-size: 0.9rem;">
                            {{ number_format($sumBaku, 0, ',', '.') }} Ha
                        </td>
                        <td class="text-right text-success" style="font-size: 0.9rem;">
                            {{ number_format($sumFung, 0, ',', '.') }} Ha
                        </td>
                        <td class="text-center text-muted small">
                            Tercatat di SISDA
                        </td>
                    </tr>
                </tfoot>
                @endif
            </table>
            </div>
        </div>

        <!-- Footer Paginasi Tabel Rekapitulasi (5 atau 10 Data per Halaman) -->
        <div class="panel-card-footer dir-pagination-footer px-3 py-2.5 bg-light border-top d-flex flex-column flex-sm-row align-items-center justify-content-between" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px; gap: 10px;">
            <div id="dirTablePageInfo" class="text-muted font-weight-bold" style="font-size: 0.76rem;">
                Menampilkan 1-10 dari {{ count($lokasi) }} data DIR
            </div>
            <div id="dirTablePaginationButtons" class="d-flex align-items-center" style="gap: 4px;">
                <!-- Tombol Navigasi Halaman -->
            </div>
        </div>
    </div>

</div>

@endsection

@push('scripts')
<!-- Leaflet JS & Chart.js -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<script>

    // ═══ INISIALISASI CHART 1: SEBARAN LUAS PER KABUPATEN (BAR CHART) ═══
    @php
        $kabLabels = array_keys($chartKabupaten ?? ['Sambas' => [], 'Kubu Raya' => [], 'Ketapang' => []]);
        $dataBaku = [];
        $dataFung = [];
        $dataPotensial = [];
        foreach ($kabLabels as $k) {
            $dataBaku[] = $chartKabupaten[$k]['baku'] ?? 0;
            $dataFung[] = $chartKabupaten[$k]['fungsional'] ?? 0;
            $dataPotensial[] = $chartKabupaten[$k]['potensial'] ?? 0;
        }
    @endphp

    var ctxBar = document.getElementById('chartLuasPerKabupaten').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: {!! json_encode($kabLabels) !!},
            datasets: [
                {
                    label: 'Luas Baku (Ha)',
                    data: {!! json_encode($dataBaku) !!},
                    backgroundColor: '#10b981',
                    borderRadius: 6,
                    borderSkipped: false,
                    barPercentage: 0.6,
                    categoryPercentage: 0.7
                },
                {
                    label: 'Luas Fungsional (Ha)',
                    data: {!! json_encode($dataFung) !!},
                    backgroundColor: '#2563eb',
                    borderRadius: 6,
                    borderSkipped: false,
                    barPercentage: 0.6,
                    categoryPercentage: 0.7
                },
                {
                    label: 'Luas Potensial dari GeoJSON (Ha)',
                    data: {!! json_encode($dataPotensial) !!},
                    backgroundColor: '#f59e0b',
                    borderRadius: 6,
                    borderSkipped: false,
                    barPercentage: 0.6,
                    categoryPercentage: 0.7
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1e293b',
                    padding: 10,
                    cornerRadius: 8,
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': ' + context.parsed.y.toLocaleString('id-ID') + ' Ha';
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { font: { family: "'Plus Jakarta Sans', sans-serif", weight: 'bold' } }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        callback: function(value) { return value.toLocaleString('id-ID') + ' Ha'; }
                    }
                }
            }
        }
    });

    // ═══ INISIALISASI CHART 2: KOMPOSISI LAYER SPASIAL (DOUGHNUT CHART) ═══
    var ctxDonut = document.getElementById('chartKategoriGIS').getContext('2d');
    new Chart(ctxDonut, {
        type: 'doughnut',
        data: {
            labels: ['DIR Baku', 'DIR Fungsional', 'DIR Potensial', 'Jaringan Saluran', 'Bangunan Air', 'WS Kapuas'],
            datasets: [{
                data: [
                    {{ $stats['categories']['baku'] ?? 8 }},
                    {{ $stats['categories']['fungsional'] ?? 14 }},
                    {{ $stats['categories']['potensial'] ?? 5 }},
                    {{ $stats['categories']['saluran'] ?? 16 }},
                    {{ $stats['categories']['bangunan'] ?? 12 }},
                    {{ $stats['categories']['ws_kapuas'] ?? 2 }}
                ],
                backgroundColor: [
                    '#059669',
                    '#1d4ed8',
                    '#f59e0b',
                    '#0284c7',
                    '#0d9488',
                    '#64748b'
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1e293b',
                    padding: 10,
                    cornerRadius: 8,
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ' + context.parsed + ' File Spasial';
                        }
                    }
                }
            }
        }
    });

    // ═══ INISIALISASI PREVIEW PETA RINGKAS LEAFLET ═══
    var previewMap = L.map('map-preview', {
        zoomControl: true,
        attributionControl: false
    }).setView([0.0, 109.8], 7);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18
    }).addTo(previewMap);

    // Titik Pos Irigasi dari Data Aktual BWS
    var lokasiPoints = {!! json_encode($lokasi) !!};
    var markersLayer = L.layerGroup().addTo(previewMap);

    lokasiPoints.forEach(function(item) {
        if (item.lat && item.lng) {
            var marker = L.circleMarker([item.lat, item.lng], {
                radius: 7,
                fillColor: item.warna || '#2563eb',
                color: '#ffffff',
                weight: 2,
                opacity: 1,
                fillOpacity: 0.9
            });

            marker.bindPopup(
                '<div style="font-family:\'Plus Jakarta Sans\',sans-serif; min-width:180px;">' +
                    '<div style="font-weight:700; color:#1e293b; font-size:13px; margin-bottom:4px;">' + item.nama + '</div>' +
                    '<div style="font-size:11px; color:#64748b;">Wilayah: ' + item.kabupaten + '</div>' +
                    '<div style="font-size:11px; color:#059669; font-weight:600; margin-top:2px;">Luas Baku: ' + (item.luas_baku || 0).toLocaleString('id-ID') + ' Ha</div>' +
                    '<div style="font-size:11px; color:#2563eb; font-weight:600;">Luas Fungsional: ' + (item.luas_fung || 0).toLocaleString('id-ID') + ' Ha</div>' +
                '</div>'
            );
            markersLayer.addLayer(marker);
        }
    });

    function panToRegion(lat, lng, zoom, btn) {
        previewMap.flyTo([lat, lng], zoom, { duration: 1.2 });
        document.querySelectorAll('.btn-focus-pill').forEach(function(el) {
            el.classList.remove('active');
        });
        if (btn) btn.classList.add('active');
    }

    // ═══ SISTEM PAGINASI TABEL REKAPITULASI EKSEKUTIF DAERAH IRIGASI (DIR) ═══
    var dirTableCurrentPage = 1;
    var dirTablePageSize = 10;

    function renderDirTablePagination() {
        var rows = Array.from(document.querySelectorAll('#rekapDirTableBody tr.rekap-dir-row'));
        var totalRows = rows.length;
        if (totalRows === 0) return;

        var totalPages = Math.ceil(totalRows / dirTablePageSize) || 1;
        if (dirTableCurrentPage > totalPages) dirTableCurrentPage = totalPages;
        if (dirTableCurrentPage < 1) dirTableCurrentPage = 1;

        var startIdx = (dirTableCurrentPage - 1) * dirTablePageSize;
        var endIdx = Math.min(startIdx + dirTablePageSize, totalRows);

        rows.forEach(function(row, idx) {
            if (idx >= startIdx && idx < endIdx) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });

        // Update teks informasi baris
        var infoEl = document.getElementById('dirTablePageInfo');
        if (infoEl) {
            infoEl.innerText = 'Menampilkan ' + (startIdx + 1) + '-' + endIdx + ' dari ' + totalRows + ' data DIR';
        }

        // Render tombol navigasi halaman
        var btnContainer = document.getElementById('dirTablePaginationButtons');
        if (btnContainer) {
            var html = '';
            var prevDisabled = (dirTableCurrentPage === 1);
            html += '<button type="button" class="btn btn-xs ' + (prevDisabled ? 'btn-light text-muted border-0' : 'btn-outline-primary') + ' py-0 px-2 font-weight-bold" style="font-size:0.72rem; height:28px; min-width:28px; border-radius:6px;" onclick="gotoDirTablePage(' + (dirTableCurrentPage - 1) + ')" ' + (prevDisabled ? 'disabled' : '') + ' title="Halaman Sebelumnya"><i class="fas fa-chevron-left"></i></button>';

            for (var p = 1; p <= totalPages; p++) {
                var isCur = (p === dirTableCurrentPage);
                html += '<button type="button" class="btn btn-xs ' + (isCur ? 'btn-primary shadow-xs' : 'btn-light border') + ' py-0 px-2.5 font-weight-bold" style="font-size:0.72rem; height:28px; min-width:28px; border-radius:6px;' + (isCur ? 'background:#1d4ed8; border-color:#1d4ed8;' : '') + '" onclick="gotoDirTablePage(' + p + ')">' + p + '</button>';
            }

            var nextDisabled = (dirTableCurrentPage === totalPages);
            html += '<button type="button" class="btn btn-xs ' + (nextDisabled ? 'btn-light text-muted border-0' : 'btn-outline-primary') + ' py-0 px-2 font-weight-bold" style="font-size:0.72rem; height:28px; min-width:28px; border-radius:6px;" onclick="gotoDirTablePage(' + (dirTableCurrentPage + 1) + ')" ' + (nextDisabled ? 'disabled' : '') + ' title="Halaman Selanjutnya"><i class="fas fa-chevron-right"></i></button>';

            btnContainer.innerHTML = html;
        }
    }

    function gotoDirTablePage(p) {
        dirTableCurrentPage = p;
        renderDirTablePagination();
    }

    function changeDirTablePageSize(size) {
        dirTablePageSize = parseInt(size, 10) || 10;
        dirTableCurrentPage = 1;
        renderDirTablePagination();
    }

    // Inisialisasi paginasi tabel saat dokumen selesai dimuat
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        renderDirTablePagination();
    } else {
        document.addEventListener('DOMContentLoaded', function() {
            renderDirTablePagination();
        });
    }
</script>
@endpush
