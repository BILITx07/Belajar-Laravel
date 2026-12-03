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
    #manualDrawMap {
        width: 100%;
        height: 490px;
        border-radius: 12px;
        border: 1.5px solid #cbd5e1;
        z-index: 1;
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
        'bangunan' => [
            'title' => 'Input Manual Bangunan Air',
            'desc'  => 'Tambah titik lokasi bangunan air (pintu air, bendung, gorong-gorong, dll.) sesuai struktur data Bangunan.',
            'icon'  => 'fa-archway',
            'geom'  => 'Titik (Point) — klik langsung pada peta atau isi koordinat Lat/Lng',
        ],
        'saluran' => [
            'title' => 'Input Manual Saluran Air',
            'desc'  => 'Gambar jalur saluran irigasi (primer, sekunder, tersier, pembuang) dengan perhitungan panjang otomatis.',
            'icon'  => 'fa-water',
            'geom'  => 'Garis (Polyline) — gunakan ikon garis di kiri atas peta untuk menggambar jalur',
        ],
        'dir' => [
            'title' => 'Input Manual Daerah Irigasi Rawa (DIR)',
            'desc'  => 'Tambah batas poligon Daerah Irigasi Rawa (Baku, Fungsional, atau Potensial) beserta atribut wilayah & teknis.',
            'icon'  => 'fa-draw-polygon',
            'geom'  => 'Poligon (Polygon) — gunakan ikon poligon di kiri atas peta untuk menggambar area DIR',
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

        <div class="manual-type-tabs">
            <a href="{{ route('admin.manual-input', ['type' => 'bangunan']) }}"
               class="manual-type-tab {{ $type === 'bangunan' ? 'active' : '' }}">
                <i class="fas fa-archway"></i> Bangunan Air
            </a>
            <a href="{{ route('admin.manual-input', ['type' => 'saluran']) }}"
               class="manual-type-tab {{ $type === 'saluran' ? 'active' : '' }}">
                <i class="fas fa-water"></i> Saluran Air
            </a>
            <a href="{{ route('admin.manual-input', ['type' => 'dir']) }}"
               class="manual-type-tab {{ $type === 'dir' ? 'active' : '' }}">
                <i class="fas fa-draw-polygon"></i> Data DIR
            </a>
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
                    <i class="fas fa-list mr-1"></i> Cek Status Pengajuan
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
            {{-- KOLOM KIRI: FORM DATA SESUAI STRUKTUR WEBSITE --}}
            <div class="col-lg-5 mb-4">
                <div class="manual-card">
                    <div class="manual-card-header">
                        <h6><i class="fas fa-edit mr-2 text-primary"></i>Atribut Data ({{ strtoupper($type) }})</h6>
                        <span class="badge badge-light border text-muted">Standar GeoJSON BWS</span>
                    </div>
                    <div class="manual-card-body">

                        {{-- ══ FORM BANGUNAN AIR ══ --}}
                        @if($type === 'bangunan')
                            <div class="form-group">
                                <label class="form-label-bws">Nama / Nomenklatur Bangunan <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control form-control-bws"
                                       value="{{ old('name') }}" placeholder="Contoh: PMK-2PA02-S52-ANUGRAH I" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label-bws">Keterangan / Status Penanganan</label>
                                <select name="ket" class="form-control form-control-bws">
                                    @foreach(['Baik', 'Rehabilitasi', 'Pemeliharaan', 'Pemeliharaan Rutin', 'Rusak'] as $opt)
                                        <option value="{{ $opt }}" {{ old('ket') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-6">
                                    <label class="form-label-bws">Latitude (Y)</label>
                                    <input type="text" inputmode="decimal" id="manualLatInput" class="form-control form-control-bws"
                                           placeholder="Contoh: -0.056447">
                                </div>
                                <div class="form-group col-6">
                                    <label class="form-label-bws">Longitude (X)</label>
                                    <input type="text" inputmode="decimal" id="manualLngInput" class="form-control form-control-bws"
                                           placeholder="Contoh: 109.350526">
                                </div>
                            </div>
                            <div id="coordErrorMsg" class="small text-danger font-weight-bold mb-2" style="display:none;"></div>
                            <small class="text-muted d-block mb-3">
                                <i class="fas fa-info-circle mr-1"></i>Klik langsung di peta sebelah kanan, geser pin, atau ketik Lat/Lng (gunakan titik atau koma desimal, mis. <code>109.350526</code>).
                            </small>

                        {{-- ══ FORM SALURAN AIR ══ --}}
                        @elseif($type === 'saluran')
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
                                           placeholder="Otomatis dari gambar peta">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label-bws">Keterangan</label>
                                <select name="ket" class="form-control form-control-bws">
                                    @foreach(['Pemeliharaan Rutin', 'Rehabilitasi', 'Baik', 'Peningkatan', 'Rusak'] as $opt)
                                        <option value="{{ $opt }}" {{ old('ket') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>

                        {{-- ══ FORM DATA DIR ══ --}}
                        @else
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
                                    <select name="kabupaten" class="form-control form-control-bws" required>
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
                                           placeholder="Otomatis dari poligon">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label class="form-label-bws">Kecamatan</label>
                                    <input type="text" name="kecamatan" class="form-control form-control-bws"
                                           value="{{ old('kecamatan') }}" placeholder="Opsional">
                                </div>
                                <div class="form-group col-md-6">
                                    <label class="form-label-bws">Desa / Kelurahan</label>
                                    <input type="text" name="desa_kel" class="form-control form-control-bws"
                                           value="{{ old('desa_kel') }}" placeholder="Opsional">
                                </div>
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
                        @endif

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
                                   placeholder="Kosongkan untuk otomatis sesuai nama data">
                        </div>

                        @if(!$isSA)
                            <div class="form-group">
                                <label class="form-label-bws">Catatan untuk Superadmin (Opsional)</label>
                                <textarea name="catatan" rows="2" class="form-control form-control-bws"
                                          placeholder="Contoh: Penambahan titik bangunan baru hasil survei lapangan">{{ old('catatan') }}</textarea>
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
                        <div id="manualDrawMap"></div>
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
<script>
(function() {
    var modeType = @json($type);
    var geomInput = document.getElementById('geometryJsonInput');
    var statusPill = document.getElementById('geomStatusPill');
    var targetModeSel = document.getElementById('targetModeSelect');
    var existingWrap = document.getElementById('existingFileWrap');
    var newNameWrap = document.getElementById('newFileNameWrap');

    if (targetModeSel) {
        function syncTargetMode() {
            var isExisting = targetModeSel.value === 'existing';
            if (existingWrap) existingWrap.style.display = isExisting ? 'block' : 'none';
            if (newNameWrap) newNameWrap.style.display = isExisting ? 'none' : 'block';
        }
        targetModeSel.addEventListener('change', syncTargetMode);
        syncTargetMode();
    }

    // Inisialisasi Peta Kalimantan Barat
    var map = L.map('manualDrawMap').setView([0.05, 110.2], 7);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    var drawnItems = new L.FeatureGroup();
    map.addLayer(drawnItems);

    var drawOptions = {
        edit: modeType === 'bangunan' ? false : { featureGroup: drawnItems, remove: true },
        draw: {
            polygon: modeType === 'dir' ? { allowIntersection: false, showArea: true, shapeOptions: { color: '#16a34a', weight: 2.5 } } : false,
            polyline: modeType === 'saluran' ? { shapeOptions: { color: '#0284c7', weight: 4 } } : false,
            marker: false,
            rectangle: false,
            circle: false,
            circlemarker: false
        }
    };
    if (modeType !== 'bangunan') {
        var drawControl = new L.Control.Draw(drawOptions);
        map.addControl(drawControl);
    }

    function setStatus(ready, label) {
        statusPill.className = 'geom-status-pill ' + (ready ? 'ready' : 'empty');
        statusPill.innerHTML = ready
            ? '<i class="fas fa-check-circle"></i> ' + label
            : '<i class="fas fa-exclamation-circle"></i> Belum digambar';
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
        var sqMeters = L.GeometryUtil.geodesicArea(latlngs);
        return sqMeters / 10000;
    }

    function syncLayerToInput(layer) {
        var gj = layer.toGeoJSON();
        geomInput.value = JSON.stringify(gj.geometry);

        if (modeType === 'bangunan' && layer.getLatLng) {
            var ll = layer.getLatLng();
            var latIn = document.getElementById('manualLatInput');
            var lngIn = document.getElementById('manualLngInput');
            if (latIn) latIn.value = ll.lat.toFixed(6);
            if (lngIn) lngIn.value = ll.lng.toFixed(6);
            setStatus(true, 'Titik: ' + ll.lat.toFixed(5) + ', ' + ll.lng.toFixed(5));
        } else if (modeType === 'saluran' && layer.getLatLngs) {
            var meters = haversineMeters(layer.getLatLngs());
            var pIn = document.getElementById('saluranPanjangInput');
            if (pIn) pIn.value = meters.toFixed(2);
            setStatus(true, 'Garis siap (' + Math.round(meters) + ' m)');
        } else if (modeType === 'dir' && layer.getLatLngs) {
            var rings = layer.getLatLngs();
            var ha = ringAreaHectares(Array.isArray(rings[0]) ? rings[0] : rings);
            var lIn = document.getElementById('dirLuasInput');
            if (lIn && ha > 0) lIn.value = ha.toFixed(2);
            setStatus(true, 'Poligon siap (~' + ha.toFixed(2) + ' Ha)');
        }
    }

    map.on(L.Draw.Event.CREATED, function(e) {
        drawnItems.clearLayers();
        drawnItems.addLayer(e.layer);
        syncLayerToInput(e.layer);
    });

    map.on(L.Draw.Event.EDITED, function(e) {
        e.layers.eachLayer(function(layer) {
            syncLayerToInput(layer);
        });
    });

    map.on(L.Draw.Event.DELETED, function() {
        if (drawnItems.getLayers().length === 0) {
            geomInput.value = '';
            setStatus(false, '');
        }
    });

    // Khusus Bangunan Air: klik langsung di peta, geser pin, atau ketik koordinat (support titik, koma, & DMS)
    if (modeType === 'bangunan') {
        function parseCoordValue(raw) {
            if (!raw) return NaN;
            var s = String(raw).trim();
            // Cek format DMS: 109° 0' 21,193" E
            var dms = s.match(/(-?\d+(?:[.,]\d+)?)\s*°\s*(\d+(?:[.,]\d+)?)?\s*['’]?\s*(\d+(?:[.,]\d+)?)?\s*["”]?\s*([NSEW])?/i);
            if (dms && s.indexOf('°') !== -1) {
                var deg = parseFloat(dms[1].replace(',', '.')) || 0;
                var min = parseFloat((dms[2] || '0').replace(',', '.')) || 0;
                var sec = parseFloat((dms[3] || '0').replace(',', '.')) || 0;
                var val = Math.abs(deg) + min / 60 + sec / 3600;
                var dir = (dms[4] || '').toUpperCase();
                if (deg < 0 || dir === 'S' || dir === 'W') val = -val;
                return val;
            }
            // Ganti koma desimal menjadi titik
            return parseFloat(s.replace(/\s+/g, '').replace(',', '.'));
        }

        function placeDraggableMarker(lat, lng, shouldCenter) {
            drawnItems.clearLayers();
            var marker = L.marker([lat, lng], { draggable: true }).addTo(drawnItems);
            marker.on('dragend', function() {
                syncLayerToInput(marker);
            });
            if (shouldCenter) {
                map.setView([lat, lng], Math.max(map.getZoom(), 14));
            }
            syncLayerToInput(marker);
        }

        map.on('click', function(e) {
            var errEl = document.getElementById('coordErrorMsg');
            if (errEl) errEl.style.display = 'none';
            placeDraggableMarker(e.latlng.lat, e.latlng.lng, false);
        });

        function updateFromManualCoords() {
            var latRaw = (document.getElementById('manualLatInput') || {}).value;
            var lngRaw = (document.getElementById('manualLngInput') || {}).value;
            var errEl = document.getElementById('coordErrorMsg');
            if (!latRaw && !lngRaw) {
                if (errEl) errEl.style.display = 'none';
                return;
            }

            var lat = parseCoordValue(latRaw);
            var lng = parseCoordValue(lngRaw);

            if (isNaN(lat) || isNaN(lng)) return;

            if (lat < -90 || lat > 90 || lng < -180 || lng > 180) {
                if (errEl) {
                    errEl.textContent = 'Koordinat di luar jangkauan! Pastikan pakai titik/koma desimal (mis. Lat: -0.056447, Lng: 109.350526).';
                    errEl.style.display = 'block';
                }
                geomInput.value = '';
                setStatus(false, '');
                return;
            }

            if (errEl) errEl.style.display = 'none';
            drawnItems.clearLayers();
            var marker = L.marker([lat, lng], { draggable: true }).addTo(drawnItems);
            marker.on('dragend', function() {
                syncLayerToInput(marker);
            });
            map.setView([lat, lng], Math.max(map.getZoom(), 14));
            geomInput.value = JSON.stringify({ type: 'Point', coordinates: [lng, lat] });
            setStatus(true, 'Titik: ' + lat.toFixed(5) + ', ' + lng.toFixed(5));
        }

        var latEl = document.getElementById('manualLatInput');
        var lngEl = document.getElementById('manualLngInput');
        if (latEl) {
            latEl.addEventListener('input', updateFromManualCoords);
            latEl.addEventListener('change', updateFromManualCoords);
        }
        if (lngEl) {
            lngEl.addEventListener('input', updateFromManualCoords);
            lngEl.addEventListener('change', updateFromManualCoords);
        }
    }

    // Pulihkan gambar jika validasi server gagal (old input)
    if (geomInput.value) {
        try {
            var oldGeom = JSON.parse(geomInput.value);
            var restored = L.geoJSON({ type: 'Feature', geometry: oldGeom, properties: {} });
            restored.eachLayer(function(l) {
                drawnItems.addLayer(l);
                syncLayerToInput(l);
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

    document.getElementById('manualInputForm').addEventListener('submit', function(e) {
        if (!geomInput.value) {
            e.preventDefault();
            alert('Silakan tentukan lokasi atau gambar bentuk pada peta terlebih dahulu.');
        }
    });
})();
</script>
@endpush
