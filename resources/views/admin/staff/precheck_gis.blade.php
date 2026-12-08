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
    .precheck-actions { display: flex; gap: 8px; flex-wrap: wrap; }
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
        height: 460px;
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
                <div class="admin-page-heading-eyebrow">Validasi Berkas GIS</div>
                <h1 class="admin-page-heading-title" id="adminPageTitle">Cek &amp; Uji File GIS (Pre-Check)</h1>
                <p class="admin-page-heading-description">Uji validitas format, proyeksi koordinat, penamaan file, dan pratinjau peta sebelum mengajukan ke Superadmin.</p>
            </div>
        </div>
    </section>

    <div class="row">
        <div class="col-lg-5 mb-4">
            <div class="tool-soft-card p-4 h-100">
                <div class="precheck-dropzone mb-3" id="precheckDropzone">
                    <input type="file" id="precheckFileInput" accept=".geojson,.json,.zip" class="d-none">
                    <i class="fas fa-file-code fa-2x text-primary mb-2"></i>
                    <div class="font-weight-bold text-dark">Pilih atau Tarik File Spasial ke Sini</div>
                    <div class="text-muted small mt-1">Mendukung <code>.geojson</code>, <code>.json</code> (GeoJSON / Esri JSON), dan <code>.zip</code> (Shapefile)</div>
                </div>

                <div id="precheckSummary" style="display: none;">
                    <h6 class="font-weight-bold text-dark mb-3"><i class="fas fa-clipboard-check mr-1 text-success"></i> Hasil Pemeriksaan</h6>
                    <div id="precheckResultsList"></div>

                    <div class="mt-3 precheck-actions">
                        <button type="button" id="btnCancelPrecheck" class="btn btn-sm btn-outline-secondary" style="border-radius:10px;padding:9px 14px;">Batalkan</button>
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
                    <span class="font-weight-bold text-dark small"><i class="fas fa-map-marked-alt text-success mr-1"></i> Pratinjau Geometri di Peta</span>
                    <span id="precheckMapBadge" class="badge badge-light border text-muted">Menunggu file...</span>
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
        proj4.defs('EPSG:3857', '+proj=merc +a=6378137 +b=6378137 +lat_ts=0 +lon_0=0 +x_0=0 +y_0=0 +k=1 +units=m +nadgrids=@null +wktext +no_defs');
        proj4.defs('EPSG:54034', '+proj=cea +lat_ts=0 +lon_0=0 +x_0=0 +y_0=0 +datum=WGS84 +units=m +no_defs');
    }

    var map = L.map('precheckMap', { preferCanvas: true }).setView([0.05, 110.2], 7);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
    var previewGroup = new L.FeatureGroup().addTo(map);

    var dropzone = document.getElementById('precheckDropzone');
    var fileInput = document.getElementById('precheckFileInput');
    var summaryBox = document.getElementById('precheckSummary');
    var emptyHint = document.getElementById('precheckEmptyHint');
    var resultsList = document.getElementById('precheckResultsList');
    var mapBadge = document.getElementById('precheckMapBadge');
    var btnDirect = document.getElementById('btnDirectSubmitPrecheck');
    var btnCancel = document.getElementById('btnCancelPrecheck');
    var submitStatus = document.getElementById('directSubmitStatus');
    var currentFile = null;
    var parseRunId = 0;
    btnDirect.disabled = true;

    dropzone.addEventListener('click', function() { fileInput.click(); });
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
    btnCancel.addEventListener('click', resetPrecheck);

    function resetPrecheck() {
        parseRunId++;
        currentFile = null;
        fileInput.value = '';
        resultsList.innerHTML = '';
        submitStatus.textContent = '';
        summaryBox.style.display = 'none';
        emptyHint.style.display = '';
        previewGroup.clearLayers();
        map.setView([0.05, 110.2], 7);
        mapBadge.textContent = 'Menunggu file...';
        btnDirect.disabled = true;
    }

    function projectCoord(coord, wkid) {
        if (!Array.isArray(coord) || coord.length < 2) return coord;
        var x = coord[0], y = coord[1];
        if (Math.abs(x) <= 180 && Math.abs(y) <= 90) return [x, y];
        if (typeof proj4 === 'undefined') return [x, y];
        var epsg = (wkid == 54034) ? 'EPSG:54034' : (wkid == 3857) ? 'EPSG:3857' :
            (wkid == 32749) ? 'EPSG:32749' : (wkid == 32648) ? 'EPSG:32648' :
            (wkid == 32748) ? 'EPSG:32748' : 'EPSG:32649';
        try { return proj4(epsg, 'EPSG:4326', [x, y]); } catch (e) { return [x, y]; }
    }

    function readWkid(raw) {
        var ref = raw && (raw.spatialReference || (raw.geometry && raw.geometry.spatialReference));
        if (ref) {
            var code = ref.latestWkid || ref.wkid;
            if (code) return Number(code) === 102100 || Number(code) === 102113 || Number(code) === 900913 ? 3857 : Number(code);
        }
        var name = raw && raw.crs && raw.crs.properties && (raw.crs.properties.name || raw.crs.properties.href);
        if (/crs:?84/i.test(String(name || ''))) return 4326;
        var match = name ? String(name).match(/(\d{4,6})(?:\D*)$/) : null;
        return match ? Number(match[1]) : null;
    }

    function findFirstCoordinate(value) {
        if (Array.isArray(value)) {
            if (value.length >= 2 && typeof value[0] === 'number' && typeof value[1] === 'number') return value;
            for (var i = 0; i < value.length; i++) {
                var found = findFirstCoordinate(value[i]);
                if (found) return found;
            }
        } else if (value && typeof value === 'object') {
            var keys = ['coordinates', 'rings', 'paths', 'geometry', 'geometries', 'features'];
            for (var j = 0; j < keys.length; j++) {
                var coordinate = findFirstCoordinate(value[keys[j]]);
                if (coordinate) return coordinate;
            }
        }
        return null;
    }

    function inferWkid(coord) {
        if (!coord) return null;
        var x = coord[0], y = coord[1];
        if (Math.abs(x) <= 180 && Math.abs(y) <= 90) return 4326;
        var candidates = [32648, 32748, 32649, 32749];
        for (var i = 0; i < candidates.length; i++) {
            try {
                var ll = proj4('EPSG:' + candidates[i], 'EPSG:4326', [x, y]);
                if (ll[0] >= 106 && ll[0] <= 116 && ll[1] >= -5 && ll[1] <= 4) return candidates[i];
            } catch (e) {}
        }
        if (Math.abs(x) <= 20037508 && Math.abs(y) <= 20037508) return 3857;
        return null;
    }

    function transformCoords(coords, wkid) {
        if (!Array.isArray(coords)) return coords;
        if (typeof coords[0] === 'number') return projectCoord(coords, wkid);
        return coords.map(function(c) { return transformCoords(c, wkid); });
    }

    function normalizeData(raw) {
        if (Array.isArray(raw)) {
            var arrayFeatures = [];
            raw.forEach(function(item) {
                var normalizedItem = normalizeData(item);
                if (normalizedItem.fc) arrayFeatures = arrayFeatures.concat(normalizedItem.fc.features);
            });
            return { fc: { type: 'FeatureCollection', features: arrayFeatures }, utm: false };
        }
        if (raw && raw.type === 'Feature') {
            return normalizeData({ type: 'FeatureCollection', features: [raw], crs: raw.crs, spatialReference: raw.spatialReference });
        }
        if (raw && raw.type && raw.type !== 'FeatureCollection' && raw.type !== 'Feature' &&
            (raw.coordinates || raw.geometries)) {
            return normalizeData({ type: 'FeatureCollection', features: [{ type: 'Feature', properties: {}, geometry: raw }], crs: raw.crs, spatialReference: raw.spatialReference });
        }
        // shpjs can return named layers as an object for ZIPs containing multiple shapefiles.
        if (raw && !raw.type && !Array.isArray(raw.features)) {
            var keys = Object.keys(raw).filter(function(key) { return raw[key] && typeof raw[key] === 'object'; });
            if (keys.length) return normalizeData(keys.map(function(key) { return raw[key]; }));
        }
        var detectedUtm = false;
        var wkid = readWkid(raw) || inferWkid(findFirstCoordinate(raw));
        if (raw && raw.type === 'FeatureCollection' && Array.isArray(raw.features)) {
            var fc = {
                type: 'FeatureCollection',
                features: raw.features.map(function(f) {
                    var g = f.geometry;
                    if (!g || (!g.coordinates && !g.geometries)) return null;
                    var flat = JSON.stringify(g.coordinates || g.geometries);
                    if (/\d{6,}/.test(flat)) detectedUtm = true;
                    var geometry = g.type === 'GeometryCollection'
                        ? { type: 'GeometryCollection', geometries: g.geometries.map(function(child) { return normalizeGeometryCollection(child, wkid); }) }
                        : { type: g.type, coordinates: transformCoords(g.coordinates, wkid) };
                    return { type: 'Feature', properties: f.properties || f.attributes || {}, geometry: geometry };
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

    function normalizeGeometryCollection(geometry, wkid) {
        if (!geometry) return null;
        if (geometry.type === 'GeometryCollection') {
            return { type: 'GeometryCollection', geometries: (geometry.geometries || []).map(function(child) { return normalizeGeometryCollection(child, wkid); }).filter(Boolean) };
        }
        return geometry.coordinates ? { type: geometry.type, coordinates: transformCoords(geometry.coordinates, wkid) } : null;
    }

    function addCheckRow(label, value, ok, warn) {
        var badgeClass = ok ? 'badge-success' : (warn ? 'badge-warning text-dark' : 'badge-danger');
        var icon = ok ? 'fa-check' : (warn ? 'fa-exclamation' : 'fa-times');
        resultsList.innerHTML += '<div class="check-row"><div><div class="font-weight-bold text-dark">' + label + '</div><div class="text-muted">' + value + '</div></div><span class="badge ' + badgeClass + ' px-2 py-1"><i class="fas ' + icon + '"></i></span></div>';
    }

    function detectCategory(value) {
        var name = String(value || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ');
        if (/\b(baku|lahan baku)\b/.test(name)) return 'baku';
        if (/\b(fungsional|fungsi)\b/.test(name)) return 'fungsional';
        if (/\b(potensial|potensi)\b/.test(name)) return 'potensial';
        if (/\b(saluran|irigasi)\b/.test(name)) return 'saluran';
        if (/\b(bangunan)\b/.test(name)) return 'bangunan';
        if (/\b(ws|das|kapuas)\b/.test(name)) return 'ws_kapuas';
        return null;
    }

    function categoryStyle(category) {
        var styles = {
            baku: { color: '#059669', fillColor: '#10b981', fillOpacity: 0.3, weight: 2 },
            fungsional: { color: '#1d4ed8', fillColor: '#3b82f6', fillOpacity: 0.3, weight: 2 },
            potensial: { color: '#d97706', fillColor: '#f59e0b', fillOpacity: 0.3, weight: 2 },
            saluran: { color: '#0284c7', fillColor: '#38bdf8', fillOpacity: 0, weight: 3 },
            bangunan: { color: '#b45309', fillColor: '#f59e0b', fillOpacity: 0.9, weight: 2 },
            ws_kapuas: { color: '#0891b2', fillColor: '#06b6d4', fillOpacity: 0.2, weight: 2 },
            custom: { color: '#475569', fillColor: '#94a3b8', fillOpacity: 0.3, weight: 2 }
        };
        return styles[category] || styles.custom;
    }

    function categoryForFile(file, fc) {
        var category = detectCategory(file.name);
        if (category) return category;
        var features = fc.features || [];
        for (var i = 0; i < features.length; i++) {
            var props = features[i].properties || {};
            var keys = ['kategori', 'category', 'jenis', 'tipe', 'nama_layer', 'namobj', 'nomenklatu'];
            for (var j = 0; j < keys.length; j++) {
                category = detectCategory(props[keys[j]]);
                if (category) return category;
            }
        }
        return 'custom';
    }

    function handleFile(file) {
        var thisRun = ++parseRunId;
        currentFile = file;
        btnDirect.disabled = true;
        resultsList.innerHTML = '';
        submitStatus.innerHTML = '';
        summaryBox.style.display = 'block';
        emptyHint.style.display = 'none';
        previewGroup.clearLayers();

        var name = file.name || '';
        var ext = name.split('.').pop().toLowerCase();
        var prefixOk = /^(Baku|Fungsional|Potensial|Bangunan|Saluran|WS)_/i.test(name);
        addCheckRow('Nama & Awalan Berkas', name + (prefixOk ? ' (Sesuai standar)' : ' (Disarankan pakai awalan Baku_/Bangunan_/Saluran_)'), prefixOk, !prefixOk);

        if (ext === 'zip') {
            file.arrayBuffer().then(function(buf) { return shp(buf); }).then(function(gj) {
                if (thisRun !== parseRunId) return;
                var normalized = normalizeData(gj);
                renderCheckedGeoJson(normalized.fc, normalized.utm);
            }).catch(function(err) {
                if (thisRun !== parseRunId) return;
                addCheckRow('Validitas Shapefile ZIP', 'Gagal membaca ZIP: ' + (err.message || err), false, false);
                mapBadge.textContent = 'Format tidak valid';
            });
        } else {
            var reader = new FileReader();
            reader.onload = function(e) {
                try {
                    var parsed = JSON.parse(e.target.result);
                    var norm = normalizeData(parsed);
                    if (thisRun !== parseRunId) return;
                    renderCheckedGeoJson(norm.fc, norm.utm);
                } catch (err) {
                    if (thisRun !== parseRunId) return;
                    addCheckRow('Struktur JSON / GeoJSON', 'File JSON rusak atau tidak valid.', false, false);
                    mapBadge.textContent = 'JSON tidak valid';
                }
            };
            reader.readAsText(file);
        }
    }

    function renderCheckedGeoJson(fc, isUtm) {
        if (!fc || !fc.features || fc.features.length === 0) {
            addCheckRow('Isi Fitur Spasial', 'Tidak ditemukan fitur geometri di dalam berkas.', false, false);
            mapBadge.textContent = '0 Fitur';
            return;
        }
        var types = {};
        fc.features.forEach(function(f) { if (f.geometry && f.geometry.type) types[f.geometry.type] = true; });
        if (!Object.keys(types).length) {
            addCheckRow('Isi Fitur Spasial', 'Fitur tidak memiliki tipe geometri yang dapat ditampilkan.', false, false);
            mapBadge.textContent = 'Geometri tidak valid';
            return;
        }
        addCheckRow('Jumlah & Tipe Geometri', fc.features.length + ' fitur (' + Object.keys(types).join(', ') + ')', true, false);
        addCheckRow('Sistem Koordinat', isUtm ? 'Terdeteksi UTM (Otomatis dikonversi ke WGS84)' : 'WGS84 (Lat/Lng)', true, false);

        var style = categoryStyle(categoryForFile(currentFile, fc));
        var layer = L.geoJSON(fc, {
            style: style,
            pointToLayer: function(feature, latlng) {
                return L.circleMarker(latlng, {
                    radius: 6,
                    color: style.color,
                    fillColor: style.fillColor || style.color,
                    fillOpacity: style.fillOpacity || 0.8,
                    weight: style.weight || 2
                });
            },
            onEachFeature: function(f, l) {
                var p = f.properties || {};
                var title = p.NAMOBJ || p.Name || p.Nomenklatu || p.Nm_Dat_Das || 'Fitur Spasial';
                l.bindPopup('<strong>' + String(title).replace(/</g, '&lt;') + '</strong>');
            }
        }).addTo(previewGroup);

        var b = previewGroup.getBounds();
        if (b.isValid()) {
            btnDirect.disabled = false;
            map.fitBounds(b, { padding: [30, 30], maxZoom: 15 });
            var c = b.getCenter();
            var inKalbar = (c.lat >= -3.6 && c.lat <= 2.6 && c.lng >= 107.8 && c.lng <= 114.6);
            addCheckRow('Lokasi Kalimantan Barat', 'Pusat: ' + c.lat.toFixed(4) + ', ' + c.lng.toFixed(4) + (inKalbar ? ' (Di dalam wilayah Kalbar)' : ' (Di luar Kalbar — periksa proyeksi!)'), inKalbar, !inKalbar);
            mapBadge.textContent = fc.features.length + ' Fitur Valid';
        }
    }

    btnDirect.addEventListener('click', function() {
        if (!currentFile || btnDirect.disabled) return;
        btnDirect.disabled = true;
        submitStatus.innerHTML = '<span class="text-primary"><i class="fas fa-spinner fa-spin mr-1"></i> Mengirim ke antrean verifikasi...</span>';
        var fd = new FormData();
        fd.append('file_geojson', currentFile);
        fd.append('kategori', 'auto');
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
