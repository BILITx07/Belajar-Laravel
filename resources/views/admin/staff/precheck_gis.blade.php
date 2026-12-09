@extends('admin.layout')

@section('title', 'Cek File GIS — SIPDIRA Spasial')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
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
    .precheck-search-results {
        max-height: 190px;
        overflow-y: auto;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #fff;
    }
    .precheck-search-result {
        display: block;
        width: 100%;
        padding: 8px 10px;
        border: 0;
        border-bottom: 1px solid #f1f5f9;
        background: transparent;
        color: #334155;
        text-align: left;
        font-size: 12px;
    }
    .precheck-search-result:hover,
    .precheck-search-result.active { background: #eff6ff; color: #1d4ed8; }
    .precheck-search-result:last-child { border-bottom: 0; }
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

                <div class="form-group mb-2">
                    <label for="precheckLayerFilter" class="font-weight-bold text-dark small mb-1">Layer dalam berkas</label>
                    <select id="precheckLayerFilter" class="form-control form-control-sm" style="border-radius:8px;" disabled>
                        <option value="all">Semua layer</option>
                    </select>
                </div>
                <div class="form-group mb-2">
                    <label for="precheckFeatureSearch" class="font-weight-bold text-dark small mb-1">Cari fitur</label>
                    <input id="precheckFeatureSearch" type="search" class="form-control form-control-sm" style="border-radius:8px;" placeholder="Nama DIR, bangunan, kabupaten, ID..." disabled>
                </div>
                <div class="form-group mb-2">
                    <label for="precheckGeometryFilter" class="font-weight-bold text-dark small mb-1">Jenis geometri</label>
                    <select id="precheckGeometryFilter" class="form-control form-control-sm" style="border-radius:8px;" disabled>
                        <option value="all">Semua geometri</option>
                        <option value="polygon">Poligon</option>
                        <option value="point">Titik</option>
                        <option value="line">Garis</option>
                        <option value="other">Lainnya</option>
                    </select>
                </div>
                <div id="precheckSearchResults" class="precheck-search-results mb-3 d-none" aria-live="polite"></div>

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
    function syncPrecheckPopupWidth() {
        var width = Math.max(280, Math.min(380, 280 + ((map.getZoom() - 8) * 12.5)));
        map.getContainer().style.setProperty('--popup-card-width', Math.round(width) + 'px');
    }
    syncPrecheckPopupWidth();
    map.on('zoomend', function() {
        syncPrecheckPopupWidth();
        if (map._popup && map._popup.isOpen()) map._popup.update();
    });
    var previewGroup = new L.FeatureGroup().addTo(map);
    var highlightGroup = new L.FeatureGroup().addTo(map);
    var restorePreviewGroupOnPopupClose = false;
    map.on('popupclose', function() {
        if (!restorePreviewGroupOnPopupClose) return;
        restorePreviewGroupOnPopupClose = false;
        if (currentGeoJson && !map.hasLayer(previewGroup)) previewGroup.addTo(map);
    });

    var dropzone = document.getElementById('precheckDropzone');
    var fileInput = document.getElementById('precheckFileInput');
    var summaryBox = document.getElementById('precheckSummary');
    var emptyHint = document.getElementById('precheckEmptyHint');
    var resultsList = document.getElementById('precheckResultsList');
    var mapBadge = document.getElementById('precheckMapBadge');
    var layerFilter = document.getElementById('precheckLayerFilter');
    var featureSearch = document.getElementById('precheckFeatureSearch');
    var geometryFilter = document.getElementById('precheckGeometryFilter');
    var searchResults = document.getElementById('precheckSearchResults');
    var btnDirect = document.getElementById('btnDirectSubmitPrecheck');
    var btnCancel = document.getElementById('btnCancelPrecheck');
    var submitStatus = document.getElementById('directSubmitStatus');
    var currentFile = null;
    var currentFileName = '';
    var currentGeoJson = null;
    var currentIsUtm = false;
    var searchDebounce = null;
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
    layerFilter.addEventListener('change', function() {
        if (currentGeoJson) renderCheckedGeoJson(currentGeoJson, currentIsUtm);
    });
    geometryFilter.addEventListener('change', function() {
        if (currentGeoJson) renderCheckedGeoJson(currentGeoJson, currentIsUtm);
    });
    featureSearch.addEventListener('input', function() {
        clearTimeout(searchDebounce);
        searchDebounce = setTimeout(function() {
            if (currentGeoJson) renderCheckedGeoJson(currentGeoJson, currentIsUtm);
        }, 180);
    });
    searchResults.addEventListener('click', function(event) {
        var button = event.target.closest('[data-feature-index]');
        if (!button || !currentGeoJson) return;
        var featureIndex = Number(button.dataset.featureIndex);
        showFeatureOnMap(currentGeoJson.features[featureIndex], featureIndex);
        searchResults.querySelectorAll('.precheck-search-result').forEach(function(item) { item.classList.remove('active'); });
        button.classList.add('active');
    });

    function resetPrecheck() {
        parseRunId++;
        currentFile = null;
        currentFileName = '';
        currentGeoJson = null;
        currentIsUtm = false;
        clearTimeout(searchDebounce);
        layerFilter.innerHTML = '<option value="all">Semua layer</option>';
        layerFilter.disabled = true;
        featureSearch.value = '';
        featureSearch.disabled = true;
        geometryFilter.value = 'all';
        geometryFilter.disabled = true;
        searchResults.innerHTML = '';
        searchResults.classList.add('d-none');
        fileInput.value = '';
        resultsList.innerHTML = '';
        submitStatus.textContent = '';
        summaryBox.style.display = 'none';
        emptyHint.style.display = '';
        previewGroup.clearLayers();
        highlightGroup.clearLayers();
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
            var arrayHasUtm = false;
            raw.forEach(function(item, index) {
                var normalizedItem = normalizeData(item);
                if (normalizedItem.fc) {
                    arrayHasUtm = arrayHasUtm || normalizedItem.utm;
                    var sourceName = item.fileName || item.name || ('Layer ' + (index + 1));
                    normalizedItem.fc.features.forEach(function(feature) {
                        feature.properties = Object.assign({}, feature.properties || {}, { _sipdira_source_layer: sourceName });
                    });
                    arrayFeatures = arrayFeatures.concat(normalizedItem.fc.features);
                }
            });
            return { fc: { type: 'FeatureCollection', features: arrayFeatures }, utm: arrayHasUtm };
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
            if (keys.length) {
                var namedFeatures = [];
                var namedHasUtm = false;
                keys.forEach(function(key) {
                    var normalizedLayer = normalizeData(raw[key]);
                    if (!normalizedLayer.fc) return;
                    namedHasUtm = namedHasUtm || normalizedLayer.utm;
                    normalizedLayer.fc.features.forEach(function(feature) {
                        feature.properties = Object.assign({}, feature.properties || {}, { _sipdira_source_layer: key });
                    });
                    namedFeatures = namedFeatures.concat(normalizedLayer.fc.features);
                });
                return { fc: { type: 'FeatureCollection', features: namedFeatures }, utm: namedHasUtm };
            }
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
        var row = document.createElement('div');
        row.className = 'check-row';
        var copy = document.createElement('div');
        var title = document.createElement('div');
        title.className = 'font-weight-bold text-dark';
        title.textContent = label;
        var detail = document.createElement('div');
        detail.className = 'text-muted';
        detail.textContent = value;
        copy.appendChild(title);
        copy.appendChild(detail);
        var badge = document.createElement('span');
        badge.className = 'badge ' + (ok ? 'badge-success' : (warn ? 'badge-warning text-dark' : 'badge-danger')) + ' px-2 py-1';
        var icon = document.createElement('i');
        icon.className = 'fas ' + (ok ? 'fa-check' : (warn ? 'fa-exclamation' : 'fa-times'));
        badge.appendChild(icon);
        row.appendChild(copy);
        row.appendChild(badge);
        resultsList.appendChild(row);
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
            category = detectCategory(props._sipdira_source_layer);
            if (category) return category;
            var keys = ['kategori', 'category', 'jenis', 'tipe', 'nama_layer', 'namobj', 'nomenklatu'];
            for (var j = 0; j < keys.length; j++) {
                category = detectCategory(props[keys[j]]);
                if (category) return category;
            }
        }
        return 'custom';
    }

    function featureCategory(feature) {
        var properties = feature && feature.properties || {};
        var sourceCategory = detectCategory(properties._sipdira_source_layer);
        if (sourceCategory) return sourceCategory;
        var keys = ['kategori', 'category', 'jenis', 'tipe', 'nama_layer', 'namobj', 'nomenklatu'];
        for (var i = 0; i < keys.length; i++) {
            var category = detectCategory(properties[keys[i]]);
            if (category) return category;
        }
        return null;
    }

    function getFeatureProperty(properties, names) {
        var keys = Object.keys(properties || {});
        for (var i = 0; i < names.length; i++) {
            var foundKey = keys.find(function(key) { return key.toLowerCase() === names[i].toLowerCase(); });
            if (foundKey) return properties[foundKey];
        }
        return null;
    }

    function safeMapColor(value) {
        if (typeof value !== 'string') return null;
        var color = value.trim();
        return /^(#[0-9a-f]{3,8}|[a-z]{3,20}|rgba?\([\d\s.,%]+\))$/i.test(color) ? color : null;
    }

    function styleForFeature(feature, fallback) {
        var properties = feature && feature.properties || {};
        var embeddedStyle = properties.style && typeof properties.style === 'object' ? properties.style : {};
        var stroke = safeMapColor(getFeatureProperty(embeddedStyle, ['color', 'stroke']) || getFeatureProperty(properties, ['stroke', 'strokeColor', 'lineColor', 'outlineColor', 'color']));
        var fill = safeMapColor(getFeatureProperty(embeddedStyle, ['fillColor', 'fill']) || getFeatureProperty(properties, ['fillColor', 'fill_color', 'fill']));
        var rawOpacity = getFeatureProperty(embeddedStyle, ['fillOpacity', 'fill-opacity']);
        if (rawOpacity === null) rawOpacity = getFeatureProperty(properties, ['fillOpacity', 'fill-opacity']);
        var opacity = rawOpacity === null || rawOpacity === '' ? NaN : Number(rawOpacity);
        var rawStrokeOpacity = getFeatureProperty(embeddedStyle, ['strokeOpacity', 'stroke-opacity']);
        if (rawStrokeOpacity === null) rawStrokeOpacity = getFeatureProperty(properties, ['strokeOpacity', 'stroke-opacity']);
        var strokeOpacity = rawStrokeOpacity === null || rawStrokeOpacity === '' ? NaN : Number(rawStrokeOpacity);
        var rawWeight = getFeatureProperty(embeddedStyle, ['weight', 'strokeWidth', 'stroke-width']);
        if (rawWeight === null) rawWeight = getFeatureProperty(properties, ['weight', 'strokeWidth', 'stroke-width']);
        var weight = rawWeight === null || rawWeight === '' ? NaN : Number(rawWeight);
        return Object.assign({}, fallback, {
            color: stroke || fallback.color,
            fillColor: fill || fallback.fillColor,
            fillOpacity: Number.isFinite(opacity) && opacity >= 0 && opacity <= 1 ? opacity : fallback.fillOpacity,
            opacity: Number.isFinite(strokeOpacity) && strokeOpacity >= 0 && strokeOpacity <= 1 ? strokeOpacity : fallback.opacity,
            weight: Number.isFinite(weight) && weight > 0 && weight <= 12 ? weight : fallback.weight
        });
    }

    function addFileNameCheck() {
        var prefixOk = /^(Baku|Fungsional|Potensial|Bangunan|Saluran|WS)_/i.test(currentFileName);
        addCheckRow(
            'Nama & Awalan Berkas',
            currentFileName + (prefixOk ? ' (Sesuai standar)' : ' (Disarankan memakai awalan kategori, misalnya Bangunan_)'),
            prefixOk,
            !prefixOk
        );
    }

    function featureTitle(feature, index) {
        var properties = feature && feature.properties || {};
        var value = getFeatureProperty(properties, [
            'D_I_R', 'DIR', 'NAMA_DIR', 'NAMA_DAERAH_IRIGASI', 'NAMA_IRIGASI',
            'NAMOBJ', 'NAMA_OBJEK', 'Nama', 'Name', 'Nomenklatur', 'Nomenklatu',
            'Nm_Dat_Das', 'Nama_Bangunan'
        ]);
        if (value !== null && String(value).trim() !== '') return String(value).trim();

        var sourceName = featureSourceName(feature).split('/').pop();
        var readableSource = String(sourceName || '')
            .replace(/\.(geojson|json)$/i, '')
            .replace(/_+OVERLAP.*$/i, '')
            .replace(/^(Baku|Fungsional|Potensial|Bangunan|Saluran)_/i, '')
            .replace(/[_-]+/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
        if (readableSource && !/^(layer|geojson|tanpa nama)$/i.test(readableSource)) return readableSource;

        return 'Objek Peta ' + (index + 1);
    }

    function geometryMatches(feature, filter) {
        if (filter === 'all') return true;
        var type = feature && feature.geometry && feature.geometry.type || '';
        if (filter === 'polygon') return type === 'Polygon' || type === 'MultiPolygon';
        if (filter === 'point') return type === 'Point' || type === 'MultiPoint';
        if (filter === 'line') return type === 'LineString' || type === 'MultiLineString';
        return type === 'GeometryCollection';
    }

    function normalizeFeatureSearchText(value) {
        return String(value || '')
            .replace(/(^|[^a-z0-9])d[\s._-]*i[\s._-]*r(?=$|[^a-z0-9])/gi, '$1 dir ')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, ' ')
            .trim();
    }

    function featureMatchesSearch(feature, query) {
        if (!query) return true;
        var properties = feature && feature.properties || {};
        var searchableParts = [featureSourceName(feature)];
        Object.keys(properties).forEach(function(key) {
            if (key === '_sipdira_source_layer') return;
            searchableParts.push(key);
            var value = properties[key];
            if (value !== null && value !== undefined) {
                searchableParts.push(typeof value === 'object' ? JSON.stringify(value) : String(value));
            }
        });

        var searchableTokens = normalizeFeatureSearchText(searchableParts.join(' ')).split(/\s+/).filter(Boolean);
        var queryTokens = normalizeFeatureSearchText(query).split(/\s+/).filter(Boolean);
        if (!queryTokens.length) return true;

        return queryTokens.every(function(queryToken) {
            return searchableTokens.some(function(token) {
                // DIR harus satu kata utuh agar tidak cocok dengan teks seperti "Bediri".
                return queryToken === 'dir' ? token === 'dir' : token.indexOf(queryToken) === 0;
            });
        });
    }

    function renderFeatureResults(matches, query) {
        searchResults.innerHTML = '';
        if (!query) {
            searchResults.classList.add('d-none');
            return;
        }
        searchResults.classList.remove('d-none');
        var summary = document.createElement('div');
        summary.className = 'px-2 py-2 small text-muted border-bottom';
        summary.textContent = matches.length + ' fitur cocok' + (matches.length > 30 ? ' — menampilkan 30 pertama' : '');
        searchResults.appendChild(summary);
        matches.slice(0, 30).forEach(function(match) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'precheck-search-result';
            button.dataset.featureIndex = String(match.index);
            var name = document.createElement('span');
            name.className = 'font-weight-bold d-block';
            name.textContent = featureTitle(match.feature, match.index);
            var meta = document.createElement('small');
            meta.className = 'text-muted';
            meta.textContent = featureSourceName(match.feature) + ' • ' + (match.feature.geometry && match.feature.geometry.type || 'Tanpa geometri');
            button.appendChild(name);
            button.appendChild(meta);
            searchResults.appendChild(button);
        });
    }

    function showFeatureOnMap(feature, featureIndex) {
        if (!feature) return;
        highlightGroup.clearLayers();
        var category = featureCategory(feature) || categoryForFile(currentFile, currentGeoJson);
        var categoryColors = categoryStyle(category);
        var style = Object.assign({}, styleForFeature(feature, categoryColors), {
            color: categoryColors.color,
            fillColor: categoryColors.fillColor
        });
        style = Object.assign({}, style, {
            weight: Math.max(Number(style.weight) || 2, 3),
            fillOpacity: category === 'saluran' ? 0 : Math.min(0.55, Math.max(Number(style.fillOpacity) || 0.3, 0.3))
        });
        var selectedLayer = L.geoJSON(feature, {
            style: style,
            pointToLayer: function(item, latlng) {
                return L.circleMarker(latlng, {
                    radius: 9,
                    color: style.color,
                    fillColor: style.fillColor || style.color,
                    fillOpacity: style.fillOpacity > 0 ? style.fillOpacity : 0.9,
                    weight: Math.max(Number(style.weight) || 2, 3)
                });
            }
        }).addTo(highlightGroup);
        var bounds = selectedLayer.getBounds();
        if (bounds.isValid()) {
            if (map.hasLayer(previewGroup)) {
                map.removeLayer(previewGroup);
                restorePreviewGroupOnPopupClose = true;
            }
            map.fitBounds(bounds, { padding: [45, 45], maxZoom: 16 });
            selectedLayer.eachLayer(function(layer) {
                if (typeof layer.openPopup === 'function') {
                    var popup = document.createElement('div');
                    popup.className = 'precheck-feature-popup';
                    var popupTitle = document.createElement('span');
                    popupTitle.textContent = featureTitle(feature, Number.isInteger(featureIndex) ? featureIndex : 0);
                    popup.appendChild(popupTitle);
                    var popupClose = document.createElement('button');
                    popupClose.type = 'button';
                    popupClose.className = 'precheck-feature-popup-close';
                    popupClose.setAttribute('aria-label', 'Tutup kartu peta');
                    popupClose.innerHTML = '&times;';
                    popupClose.addEventListener('click', function(event) {
                        event.stopPropagation();
                        map.closePopup();
                    });
                    popup.appendChild(popupClose);
                    layer.bindPopup(popup).openPopup();
                }
            });
        }
    }

    function featureSourceName(feature) {
        var properties = feature && feature.properties || {};
        return String(properties._sipdira_source_layer || currentFileName || 'Layer tanpa nama');
    }

    function setCurrentGeoJson(normalized) {
        currentGeoJson = normalized.fc;
        currentIsUtm = normalized.utm;
        if (!currentGeoJson || !Array.isArray(currentGeoJson.features)) {
            renderCheckedGeoJson(currentGeoJson, currentIsUtm);
            return;
        }

        var layerCounts = {};
        currentGeoJson.features.forEach(function(feature) {
            feature.properties = feature.properties || {};
            if (!feature.properties._sipdira_source_layer) feature.properties._sipdira_source_layer = currentFileName || 'Layer tanpa nama';
            var source = featureSourceName(feature);
            layerCounts[source] = (layerCounts[source] || 0) + 1;
        });

        layerFilter.innerHTML = '';
        var allOption = document.createElement('option');
        allOption.value = 'all';
        allOption.textContent = 'Semua layer (' + currentGeoJson.features.length + ' fitur)';
        layerFilter.appendChild(allOption);
        Object.keys(layerCounts).sort(function(a, b) { return a.localeCompare(b); }).forEach(function(name) {
            var option = document.createElement('option');
            option.value = name;
            option.textContent = name + ' (' + layerCounts[name] + ' fitur)';
            layerFilter.appendChild(option);
        });
        layerFilter.disabled = false;
        featureSearch.disabled = false;
        geometryFilter.disabled = false;
        renderCheckedGeoJson(currentGeoJson, currentIsUtm);
    }

    function handleFile(file) {
        var thisRun = ++parseRunId;
        currentFile = file;
        currentFileName = file.name || '';
        currentGeoJson = null;
        currentIsUtm = false;
        btnDirect.disabled = true;
        layerFilter.innerHTML = '<option value="all">Semua layer</option>';
        layerFilter.disabled = true;
        featureSearch.value = '';
        featureSearch.disabled = true;
        geometryFilter.value = 'all';
        geometryFilter.disabled = true;
        searchResults.innerHTML = '';
        searchResults.classList.add('d-none');
        resultsList.innerHTML = '';
        submitStatus.innerHTML = '';
        summaryBox.style.display = 'block';
        emptyHint.style.display = 'none';
        previewGroup.clearLayers();
        highlightGroup.clearLayers();

        var name = file.name || '';
        var ext = name.split('.').pop().toLowerCase();
        var prefixOk = /^(Baku|Fungsional|Potensial|Bangunan|Saluran|WS)_/i.test(name);

        if (ext === 'zip') {
            file.arrayBuffer().then(function(buf) { return shp(buf); }).then(function(gj) {
                if (thisRun !== parseRunId) return;
                var normalized = normalizeData(gj);
                setCurrentGeoJson(normalized);
            }).catch(function(err) {
                if (thisRun !== parseRunId) return;
                resultsList.innerHTML = '';
                addFileNameCheck();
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
                    setCurrentGeoJson(norm);
                } catch (err) {
                    if (thisRun !== parseRunId) return;
                    resultsList.innerHTML = '';
                    addFileNameCheck();
                    addCheckRow('Struktur JSON / GeoJSON', 'File JSON rusak atau tidak valid.', false, false);
                    mapBadge.textContent = 'JSON tidak valid';
                }
            };
            reader.readAsText(file);
        }
    }

    function renderCheckedGeoJson(fc, isUtm) {
        previewGroup.clearLayers();
        highlightGroup.clearLayers();
        resultsList.innerHTML = '';
        btnDirect.disabled = true;
        addFileNameCheck();
        if (!fc || !fc.features || fc.features.length === 0) {
            addCheckRow('Isi Fitur Spasial', 'Tidak ditemukan fitur geometri di dalam berkas.', false, false);
            mapBadge.textContent = '0 Fitur';
            return;
        }
        var checkedFeatures = fc.features;
        var originalIndexes = new Map();
        fc.features.forEach(function(feature, index) { originalIndexes.set(feature, index); });
        var layerCount = new Set(fc.features.map(featureSourceName)).size;
        addCheckRow('Layer terdeteksi', layerCount + ' layer dalam berkas.', true, false);

        var selectedLayer = layerFilter.value;
        if (selectedLayer !== 'all') {
            checkedFeatures = checkedFeatures.filter(function(feature) { return featureSourceName(feature) === selectedLayer; });
        }
        var selectedGeometry = geometryFilter.value;
        if (selectedGeometry !== 'all') {
            checkedFeatures = checkedFeatures.filter(function(feature) { return geometryMatches(feature, selectedGeometry); });
        }
        var query = featureSearch.value.trim().toLowerCase();
        var matches = [];
        checkedFeatures.forEach(function(feature) {
            var originalIndex = originalIndexes.get(feature);
            if (featureMatchesSearch(feature, query)) matches.push({ feature: feature, index: originalIndex });
        });
        renderFeatureResults(matches, query);
        checkedFeatures = matches.map(function(match) { return match.feature; });
        if (!checkedFeatures.length) {
            addCheckRow('Hasil Pencarian', 'Tidak ada fitur yang sesuai dengan filter saat ini.', false, true);
            mapBadge.textContent = '0 hasil';
            btnDirect.disabled = false;
            return;
        }

        var checkedFc = { type: 'FeatureCollection', features: checkedFeatures };
        var types = {};
        checkedFeatures.forEach(function(f) { if (f.geometry && f.geometry.type) types[f.geometry.type] = true; });
        if (!Object.keys(types).length) {
            addCheckRow('Isi Fitur Spasial', 'Fitur tidak memiliki tipe geometri yang dapat ditampilkan.', false, false);
            mapBadge.textContent = 'Geometri tidak valid';
            return;
        }
        addCheckRow('Jumlah & Tipe Geometri', checkedFeatures.length + ' fitur (' + Object.keys(types).join(', ') + ')', true, false);
        addCheckRow('Sistem Koordinat', isUtm ? 'Terdeteksi UTM (Otomatis dikonversi ke WGS84)' : 'WGS84 (Lat/Lng)', true, false);

        var fallbackCategory = categoryForFile(currentFile, fc);
        var fallbackStyle = categoryStyle(fallbackCategory);
        var layer = L.geoJSON(checkedFc, {
            style: function(feature) {
                var featureStyle = styleForFeature(feature, categoryStyle(featureCategory(feature) || fallbackCategory));
                return Object.assign({}, fallbackStyle, featureStyle);
            },
            pointToLayer: function(feature, latlng) {
                var pointStyle = styleForFeature(feature, categoryStyle(featureCategory(feature) || fallbackCategory));
                return L.circleMarker(latlng, {
                    radius: 6,
                    color: pointStyle.color,
                    fillColor: pointStyle.fillColor || pointStyle.color,
                    fillOpacity: pointStyle.fillOpacity || 0.8,
                    weight: pointStyle.weight || 2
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
            mapBadge.textContent = checkedFeatures.length + ' Fitur Valid';
        } else {
            btnDirect.disabled = true;
            mapBadge.textContent = 'Batas peta tidak valid';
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
