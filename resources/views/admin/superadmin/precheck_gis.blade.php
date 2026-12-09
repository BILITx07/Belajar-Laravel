@extends('admin.layout')

@section('title', 'Cek File GIS — SIPDIRA Spasial')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    .leaflet-popup-content {
        width: min(var(--popup-card-width, 280px), calc(100vw - 48px));
        max-width: calc(100vw - 48px);
        margin: 0 !important;
        box-sizing: border-box;
    }
    .leaflet-popup-content strong,
    .leaflet-popup-content span { overflow-wrap: anywhere; }
    .leaflet-popup-close-button { display: none !important; }
    .precheck-feature-popup {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        min-width: 220px;
        max-width: 340px;
        color: #0f172a;
        font-weight: 700;
        overflow-wrap: anywhere;
    }
    .precheck-feature-popup-close {
        flex: 0 0 26px;
        width: 26px;
        height: 26px;
        padding: 0;
        border: 1px solid #e2e8f0;
        border-radius: 50%;
        background: #f8fafc;
        color: #475569;
        font-size: 18px;
        line-height: 1;
        cursor: pointer;
    }
    .precheck-feature-popup-close:hover { background: #e2e8f0; color: #10143a; }
    #superadminGisPrecheck {
        --precheck-navy: #10143a;
        --precheck-muted: #64748b;
        --precheck-line: #e2e8f0;
        --precheck-paper: #f8fafc;
    }
    .precheck-workspace {
        display: grid;
        grid-template-columns: 285px minmax(0, 1fr);
        gap: 18px;
        align-items: stretch;
    }
    .superadmin-precheck-card {
        min-width: 0;
        background: #fff;
        border: 1px solid var(--precheck-line);
        border-radius: 14px;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
    }
    .precheck-sidebar { padding: 20px; }
    .precheck-map-panel { padding: 18px; }
    .precheck-label {
        display: block;
        margin-bottom: 7px;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
    }
    .precheck-sidebar .form-control {
        min-height: 42px;
        border-color: #cbd5e1;
        border-radius: 8px;
        color: #0f172a;
        font-size: 13px;
    }
    .superadmin-precheck-dropzone {
        padding: 22px 14px;
        border: 1.5px dashed #94a3b8;
        border-radius: 12px;
        background: var(--precheck-paper);
        text-align: center;
        cursor: pointer;
        transition: border-color .2s ease, background .2s ease, transform .2s ease;
    }
    .superadmin-precheck-dropzone:hover,
    .superadmin-precheck-dropzone.dragover {
        border-color: #10143a;
        background: #eff6ff;
    }
    .superadmin-precheck-dropzone.dragover { transform: translateY(-1px); }
    .precheck-selected-file {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 9px 10px;
        margin: -3px 0 16px;
        border: 1px solid var(--precheck-line);
        border-radius: 9px;
        background: #fff;
    }
    .precheck-selected-name {
        overflow: hidden;
        color: #334155;
        font-size: 12px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .precheck-cancel-file {
        flex: 0 0 auto;
        border: 0;
        padding: 4px 7px;
        border-radius: 6px;
        background: #fff1f2;
        color: #be123c;
        font-size: 11px;
        font-weight: 700;
    }
    .precheck-cancel-file:hover { background: #ffe4e6; }
    .superadmin-precheck-row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 12px;
        margin-bottom: 8px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #f8fafc;
        font-size: .82rem;
    }
    #superadminPrecheckMap {
        width: 100%;
        height: clamp(540px, 62vh, 800px);
        border: 1px solid var(--precheck-line);
        border-radius: 10px;
        z-index: 1;
    }
    .precheck-map-heading { color: #334155; font-size: 14px; font-weight: 700; }
    .precheck-map-note { color: var(--precheck-muted); font-size: 12px; }
    .precheck-upload-button {
        min-height: 43px;
        border: 1px solid var(--precheck-navy);
        border-radius: 8px;
        background: var(--precheck-navy);
        font-size: 13px;
    }
    .superadmin-precheck-row { font-size: 12px; }
    .superadmin-precheck-row .badge { flex: 0 0 auto; align-self: flex-start; }
    @media (max-width: 767.98px) {
        .precheck-workspace { grid-template-columns: minmax(0, 1fr); }
        .precheck-sidebar, .precheck-map-panel { padding: 16px; }
        #superadminPrecheckMap {
            height: min(65vh, 620px);
            min-height: 380px;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0" id="superadminGisPrecheck"
     data-upload-url="{{ route('admin.upload') }}"
     data-preview-url="{{ route('admin.preview-peta') }}">
    <section class="admin-page-heading" aria-labelledby="adminPageTitle">
        <div class="admin-page-heading-main">
            <div class="admin-page-heading-copy">
                <div class="admin-page-heading-eyebrow">Validasi Berkas GIS</div>
                <h1 class="admin-page-heading-title" id="adminPageTitle">Cek &amp; Uji File GIS (Pre-Check)</h1>
                <p class="admin-page-heading-description">Periksa format, koordinat, dan pratinjau peta sebelum mengunggah berkas langsung ke data aktif Super Admin.</p>
            </div>
        </div>
    </section>

    <div class="precheck-workspace">
        <section class="superadmin-precheck-card precheck-sidebar" aria-label="Pemilihan dan pemeriksaan berkas">
                <div class="form-group mb-3">
                    <label for="superadminGisCategory" class="precheck-label">Kategori Lapisan</label>
                    <select id="superadminGisCategory" class="form-control">
                        <option value="auto">Otomatis dari nama file</option>
                        <option value="baku">Lahan Baku</option>
                        <option value="fungsional">Lahan Fungsional</option>
                        <option value="potensial">Lahan Potensial</option>
                        <option value="saluran">Jaringan Saluran</option>
                        <option value="bangunan">Bangunan Air</option>
                        <option value="ws_kapuas">Wilayah Sungai Kapuas</option>
                        <option value="custom">Layer Kustom</option>
                    </select>
                </div>

                <div class="superadmin-precheck-dropzone mb-3" id="superadminPrecheckDropzone" role="button" tabindex="0" aria-describedby="precheckFileFormats">
                    <input type="file" id="superadminPrecheckFileInput" accept=".geojson,.json,.zip" class="d-none">
                    <i class="fas fa-file-code fa-2x text-primary mb-2" aria-hidden="true"></i>
                    <div class="font-weight-bold text-dark">Pilih atau tarik file GIS</div>
                    <div class="text-muted small mt-1" id="precheckFileFormats">GeoJSON, Esri JSON, atau ZIP berisi Shapefile</div>
                </div>
                <div class="precheck-selected-file d-none" id="superadminPrecheckSelectedFile">
                    <span class="precheck-selected-name" id="superadminPrecheckSelectedName"></span>
                    <button type="button" id="superadminPrecheckCancelFile" class="precheck-cancel-file" aria-label="Batalkan file terpilih">Batalkan</button>
                </div>

                <div id="superadminPrecheckResults" class="d-none">
                    <h6 class="font-weight-bold text-dark mb-3">
                        <i class="fas fa-clipboard-check mr-1 text-success" aria-hidden="true"></i> Hasil Pemeriksaan
                    </h6>
                    <div id="superadminPrecheckResultsList"></div>
                    <button type="button" id="superadminPrecheckUploadButton" class="btn btn-block font-weight-bold text-white mt-3 precheck-upload-button" disabled>
                        <i class="fas fa-cloud-upload-alt text-warning mr-1" aria-hidden="true"></i> Unggah Langsung ke Data Aktif
                    </button>
                    <div id="superadminPrecheckUploadStatus" class="small mt-2" role="status" aria-live="polite"></div>
                </div>

                <div id="superadminPrecheckHint" class="text-muted small">
                    <strong>Periksa sebelum mengunggah:</strong>
                    <ul class="pl-3 mb-0 mt-1">
                        <li>Nama file disarankan memakai awalan <code>Baku_</code>, <code>Fungsional_</code>, <code>Potensial_</code>, <code>Bangunan_</code>, atau <code>Saluran_</code>.</li>
                        <li>Pastikan koordinat menggunakan WGS84 atau UTM zona 48N/49N dan berada di wilayah Kalimantan Barat.</li>
                    </ul>
                    <div class="alert alert-warning small mt-3 mb-0 py-2" role="note">
                        Berkas yang berhasil diunggah langsung aktif pada peta dan tidak masuk antrean verifikasi.
                    </div>
                </div>
        </section>

        <section class="superadmin-precheck-card precheck-map-panel" aria-label="Pratinjau peta">
                <div class="d-flex align-items-center justify-content-between flex-wrap mb-2" style="gap:8px;">
                    <span class="precheck-map-heading">
                        <i class="fas fa-map-marked-alt text-success mr-1" aria-hidden="true"></i> Pratinjau Geometri di Peta
                    </span>
                    <span id="superadminPrecheckMapBadge" class="badge badge-light border text-muted">Menunggu file...</span>
                </div>
                <div id="superadminPrecheckMap" aria-label="Peta pratinjau berkas GIS"></div>
                <div id="superadminPrecheckMapNote" class="precheck-map-note mt-2">
                    Pratinjau lokal. File belum aktif sampai proses unggah berhasil.
                </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/proj4js/2.9.0/proj4.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://unpkg.com/shpjs@4.0.4/dist/shp.min.js"></script>
<script src="{{ asset('js/admin-superadmin-gis-precheck.js') }}?v={{ filemtime(public_path('js/admin-superadmin-gis-precheck.js')) }}"
        onerror="document.getElementById('superadminPrecheckMapBadge').textContent='Skrip peta gagal dimuat';document.getElementById('superadminPrecheckMapNote').textContent='Muat ulang halaman. Jika tetap gagal, periksa koneksi ke server.'"></script>
@endpush
