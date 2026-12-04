@extends('admin.layout')

@section('title', 'Konverter Koordinat ke GeoJSON — SIPDIRA Spasial')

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
    #converterMap {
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
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4" style="gap: 12px;">
        <div>
            <h4 class="font-weight-bold text-dark mb-1">
                <i class="fas fa-exchange-alt mr-2 text-primary"></i>Konverter Koordinat (CSV / DMS ke GeoJSON)
            </h4>
            <p class="text-muted small mb-0">Ubah daftar koordinat Excel/CSV atau format derajat (DMS) menjadi berkas <code>.geojson</code> siap unggah.</p>
        </div>
        <a href="{{ route('admin.submissions.index') }}" class="btn btn-sm font-weight-bold text-white" style="background:#10143a;border-radius:10px;padding:8px 14px;">
            <i class="fas fa-cloud-upload-alt text-warning mr-1"></i> Ke Upload &amp; Status File
        </a>
    </div>

    <div class="row">
        <div class="col-lg-5 mb-4">
            <div class="tool-soft-card p-4">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold text-dark">Bentuk Geometri</label>
                        <select id="convGeomType" class="form-control form-control-sm" style="border-radius:10px;height:38px;">
                            <option value="Point">Titik (Bangunan Air)</option>
                            <option value="LineString">Garis (Saluran Air)</option>
                            <option value="Polygon">Poligon (Area DIR)</option>
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold text-dark">Kategori / Awalan File</label>
                        <select id="convPrefix" class="form-control form-control-sm" style="border-radius:10px;height:38px;">
                            <option value="Bangunan">Bangunan_</option>
                            <option value="Saluran">Saluran_</option>
                            <option value="Baku">Baku_</option>
                            <option value="Fungsional">Fungsional_</option>
                            <option value="Potensial">Potensial_</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="small font-weight-bold text-dark">Nama Berkas Output</label>
                    <input type="text" id="convFileName" class="form-control form-control-sm" style="border-radius:10px;height:38px;"
                           value="Data_Konversi" placeholder="Contoh: PMK_Survei_2026">
                </div>

                <div class="form-group">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="small font-weight-bold text-dark mb-0">Daftar Koordinat / CSV</label>
                        <label class="small text-primary font-weight-bold mb-0" style="cursor:pointer;">
                            <i class="fas fa-upload mr-1"></i> Muat File .CSV/.TXT
                            <input type="file" id="convCsvInput" accept=".csv,.txt" class="d-none">
                        </label>
                    </div>
                    <textarea id="convRawText" rows="7" class="form-control form-control-sm" style="border-radius:10px;font-family:monospace;font-size:0.78rem;"
                              placeholder="Format yang didukung (1 baris = 1 titik):&#10;Pintu Air A, 1.16501, 109.00588, Baik&#10;1.16820, 109.00850&#10;1° 9' 54&quot; N, 109° 0' 21&quot; E"></textarea>
                </div>

                <div class="d-flex flex-wrap" style="gap: 8px;">
                    <button type="button" id="btnConvPreview" class="btn btn-sm btn-outline-primary font-weight-bold" style="border-radius:10px;padding:8px 14px;">
                        <i class="fas fa-eye mr-1"></i> Pratinjau
                    </button>
                    <button type="button" id="btnConvDownload" class="btn btn-sm btn-success font-weight-bold" style="border-radius:10px;padding:8px 14px;">
                        <i class="fas fa-download mr-1"></i> Unduh .geojson
                    </button>
                    <button type="button" id="btnConvSubmit" class="btn btn-sm font-weight-bold text-white flex-fill" style="background:#10143a;border-radius:10px;padding:8px 14px;">
                        <i class="fas fa-paper-plane text-warning mr-1"></i> Langsung Ajukan
                    </button>
                </div>
                <div id="convStatusMsg" class="mt-2 small"></div>
            </div>
        </div>

        <div class="col-lg-7 mb-4">
            <div class="tool-soft-card p-3">
                <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                    <span class="font-weight-bold text-dark small"><i class="fas fa-map-pin text-danger mr-1"></i> Hasil Konversi di Peta</span>
                    <span id="convBadge" class="badge badge-light border text-muted">0 titik terbaca</span>
                </div>
                <div id="converterMap"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function() {
    var map = L.map('converterMap').setView([0.05, 110.2], 7);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
    var previewLayer = new L.FeatureGroup().addTo(map);

    var geomSel = document.getElementById('convGeomType');
    var prefixSel = document.getElementById('convPrefix');
    var fileNameIn = document.getElementById('convFileName');
    var rawText = document.getElementById('convRawText');
    var csvInput = document.getElementById('convCsvInput');
    var badgeEl = document.getElementById('convBadge');
    var statusEl = document.getElementById('convStatusMsg');

    function parseCoord(raw) {
        if (!raw) return NaN;
        var s = String(raw).trim().replace(/,/g, '.');
        if (/^[+-]?\d+(\.\d+)?$/.test(s)) return parseFloat(s);
        var m = s.match(/([+-]?\d+(?:\.\d+)?)\s*[°]\s*(\d+(?:\.\d+)?)?\s*['′]?\s*(\d+(?:\.\d+)?)?\s*["″]?\s*([NSEW])?/i);
        if (!m) return NaN;
        var deg = parseFloat(m[1]) || 0, min = parseFloat(m[2]) || 0, sec = parseFloat(m[3]) || 0;
        var hemi = (m[4] || '').toUpperCase();
        var val = Math.abs(deg) + (min / 60) + (sec / 3600);
        if (deg < 0 || hemi === 'S' || hemi === 'W') val = -val;
        return val;
    }

    function parseRows(text) {
        var rows = [];
        String(text || '').split(/\r?\n/).forEach(function(line, idx) {
            var trimmed = line.trim();
            if (!trimmed) return;
            var cols = trimmed.indexOf(';') !== -1 ? trimmed.split(';') : trimmed.split(',');
            cols = cols.map(function(c) { return c.trim(); });

            var lat = NaN, lng = NaN, nama = 'Titik ' + (idx + 1), ket = 'Baik';
            if (cols.length >= 3 && isNaN(parseCoord(cols[0]))) {
                nama = cols[0] || nama;
                lat = parseCoord(cols[1]);
                lng = parseCoord(cols[2]);
                if (cols[3]) ket = cols[3];
            } else if (cols.length >= 2) {
                lat = parseCoord(cols[0]);
                lng = parseCoord(cols[1]);
                if (cols[2]) nama = cols[2];
            }
            if (!isNaN(lat) && !isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                rows.push({ nama: nama, lat: lat, lng: lng, ket: ket });
            }
        });
        return rows;
    }

    function buildGeoJson() {
        var rows = parseRows(rawText.value);
        var gType = geomSel.value;
        var features = [];

        if (gType === 'Point') {
            features = rows.map(function(r, i) {
                return {
                    type: 'Feature',
                    properties: { FID: i, Name: r.nama, Ket: r.ket },
                    geometry: { type: 'Point', coordinates: [r.lng, r.lat] }
                };
            });
        } else if (gType === 'LineString' && rows.length >= 2) {
            features = [{
                type: 'Feature',
                properties: { FID: 0, Nomenklatu: (fileNameIn.value || 'Saluran Konversi').trim(), Jenis: 'Sekunder', Ket: 'Pemeliharaan Rutin' },
                geometry: { type: 'LineString', coordinates: rows.map(function(r) { return [r.lng, r.lat]; }) }
            }];
        } else if (gType === 'Polygon' && rows.length >= 3) {
            var ring = rows.map(function(r) { return [r.lng, r.lat]; });
            ring.push(ring[0]);
            features = [{
                type: 'Feature',
                properties: { FID: 0, NAMOBJ: (fileNameIn.value || 'DIR Konversi').trim(), PROVINSI: 'KALIMANTAN BARAT' },
                geometry: { type: 'Polygon', coordinates: [ring] }
            }];
        }
        return { rows: rows, fc: { type: 'FeatureCollection', features: features } };
    }

    function renderPreview() {
        previewLayer.clearLayers();
        var built = buildGeoJson();
        badgeEl.textContent = built.rows.length + ' titik terbaca';
        if (built.fc.features.length === 0) {
            statusEl.innerHTML = '<span class="text-warning font-weight-bold">Belum cukup titik untuk geometri ' + geomSel.value + '.</span>';
            return null;
        }
        statusEl.innerHTML = '';
        L.geoJSON(built.fc, {
            style: { color: '#10143a', weight: 3, fillColor: '#16a34a', fillOpacity: 0.25 },
            onEachFeature: function(f, l) {
                var t = (f.properties && (f.properties.Name || f.properties.Nomenklatu || f.properties.NAMOBJ)) || 'Fitur';
                l.bindPopup('<strong>' + String(t).replace(/</g, '&lt;') + '</strong>');
            }
        }).addTo(previewLayer);
        if (previewLayer.getBounds().isValid()) {
            map.fitBounds(previewLayer.getBounds(), { padding: [30, 30], maxZoom: 15 });
        }
        return built.fc;
    }

    function getOutputFileName() {
        var prefix = prefixSel.value;
        var base = (fileNameIn.value || 'Data_Konversi').trim().replace(/\.(geojson|json)$/i, '').replace(/\s+/g, '_');
        if (base.toUpperCase().indexOf(prefix.toUpperCase() + '_') !== 0) base = prefix + '_' + base;
        return base + '.geojson';
    }

    csvInput.addEventListener('change', function() {
        if (!this.files || !this.files[0]) return;
        var r = new FileReader();
        r.onload = function(e) { rawText.value = e.target.result || ''; renderPreview(); };
        r.readAsText(this.files[0]);
    });

    rawText.addEventListener('input', renderPreview);
    geomSel.addEventListener('change', renderPreview);
    document.getElementById('btnConvPreview').addEventListener('click', renderPreview);

    document.getElementById('btnConvDownload').addEventListener('click', function() {
        var fc = renderPreview();
        if (!fc) return;
        var blob = new Blob([JSON.stringify(fc, null, 2)], { type: 'application/geo+json' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = getOutputFileName();
        a.click();
    });

    document.getElementById('btnConvSubmit').addEventListener('click', function() {
        var fc = renderPreview();
        if (!fc) return;
        var btn = this;
        btn.disabled = true;
        statusEl.innerHTML = '<span class="text-primary"><i class="fas fa-spinner fa-spin mr-1"></i> Mengirim ke verifikasi...</span>';
        var fname = getOutputFileName();
        var blob = new Blob([JSON.stringify(fc)], { type: 'application/geo+json' });
        var fd = new FormData();
        fd.append('file_geojson', blob, fname);
        fd.append('kategori', prefixSel.value.toLowerCase());
        fd.append('catatan', 'Hasil konversi koordinat Staff (' + fname + ')');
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
            btn.disabled = false;
            if (res && res.success) {
                statusEl.innerHTML = '<span class="text-success font-weight-bold"><i class="fas fa-check-circle mr-1"></i> ' + res.message + '</span>';
            } else {
                statusEl.innerHTML = '<span class="text-danger font-weight-bold">' + ((res && res.message) || 'Gagal mengajukan.') + '</span>';
            }
        })
        .catch(function() {
            btn.disabled = false;
            statusEl.innerHTML = '<span class="text-danger">Terjadi kesalahan jaringan.</span>';
        });
    });
})();
</script>
@endpush
