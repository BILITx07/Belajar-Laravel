(function (global) {
    'use strict';

    var categoryStyles = {
        baku: { label: 'Lahan Baku', color: '#059669' },
        fungsional: { label: 'Lahan Fungsional', color: '#2563eb' },
        potensial: { label: 'Lahan Potensial', color: '#d97706' },
        saluran: { label: 'Jaringan Saluran', color: '#0284c7' },
        bangunan: { label: 'Bangunan Air', color: '#b45309' },
        ws_kapuas: { label: 'Wilayah Sungai Kapuas', color: '#0891b2' },
        custom: { label: 'Layer Spasial', color: '#10143a' }
    };

    function appendText(parent, tagName, className, text) {
        var element = document.createElement(tagName);
        if (className) element.className = className;
        element.textContent = text;
        parent.appendChild(element);
        return element;
    }

    function formatValue(value) {
        if (typeof value === 'object') {
            try { return JSON.stringify(value); } catch (error) { return '[Data]'; }
        }
        return String(value);
    }

    function hasDisplayValue(value) {
        if (value === null || value === undefined) return false;
        if (typeof value === 'string') return value.trim() !== '';
        if (Array.isArray(value)) return value.length > 0;
        if (typeof value === 'object') return Object.keys(value).length > 0;
        return true;
    }

    function createGisFeaturePopup(feature, options) {
        options = options || {};
        var properties = feature && feature.properties && typeof feature.properties === 'object' ? feature.properties : {};
        var category = categoryStyles[options.category] ? options.category : 'custom';
        var theme = categoryStyles[category];
        var title = String(options.title || '').trim();
        var source = String(options.source || '').trim();
        var geometry = feature && feature.geometry && feature.geometry.type ? String(feature.geometry.type) : 'Geometri tidak diketahui';

        if (!title) {
            var titleFields = ['D_I_R', 'DIR', 'NAMA_DIR', 'NAMA_DAERAH_IRIGASI', 'NAMA_BANGUNAN', 'NAMOBJ', 'NAMA_OBJEK', 'Nama', 'Name', 'Nomenklatur', 'Nomenklatu', 'Nm_Dat_Das'];
            for (var i = 0; i < titleFields.length && !title; i++) {
                var key = Object.keys(properties).find(function (propertyKey) {
                    return propertyKey.toLowerCase() === titleFields[i].toLowerCase();
                });
                if (key && properties[key] !== null && String(properties[key]).trim()) title = String(properties[key]).trim();
            }
        }
        if (!title) {
            title = source.split('/').pop()
                .replace(/\.(geojson|json)$/i, '')
                .replace(/_+OVERLAP.*$/i, '')
                .replace(/^(Baku|Fungsional|Potensial|Bangunan|Saluran|WS)_/i, '')
                .replace(/[_-]+/g, ' ')
                .replace(/\s+/g, ' ')
                .trim() || 'Objek Peta';
        }

        var card = document.createElement('section');
        card.className = 'gis-feature-popup';

        var header = document.createElement('header');
        header.className = 'gis-feature-popup-header';
        header.style.backgroundColor = theme.color;
        card.appendChild(header);

        var heading = document.createElement('div');
        heading.className = 'gis-feature-popup-heading';
        header.appendChild(heading);
        var categoryBadge = appendText(heading, 'span', 'gis-feature-popup-category', theme.label);
        categoryBadge.title = theme.label;
        var closeButton = appendText(heading, 'button', 'gis-feature-popup-close', '×');
        closeButton.type = 'button';
        closeButton.setAttribute('aria-label', 'Tutup kartu peta');
        closeButton.title = 'Tutup';
        closeButton.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            if (typeof options.onClose === 'function') options.onClose();
        });

        appendText(header, 'h3', 'gis-feature-popup-title', title);
        appendText(header, 'div', 'gis-feature-popup-meta', [source, geometry].filter(Boolean).join(' • '));

        var body = document.createElement('div');
        body.className = 'gis-feature-popup-body';
        card.appendChild(body);

        var attributeKeys = Object.keys(properties).filter(function (key) {
            return key.indexOf('_sipdira_') !== 0 &&
                key.toLowerCase() !== 'style' &&
                hasDisplayValue(properties[key]);
        });
        if (!attributeKeys.length) {
            appendText(body, 'div', 'gis-feature-popup-empty', 'Tidak ada atribut pada fitur ini.');
            return card;
        }

        var table = document.createElement('table');
        table.className = 'gis-feature-popup-table';
        var tableBody = document.createElement('tbody');
        table.appendChild(tableBody);
        body.appendChild(table);

        attributeKeys.forEach(function (key) {
            var row = document.createElement('tr');
            appendText(row, 'th', '', key);
            appendText(row, 'td', '', formatValue(properties[key]));
            tableBody.appendChild(row);
        });

        return card;
    }

    global.createGisFeaturePopup = createGisFeaturePopup;
})(window);
