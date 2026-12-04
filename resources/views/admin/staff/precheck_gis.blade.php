@extends('admin.layout')

@section('title', 'Cek File GIS — SIPDIRA Spasial')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    .tool-soft-card {
        background: #ffffff;
        border: 1px solid #e7e5df;
        border-radius: 20px;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .precheck-dropzone {
        border: 2px dashed #cbd5e1;
        border-radius: 16px;
        padding: 28px 18px;
        text-align: center;
        background: #f8fafc;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .precheck-dropzone:hover,
    .precheck-dropzone.dragover {
        border-color: #10143a;
        background: #eff6ff;
    }
    .precheck-category-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .check-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 12px;
        border-radius: 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        margin-bottom: 8px;
        font-size: 0.83rem;
    }
    #precheckMap {
        width: 100%;
        height: clamp(360px, 55vh, 560px);
        border-radius: 14px;
        border: 1px solid #cbd5e1;
        z-index: 1;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    <section class="admin-page-heading" aria-labelledby="adminPageTitle">
        <div class="admin-page-heading-main">
            <div class="admin-page-heading-copy">
                <div class="admin-page-heading-eyebrow">Pratinjau &amp; Validasi GIS</div>
                <h1 class="admin-page-heading-title" id="adminPageTitle">Cek &amp; Uji File GIS (Pre-Check)</h1>
                <p class="admin-page-heading-description">Pilih kategori, tinjau perubahan pada peta, lalu ajukan berkas untuk diverifikasi Superadmin.</p>
            </div>
        </div>
    </section>

    <div class="row">
        <div class="col-lg-5 mb-4">
            <div class="tool-soft-card p-4 h-100">
                <div class="precheck-category-card p-3 mb-3">
                    <label for="precheckCategory" class="font-weight-bold text-dark mb-1 d-block" style="font-size:0.82rem;">
                        Kategori Lapisan Peta
                    </label>
                    <select id="precheckCategory" class="form-control" style="border-radius:8px;font-size:0.84rem;font-weight:600;border-color:#cbd5e1;">
                        <option value="auto" selected>Otomatis (sesuai nama berkas)</option>
                        <option value="baku">Lahan Baku (DIR Baku)</option>
                        <option value="fungsional">Lahan Fungsional (Aktif Teraliri)</option>
                        <option value="potensial">Lahan Potensial (Pengembangan)</option>
                        <option value="saluran">Jaringan Saluran Air</option>
                        <option value="bangunan">Bangunan Air &amp; Bendung</option>
                        <option value="ws_kapuas">Wilayah Sungai Kapuas</option>
                        <option value="custom">Layer Kustom</option>
                    </select>
                    <small class="text-muted d-block mt-1" style="font-size:0.72rem;">
                        Kategori ini ikut dikirim bersama pengajuan berkas.
                    </small>
                </div>

                <div class="precheck-dropzone mb-3" id="precheckDropzone">
                    <input type="file" id="precheckFileInput" accept=".geojson,.json,.zip" class="d-none">
                    <i class="fas fa-file-code fa-2x text-primary mb-2"></i>
                    <div class="font-weight-bold text-dark">Pilih atau Tarik File Spasial ke Sini</div>
                    <div class="text-muted small mt-1">Mendukung <code>.geojson</code>, <code>.json</code> (GeoJSON / Esri JSON), dan <code>.zip</code> (Shapefile)</div>
                    <div class="text-muted small mt-2">Berkas dipratinjau di browser; belum dikirim ke server.</div>
                </div>

                <div id="precheckSummary" style="display: none;">
                    <h6 class="font-weight-bold text-dark mb-3"><i class="fas fa-clipboard-check mr-1 text-success"></i> Hasil Pemeriksaan</h6>
                    <div id="precheckResultsList"></div>

                    <div class="mt-3 d-flex flex-wrap" style="gap: 8px;">
                        <button type="button" id="btnDirectSubmitPrecheck" class="btn btn-sm font-weight-bold text-white flex-fill" style="background:#10143a;border-radius:10px;padding:9px 14px;">
                            <i class="fas fa-paper-plane text-warning mr-1"></i> Ajukan File Ini ke Verifikasi
                        </button>
                    </div>
                    <div id="directSubmitStatus" class="mt-2 small"></div>
                </div>

                <div id="precheckEmptyHint" class="text-muted small">
                    <strong>Tips agar tidak ditolak:</strong>
                    <ul class="pl-3 mb-0 mt-1">
                        <li>Gunakan awalan nama: <code>Baku_</code>, <code>Fungsional_</code>, <code>Potensial_</code>, <code>Bangunan_</code>, atau <code>Saluran_</code>.</li>
                        <li>Pastikan koordinat berada di wilayah Kalimantan Barat (<code>WGS84</code> atau <code>UTM 48N/49N</code>).</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-7 mb-4">
            <div class="tool-soft-card p-3">
                <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                    <span class="font-weight-bold text-dark small">Pratinjau Geometri di Peta</span>
                    <span id="precheckMapBadge" class="badge badge-light border text-muted">Menunggu file...</span>
                </div>
                <div class="d-flex align-items-center justify-content-between flex-wrap mb-2 px-1" style="gap:8px;">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Mode pratinjau peta">
                        <button type="button" id="btnPrecheckBefore" class="btn btn-outline-secondary font-weight-bold" aria-pressed="false">
                            Sebelum Upload
                        </button>
                        <button type="button" id="btnPrecheckAfter" class="btn btn-primary font-weight-bold" aria-pressed="true">
                            Sesudah Upload
                        </button>
                    </div>
                    <small id="precheckPreviewNote" class="text-muted">Pratinjau lokal sebelum berkas diajukan.</small>
                </div>
                <div id="precheckMap"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/proj4js/2.9.0/proj4.js"></script>
<script src="https://unpkg.com/shpjs@4.0.4/dist/shp.min.js"></script>
<script>
(function() {
    if (typeof proj4 !== 'undefined') {
        proj4.defs('EPSG:32649', '+proj=utm +zone=49 +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:32749', '+proj=utm +zone=49 +south +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:32648', '+proj=utm +zone=48 +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:32748', '+proj=utm +zone=48 +south +datum=WGS84 +units=m +no_defs');
    }

    var map = L.map('precheckMap').setView([0.05, 110.2], 7);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
    var previewGroup = new L.FeatureGroup().addTo(map);

    var dropzone = document.getElementById('precheckDropzone');
    var fileInput = document.getElementById('precheckFileInput');
    var summaryBox = document.getElementById('precheckSummary');
    var emptyHint = document.getElementById('precheckEmptyHint');
    var resultsList = document.getElementById('precheckResultsList');
    var mapBadge = document.getElementById('precheckMapBadge');
    var categorySelect = document.getElementById('precheckCategory');
    var beforeButton = document.getElementById('btnPrecheckBefore');
    var afterButton = document.getElementById('btnPrecheckAfter');
    var previewNote = document.getElementById('precheckPreviewNote');
    var btnDirect = document.getElementById('btnDirectSubmitPrecheck');
    var submitStatus = document.getElementById('directSubmitStatus');
    var currentFile = null;
    var currentGeoJson = null;
    var currentPreviewBounds = null;
    var previewMode = 'after';
    var defaultMapCenter = [-0.15, 109.85];

    dropzone.addEventListener('click', function() { fileInput.click(); });
    beforeButton.addEventListener('click', function() { setPrecheckPreviewMode('before'); });
    afterButton.addEventListener('click', function() { setPrecheckPreviewMode('after'); });
    categorySelect.addEventListener('change', function() {
        if (currentGeoJson) drawPreviewLayer();
    });
    ['dragenter', 'dragover'].forEach(function(evt) {
        dropzone.addEventListener(evt, function(e) { e.preventDefault(); dropzone.classList.add('dragover'); });
    });
    ['dragleave', 'drop'].forEach(function(evt) {
        dropzone.addEventListener(evt, function(e) { e.preventDefault(); dropzone.classList.remove('dragover'); });
    });
    dropzone.addEventListener('drop', function(e) {
        if (e.dataTransfer && e.dataTransfer.files.length > 0) handleFile(e.dataTransfer.files[0]);
    });
    fileInput.addEventListener('change', function() {
        if (this.files && this.files[0]) handleFile(this.files[0]);
    });

    function projectCoord(coord, wkid) {
        if (!Array.isArray(coord) || coord.length < 2) return coord;
        var x = coord[0], y = coord[1];
        if (Math.abs(x) <= 180 && Math.abs(y) <= 90) return [x, y];
        if (typeof proj4 === 'undefined') return [x, y];
        var epsg = (wkid == 32749) ? 'EPSG:32749' : (wkid == 32648) ? 'EPSG:32648' : (wkid == 32748) ? 'EPSG:32748' : 'EPSG:32649';
        try { return proj4(epsg, 'EPSG:4326', [x, y]); } catch (e) { return [x, y]; }
    }

    function transformCoords(coords, wkid) {
        if (!Array.isArray(coords)) return coords;
        if (typeof coords[0] === 'number') return projectCoord(coords, wkid);
        return coords.map(function(c) { return transformCoords(c, wkid); });
    }

    function normalizeData(raw) {
        var detectedUtm = false;
        var wkid = (raw && raw.spatialReference && raw.spatialReference.wkid) || 32649;
        if (raw && raw.type === 'FeatureCollection' && Array.isArray(raw.features)) {
            var fc = {
                type: 'FeatureCollection',
                features: raw.features.map(function(f) {
                    var g = f.geometry;
                    if (!g || !g.coordinates) return null;
                    var flat = JSON.stringify(g.coordinates);
                    if (/\d{6,}/.test(flat)) detectedUtm = true;
                    return { type: 'Feature', properties: f.properties || f.attributes || {}, geometry: { type: g.type, coordinates: transformCoords(g.coordinates, wkid) } };
                }).filter(Boolean)
            };
            return { fc: fc, utm: detectedUtm };
        }
        if (raw && Array.isArray(raw.features)) {
            detectedUtm = true;
            var feats = raw.features.map(function(f) {
                var g = f.geometry || {};
                if (g.rings) return { type: 'Feature', properties: f.attributes || {}, geometry: { type: 'Polygon', coordinates: transformCoords(g.rings, wkid) } };
                if (g.paths) return { type: 'Feature', properties: f.attributes || {}, geometry: { type: 'MultiLineString', coordinates: transformCoords(g.paths, wkid) } };
                if (typeof g.x === 'number' && typeof g.y === 'number') return { type: 'Feature', properties: f.attributes || {}, geometry: { type: 'Point', coordinates: projectCoord([g.x, g.y], wkid) } };
                return null;
            }).filter(Boolean);
            return { fc: { type: 'FeatureCollection', features: feats }, utm: detectedUtm };
        }
        return { fc: null, utm: false };
    }

    function addCheckRow(label, value, ok, warn) {
        var badgeClass = ok ? 'badge-success' : (warn ? 'badge-warning text-dark' : 'badge-danger');
        var icon = ok ? 'fa-check' : (warn ? 'fa-exclamation' : 'fa-times');
        resultsList.innerHTML += '<div class="check-row"><div><div class="font-weight-bold text-dark">' + label + '</div><div class="text-muted">' + value + '</div></div><span class="badge ' + badgeClass + ' px-2 py-1"><i class="fas ' + icon + '"></i></span></div>';
    }

    function handleFile(file) {
        currentFile = file;
        resultsList.innerHTML = '';
        submitStatus.innerHTML = '';
        summaryBox.style.display = 'block';
        emptyHint.style.display = 'none';
        currentGeoJson = null;
        currentPreviewBounds = null;
        previewGroup.clearLayers();
        if (!map.hasLayer(previewGroup)) previewGroup.addTo(map);
        setPrecheckPreviewMode('after');
        mapBadge.textContent = 'Memeriksa berkas...';
        previewNote.textContent = 'Memuat pratinjau lokal; berkas belum dikirim ke server.';

        var name = file.name || '';
        var ext = name.split('.').pop().toLowerCase();
        var prefixOk = /^(Baku|Fungsional|Potensial|Bangunan|Saluran|WS)_/i.test(name);
        addCheckRow('Nama & Awalan Berkas', name + (prefixOk ? ' (Sesuai standar)' : ' (Disarankan pakai awalan Baku_/Bangunan_/Saluran_)'), prefixOk, !prefixOk);

        if (ext === 'zip') {
            file.arrayBuffer().then(function(buf) { return shp(buf); }).then(function(gj) {
                var fc = Array.isArray(gj) ? gj[0] : gj;
                renderCheckedGeoJson(fc, false);
            }).catch(function(err) {
                addCheckRow('Validitas Shapefile ZIP', 'Gagal membaca ZIP: ' + (err.message || err), false, false);
                mapBadge.textContent = 'Format tidak valid';
                previewNote.textContent = 'Berkas tidak dapat ditampilkan. Periksa format ZIP.';
            });
        } else {
            var reader = new FileReader();
            reader.onload = function(e) {
                try {
                    var parsed = JSON.parse(e.target.result);
                    var norm = normalizeData(parsed);
                    renderCheckedGeoJson(norm.fc, norm.utm);
                } catch (err) {
                    addCheckRow('Struktur JSON / GeoJSON', 'File JSON rusak atau tidak valid.', false, false);
                    mapBadge.textContent = 'JSON tidak valid';
                    previewNote.textContent = 'Berkas tidak dapat ditampilkan. Periksa struktur JSON.';
                }
            };
            reader.readAsText(file);
        }
    }

    function renderCheckedGeoJson(fc, isUtm) {
        if (!fc || !fc.features || fc.features.length === 0) {
            addCheckRow('Isi Fitur Spasial', 'Tidak ditemukan fitur geometri di dalam berkas.', false, false);
            mapBadge.textContent = '0 Fitur';
            previewNote.textContent = 'Tidak ada geometri untuk ditampilkan.';
            return;
        }
        var types = {};
        fc.features.forEach(function(f) { if (f.geometry && f.geometry.type) types[f.geometry.type] = true; });
        addCheckRow('Jumlah & Tipe Geometri', fc.features.length + ' fitur (' + Object.keys(types).join(', ') + ')', true, false);
        addCheckRow('Sistem Koordinat', isUtm ? 'Terdeteksi UTM (Otomatis dikonversi ke WGS84)' : 'WGS84 (Lat/Lng)', true, false);

        currentGeoJson = fc;
        drawPreviewLayer();

        if (currentPreviewBounds) {
            var c = currentPreviewBounds.getCenter();
            var inKalbar = (c.lat >= -3.6 && c.lat <= 2.6 && c.lng >= 107.8 && c.lng <= 114.6);
            addCheckRow('Lokasi Kalimantan Barat', 'Pusat: ' + c.lat.toFixed(4) + ', ' + c.lng.toFixed(4) + (inKalbar ? ' (Di dalam wilayah Kalbar)' : ' (Di luar Kalbar — periksa proyeksi!)'), inKalbar, !inKalbar);
            mapBadge.textContent = fc.features.length + ' Fitur Valid';
        }
    }

    function getPreviewCategory() {
        if (categorySelect.value !== 'auto') return categorySelect.value;
        var name = (currentFile && currentFile.name ? currentFile.name : '').toLowerCase();
        if (name.indexOf('kapuas') !== -1 || name.indexOf('das') !== -1 || name.indexOf('ws_') === 0) return 'ws_kapuas';
        if (name.indexOf('fungsional') !== -1) return 'fungsional';
        if (name.indexOf('potensial') !== -1) return 'potensial';
        if (name.indexOf('saluran') !== -1) return 'saluran';
        if (name.indexOf('bangunan') !== -1 || name.indexOf('bendung') !== -1) return 'bangunan';
        if (name.indexOf('custom') !== -1) return 'custom';
        return 'baku';
    }

    function getCategoryStyle(category) {
        var styles = {
            baku: { color: '#059669', fillColor: '#10b981', fillOpacity: 0.38, weight: 2.5 },
            fungsional: { color: '#1d4ed8', fillColor: '#3b82f6', fillOpacity: 0.38, weight: 2.5 },
            potensial: { color: '#d97706', fillColor: '#f59e0b', fillOpacity: 0.38, weight: 2.5 },
            saluran: { color: '#0284c7', fillColor: '#38bdf8', fillOpacity: 0.2, weight: 3 },
            bangunan: { color: '#dc2626', fillColor: '#f87171', fillOpacity: 0.75, weight: 2 },
            ws_kapuas: { color: '#7c3aed', fillColor: '#8b5cf6', fillOpacity: 0.25, weight: 2 },
            custom: { color: '#475569', fillColor: '#94a3b8', fillOpacity: 0.35, weight: 2 }
        };
        return styles[category] || styles.baku;
    }

    function drawPreviewLayer() {
        previewGroup.clearLayers();
        currentPreviewBounds = null;
        if (!currentGeoJson) return;

        var category = getPreviewCategory();
        var style = getCategoryStyle(category);
        L.geoJSON(currentGeoJson, {
            style: style,
            pointToLayer: function(feature, latlng) {
                return L.circleMarker(latlng, {
                    radius: category === 'bangunan' ? 6 : 4,
                    color: style.color,
                    fillColor: style.fillColor,
                    fillOpacity: style.fillOpacity,
                    weight: style.weight
                });
            },
            onEachFeature: function(feature, layer) {
                var properties = feature.properties || {};
                var title = properties.NAMOBJ || properties.Name || properties.Nomenklatu || properties.Nm_Dat_Das || 'Fitur Spasial';
                layer.bindPopup('<strong>' + String(title).replace(/</g, '&lt;') + '</strong>');
            }
        }).addTo(previewGroup);

        var bounds = previewGroup.getBounds();
        if (bounds.isValid()) {
            currentPreviewBounds = bounds;
            if (previewMode === 'after') {
                if (!map.hasLayer(previewGroup)) previewGroup.addTo(map);
                map.fitBounds(bounds, { padding: [30, 30], maxZoom: 15 });
            }
        }
    }

    function setPrecheckPreviewMode(mode) {
        previewMode = mode === 'before' ? 'before' : 'after';
        var showPreview = previewMode === 'after';

        beforeButton.className = showPreview
            ? 'btn btn-outline-secondary font-weight-bold'
            : 'btn btn-primary font-weight-bold';
        afterButton.className = showPreview
            ? 'btn btn-primary font-weight-bold'
            : 'btn btn-outline-secondary font-weight-bold';
        beforeButton.setAttribute('aria-pressed', showPreview ? 'false' : 'true');
        afterButton.setAttribute('aria-pressed', showPreview ? 'true' : 'false');

        if (showPreview) {
            if (!map.hasLayer(previewGroup)) previewGroup.addTo(map);
            if (currentPreviewBounds) {
                map.invalidateSize(false);
                map.fitBounds(currentPreviewBounds, { padding: [30, 30], maxZoom: 15 });
            }
            previewNote.textContent = currentGeoJson
                ? 'Menampilkan berkas terpilih. Berkas belum dikirim ke server.'
                : 'Pilih berkas untuk melihat pratinjau lokal sebelum diajukan.';
            if (currentFile && !currentGeoJson) mapBadge.textContent = 'Berkas belum valid';
            else if (!currentFile) mapBadge.textContent = 'Menunggu file...';
        } else {
            if (map.hasLayer(previewGroup)) map.removeLayer(previewGroup);
            map.setView(defaultMapCenter, 7);
            previewNote.textContent = 'Peta dasar sebelum berkas baru ditampilkan.';
            mapBadge.textContent = currentFile ? 'Peta sebelum upload' : 'Peta dasar';
        }
    }

    btnDirect.addEventListener('click', function() {
        if (!currentFile) return;
        btnDirect.disabled = true;
        submitStatus.innerHTML = '<span class="text-primary"><i class="fas fa-spinner fa-spin mr-1"></i> Mengirim ke antrean verifikasi...</span>';
        var fd = new FormData();
        fd.append('file_geojson', currentFile);
        fd.append('kategori', categorySelect.value || 'auto');
        fd.append('catatan', 'Lolos Pre-Check GIS Staff');
        fetch('{{ route("admin.submissions.store") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: fd
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            btnDirect.disabled = false;
            if (res && res.success) {
                submitStatus.innerHTML = '<span class="text-success font-weight-bold"><i class="fas fa-check-circle mr-1"></i> ' + res.message + '</span>';
            } else {
                submitStatus.innerHTML = '<span class="text-danger font-weight-bold">' + ((res && res.message) || 'Gagal mengirim file.') + '</span>';
            }
        })
        .catch(function() {
            btnDirect.disabled = false;
            submitStatus.innerHTML = '<span class="text-danger">Terjadi kesalahan jaringan saat mengirim.</span>';
        });
    });
})();
</script>
@endpush
