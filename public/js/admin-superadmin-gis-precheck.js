(function () {
    'use strict';

    var app = document.getElementById('superadminGisPrecheck');
    if (!app) return;

    var dropzone = document.getElementById('superadminPrecheckDropzone');
    var fileInput = document.getElementById('superadminPrecheckFileInput');
    var selectedName = document.getElementById('superadminPrecheckSelectedName');
    var selectedFile = document.getElementById('superadminPrecheckSelectedFile');
    var cancelFileButton = document.getElementById('superadminPrecheckCancelFile');
    var categorySelect = document.getElementById('superadminGisCategory');
    var results = document.getElementById('superadminPrecheckResults');
    var resultsList = document.getElementById('superadminPrecheckResultsList');
    var hint = document.getElementById('superadminPrecheckHint');
    var uploadButton = document.getElementById('superadminPrecheckUploadButton');
    var uploadStatus = document.getElementById('superadminPrecheckUploadStatus');
    var mapBadge = document.getElementById('superadminPrecheckMapBadge');
    var mapNote = document.getElementById('superadminPrecheckMapNote');

    var parsedLayers = [];
    var map = null;
    var previewLayer = null;
    var currentFile = null;
    var parseRunId = 0;

    if (typeof proj4 !== 'undefined') {
        proj4.defs('EPSG:32648', '+proj=utm +zone=48 +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:32748', '+proj=utm +zone=48 +south +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:32649', '+proj=utm +zone=49 +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:32749', '+proj=utm +zone=49 +south +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:3857', '+proj=merc +a=6378137 +b=6378137 +lat_ts=0 +lon_0=0 +x_0=0 +y_0=0 +k=1 +units=m +nadgrids=@null +wktext +no_defs');
        proj4.defs('EPSG:54034', '+proj=cea +lat_ts=0 +lon_0=0 +x_0=0 +y_0=0 +datum=WGS84 +units=m +no_defs');
    }

    function setStatus(message, type) {
        if (!uploadStatus) return;
        uploadStatus.className = 'small mt-2';
        if (type) uploadStatus.classList.add('text-' + type);
        uploadStatus.textContent = message || '';
    }

    function addCheckRow(label, message, state) {
        var row = document.createElement('div');
        row.className = 'superadmin-precheck-row';

        var copy = document.createElement('div');
        var title = document.createElement('div');
        title.className = 'font-weight-bold text-dark';
        title.textContent = label;
        var detail = document.createElement('div');
        detail.className = 'text-muted';
        detail.textContent = message;
        copy.appendChild(title);
        copy.appendChild(detail);

        var badge = document.createElement('span');
        badge.className = 'badge px-2 py-1 ' + (state === 'ok' ? 'badge-success' : (state === 'warning' ? 'badge-warning text-dark' : 'badge-danger'));
        badge.textContent = state === 'ok' ? 'OK' : (state === 'warning' ? 'Periksa' : 'Gagal');
        row.appendChild(copy);
        row.appendChild(badge);
        resultsList.appendChild(row);
    }

    function normalizeWkid(value) {
        var code = Number(value);
        if (code === 102100 || code === 102113 || code === 900913) return 3857;
        return Number.isFinite(code) && code > 0 ? code : null;
    }

    function readWkid(raw) {
        var spatialReference = raw && raw.spatialReference;
        if (!spatialReference && raw && raw.geometry) spatialReference = raw.geometry.spatialReference;
        if (!spatialReference && raw && Array.isArray(raw.features)) {
            for (var i = 0; i < raw.features.length && !spatialReference; i++) {
                spatialReference = raw.features[i] && raw.features[i].geometry && raw.features[i].geometry.spatialReference;
            }
        }
        if (spatialReference) {
            var spatialCode = normalizeWkid(spatialReference.latestWkid || spatialReference.wkid);
            if (spatialCode) return spatialCode;
        }
        var crsName = raw && raw.crs && raw.crs.properties && (raw.crs.properties.name || raw.crs.properties.href);
        if (!crsName) return null;
        if (/crs:?84/i.test(String(crsName))) return 4326;
        var match = String(crsName).match(/(\d{4,6})(?:\D*)$/);
        return match ? normalizeWkid(match[1]) : null;
    }

    function findFirstCoordinate(value) {
        if (Array.isArray(value)) {
            if (value.length >= 2 && typeof value[0] === 'number' && typeof value[1] === 'number') return value;
            for (var i = 0; i < value.length; i++) {
                var nested = findFirstCoordinate(value[i]);
                if (nested) return nested;
            }
            return null;
        }
        if (!value || typeof value !== 'object') return null;
        if (typeof value.x === 'number' && typeof value.y === 'number') return [value.x, value.y];
        var keys = ['coordinates', 'rings', 'paths', 'geometry', 'geometries', 'features'];
        for (var j = 0; j < keys.length; j++) {
            var candidate = findFirstCoordinate(value[keys[j]]);
            if (candidate) return candidate;
        }
        return null;
    }

    function inferWkid(coord) {
        if (!coord || coord.length < 2) return null;
        var x = coord[0];
        var y = coord[1];
        if (Math.abs(x) <= 90 && Math.abs(y) > 90 && Math.abs(y) <= 180) return 4326;
        if (Math.abs(x) <= 180 && Math.abs(y) <= 90) return 4326;
        if (Math.abs(x) > 1000000 && Math.abs(x) <= 20037508 && Math.abs(y) <= 20037508) return 3857;
        if (typeof proj4 === 'undefined') {
            throw new Error('Pustaka proyeksi tidak tersedia untuk mengidentifikasi koordinat terproyeksi.');
        }

        var candidates = [32648, 32748, 32649, 32749].filter(function (code) {
            try {
                var ll = proj4('EPSG:' + code, 'EPSG:4326', [x, y]);
                return Number.isFinite(ll[0]) && Number.isFinite(ll[1]) &&
                    ll[0] >= 106 && ll[0] <= 116 && ll[1] >= -5 && ll[1] <= 4;
            } catch (error) {
                return false;
            }
        });
        if (candidates.length === 1) return candidates[0];
        if (candidates.length > 1) {
            throw new Error('Zona UTM file ambigu. Sertakan metadata CRS yang benar pada file, lalu pilih file kembali.');
        }
        throw new Error('Sistem koordinat tidak tercantum dan tidak dapat dikenali otomatis. Sertakan metadata CRS pada file.');
    }

    function projectCoordinate(coord, wkid) {
        if (!Array.isArray(coord) || coord.length < 2 || typeof coord[0] !== 'number' || typeof coord[1] !== 'number') {
            throw new Error('Koordinat tidak memiliki pasangan angka longitude/latitude.');
        }

        var x = coord[0];
        var y = coord[1];
        if (Math.abs(x) <= 90 && Math.abs(y) > 90 && Math.abs(y) <= 180) {
            var swapped = coord.slice();
            swapped[0] = y;
            swapped[1] = x;
            return swapped;
        }
        if (Math.abs(x) <= 180 && Math.abs(y) <= 90) return coord.slice();
        if (typeof proj4 === 'undefined') {
            throw new Error('Pustaka proyeksi tidak tersedia; koordinat UTM tidak dapat dikonversi.');
        }

        var code = normalizeWkid(wkid);
        if (!code) throw new Error('Sistem koordinat file tidak diketahui. Sertakan metadata CRS yang benar pada file.');
        if (code === 4326) throw new Error('Koordinat berada di luar rentang WGS84. Periksa metadata CRS dan urutan koordinat file.');
        var projected;
        try {
            projected = proj4('EPSG:' + code, 'EPSG:4326', [x, y]);
        } catch (error) {
            throw new Error('EPSG:' + code + ' tidak didukung atau koordinatnya tidak valid. Periksa metadata CRS file.');
        }
        if (!projected || !Number.isFinite(projected[0]) || !Number.isFinite(projected[1]) ||
            Math.abs(projected[0]) > 180 || Math.abs(projected[1]) > 90) {
            throw new Error('Hasil konversi CRS tidak valid. Periksa sistem koordinat sumber file.');
        }
        return projected.concat(coord.slice(2));
    }

    function transformCoordinates(coords, wkid, detected) {
        if (!Array.isArray(coords)) return coords;
        if (typeof coords[0] === 'number') {
            if (Math.abs(coords[0]) > 180 || Math.abs(coords[1]) > 90) detected.value = true;
            return projectCoordinate(coords, wkid);
        }
        return coords.map(function (coordinate) {
            return transformCoordinates(coordinate, wkid, detected);
        });
    }

    function hasCoordinatePairs(coords) {
        if (!Array.isArray(coords) || !coords.length) return false;
        if (typeof coords[0] === 'number') {
            return coords.length >= 2 && Number.isFinite(coords[0]) && Number.isFinite(coords[1]);
        }
        return coords.every(hasCoordinatePairs);
    }

    function normalizeGeometry(geometry, wkid, detected) {
        if (!geometry || !geometry.type) return null;
        if (geometry.type === 'GeometryCollection') {
            if (!Array.isArray(geometry.geometries) || !geometry.geometries.length) return null;
            var geometries = geometry.geometries.map(function (item) {
                return normalizeGeometry(item, wkid, detected);
            });
            if (geometries.some(function (item) { return !item; })) return null;
            return { type: 'GeometryCollection', geometries: geometries };
        }
        if (!hasCoordinatePairs(geometry.coordinates)) return null;
        return {
            type: geometry.type,
            coordinates: transformCoordinates(geometry.coordinates, wkid, detected)
        };
    }

    function normalizeRawData(raw) {
        if (Array.isArray(raw)) {
            return normalizeRawData({ type: 'FeatureCollection', features: raw });
        }

        var detected = { value: false };
        var wkid = readWkid(raw);
        if (!wkid) wkid = inferWkid(findFirstCoordinate(raw));
        var features = [];
        var invalidFeature = false;

        if (raw && raw.type === 'FeatureCollection' && Array.isArray(raw.features)) {
            features = raw.features.map(function (feature) {
                var geometry = normalizeGeometry(feature && feature.geometry, wkid, detected);
                if (!geometry) {
                    invalidFeature = true;
                    return null;
                }
                return {
                    type: 'Feature',
                    properties: feature.properties || feature.attributes || {},
                    geometry: geometry
                };
            }).filter(Boolean);
        } else if (raw && raw.type === 'Feature' && raw.geometry) {
            var single = normalizeRawData({
                type: 'FeatureCollection',
                features: [raw],
                crs: raw.crs,
                spatialReference: raw.spatialReference
            });
            return single;
        } else if (raw && Array.isArray(raw.features)) {
            features = raw.features.map(function (feature) {
                var geometry = feature && feature.geometry ? feature.geometry : {};
                var convertedGeometry = null;
                if (geometry.coordinates && geometry.type) {
                    convertedGeometry = { type: geometry.type, coordinates: geometry.coordinates };
                } else if (geometry.rings) {
                    convertedGeometry = { type: 'Polygon', coordinates: geometry.rings };
                } else if (geometry.paths) {
                    convertedGeometry = {
                        type: geometry.paths.length > 1 ? 'MultiLineString' : 'LineString',
                        coordinates: geometry.paths.length > 1 ? geometry.paths : geometry.paths[0]
                    };
                } else if (typeof geometry.x === 'number' && typeof geometry.y === 'number') {
                    convertedGeometry = { type: 'Point', coordinates: [geometry.x, geometry.y] };
                }
                var normalizedGeometry = normalizeGeometry(convertedGeometry, wkid, detected);
                if (!normalizedGeometry) {
                    invalidFeature = true;
                    return null;
                }
                return {
                    type: 'Feature',
                    properties: feature.attributes || feature.properties || {},
                    geometry: normalizedGeometry
                };
            }).filter(Boolean);
        }

        if (invalidFeature) {
            throw new Error('Sebagian fitur tidak memiliki geometri yang valid. Pemeriksaan dihentikan agar fitur tidak terlewat.');
        }
        if (!features.length) return null;
        return {
            data: { type: 'FeatureCollection', features: features },
            utm: detected.value,
            wkid: wkid
        };
    }

    function normalizeName(name, index) {
        var base = (name || 'layer_' + (index + 1)).replace(/\.[^.]+$/, '');
        base = base.replace(/[^a-zA-Z0-9_-]+/g, '_').replace(/^_+|_+$/g, '');
        return (base || 'layer_' + (index + 1)) + '.geojson';
    }

    async function parseZip(file) {
        if (typeof JSZip === 'undefined') throw new Error('Pustaka ZIP tidak tersedia untuk membaca arsip.');
        var zip = await JSZip.loadAsync(file);
        var names = Object.keys(zip.files).filter(function (name) {
            var entry = zip.files[name];
            var lower = name.toLowerCase();
            return !entry.dir && !name.split('/').pop().startsWith('.') &&
                lower.indexOf('__macosx') === -1 &&
                (lower.endsWith('.geojson') || lower.endsWith('.json'));
        });

        if (names.length) {
            var layers = [];
            for (var i = 0; i < names.length; i++) {
                var content = await zip.files[names[i]].async('string');
                var normalized = normalizeRawData(JSON.parse(content));
                if (!normalized) throw new Error('Berkas ' + names[i].split('/').pop() + ' tidak berisi geometri GeoJSON yang valid.');
                layers.push({
                    name: names[i].split('/').pop(),
                    data: normalized.data,
                    utm: normalized.utm,
                    wkid: normalized.wkid
                });
            }
            return layers;
        }

        if (typeof shp === 'undefined') throw new Error('Arsip tidak berisi GeoJSON dan pembaca Shapefile tidak tersedia.');
        var converted = await shp(await file.arrayBuffer());
        var shapefiles = Array.isArray(converted) ? converted : [converted];
        return shapefiles.map(function (shape, index) {
            var normalized = normalizeRawData(shape);
            if (!normalized) throw new Error('Shapefile di dalam ZIP tidak menghasilkan geometri yang valid.');
            return {
                name: shape.fileName || file.name.replace(/\.zip$/i, '') + (index ? '_' + (index + 1) : ''),
                data: normalized.data,
                utm: normalized.utm,
                wkid: normalized.wkid
            };
        });
    }

    async function parseFile(file) {
        var extension = file.name.split('.').pop().toLowerCase();
        if (extension === 'zip') return parseZip(file);
        if (extension !== 'geojson' && extension !== 'json') {
            throw new Error('Format file harus .geojson, .json, atau .zip.');
        }
        var raw = JSON.parse(await file.text());
        var normalized = normalizeRawData(raw);
        if (!normalized) throw new Error('Struktur file tidak berisi geometri GeoJSON atau Esri JSON yang dikenali.');
        return [{ name: file.name, data: normalized.data, utm: normalized.utm, wkid: normalized.wkid }];
    }

    function detectCategory(value) {
        var name = String(value || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ');
        if (/\b(baku|baku dir|lahan baku)\b/.test(name)) return 'baku';
        if (/\b(fungsional|fungsi|lahan fungsional)\b/.test(name)) return 'fungsional';
        if (/\b(potensial|potensi|lahan potensial)\b/.test(name)) return 'potensial';
        if (/\b(saluran|jaringan saluran|irigasi)\b/.test(name)) return 'saluran';
        if (/\b(bangunan|bangunan air)\b/.test(name)) return 'bangunan';
        if (/\b(ws|das|kapuas|wilayah sungai)\b/.test(name)) return 'ws_kapuas';
        return null;
    }

    function categoryForLayer(layer) {
        if (categorySelect.value !== 'auto') return categorySelect.value;

        var fromName = detectCategory(layer.name);
        if (fromName) return fromName;

        var propertyKeys = ['kategori', 'category', 'jenis', 'tipe', 'nama_layer', 'namobj', 'nomenklatu'];
        var features = layer.data && Array.isArray(layer.data.features) ? layer.data.features : [];
        for (var i = 0; i < features.length; i++) {
            var properties = features[i].properties || {};
            for (var j = 0; j < propertyKeys.length; j++) {
                var value = properties[propertyKeys[j]];
                if (value) {
                    var fromProperty = detectCategory(value);
                    if (fromProperty) return fromProperty;
                }
            }
        }
        return 'custom';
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

    function haversineMeters(a, b) {
        var rad = Math.PI / 180;
        var lat1 = a[1] * rad;
        var lat2 = b[1] * rad;
        var dLat = (b[1] - a[1]) * rad;
        var dLng = (b[0] - a[0]) * rad;
        var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return 6371008.8 * 2 * Math.atan2(Math.sqrt(h), Math.sqrt(Math.max(0, 1 - h)));
    }

    function combineSummaries(items) {
        var dimensions = {};
        items.filter(Boolean).forEach(function (item) {
            dimensions[item.dimension] = (dimensions[item.dimension] || 0) + item.count;
        });
        var dimension = Object.keys(dimensions).sort(function (a, b) {
            return dimensions[b] - dimensions[a];
        })[0];
        if (dimension === undefined) return null;
        var weight = 0;
        var lng = 0;
        var lat = 0;
        var count = 0;
        items.filter(function (item) { return item && String(item.dimension) === dimension; }).forEach(function (item) {
            var itemWeight = item.weight > 0 ? item.weight : 1;
            lng += item.lng * itemWeight;
            lat += item.lat * itemWeight;
            weight += itemWeight;
            count += item.count;
        });
        return weight ? { lng: lng / weight, lat: lat / weight, weight: weight, count: count, dimension: Number(dimension) } : null;
    }

    function lineSummary(points) {
        if (!Array.isArray(points) || !points.length) return null;
        var total = 0;
        var lng = 0;
        var lat = 0;
        for (var i = 1; i < points.length; i++) {
            var length = haversineMeters(points[i - 1], points[i]);
            if (!Number.isFinite(length) || length <= 0) continue;
            lng += ((points[i - 1][0] + points[i][0]) / 2) * length;
            lat += ((points[i - 1][1] + points[i][1]) / 2) * length;
            total += length;
        }
        if (total > 0) return { lng: lng / total, lat: lat / total, weight: total, count: 1, dimension: 1 };
        return { lng: points[0][0], lat: points[0][1], weight: 1, count: 1, dimension: 1 };
    }

    function ringCentroid(ring) {
        if (!Array.isArray(ring) || ring.length < 3) return null;
        var twiceArea = 0;
        var xSum = 0;
        var ySum = 0;
        for (var i = 0; i < ring.length; i++) {
            var current = ring[i];
            var next = ring[(i + 1) % ring.length];
            var cross = current[0] * next[1] - next[0] * current[1];
            twiceArea += cross;
            xSum += (current[0] + next[0]) * cross;
            ySum += (current[1] + next[1]) * cross;
        }
        if (Math.abs(twiceArea) < 1e-14) return null;
        return { lng: xSum / (3 * twiceArea), lat: ySum / (3 * twiceArea), area: Math.abs(twiceArea) / 2 };
    }

    function polygonSummary(rings) {
        if (!Array.isArray(rings) || !rings.length) return null;
        var outer = ringCentroid(rings[0]);
        if (!outer) return lineSummary(rings[0]);
        var area = outer.area;
        var lngMoment = outer.lng * outer.area;
        var latMoment = outer.lat * outer.area;
        for (var i = 1; i < rings.length; i++) {
            var hole = ringCentroid(rings[i]);
            if (!hole) continue;
            area -= hole.area;
            lngMoment -= hole.lng * hole.area;
            latMoment -= hole.lat * hole.area;
        }
        if (area <= 0) return { lng: outer.lng, lat: outer.lat, weight: outer.area, count: 1, dimension: 2 };
        return { lng: lngMoment / area, lat: latMoment / area, weight: area, count: 1, dimension: 2 };
    }

    function geometrySummary(geometry) {
        if (!geometry) return null;
        var coords = geometry.coordinates;
        if (geometry.type === 'Point' && Array.isArray(coords)) {
            return { lng: coords[0], lat: coords[1], weight: 1, count: 1, dimension: 0 };
        }
        if (geometry.type === 'MultiPoint' && Array.isArray(coords)) {
            var pointItems = coords.map(function (point) {
                return { lng: point[0], lat: point[1], weight: 1, count: 1, dimension: 0 };
            });
            return combineSummaries(pointItems);
        }
        if (geometry.type === 'LineString') return lineSummary(coords);
        if (geometry.type === 'MultiLineString') return combineSummaries(coords.map(lineSummary));
        if (geometry.type === 'Polygon') return polygonSummary(coords);
        if (geometry.type === 'MultiPolygon') return combineSummaries(coords.map(polygonSummary));
        if (geometry.type === 'GeometryCollection') {
            return combineSummaries((geometry.geometries || []).map(geometrySummary));
        }
        return null;
    }

    function representativePoint(layers) {
        var summaries = [];
        layers.forEach(function (layer) {
            (layer.data.features || []).forEach(function (feature) {
                summaries.push(geometrySummary(feature.geometry));
            });
        });
        var summary = combineSummaries(summaries);
        return summary ? { lat: summary.lat, lng: summary.lng } : null;
    }

    function renderPreview() {
        if (!map || !previewLayer) {
            throw new Error('Peta belum siap. Muat ulang halaman dan pastikan pustaka peta berhasil dimuat.');
        }
        if (!parsedLayers.length) return;
        map.invalidateSize({ pan: false });
        previewLayer.clearLayers();

        parsedLayers.forEach(function (layer) {
            var style = categoryStyle(categoryForLayer(layer));
            L.geoJSON(layer.data, {
                style: style,
                pointToLayer: function (feature, latlng) {
                    return L.circleMarker(latlng, {
                        radius: 6,
                        color: style.color,
                        fillColor: style.fillColor || style.color,
                        fillOpacity: style.fillOpacity || 0.8,
                        weight: style.weight || 2
                    });
                },
                onEachFeature: function (feature, leafletLayer) {
                    var properties = feature.properties || {};
                    var title = properties.NAMOBJ || properties.Name || properties.Nomenklatu || layer.name;
                    var popup = document.createElement('div');
                    popup.className = 'precheck-feature-popup';
                    var popupTitle = document.createElement('span');
                    popupTitle.textContent = String(title);
                    popup.appendChild(popupTitle);
                    var popupClose = document.createElement('button');
                    popupClose.type = 'button';
                    popupClose.className = 'precheck-feature-popup-close';
                    popupClose.setAttribute('aria-label', 'Tutup kartu peta');
                    popupClose.innerHTML = '&times;';
                    popupClose.addEventListener('click', function (event) {
                        event.stopPropagation();
                        map.closePopup();
                    });
                    popup.appendChild(popupClose);
                    leafletLayer.bindPopup(popup);
                }
            }).addTo(previewLayer);
        });

        var bounds = previewLayer.getBounds();
        var point = representativePoint(parsedLayers);
        if (bounds.isValid()) {
            if (point) bounds.extend([point.lat, point.lng]);
            map.fitBounds(bounds, { padding: [24, 24], maxZoom: 15 });
        }
    }

    function initializeMap() {
        if (typeof L === 'undefined') {
            mapBadge.textContent = 'Peta tidak tersedia';
            mapNote.textContent = 'Pustaka peta gagal dimuat. Muat ulang halaman untuk mencoba kembali.';
            return;
        }
        try {
            map = L.map('superadminPrecheckMap', { preferCanvas: true }).setView([-0.15, 109.85], 7);
            function syncPopupWidth() {
                var width = Math.max(280, Math.min(380, 280 + ((map.getZoom() - 8) * 12.5)));
                map.getContainer().style.setProperty('--popup-card-width', Math.round(width) + 'px');
            }
            syncPopupWidth();
            map.on('zoomend', function () {
                syncPopupWidth();
                if (map._popup && map._popup.isOpen()) map._popup.update();
            });
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);
            previewLayer = L.featureGroup().addTo(map);
            map.whenReady(function () {
                window.requestAnimationFrame(function () {
                    if (map) map.invalidateSize({ pan: false });
                });
            });
            window.addEventListener('resize', function () {
                if (map) map.invalidateSize({ pan: false });
            });
        } catch (error) {
            console.error('GIS preview map initialization failed:', error);
            map = null;
            previewLayer = null;
            mapBadge.textContent = 'Peta gagal dimuat';
            mapNote.textContent = 'Peta tidak dapat diinisialisasi. Muat ulang halaman atau periksa koneksi pustaka peta.';
        }
    }

    function updateChecks(file, layers) {
        resultsList.replaceChildren();
        var prefixOk = /^(Baku|Fungsional|Potensial|Bangunan|Saluran|WS)_/i.test(file.name);
        addCheckRow(
            'Nama & Awalan Berkas',
            prefixOk ? file.name + ' (sesuai standar)' : file.name + ' (awalan kategori disarankan)',
            prefixOk ? 'ok' : 'warning'
        );

        var features = [];
        layers.forEach(function (layer) {
            features = features.concat(layer.data.features);
        });
        var geometryTypes = {};
        features.forEach(function (feature) {
            if (feature.geometry && feature.geometry.type) geometryTypes[feature.geometry.type] = true;
        });
        var utmDetected = layers.some(function (layer) { return layer.utm; });
        addCheckRow('Jumlah & Tipe Geometri', features.length + ' fitur (' + Object.keys(geometryTypes).join(', ') + ')', 'ok');
        var sourceCodes = Array.from(new Set(layers.map(function (layer) { return layer.wkid; }).filter(Boolean)));
        var crsDescription = sourceCodes.length ? sourceCodes.map(function (code) {
            return code === 54034 ? 'ESRI:54034' : 'EPSG:' + code;
        }).join(', ') : 'WGS84';
        addCheckRow('Sistem Koordinat', utmDetected ? crsDescription + ' dikonversi ke WGS84' : crsDescription, 'ok');

        var point = representativePoint(layers);
        if (point) {
            var inKalbar = point.lat >= -3.6 && point.lat <= 2.6 && point.lng >= 107.8 && point.lng <= 114.6;
            var position = point.lat.toFixed(6) + ', ' + point.lng.toFixed(6);
            addCheckRow('Titik Representatif Data', inKalbar ? position + ' (dihitung dari geometri)' : position + ' (di luar wilayah Kalbar, periksa CRS)', inKalbar ? 'ok' : 'warning');
        }

        mapBadge.textContent = features.length + ' Fitur';
        results.classList.remove('d-none');
        hint.classList.add('d-none');
        uploadButton.disabled = false;
        uploadButton.innerHTML = '<i class="fas fa-cloud-upload-alt text-warning mr-1" aria-hidden="true"></i> Unggah Langsung ke Data Aktif';
    }

    async function handleFile(file) {
        var runId = ++parseRunId;
        currentFile = file;
        parsedLayers = [];
        uploadButton.disabled = true;
        selectedName.textContent = file.name;
        selectedFile.classList.remove('d-none');
        uploadStatus.textContent = '';
        resultsList.replaceChildren();
        results.classList.remove('d-none');
        hint.classList.add('d-none');
        mapBadge.textContent = 'Memeriksa file...';
        if (previewLayer) previewLayer.clearLayers();
        addCheckRow('Pemeriksaan File', 'Membaca file dan memeriksa struktur geometri...', 'warning');

        try {
            var layers = await parseFile(file);
            if (runId !== parseRunId) return;
            if (!layers.length) throw new Error('Tidak ditemukan layer spasial di dalam berkas.');
            parsedLayers = layers.map(function (layer) {
                return {
                    name: layer.name,
                    data: layer.data,
                    utm: layer.utm,
                    wkid: layer.wkid
                };
            });
            var previewError = null;
            try {
                renderPreview();
            } catch (error) {
                console.error('GIS preview rendering failed:', error);
                previewError = error;
            }
            updateChecks(file, parsedLayers);
            if (previewError) {
                mapBadge.textContent = 'Pratinjau gagal';
                mapNote.textContent = previewError.message;
                uploadButton.disabled = true;
                addCheckRow('Pratinjau Peta', previewError.message, 'error');
                setStatus('Berkas terbaca, tetapi peta gagal menampilkan geometri. Periksa pustaka peta atau sistem koordinat.', 'danger');
            }
        } catch (error) {
            if (runId !== parseRunId) return;
            parsedLayers = [];
            resultsList.replaceChildren();
            var message = error && error.message ? error.message : 'File tidak dapat dibaca.';
            console.error('GIS file pre-check failed:', error);
            addCheckRow('Pemeriksaan File', message, 'error');
            mapBadge.textContent = 'File tidak valid';
            mapNote.textContent = 'Perbaiki format atau koordinat file, lalu pilih kembali.';
            uploadButton.disabled = true;
            setStatus(error.message || 'File tidak dapat dibaca.', 'danger');
        }
    }

    function cancelSelectedFile() {
        parseRunId++;
        currentFile = null;
        parsedLayers = [];
        fileInput.value = '';
        selectedName.textContent = '';
        selectedFile.classList.add('d-none');
        results.classList.add('d-none');
        resultsList.replaceChildren();
        hint.classList.remove('d-none');
        uploadButton.disabled = true;
        uploadButton.innerHTML = '<i class="fas fa-cloud-upload-alt text-warning mr-1" aria-hidden="true"></i> Unggah Langsung ke Data Aktif';
        setStatus('', null);
        if (previewLayer) previewLayer.clearLayers();
        mapBadge.textContent = 'Menunggu file...';
        mapNote.textContent = 'Pratinjau lokal. File belum aktif sampai proses unggah berhasil.';
        if (map) map.setView([-0.15, 109.85], 7);
    }

    async function uploadParsedLayers() {
        if (!parsedLayers.length || uploadButton.disabled) return;
        uploadButton.disabled = true;
        cancelFileButton.disabled = true;
        uploadButton.textContent = 'Mengunggah file...';
        setStatus('Mengirim file ke data aktif Super Admin...', 'primary');

        var formData = new FormData();
        formData.append('kategori', categorySelect.value);
        parsedLayers.forEach(function (layer, index) {
            var filename = normalizeName(layer.name, index);
            var blob = new Blob([JSON.stringify(layer.data)], { type: 'application/geo+json' });
            formData.append('file_geojson[]', blob, filename);
        });

        try {
            var csrf = document.querySelector('meta[name="csrf-token"]');
            if (!csrf) throw new Error('Token keamanan tidak ditemukan. Muat ulang halaman.');
            var response = await fetch(app.dataset.uploadUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf.content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            });
            var text = await response.text();
            var result;
            try {
                result = JSON.parse(text);
            } catch (error) {
                throw new Error('Server mengembalikan respons yang tidak dapat dibaca. Coba muat ulang halaman.');
            }
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Server menolak file yang diunggah.');
            }

            uploadButton.textContent = 'Berhasil Diunggah';
            cancelFileButton.disabled = false;
            setStatus(result.message || 'File berhasil diaktifkan pada peta.', 'success');
            if (result.uploaded && result.uploaded.length) {
                var link = document.createElement('a');
                link.href = app.dataset.previewUrl + '?highlight=' + encodeURIComponent(result.uploaded[0]);
                link.className = 'd-inline-block ml-1 font-weight-bold';
                link.textContent = 'Buka Peta Spasial';
                uploadStatus.appendChild(link);
            }
            mapNote.textContent = 'Berkas telah diunggah dan diaktifkan; pratinjau lokal tetap ditampilkan.';
        } catch (error) {
            uploadButton.disabled = false;
            cancelFileButton.disabled = false;
            uploadButton.innerHTML = '<i class="fas fa-cloud-upload-alt text-warning mr-1" aria-hidden="true"></i> Coba Unggah Lagi';
            setStatus(error.message || 'Terjadi kesalahan saat mengunggah file.', 'danger');
        }
    }

    // Start the preview independently of the upload form bindings.
    initializeMap();

    var requiredElements = {
        dropzone: dropzone,
        fileInput: fileInput,
        selectedName: selectedName,
        selectedFile: selectedFile,
        cancelFileButton: cancelFileButton,
        categorySelect: categorySelect,
        results: results,
        resultsList: resultsList,
        hint: hint,
        uploadButton: uploadButton,
        uploadStatus: uploadStatus,
        mapBadge: mapBadge,
        mapNote: mapNote
    };
    var missingElement = Object.keys(requiredElements).find(function (name) {
        return !requiredElements[name];
    });
    if (missingElement) {
        console.error('GIS pre-check markup is incomplete; missing element:', missingElement);
        if (mapBadge) mapBadge.textContent = 'Form tidak lengkap';
        if (mapNote) mapNote.textContent = 'Muat ulang halaman. Jika masalah berlanjut, bersihkan cache halaman.';
        return;
    }

    dropzone.addEventListener('click', function () { fileInput.click(); });
    dropzone.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            fileInput.click();
        }
    });
    ['dragenter', 'dragover'].forEach(function (eventName) {
        dropzone.addEventListener(eventName, function (event) {
            event.preventDefault();
            dropzone.classList.add('dragover');
        });
    });
    ['dragleave', 'drop'].forEach(function (eventName) {
        dropzone.addEventListener(eventName, function (event) {
            event.preventDefault();
            dropzone.classList.remove('dragover');
        });
    });
    dropzone.addEventListener('drop', function (event) {
        if (event.dataTransfer && event.dataTransfer.files.length) handleFile(event.dataTransfer.files[0]);
    });
    fileInput.addEventListener('change', function () {
        if (this.files && this.files[0]) handleFile(this.files[0]);
    });
    cancelFileButton.addEventListener('click', cancelSelectedFile);
    categorySelect.addEventListener('change', function () {
        if (!parsedLayers.length) return;
        try {
            renderPreview();
        } catch (error) {
            console.error('GIS preview rendering failed:', error);
            mapBadge.textContent = 'Pratinjau gagal';
            mapNote.textContent = error.message;
            uploadButton.disabled = true;
            setStatus('Peta gagal menampilkan file. Periksa pustaka peta atau sistem koordinat.', 'danger');
        }
    });
    uploadButton.addEventListener('click', uploadParsedLayers);

})();
