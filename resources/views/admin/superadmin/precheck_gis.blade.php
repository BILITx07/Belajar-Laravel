@extends('admin.layout')

@section('title', 'Cek File GIS — SIPDIRA Spasial')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    .superadmin-precheck-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
    }
    .superadmin-precheck-dropzone {
        padding: 28px 18px;
        border: 2px dashed #cbd5e1;
        border-radius: 14px;
        background: #f8fafc;
        text-align: center;
        cursor: pointer;
        transition: border-color .2s ease, background .2s ease;
    }
    .superadmin-precheck-dropzone:hover,
    .superadmin-precheck-dropzone.dragover {
        border-color: #10143a;
        background: #eff6ff;
    }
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
        height: clamp(360px, 58vh, 620px);
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        z-index: 1;
    }
    @media (max-width: 767.98px) {
        #superadminPrecheckMap {
            height: 420px;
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

    <div class="row">
        <div class="col-lg-5 mb-4">
            <div class="superadmin-precheck-card p-3 p-md-4 h-100">
                <div class="form-group">
                    <label for="superadminGisCategory" class="font-weight-bold text-dark small">Kategori Lapisan</label>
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

                <div class="form-group">
                    <label for="superadminGisCrs" class="font-weight-bold text-dark small">Sistem Koordinat</label>
                    <select id="superadminGisCrs" class="form-control">
                        <option value="auto" selected>Otomatis dari metadata file</option>
                        <option value="4326">WGS84 (EPSG:4326)</option>
                        <option value="3857">Web Mercator (EPSG:3857)</option>
                        <option value="54034">World Cylindrical Equal Area (ESRI:54034)</option>
                        <option value="32648">UTM Zona 48N (EPSG:32648)</option>
                        <option value="32748">UTM Zona 48S (EPSG:32748)</option>
                        <option value="32649">UTM Zona 49N (EPSG:32649)</option>
                        <option value="32749">UTM Zona 49S (EPSG:32749)</option>
                    </select>
                    <small class="form-text text-muted">Otomatis memakai metadata CRS file. Jika metadata salah/tidak ada atau koordinat UTM ambigu, pilih CRS sumber yang benar.</small>
                </div>

                <div class="superadmin-precheck-dropzone mb-3" id="superadminPrecheckDropzone" role="button" tabindex="0">
                    <input type="file" id="superadminPrecheckFileInput" accept=".geojson,.json,.zip" class="d-none">
                    <i class="fas fa-file-code fa-2x text-primary mb-2" aria-hidden="true"></i>
                    <div class="font-weight-bold text-dark">Pilih atau Tarik File Spasial ke Sini</div>
                    <div class="text-muted small mt-1">Mendukung <code>.geojson</code>, <code>.json</code> (GeoJSON / Esri JSON), dan <code>.zip</code> (GeoJSON atau Shapefile)</div>
                    <div class="small text-muted mt-2" id="superadminPrecheckSelectedName"></div>
                </div>

                <div id="superadminPrecheckResults" class="d-none">
                    <h6 class="font-weight-bold text-dark mb-3">
                        <i class="fas fa-clipboard-check mr-1 text-success" aria-hidden="true"></i> Hasil Pemeriksaan
                    </h6>
                    <div id="superadminPrecheckResultsList"></div>
                    <button type="button" id="superadminPrecheckUploadButton" class="btn btn-block font-weight-bold text-white mt-3"
                            style="background:#10143a;border-radius:9px;" disabled>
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
            </div>
        </div>

        <div class="col-lg-7 mb-4">
            <div class="superadmin-precheck-card p-3">
                <div class="d-flex align-items-center justify-content-between flex-wrap mb-2" style="gap:8px;">
                    <span class="font-weight-bold text-dark small">
                        <i class="fas fa-map-marked-alt text-success mr-1" aria-hidden="true"></i> Pratinjau Geometri di Peta
                    </span>
                    <span id="superadminPrecheckMapBadge" class="badge badge-light border text-muted">Menunggu file...</span>
                </div>
                <div id="superadminPrecheckMap" aria-label="Peta pratinjau berkas GIS"></div>
                <div id="superadminPrecheckMapNote" class="small text-muted mt-2">
                    Pratinjau lokal. File belum aktif sampai proses unggah berhasil.
                </div>
            </div>
        </div>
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
