@extends('admin.layout')

@section('title', 'Input Data Manual — SIPDIRA Spasial')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.css" />
<style>
    .manual-header-card {
        background: linear-gradient(135deg, #10143a 0%, #1c2262 100%);
        color: #fff;
        border-radius: 16px;
        padding: 20px 24px;
        margin-bottom: 20px;
        box-shadow: 0 8px 24px rgba(16, 20, 58, 0.14);
    }
    .manual-type-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 14px;
    }
    .manual-type-tab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 16px;
        border-radius: 10px;
        font-size: 0.86rem;
        font-weight: 700;
        text-decoration: none !important;
        background: rgba(255, 255, 255, 0.12);
        color: #e2e8f0 !important;
        border: 1px solid rgba(255, 255, 255, 0.16);
        transition: all 0.2s ease;
    }
    .manual-type-tab:hover {
        background: rgba(255, 255, 255, 0.22);
        color: #fff !important;
    }
    .manual-type-tab.active {
        background: #fad605;
        color: #10143a !important;
        border-color: #fad605;
        box-shadow: 0 4px 12px rgba(250, 214, 5, 0.3);
    }
    .manual-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .manual-card-header {
        padding: 16px 20px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #f8fafc;
    }
    .manual-card-header h6 {
        margin: 0;
        font-weight: 800;
        color: #10143a;
        font-size: 0.95rem;
    }
    .manual-card-body {
        padding: 20px;
    }
    .form-label-bws {
        font-size: 0.8rem;
        font-weight: 700;
        color: #334155;
        margin-bottom: 5px;
        display: block;
    }
    .form-control-bws {
        border-radius: 10px;
        border: 1.5px solid #cbd5e1;
        font-size: 0.875rem;
        padding: 9px 12px;
        height: auto;
        color: #0f172a;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .form-control-bws:focus {
        border-color: #1c2262;
        box-shadow: 0 0 0 3px rgba(28, 34, 98, 0.12);
    }
    .map-wrap-rel {
        position: relative;
    }
    #manualDrawMap {
        width: 100%;
        height: 520px;
        border-radius: 12px;
        border: 1.5px solid #cbd5e1;
        z-index: 1;
    }
    @media (max-width: 767.98px) {
        #manualDrawMap {
            height: 380px;
        }
    }
    .map-center-crosshair {
        position: absolute;
        top: 50%;
        left: 50%;
        width: 22px;
        height: 22px;
        transform: translate(-50%, -50%);
        pointer-events: none;
        z-index: 450;
        opacity: 0.65;
    }
    .map-center-crosshair::before,
    .map-center-crosshair::after {
        content: '';
        position: absolute;
        background: #10143a;
        border-radius: 2px;
        box-shadow: 0 0 0 1px rgba(255,255,255,0.85);
    }
    .map-center-crosshair::before {
        top: 10px;
        left: 0;
        right: 0;
        height: 2px;
    }
    .map-center-crosshair::after {
        left: 10px;
        top: 0;
        bottom: 0;
        width: 2px;
    }
    .map-coord-hud {
        position: absolute;
        left: 12px;
        bottom: 24px;
        z-index: 500;
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(6px);
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.14);
        padding: 8px 12px;
        font-size: 0.74rem;
        color: #1e293b;
        max-width: calc(100% - 24px);
    }
    .map-coord-hud .hud-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        line-height: 1.45;
    }
    .map-coord-hud .hud-label {
        font-weight: 800;
        color: #10143a;
    }
    .map-coord-hud .hud-val {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-weight: 600;
        color: #0f172a;
    }
    .map-coord-hud .hud-zoom {
        background: #e2e8f0;
        color: #334155;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 5px;
        font-size: 0.68rem;
    }
    .btn-use-center {
        background: #10143a;
        color: #fff;
        border: none;
        border-radius: 7px;
        padding: 4px 9px;
        font-size: 0.72rem;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.15s;
    }
    .btn-use-center:hover {
        background: #1c2262;
        color: #fad605;
    }
    .map-search-wrap {
        position: relative;
        margin-bottom: 12px;
    }
    .map-search-box {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .map-search-input-group {
        position: relative;
        flex: 1;
    }
    .map-search-input-group i.search-ico {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        font-size: 0.85rem;
        pointer-events: none;
    }
    #mapLocationSearch {
        padding-left: 34px;
        padding-right: 30px;
        border-radius: 10px;
        border: 1.5px solid #cbd5e1;
        font-size: 0.85rem;
        height: 38px;
    }
    #mapLocationSearch:focus {
        border-color: #10143a;
        box-shadow: 0 0 0 3px rgba(16, 20, 58, 0.1);
    }
    #btnClearMapSearch {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        border: none;
        background: transparent;
        color: #94a3b8;
        cursor: pointer;
        display: none;
        padding: 2px 5px;
    }
    #btnClearMapSearch:hover {
        color: #ef4444;
    }
    .map-search-results {
        position: absolute;
        top: 42px;
        left: 0;
        right: 0;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.16);
        z-index: 1000;
        max-height: 240px;
        overflow-y: auto;
        display: none;
    }
    .map-search-item {
        padding: 9px 12px;
        cursor: pointer;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        font-size: 0.82rem;
    }
    .map-search-item:last-child {
        border-bottom: none;
    }
    .map-search-item:hover {
        background: #f8fafc;
    }
    .map-search-badge {
        font-size: 0.68rem;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 999px;
        flex-shrink: 0;
    }
    .map-search-badge.dir {
        background: #dcfce7;
        color: #166534;
    }
    .map-search-badge.area {
        background: #dbeafe;
        color: #1e40af;
    }
    .geom-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 700;
    }
    .geom-status-pill.empty {
        background: #fef3c7;
        color: #92400e;
    }
    .geom-status-pill.ready {
        background: #dcfce7;
        color: #166534;
    }
    .role-info-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 700;
        background: rgba(255, 255, 255, 0.14);
        color: #fde68a;
    }
    .btn-save-manual {
        background: #10143a;
        color: #fff;
        font-weight: 700;
        border-radius: 10px;
        padding: 11px 22px;
        border: none;
        transition: all 0.2s;
    }
    .btn-save-manual:hover {
        background: #1c2262;
        color: #fad605;
        transform: translateY(-1px);
    }
</style>
@endpush

@section('content')
@php
    $isSA = auth()->check() && auth()->user()->isSuperAdmin();
    $typeMeta = [
        'dir' => [
            'title' => 'Input Manual Daerah Irigasi Rawa (DIR)',
            'desc'  => 'Tambah batas poligon Daerah Irigasi Rawa (Baku, Fungsional, atau Potensial) beserta data wilayah & teknis.',
            'icon'  => 'fa-draw-polygon',
            'geom'  => 'Poligon — gunakan ikon poligon di kiri atas peta untuk menggambar batas area DIR',
        ],
        'bangunan' => [
            'title' => 'Input Manual Bangunan Air',
            'desc'  => 'Tambah titik lokasi bangunan air (pintu air, bendung, gorong-gorong, dll.) sesuai DIR terkait.',
            'icon'  => 'fa-archway',
            'geom'  => 'Titik — klik langsung pada peta (pin dapat digeser) atau isi koordinat Desimal / DMS',
        ],
        'saluran' => [
            'title' => 'Input Manual Saluran Air',
            'desc'  => 'Gambar jalur saluran irigasi (primer, sekunder, tersier, pembuang) dengan hitung panjang otomatis.',
            'icon'  => 'fa-water',
            'geom'  => 'Garis — gunakan ikon garis di kiri atas peta untuk menggambar jalur saluran',
        ],
    ][$type];
@endphp

<div class="container-fluid px-0">
    {{-- Header & Tab Switcher --}}
    <div class="manual-header-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 12px;">
            <div>
                <h4 class="mb-1 font-weight-bold">
                    <i class="fas {{ $typeMeta['icon'] }} mr-2 text-warning"></i>{{ $typeMeta['title'] }}
                </h4>
                <p class="mb-0 small" style="color: #cbd5e1;">{{ $typeMeta['desc'] }}</p>
            </div>
            <div class="role-info-badge">
                <i class="fas {{ $isSA ? 'fa-bolt' : 'fa-shield-alt' }}"></i>
                {{ $isSA ? 'Superadmin: Langsung Aktif di Peta' : 'Staff Admin: Masuk Verifikasi Superadmin' }}
            </div>
        </div>
    </div>

    {{-- Notifikasi Sukses / Error --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-lg shadow-sm" role="alert">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            <div class="mt-2">
                <a href="{{ route('admin.preview-peta') }}" class="btn btn-sm btn-success font-weight-bold mr-2">
                    <i class="fas fa-map-marked-alt mr-1"></i> Lihat di Peta Spasial
                </a>
                @if(!$isSA)
                <a href="{{ route('admin.submissions.index') }}" class="btn btn-sm btn-outline-success font-weight-bold">
                    <i class="fas fa-list mr-1"></i> Cek Status di Upload & Status File
                </a>
                @endif
            </div>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-lg shadow-sm" role="alert">
            <i class="fas fa-exclamation-triangle mr-2"></i>{{ session('error') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger rounded-lg shadow-sm">
            <ul class="mb-0 pl-3 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.manual-input.store') }}" id="manualInputForm">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">
        <input type="hidden" name="geometry_json" id="geometryJsonInput" value="{{ old('geometry_json') }}">

        <div class="row">
            {{-- KOLOM KIRI: FORM DATA --}}
            <div class="col-lg-5 mb-4">
                <div class="manual-card">
                    <div class="manual-card-header">
                        <h6><i class="fas fa-edit mr-2 text-primary"></i>Isian Data ({{ strtoupper($type) }})</h6>
                        <span class="badge badge-light border text-muted">Standar GeoJSON BWS</span>
                    </div>
                    <div class="manual-card-body">

                        {{-- ══ FORM DAERAH IRIGASI (DIR) ══ --}}
                        @if($type === 'dir')
                            <div class="form-row">
                                <div class="form-group col-md-5">
                                    <label class="form-label-bws">Kategori Lapisan <span class="text-danger">*</span></label>
                                    <select name="dir_kategori" class="form-control form-control-bws" required>
                                        <option value="baku" {{ old('dir_kategori', 'baku') === 'baku' ? 'selected' : '' }}>Lahan Baku</option>
                                        <option value="fungsional" {{ old('dir_kategori') === 'fungsional' ? 'selected' : '' }}>Lahan Fungsional</option>
                                        <option value="potensial" {{ old('dir_kategori') === 'potensial' ? 'selected' : '' }}>Lahan Potensial</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-7">
                                    <label class="form-label-bws">Nama DIR <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_dir" class="form-control form-control-bws"
                                           value="{{ old('nama_dir') }}" placeholder="Contoh: DIR SEBUBUS" required>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label class="form-label-bws">Kabupaten / Kota <span class="text-danger">*</span></label>
                                    <select name="kabupaten" id="dirKabupatenSelect" class="form-control form-control-bws" required>
                                        <option value="">-- Pilih Kabupaten/Kota --</option>
                                        @foreach($kabupatenList as $kab)
                                            <option value="{{ $kab }}" {{ old('kabupaten') === $kab ? 'selected' : '' }}>{{ $kab }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="form-label-bws">Luas Area (Ha)</label>
                                    <input type="number" step="0.01" min="0" name="luas_ha" id="dirLuasInput"
                                           class="form-control form-control-bws" value="{{ old('luas_ha') }}"
                                           placeholder="Isi luas (mis. 150) agar poligon otomatis">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label class="form-label-bws">Kecamatan</label>
                                    <input type="text" name="kecamatan" id="dirKecamatanInput" class="form-control form-control-bws"
                                           value="{{ old('kecamatan') }}" placeholder="Opsional (otomatis fokus peta)">
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="form-label-bws">Desa / Kelurahan</label>
                                    <input type="text" name="desa_kel" id="dirDesaInput" class="form-control form-control-bws"
                                           value="{{ old('desa_kel') }}" placeholder="Opsional (otomatis fokus peta)">
                                </div>
                            </div>

                            <div class="p-3 mb-3 rounded border bg-light">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="form-label-bws mb-0 text-primary">
                                        <i class="fas fa-crosshairs mr-1"></i> Koordinat Lokasi (Otomatis Muncul di Peta)
                                    </span>
                                    <small class="text-muted">Desimal / DMS</small>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-6 mb-2">
                                        <label class="form-label-bws">Titik Pusat Lat (Y)</label>
                                        <input type="text" id="dirCenterLat" class="form-control form-control-bws"
                                               placeholder="Contoh: 1.78397">
                                    </div>
                                    <div class="form-group col-6 mb-2">
                                        <label class="form-label-bws">Titik Pusat Lng (X)</label>
                                        <input type="text" id="dirCenterLng" class="form-control form-control-bws"
                                               placeholder="Contoh: 109.35841">
                                    </div>
                                </div>
                                <div class="form-group mb-1">
                                    <label class="form-label-bws">Atau Daftar Koordinat Batas Poligon (Opsional, min. 3 baris)</label>
                                    <textarea id="dirBoundaryCoords" rows="2" class="form-control form-control-bws"
                                              placeholder="1 baris = 1 titik (Lat, Lng)&#10;Contoh:&#10;1.780, 109.355&#10;1.785, 109.360&#10;1.778, 109.362"></textarea>
                                </div>
                                <small class="text-muted d-block">Poligon otomatis tergambar di peta dari koordinat di atas atau dari wilayah Kabupaten/Kecamatan + Luas (Ha).</small>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label class="form-label-bws">Kewenangan</label>
                                    <select name="kewenangan" class="form-control form-control-bws">
                                        @foreach(['PUSAT', 'PROVINSI', 'KABUPATEN'] as $kw)
                                            <option value="{{ $kw }}" {{ old('kewenangan', 'PUSAT') === $kw ? 'selected' : '' }}>{{ $kw }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-5">
                                    <label class="form-label-bws">Jenis DI</label>
                                    <select name="jenis_di" class="form-control form-control-bws">
                                        @foreach(['DAERAH RAWA', 'DAERAH IRIGASI'] as $jdi)
                                            <option value="{{ $jdi }}" {{ old('jenis_di', 'DAERAH RAWA') === $jdi ? 'selected' : '' }}>{{ $jdi }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-3">
                                    <label class="form-label-bws">Tahun Data</label>
                                    <input type="number" name="thn_dat" class="form-control form-control-bws"
                                           value="{{ old('thn_dat', date('Y')) }}">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label class="form-label-bws">Nama WS</label>
                                    <input type="text" name="nama_ws" class="form-control form-control-bws"
                                           value="{{ old('nama_ws', 'KAPUAS') }}" placeholder="Contoh: SAMBAS / KAPUAS">
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="form-label-bws">Nama DAS</label>
                                    <input type="text" name="nama_das" class="form-control form-control-bws"
                                           value="{{ old('nama_das') }}" placeholder="Contoh: PALOH">
                                </div>
                            </div>

                            <div class="mb-3">
                                <a class="small font-weight-bold text-primary" data-toggle="collapse" href="#dirAdvancedFields" role="button">
                                    <i class="fas fa-sliders-h mr-1"></i> Data Teknis Lanjutan (Debit, Saluran, P3A — Opsional)
                                </a>
                                <div class="collapse mt-2 p-3 rounded border bg-light" id="dirAdvancedFields">
                                    <div class="form-row">
                                        <div class="form-group col-6">
                                            <label class="form-label-bws">Debit Rencana</label>
                                            <input type="number" step="0.01" name="renc_debit" class="form-control form-control-bws" value="{{ old('renc_debit', 0) }}">
                                        </div>
                                        <div class="form-group col-6">
                                            <label class="form-label-bws">Debit Realisasi</label>
                                            <input type="number" step="0.01" name="real_debit" class="form-control form-control-bws" value="{{ old('real_debit', 0) }}">
                                        </div>
                                        <div class="form-group col-4 mb-0">
                                            <label class="form-label-bws">Sal. Induk (m)</label>
                                            <input type="number" step="0.01" name="p_sal_ind" class="form-control form-control-bws" value="{{ old('p_sal_ind', 0) }}">
                                        </div>
                                        <div class="form-group col-4 mb-0">
                                            <label class="form-label-bws">Sal. Sekunder (m)</label>
                                            <input type="number" step="0.01" name="p_sal_sek" class="form-control form-control-bws" value="{{ old('p_sal_sek', 0) }}">
                                        </div>
                                        <div class="form-group col-4 mb-0">
                                            <label class="form-label-bws">Jml P3A</label>
                                            <input type="number" name="jml_p3a" class="form-control form-control-bws" value="{{ old('jml_p3a', 0) }}">
                                        </div>
                                    </div>
                                </div>
                            </div>

                        {{-- ══ FORM BANGUNAN AIR ══ --}}
                        @elseif($type === 'bangunan')
                            <div class="form-group">
                                <label class="form-label-bws">DIR Terkait (Pilih untuk tampilkan poligon DIR di peta)</label>
                                <input type="text" name="dir_terkait" id="dirTerkaitInput" list="dirListOptions" class="form-control form-control-bws"
                                       value="{{ old('dir_terkait') }}" placeholder="Contoh: DIR PEMANGKAT KOMPLEK">
                            </div>

                            <div class="form-group">
                                <label class="form-label-bws">Nama / Nomenklatur Bangunan <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control form-control-bws"
                                       value="{{ old('name') }}" placeholder="Contoh: PMK-2PA02-S52-ANUGRAH I" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label-bws">Kondisi / Keterangan</label>
                                <select name="ket" class="form-control form-control-bws">
                                    @foreach(['Baik', 'Rehabilitasi', 'Pemeliharaan', 'Pemeliharaan Rutin', 'Rusak'] as $opt)
                                        <option value="{{ $opt }}" {{ old('ket') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-6">
                                    <label class="form-label-bws">Latitude (Y)</label>
                                    <input type="text" id="manualLatInput" class="form-control form-control-bws"
                                           placeholder="1.16501 atau 1° 9' 54&quot; N">
                                </div>
                                <div class="form-group col-6">
                                    <label class="form-label-bws">Longitude (X)</label>
                                    <input type="text" id="manualLngInput" class="form-control form-control-bws"
                                           placeholder="109.00588 atau 109° 0' 21&quot; E">
                                </div>
                            </div>
                            <small class="text-muted d-block mb-3">
                                <i class="fas fa-info-circle mr-1"></i>Mendukung format Desimal maupun DMS (<code>° ' "</code>), atau klik langsung di peta sebelah kanan.
                            </small>

                        {{-- ══ FORM SALURAN AIR ══ --}}
                        @else
                            <div class="form-group">
                                <label class="form-label-bws">DIR Terkait (Pilih untuk tampilkan poligon DIR di peta)</label>
                                <input type="text" name="dir_terkait" id="dirTerkaitInput" list="dirListOptions" class="form-control form-control-bws"
                                       value="{{ old('dir_terkait') }}" placeholder="Contoh: DIR KUBU KOMPLEK">
                            </div>

                            <div class="form-group">
                                <label class="form-label-bws">Nomenklatur Saluran <span class="text-danger">*</span></label>
                                <input type="text" name="nomenklatu" class="form-control form-control-bws"
                                       value="{{ old('nomenklatu') }}" placeholder="Contoh: KK-S07-TR 7A TN" required>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label class="form-label-bws">Jenis Saluran <span class="text-danger">*</span></label>
                                    <select name="jenis" class="form-control form-control-bws" required>
                                        @foreach(['Primer', 'Sekunder', 'Tersier', 'Pembuang', 'Suplesi'] as $j)
                                            <option value="{{ $j }}" {{ old('jenis', 'Sekunder') === $j ? 'selected' : '' }}>{{ $j }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="form-label-bws">Panjang (meter)</label>
                                    <input type="number" step="0.01" min="0" name="panjang" id="saluranPanjangInput"
                                           class="form-control form-control-bws" value="{{ old('panjang') }}"
                                           placeholder="Otomatis dari koordinat">
                                </div>
                            </div>

                            <div class="p-3 mb-3 rounded border bg-light">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="form-label-bws mb-0 text-primary">
                                        <i class="fas fa-route mr-1"></i> Koordinat Jalur Saluran (Otomatis ke Peta)
                                    </span>
                                    <small class="text-muted">Desimal / DMS</small>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-6 mb-2">
                                        <label class="form-label-bws">Titik Awal (Lat, Lng)</label>
                                        <input type="text" id="saluranStartCoord" class="form-control form-control-bws"
                                               placeholder="Contoh: 1.1650, 109.0058">
                                    </div>
                                    <div class="form-group col-6 mb-2">
                                        <label class="form-label-bws">Titik Akhir (Lat, Lng)</label>
                                        <input type="text" id="saluranEndCoord" class="form-control form-control-bws"
                                               placeholder="Contoh: 1.1720, 109.0125">
                                    </div>
                                </div>
                                <div class="form-group mb-1">
                                    <label class="form-label-bws">Atau Daftar Koordinat Multi-Titik (Opsional, min. 2 baris)</label>
                                    <textarea id="saluranCoordsList" rows="2" class="form-control form-control-bws"
                                              placeholder="1 baris = 1 titik (Lat, Lng)&#10;Contoh:&#10;1.1650, 109.0058&#10;1.1685, 109.0090&#10;1.1720, 109.0125"></textarea>
                                </div>
                                <small class="text-muted d-block">Garis saluran & panjang (m) otomatis muncul di peta tanpa perlu menggambar manual.</small>
                            </div>

                            <div class="form-group">
                                <label class="form-label-bws">Keterangan</label>
                                <select name="ket" class="form-control form-control-bws">
                                    @foreach(['Pemeliharaan Rutin', 'Rehabilitasi', 'Baik', 'Peningkatan', 'Rusak'] as $opt)
                                        <option value="{{ $opt }}" {{ old('ket') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <datalist id="dirListOptions">
                            @foreach($dirList as $dirName)
                                <option value="{{ $dirName }}">
                            @endforeach
                        </datalist>

                        <hr class="my-3">

                        {{-- Penamaan File Target --}}
                        @if($isSA && in_array($type, ['bangunan', 'saluran']) && count($existingFiles) > 0)
                            <div class="form-group">
                                <label class="form-label-bws">Tujuan Penyimpanan Berkas</label>
                                <select name="target_mode" id="targetModeSelect" class="form-control form-control-bws">
                                    <option value="new" {{ old('target_mode') === 'new' ? 'selected' : '' }}>Buat File GeoJSON Baru</option>
                                    <option value="existing" {{ old('target_mode') === 'existing' ? 'selected' : '' }}>Tambahkan ke File yang Sudah Ada</option>
                                </select>
                            </div>
                            <div class="form-group" id="existingFileWrap" style="display: none;">
                                <label class="form-label-bws">Pilih File Target</label>
                                <select name="existing_file" class="form-control form-control-bws">
                                    @foreach($existingFiles as $ef)
                                        <option value="{{ $ef }}" {{ old('existing_file') === $ef ? 'selected' : '' }}>{{ $ef }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <input type="hidden" name="target_mode" value="new">
                        @endif

                        <div class="form-group" id="newFileNameWrap">
                            <label class="form-label-bws">Nama File Output (Opsional)</label>
                            <input type="text" name="new_file_name" class="form-control form-control-bws"
                                   value="{{ old('new_file_name') }}"
                                   placeholder="Kosongkan agar otomatis sesuai nama data">
                        </div>

                        @if(!$isSA)
                            <div class="form-group">
                                <label class="form-label-bws">Catatan untuk Superadmin (Opsional)</label>
                                <textarea name="catatan" rows="2" class="form-control form-control-bws"
                                          placeholder="Contoh: Penambahan data hasil survei lapangan">{{ old('catatan') }}</textarea>
                            </div>
                        @endif

                        <button type="submit" class="btn btn-save-manual btn-block mt-2">
                            <i class="fas {{ $isSA ? 'fa-save' : 'fa-paper-plane' }} mr-2"></i>
                            {{ $isSA ? 'Simpan & Aktifkan di Peta' : 'Kirim untuk Verifikasi Superadmin' }}
                        </button>
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN: PETA INTERAKTIF LEAFLET --}}
            <div class="col-lg-7 mb-4">
                <div class="manual-card">
                    <div class="manual-card-header flex-wrap" style="gap: 8px;">
                        <div>
                            <h6><i class="fas fa-map-pin mr-2 text-danger"></i>Tentukan Lokasi di Peta</h6>
                            <small class="text-muted">{{ $typeMeta['geom'] }}</small>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <span id="geomStatusPill" class="geom-status-pill empty">
                                <i class="fas fa-exclamation-circle"></i> Belum digambar
                            </span>
                            <button type="button" id="btnResetMapGeom" class="btn btn-sm btn-outline-danger font-weight-bold">
                                <i class="fas fa-trash-alt mr-1"></i> Reset
                            </button>
                        </div>
                    </div>
                    <div class="manual-card-body">
                        <div class="map-search-wrap" id="mapSearchWrap">
                            <div class="map-search-box">
                                <div class="map-search-input-group">
                                    <i class="fas fa-search search-ico"></i>
                                    <input type="text" id="mapLocationSearch" class="form-control"
                                           placeholder="Cari desa, kecamatan, kabupaten, atau nama DIR (mis. Pal Sembilan, Sebubus)..."
                                           autocomplete="off">
                                    <button type="button" id="btnClearMapSearch" title="Hapus pencarian">&times;</button>
                                </div>
                                <button type="button" id="btnRunMapSearch" class="btn btn-sm font-weight-bold"
                                        style="background:#10143a;color:#fff;border-radius:10px;height:38px;padding:0 14px;">
                                    Cari
                                </button>
                            </div>
                            <div class="map-search-results" id="mapSearchResults"></div>
                        </div>
                        <div class="map-wrap-rel">
                            <div id="manualDrawMap"></div>
                            <div class="map-center-crosshair" title="Titik Pusat Peta"></div>
                            <div class="map-coord-hud" id="mapCoordHud">
                                <div class="hud-row">
                                    <span><span class="hud-label">Pusat Peta:</span> <span class="hud-val" id="hudCenterCoords">0.050000, 110.200000</span></span>
                                    <span class="hud-zoom" id="hudZoomLevel">Zoom 7</span>
                                    @if($type === 'saluran')
                                        <button type="button" class="btn-use-center" id="btnUseCenterStart" title="Isi Titik Awal dari Pusat Peta">Set Awal</button>
                                        <button type="button" class="btn-use-center" id="btnUseCenterEnd" title="Isi Titik Akhir dari Pusat Peta">Set Akhir</button>
                                    @else
                                        <button type="button" class="btn-use-center" id="btnUseMapCenter" title="Terapkan koordinat pusat peta ke form">
                                            <i class="fas fa-crosshairs mr-1"></i>Gunakan Pusat Peta
                                        </button>
                                    @endif
                                </div>
                                <div class="hud-row mt-1" style="color: #475569;">
                                    <span><span class="hud-label">Kursor:</span> <span class="hud-val" id="hudCursorCoords">-</span></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/proj4js/2.9.0/proj4.js"></script>
<script>
(function() {
    var modeType = @json($type);
    var dirFileMap = @json($dirFileMap ?? []);
    var geomInput = document.getElementById('geometryJsonInput');
    var statusPill = document.getElementById('geomStatusPill');
    var targetModeSel = document.getElementById('targetModeSelect');
    var existingWrap = document.getElementById('existingFileWrap');
    var newNameWrap = document.getElementById('newFileNameWrap');

    if (typeof proj4 !== 'undefined') {
        proj4.defs('EPSG:32649', '+proj=utm +zone=49 +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:32749', '+proj=utm +zone=49 +south +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:32648', '+proj=utm +zone=48 +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:32748', '+proj=utm +zone=48 +south +datum=WGS84 +units=m +no_defs');
    }

    var KALBAR_COORDS = {
        'SAMBAS': [1.3625, 109.3042],
        'BENGKAYANG': [0.8225, 109.4789],
        'LANDAK': [0.3547, 109.9508],
        'MEMPAWAH': [0.3636, 108.9589],
        'SANGGAU': [0.1194, 110.5889],
        'KETAPANG': [-1.8350, 109.9711],
        'SINTANG': [0.0731, 111.4981],
        'KAPUAS HULU': [0.8631, 112.9278],
        'SEKADAU': [0.0144, 110.9014],
        'MELAWI': [-0.3364, 111.7478],
        'KAYONG UTARA': [-1.2536, 109.9469],
        'KUBU RAYA': [-0.1464, 109.3928],
        'PONTIANAK': [-0.0263, 109.3425],
        'SINGKAWANG': [0.9061, 108.9872]
    };

    if (targetModeSel) {
        function syncTargetMode() {
            var isExisting = targetModeSel.value === 'existing';
            if (existingWrap) existingWrap.style.display = isExisting ? 'block' : 'none';
            if (newNameWrap) newNameWrap.style.display = isExisting ? 'none' : 'block';
        }
        targetModeSel.addEventListener('change', syncTargetMode);
        syncTargetMode();
    }

    var map = L.map('manualDrawMap').setView([0.05, 110.2], 7);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    var referenceDirLayer = new L.FeatureGroup().addTo(map);
    var drawnItems = new L.FeatureGroup().addTo(map);

    var drawControl = new L.Control.Draw({
        edit: { featureGroup: drawnItems, remove: true },
        draw: {
            polygon: modeType === 'dir' ? { allowIntersection: false, showArea: true, shapeOptions: { color: '#16a34a', weight: 2.5 } } : false,
            polyline: modeType === 'saluran' ? { shapeOptions: { color: '#0284c7', weight: 4 } } : false,
            marker: modeType === 'bangunan',
            rectangle: false,
            circle: false,
            circlemarker: false
        }
    });
    map.addControl(drawControl);

    function setStatus(ready, label) {
        statusPill.className = 'geom-status-pill ' + (ready ? 'ready' : 'empty');
        statusPill.innerHTML = ready
            ? '<i class="fas fa-check-circle"></i> ' + label
            : '<i class="fas fa-exclamation-circle"></i> Belum ada lokasi';
    }

    function haversineMeters(latlngs) {
        var total = 0;
        for (var i = 1; i < latlngs.length; i++) {
            total += map.distance(latlngs[i - 1], latlngs[i]);
        }
        return total;
    }

    function ringAreaHectares(latlngs) {
        if (!latlngs || latlngs.length < 3 || !L.GeometryUtil || !L.GeometryUtil.geodesicArea) return 0;
        return L.GeometryUtil.geodesicArea(latlngs) / 10000;
    }

    function parseCoordValue(raw) {
        if (raw === null || raw === undefined) return NaN;
        var s = String(raw).trim().replace(/,/g, '.');
        if (!s) return NaN;
        if (/^[+-]?\d+(\.\d+)?$/.test(s)) {
            return parseFloat(s);
        }
        var m = s.match(/([+-]?\d+(?:\.\d+)?)\s*[°]\s*(\d+(?:\.\d+)?)?\s*['′]?\s*(\d+(?:\.\d+)?)?\s*["″]?\s*([NSEW])?/i);
        if (!m) return NaN;
        var deg = parseFloat(m[1]) || 0;
        var min = parseFloat(m[2]) || 0;
        var sec = parseFloat(m[3]) || 0;
        var hemi = (m[4] || '').toUpperCase();
        var val = Math.abs(deg) + (min / 60) + (sec / 3600);
        if (deg < 0 || hemi === 'S' || hemi === 'W') val = -val;
        return val;
    }

    function parseLatLngPair(text) {
        if (!text) return null;
        var cleaned = String(text).trim();
        if (!cleaned) return null;
        var parts = cleaned.split(/[;\t|]+/);
        if (parts.length < 2) {
            parts = cleaned.split(/,\s*(?=[+-]?\d)/);
        }
        if (parts.length < 2) {
            parts = cleaned.trim().split(/\s+/);
        }
        if (parts.length < 2) return null;
        var lat = parseCoordValue(parts[0]);
        var lng = parseCoordValue(parts[1]);
        if (isNaN(lat) || isNaN(lng)) return null;
        if (Math.abs(lat) > 90 && Math.abs(lng) <= 90) {
            var tmp = lat; lat = lng; lng = tmp;
        }
        if (lat < -90 || lat > 90 || lng < -180 || lng > 180) return null;
        return [lat, lng];
    }

    function parseMultiLineCoords(text) {
        if (!text) return [];
        var lines = String(text).split(/\r?\n/);
        var pts = [];
        for (var i = 0; i < lines.length; i++) {
            var pair = parseLatLngPair(lines[i]);
            if (pair) pts.push(pair);
        }
        return pts;
    }

    function projectUtmCoord(coord, wkid) {
        if (!Array.isArray(coord) || coord.length < 2) return coord;
        var x = coord[0], y = coord[1];
        if (Math.abs(x) <= 180 && Math.abs(y) <= 90) return [x, y];
        if (typeof proj4 === 'undefined') return [x, y];
        var epsg = (wkid == 32749) ? 'EPSG:32749' : (wkid == 32648) ? 'EPSG:32648' : (wkid == 32748) ? 'EPSG:32748' : 'EPSG:32649';
        try { return proj4(epsg, 'EPSG:4326', [x, y]); } catch (e) { return [x, y]; }
    }

    function transformGeoCoords(coords, wkid) {
        if (!Array.isArray(coords)) return coords;
        if (typeof coords[0] === 'number') return projectUtmCoord(coords, wkid);
        return coords.map(function(c) { return transformGeoCoords(c, wkid); });
    }

    function normalizeRefGeoJson(raw) {
        if (!raw) return null;
        var wkid = (raw.spatialReference && raw.spatialReference.wkid) || 32649;
        if (raw.type === 'FeatureCollection' && Array.isArray(raw.features)) {
            return {
                type: 'FeatureCollection',
                features: raw.features.map(function(f) {
                    return {
                        type: 'Feature',
                        properties: f.properties || f.attributes || {},
                        geometry: f.geometry ? { type: f.geometry.type, coordinates: transformGeoCoords(f.geometry.coordinates, wkid) } : null
                    };
                }).filter(function(f) { return f.geometry; })
            };
        }
        if (Array.isArray(raw.features)) {
            var gType = raw.geometryType === 'esriGeometryPolygon' ? 'Polygon' : 'MultiPolygon';
            return {
                type: 'FeatureCollection',
                features: raw.features.map(function(f) {
                    var g = f.geometry || {};
                    if (g.rings) return { type: 'Feature', properties: f.attributes || {}, geometry: { type: 'Polygon', coordinates: transformGeoCoords(g.rings, wkid) } };
                    return null;
                }).filter(Boolean)
            };
        }
        return null;
    }

    function loadReferenceDir(dirName, autoPlaceIfEmpty) {
        referenceDirLayer.clearLayers();
        if (!dirName) return;
        var key = Object.keys(dirFileMap).find(function(k) { return k.toUpperCase() === dirName.trim().toUpperCase(); });
        if (!key) return;
        var fname = dirFileMap[key];
        fetch('/geojson/' + encodeURIComponent(fname))
            .then(function(r) { return r.ok ? r.json() : null; })
            .then(function(raw) {
                var gj = normalizeRefGeoJson(raw);
                if (!gj || !gj.features || gj.features.length === 0) return;
                var ref = L.geoJSON(gj, {
                    style: { color: '#16a34a', weight: 2, dashArray: '5,5', fillColor: '#22c55e', fillOpacity: 0.12 }
                });
                referenceDirLayer.addLayer(ref);
                if (ref.getBounds().isValid()) {
                    var center = ref.getBounds().getCenter();
                    if (!geomInput.value && autoPlaceIfEmpty && modeType === 'bangunan') {
                        setBangunanPoint(center.lat, center.lng, false);
                    }
                    if (!geomInput.value) {
                        map.fitBounds(ref.getBounds(), { padding: [30, 30], maxZoom: 15 });
                    }
                }
            })
            .catch(function() {});
    }

    function bindDraggableMarker(marker) {
        if (!marker || !marker.dragging) return;
        marker.dragging.enable();
        marker.on('dragend', function() {
            syncLayerToInput(marker, false);
        });
    }

    function syncLayerToInput(layer, skipFormOverwrite) {
        var gj = layer.toGeoJSON();
        geomInput.value = JSON.stringify(gj.geometry);

        if (modeType === 'bangunan' && layer.getLatLng) {
            var ll = layer.getLatLng();
            if (!skipFormOverwrite) {
                var latIn = document.getElementById('manualLatInput');
                var lngIn = document.getElementById('manualLngInput');
                if (latIn) latIn.value = ll.lat.toFixed(6);
                if (lngIn) lngIn.value = ll.lng.toFixed(6);
            }
            setStatus(true, 'Titik: ' + ll.lat.toFixed(5) + ', ' + ll.lng.toFixed(5));
        } else if (modeType === 'saluran' && layer.getLatLngs) {
            var meters = haversineMeters(layer.getLatLngs());
            var pIn = document.getElementById('saluranPanjangInput');
            if (pIn && !skipFormOverwrite) pIn.value = meters.toFixed(2);
            setStatus(true, 'Garis siap (' + Math.round(meters) + ' m)');
        } else if (modeType === 'dir' && layer.getLatLngs) {
            var rings = layer.getLatLngs();
            var ha = ringAreaHectares(Array.isArray(rings[0]) ? rings[0] : rings);
            var lIn = document.getElementById('dirLuasInput');
            if (lIn && !skipFormOverwrite && ha > 0) lIn.value = ha.toFixed(2);
            setStatus(true, 'Poligon otomatis siap (~' + (ha > 0 ? ha.toFixed(2) : '0') + ' Ha)');
        }
    }

    function setBangunanPoint(lat, lng, zoomIn) {
        drawnItems.clearLayers();
        var marker = L.marker([lat, lng], { draggable: true }).addTo(drawnItems);
        bindDraggableMarker(marker);
        if (zoomIn) map.setView([lat, lng], Math.max(map.getZoom(), 15));
        geomInput.value = JSON.stringify({ type: 'Point', coordinates: [lng, lat] });
        var latIn = document.getElementById('manualLatInput');
        var lngIn = document.getElementById('manualLngInput');
        if (latIn && !latIn.value) latIn.value = lat.toFixed(6);
        if (lngIn && !lngIn.value) lngIn.value = lng.toFixed(6);
        setStatus(true, 'Titik otomatis: ' + lat.toFixed(5) + ', ' + lng.toFixed(5));
    }

    function plotBoxPolygonFromCenter(lat, lng, luasHa, labelPrefix, syncCenterInputs) {
        var ha = (luasHa && luasHa > 0) ? luasHa : 100;
        var sideMeters = Math.sqrt(ha * 10000);
        var halfLat = (sideMeters / 2) / 111320;
        var cosLat = Math.max(0.2, Math.cos(lat * Math.PI / 180));
        var halfLng = (sideMeters / 2) / (111320 * cosLat);
        var latlngs = [
            [lat - halfLat, lng - halfLng],
            [lat - halfLat, lng + halfLng],
            [lat + halfLat, lng + halfLng],
            [lat + halfLat, lng - halfLng]
        ];
        drawnItems.clearLayers();
        var poly = L.polygon(latlngs, { color: '#16a34a', weight: 2.5, fillOpacity: 0.25 }).addTo(drawnItems);
        map.fitBounds(poly.getBounds(), { padding: [40, 40], maxZoom: 15 });
        syncLayerToInput(poly, true);
        if (syncCenterInputs) {
            var cLatEl = document.getElementById('dirCenterLat');
            var cLngEl = document.getElementById('dirCenterLng');
            if (cLatEl) cLatEl.value = lat.toFixed(6);
            if (cLngEl) cLngEl.value = lng.toFixed(6);
        }
        setStatus(true, (labelPrefix || 'Poligon otomatis') + ' (~' + ha.toFixed(1) + ' Ha)');
    }

    // ── HUD KOORDINAT LIVE DI DALAM PETA (GESER / ZOOM / KURSOR) ──
    var hudCenterEl = document.getElementById('hudCenterCoords');
    var hudZoomEl = document.getElementById('hudZoomLevel');
    var hudCursorEl = document.getElementById('hudCursorCoords');

    function updateMapHud() {
        var c = map.getCenter();
        if (hudCenterEl) hudCenterEl.textContent = c.lat.toFixed(6) + ', ' + c.lng.toFixed(6);
        if (hudZoomEl) hudZoomEl.textContent = 'Zoom ' + map.getZoom();
    }
    map.on('move zoom moveend zoomend', updateMapHud);
    map.on('mousemove', function(e) {
        if (hudCursorEl && e && e.latlng) {
            hudCursorEl.textContent = e.latlng.lat.toFixed(6) + ', ' + e.latlng.lng.toFixed(6);
        }
    });
    updateMapHud();

    map.on(L.Draw.Event.CREATED, function(e) {
        drawnItems.clearLayers();
        drawnItems.addLayer(e.layer);
        if (modeType === 'bangunan') bindDraggableMarker(e.layer);
        syncLayerToInput(e.layer, false);
    });

    map.on(L.Draw.Event.EDITED, function(e) {
        e.layers.eachLayer(function(layer) {
            syncLayerToInput(layer, false);
        });
    });

    map.on(L.Draw.Event.DELETED, function() {
        if (drawnItems.getLayers().length === 0) {
            geomInput.value = '';
            setStatus(false, '');
        }
    });

    // ── MODE BANGUNAN AIR: Otomatis plot saat mengetik koordinat atau pilih DIR ──
    if (modeType === 'bangunan') {
        map.on('click', function(e) {
            drawnItems.clearLayers();
            var marker = L.marker(e.latlng, { draggable: true }).addTo(drawnItems);
            bindDraggableMarker(marker);
            syncLayerToInput(marker, false);
        });

        function updateFromManualCoords() {
            var latRaw = (document.getElementById('manualLatInput') || {}).value || '';
            var lngRaw = (document.getElementById('manualLngInput') || {}).value || '';
            var pair = (!lngRaw.trim()) ? parseLatLngPair(latRaw) : null;
            if (pair) {
                document.getElementById('manualLatInput').value = pair[0].toFixed(6);
                document.getElementById('manualLngInput').value = pair[1].toFixed(6);
                setBangunanPoint(pair[0], pair[1], true);
                return;
            }
            var lat = parseCoordValue(latRaw);
            var lng = parseCoordValue(lngRaw);
            if (!isNaN(lat) && !isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                drawnItems.clearLayers();
                var marker = L.marker([lat, lng], { draggable: true }).addTo(drawnItems);
                bindDraggableMarker(marker);
                map.setView([lat, lng], Math.max(map.getZoom(), 15));
                geomInput.value = JSON.stringify({ type: 'Point', coordinates: [lng, lat] });
                setStatus(true, 'Titik otomatis: ' + lat.toFixed(5) + ', ' + lng.toFixed(5));
            }
        }
        var latEl = document.getElementById('manualLatInput');
        var lngEl = document.getElementById('manualLngInput');
        if (latEl) { latEl.addEventListener('input', updateFromManualCoords); latEl.addEventListener('change', updateFromManualCoords); }
        if (lngEl) { lngEl.addEventListener('input', updateFromManualCoords); lngEl.addEventListener('change', updateFromManualCoords); }

        var dirTerkaitB = document.getElementById('dirTerkaitInput');
        if (dirTerkaitB) {
            dirTerkaitB.addEventListener('change', function() { loadReferenceDir(this.value, true); });
            if (dirTerkaitB.value) loadReferenceDir(dirTerkaitB.value, false);
        }
    }

    // ── MODE SALURAN AIR: Otomatis plot garis dari koordinat awal/akhir atau multi-titik ──
    if (modeType === 'saluran') {
        function updateSaluranFromCoords() {
            var multiText = (document.getElementById('saluranCoordsList') || {}).value || '';
            var pts = parseMultiLineCoords(multiText);
            if (pts.length < 2) {
                var pStart = parseLatLngPair((document.getElementById('saluranStartCoord') || {}).value);
                var pEnd = parseLatLngPair((document.getElementById('saluranEndCoord') || {}).value);
                if (pStart && pEnd) pts = [pStart, pEnd];
            }
            if (pts.length >= 2) {
                drawnItems.clearLayers();
                var line = L.polyline(pts, { color: '#0284c7', weight: 4 }).addTo(drawnItems);
                map.fitBounds(line.getBounds(), { padding: [40, 40], maxZoom: 16 });
                syncLayerToInput(line, false);
            }
        }
        ['saluranStartCoord', 'saluranEndCoord', 'saluranCoordsList'].forEach(function(id) {
            var el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', updateSaluranFromCoords);
                el.addEventListener('change', updateSaluranFromCoords);
            }
        });

        var dirTerkaitS = document.getElementById('dirTerkaitInput');
        if (dirTerkaitS) {
            dirTerkaitS.addEventListener('change', function() { loadReferenceDir(this.value, false); });
            if (dirTerkaitS.value) loadReferenceDir(dirTerkaitS.value, false);
        }
    }

    // ── MODE DIR: Otomatis plot poligon dari batas koordinat, titik pusat + luas, atau wilayah ──
    if (modeType === 'dir') {
        var geoTimer = null;
        var isManualCenterCoord = false;

        function updateDirFromInputs(forceGeocode) {
            var boundaryText = (document.getElementById('dirBoundaryCoords') || {}).value || '';
            var pts = parseMultiLineCoords(boundaryText);
            if (pts.length >= 3) {
                drawnItems.clearLayers();
                var poly = L.polygon(pts, { color: '#16a34a', weight: 2.5, fillOpacity: 0.25 }).addTo(drawnItems);
                map.fitBounds(poly.getBounds(), { padding: [40, 40], maxZoom: 15 });
                syncLayerToInput(poly, false);
                return;
            }

            var cLatRaw = (document.getElementById('dirCenterLat') || {}).value || '';
            var cLngRaw = (document.getElementById('dirCenterLng') || {}).value || '';
            var pair = (!cLngRaw.trim()) ? parseLatLngPair(cLatRaw) : null;
            var cLat = pair ? pair[0] : parseCoordValue(cLatRaw);
            var cLng = pair ? pair[1] : parseCoordValue(cLngRaw);
            if (pair) {
                document.getElementById('dirCenterLat').value = pair[0].toFixed(6);
                document.getElementById('dirCenterLng').value = pair[1].toFixed(6);
            }
            var luasHa = parseFloat((document.getElementById('dirLuasInput') || {}).value) || 0;

            if (!forceGeocode && !isNaN(cLat) && !isNaN(cLng) && cLat >= -90 && cLat <= 90 && cLng >= -180 && cLng <= 180) {
                plotBoxPolygonFromCenter(cLat, cLng, luasHa, 'Poligon koordinat', false);
                return;
            }

            // Fallback otomatis dari Kabupaten / Kecamatan / Desa (ikut mengisi kolom Lat & Lng)
            var kab = ((document.getElementById('dirKabupatenSelect') || {}).value || '').trim().toUpperCase();
            if (!kab) return;
            var kec = ((document.getElementById('dirKecamatanInput') || {}).value || '').trim();
            var desa = ((document.getElementById('dirDesaInput') || {}).value || '').trim();

            clearTimeout(geoTimer);
            geoTimer = setTimeout(function() {
                var parts = [];
                if (desa) parts.push(desa);
                if (kec) parts.push(kec);
                parts.push(kab);
                parts.push('Kalimantan Barat');
                parts.push('Indonesia');

                if (desa || kec) {
                    fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(parts.join(', ')))
                        .then(function(r) { return r.ok ? r.json() : []; })
                        .then(function(res) {
                            if (Array.isArray(res) && res.length > 0) {
                                var lat = parseFloat(res[0].lat);
                                var lng = parseFloat(res[0].lon);
                                if (!isNaN(lat) && !isNaN(lng)) {
                                    plotBoxPolygonFromCenter(lat, lng, luasHa, 'Area ' + (desa || kec), true);
                                    return;
                                }
                            }
                            if (KALBAR_COORDS[kab]) {
                                plotBoxPolygonFromCenter(KALBAR_COORDS[kab][0], KALBAR_COORDS[kab][1], luasHa, 'Area ' + kab, true);
                            }
                        })
                        .catch(function() {
                            if (KALBAR_COORDS[kab]) {
                                plotBoxPolygonFromCenter(KALBAR_COORDS[kab][0], KALBAR_COORDS[kab][1], luasHa, 'Area ' + kab, true);
                            }
                        });
                } else if (KALBAR_COORDS[kab]) {
                    plotBoxPolygonFromCenter(KALBAR_COORDS[kab][0], KALBAR_COORDS[kab][1], luasHa, 'Area ' + kab, true);
                }
            }, 350);
        }

        ['dirCenterLat', 'dirCenterLng'].forEach(function(id) {
            var el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', function() {
                    var l1 = ((document.getElementById('dirCenterLat') || {}).value || '').trim();
                    var l2 = ((document.getElementById('dirCenterLng') || {}).value || '').trim();
                    isManualCenterCoord = !!(l1 || l2);
                    updateDirFromInputs(false);
                });
                el.addEventListener('change', function() { updateDirFromInputs(false); });
            }
        });

        ['dirBoundaryCoords', 'dirLuasInput'].forEach(function(id) {
            var el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', function() { updateDirFromInputs(false); });
                el.addEventListener('change', function() { updateDirFromInputs(false); });
            }
        });

        ['dirKabupatenSelect', 'dirKecamatanInput', 'dirDesaInput'].forEach(function(id) {
            var el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', function() { if (!isManualCenterCoord) updateDirFromInputs(true); });
                el.addEventListener('change', function() { if (!isManualCenterCoord) updateDirFromInputs(true); });
            }
        });
    }

    // ── TOMBOL GUNAKAN PUSAT PETA ──
    var btnUseCenter = document.getElementById('btnUseMapCenter');
    if (btnUseCenter) {
        btnUseCenter.addEventListener('click', function() {
            var c = map.getCenter();
            if (modeType === 'bangunan') {
                var latEl = document.getElementById('manualLatInput');
                var lngEl = document.getElementById('manualLngInput');
                if (latEl) latEl.value = c.lat.toFixed(6);
                if (lngEl) lngEl.value = c.lng.toFixed(6);
                setBangunanPoint(c.lat, c.lng, false);
            } else if (modeType === 'dir') {
                var cLatEl = document.getElementById('dirCenterLat');
                var cLngEl = document.getElementById('dirCenterLng');
                if (cLatEl) cLatEl.value = c.lat.toFixed(6);
                if (cLngEl) cLngEl.value = c.lng.toFixed(6);
                var luasHa = parseFloat((document.getElementById('dirLuasInput') || {}).value) || 0;
                plotBoxPolygonFromCenter(c.lat, c.lng, luasHa, 'Pusat peta', false);
            }
        });
    }
    var btnUseStart = document.getElementById('btnUseCenterStart');
    if (btnUseStart) {
        btnUseStart.addEventListener('click', function() {
            var c = map.getCenter();
            var el = document.getElementById('saluranStartCoord');
            if (el) {
                el.value = c.lat.toFixed(6) + ', ' + c.lng.toFixed(6);
                el.dispatchEvent(new Event('input'));
            }
        });
    }
    var btnUseEnd = document.getElementById('btnUseCenterEnd');
    if (btnUseEnd) {
        btnUseEnd.addEventListener('click', function() {
            var c = map.getCenter();
            var el = document.getElementById('saluranEndCoord');
            if (el) {
                el.value = c.lat.toFixed(6) + ', ' + c.lng.toFixed(6);
                el.dispatchEvent(new Event('input'));
            }
        });
    }

    if (geomInput.value) {
        try {
            var oldGeom = JSON.parse(geomInput.value);
            var restored = L.geoJSON({ type: 'Feature', geometry: oldGeom, properties: {} });
            restored.eachLayer(function(l) {
                drawnItems.addLayer(l);
                if (modeType === 'bangunan') bindDraggableMarker(l);
                syncLayerToInput(l, false);
            });
            if (drawnItems.getBounds().isValid()) {
                map.fitBounds(drawnItems.getBounds(), { padding: [30, 30], maxZoom: 15 });
            }
        } catch (err) {}
    }

    document.getElementById('btnResetMapGeom').addEventListener('click', function() {
        drawnItems.clearLayers();
        geomInput.value = '';
        setStatus(false, '');
    });

    // ── FITUR PENCARIAN LOKASI DI PETA (DIR TERDAFTAR + WILAYAH KALBAR) ──
    var searchInput = document.getElementById('mapLocationSearch');
    var searchBtn = document.getElementById('btnRunMapSearch');
    var clearSearchBtn = document.getElementById('btnClearMapSearch');
    var searchResultsEl = document.getElementById('mapSearchResults');
    var searchTimer = null;

    function closeSearchDropdown() {
        if (searchResultsEl) searchResultsEl.style.display = 'none';
    }

    function applySelectedSearchLocation(item) {
        closeSearchDropdown();
        if (!item) return;
        if (searchInput) searchInput.value = item.label;
        if (clearSearchBtn) clearSearchBtn.style.display = 'block';

        if (item.kind === 'dir') {
            if (modeType === 'bangunan' || modeType === 'saluran') {
                var dtInput = document.getElementById('dirTerkaitInput');
                if (dtInput) dtInput.value = item.dirName;
            }
            loadReferenceDir(item.dirName, modeType === 'bangunan');
            return;
        }

        var lat = item.lat;
        var lng = item.lng;
        if (isNaN(lat) || isNaN(lng)) return;

        if (modeType === 'dir') {
            var luasHa = parseFloat((document.getElementById('dirLuasInput') || {}).value) || 0;
            plotBoxPolygonFromCenter(lat, lng, luasHa, 'Lokasi ' + item.shortLabel, true);
        } else if (modeType === 'bangunan') {
            var latEl = document.getElementById('manualLatInput');
            var lngEl = document.getElementById('manualLngInput');
            if (latEl) latEl.value = lat.toFixed(6);
            if (lngEl) lngEl.value = lng.toFixed(6);
            setBangunanPoint(lat, lng, true);
        } else {
            map.flyTo([lat, lng], 15, { duration: 0.7 });
        }
    }

    function renderSearchDropdown(items) {
        if (!searchResultsEl) return;
        if (!items || items.length === 0) {
            searchResultsEl.innerHTML = '<div class="map-search-item text-muted">Lokasi tidak ditemukan di Kalimantan Barat.</div>';
            searchResultsEl.style.display = 'block';
            return;
        }
        searchResultsEl.innerHTML = '';
        items.forEach(function(item) {
            var row = document.createElement('div');
            row.className = 'map-search-item';
            var left = document.createElement('div');
            left.style.minWidth = '0';
            left.innerHTML = '<div class="font-weight-bold text-truncate" style="color:#0f172a;">' + item.shortLabel + '</div>' +
                             (item.subLabel ? '<div class="text-muted text-truncate" style="font-size:0.73rem;">' + item.subLabel + '</div>' : '');
            var badge = document.createElement('span');
            badge.className = 'map-search-badge ' + (item.kind === 'dir' ? 'dir' : 'area');
            badge.textContent = item.kind === 'dir' ? 'DIR Terdaftar' : 'Wilayah';
            row.appendChild(left);
            row.appendChild(badge);
            row.addEventListener('click', function() { applySelectedSearchLocation(item); });
            searchResultsEl.appendChild(row);
        });
        searchResultsEl.style.display = 'block';
    }

    function runLocationSearch() {
        if (!searchInput) return;
        var q = searchInput.value.trim();
        if (clearSearchBtn) clearSearchBtn.style.display = q ? 'block' : 'none';
        if (q.length < 2) {
            closeSearchDropdown();
            return;
        }

        var qUpper = q.toUpperCase();
        var items = [];

        // 1. Cocokkan dengan DIR terdaftar di website
        Object.keys(dirFileMap).forEach(function(dirName) {
            if (dirName.toUpperCase().indexOf(qUpper) !== -1 && items.length < 4) {
                items.push({
                    kind: 'dir',
                    dirName: dirName,
                    shortLabel: dirName,
                    subLabel: 'Data poligon DIR di website',
                    label: dirName
                });
            }
        });

        // 2. Cocokkan cepat dengan daftar Kabupaten Kalbar
        Object.keys(KALBAR_COORDS).forEach(function(kab) {
            if (kab.indexOf(qUpper) !== -1 && items.length < 6) {
                items.push({
                    kind: 'area',
                    lat: KALBAR_COORDS[kab][0],
                    lng: KALBAR_COORDS[kab][1],
                    shortLabel: kab,
                    subLabel: 'Kabupaten/Kota, Kalimantan Barat',
                    label: kab
                });
            }
        });

        renderSearchDropdown(items);

        // 3. Cari desa/kecamatan/sungai via Nominatim (dibatasi Kalimantan Barat)
        fetch('https://nominatim.openstreetmap.org/search?format=json&limit=5&q=' + encodeURIComponent(q + ', Kalimantan Barat, Indonesia'))
            .then(function(r) { return r.ok ? r.json() : []; })
            .then(function(res) {
                if (!Array.isArray(res) || res.length === 0) return;
                res.forEach(function(r) {
                    var lat = parseFloat(r.lat);
                    var lng = parseFloat(r.lon);
                    if (isNaN(lat) || isNaN(lng)) return;
                    var parts = String(r.display_name || '').split(',');
                    var shortName = parts.slice(0, 2).join(',').trim() || q;
                    var subName = parts.slice(2, 4).join(',').trim();
                    items.push({
                        kind: 'area',
                        lat: lat,
                        lng: lng,
                        shortLabel: shortName,
                        subLabel: subName || 'Kalimantan Barat',
                        label: shortName
                    });
                });
                renderSearchDropdown(items.slice(0, 8));
            })
            .catch(function() {});
    }

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(runLocationSearch, 350);
        });
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(searchTimer);
                runLocationSearch();
            }
        });
    }
    if (searchBtn) searchBtn.addEventListener('click', runLocationSearch);
    if (clearSearchBtn) {
        clearSearchBtn.addEventListener('click', function() {
            if (searchInput) searchInput.value = '';
            clearSearchBtn.style.display = 'none';
            closeSearchDropdown();
        });
    }
    document.addEventListener('click', function(e) {
        var wrap = document.getElementById('mapSearchWrap');
        if (wrap && !wrap.contains(e.target)) closeSearchDropdown();
    });

    document.getElementById('manualInputForm').addEventListener('submit', function(e) {
        if (!geomInput.value) {
            e.preventDefault();
            alert('Silakan isi koordinat atau pilih wilayah agar lokasi/poligon muncul di peta terlebih dahulu.');
        }
    });
})();
</script>
@endpush
