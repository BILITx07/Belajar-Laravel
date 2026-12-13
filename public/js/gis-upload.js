(function() {
    var maxFilesPerRequest = 10;
    var maxBytesPerRequest = 24 * 1024 * 1024;

    function createBatches(files) {
        var batches = [];
        var batch = [];
        var batchBytes = 0;

        files.forEach(function(item) {
            var size = item.file.size || 0;
            if (batch.length > 0 &&
                (batch.length >= maxFilesPerRequest || batchBytes + size > maxBytesPerRequest)) {
                batches.push(batch);
                batch = [];
                batchBytes = 0;
            }

            batch.push(item);
            batchBytes += size;
        });

        if (batch.length > 0) batches.push(batch);
        return batches;
    }

    window.uploadGeojsonInBatches = async function(action, token, category, files, onProgress) {
        var batches = createBatches(files);
        var result = { uploaded: [], submitted: [], skipped: [], messages: [], pending: false };

        for (var i = 0; i < batches.length; i++) {
            var formData = new FormData();
            formData.append('_token', token);
            formData.append('kategori', category || 'auto');
            batches[i].forEach(function(item) {
                formData.append('file_geojson[]', item.file, item.name);
            });

            if (onProgress) onProgress(i + 1, batches.length);

            var response;
            try {
                response = await fetch(action, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
            } catch (error) {
                var connectionError = new Error(
                    'Koneksi terputus saat mengirim kelompok ' + (i + 1) + ' dari ' + batches.length +
                    '. Sebelumnya berhasil diproses: ' + result.uploaded.length + ' aktif dan ' +
                    result.submitted.length + ' menunggu verifikasi.'
                );
                connectionError.uploaded = result.uploaded;
                connectionError.submitted = result.submitted;
                throw connectionError;
            }

            if (response.redirected) {
                window.location.href = response.url;
                return result;
            }

            var data;
            try {
                data = await response.json();
            } catch (error) {
                data = null;
            }

            if (!response.ok || !data || !data.success) {
                var message = data && data.message ? data.message : 'Server menolak kelompok ' + (i + 1) + ' (HTTP ' + response.status + ').';
                var uploadError = new Error(message + ' Kelompok sebelumnya berhasil diproses: ' + result.uploaded.length + ' aktif, ' + result.submitted.length + ' menunggu verifikasi.');
                uploadError.uploaded = result.uploaded;
                uploadError.submitted = result.submitted;
                throw uploadError;
            }

            result.uploaded = result.uploaded.concat(data.uploaded || []);
            result.submitted = result.submitted.concat(data.submitted || []);
            result.skipped = result.skipped.concat(data.skipped || []);
            result.messages.push(data.message || '');
            result.pending = result.pending || !!data.pending;
        }

        result.message = result.messages.filter(Boolean).join(' ');
        return result;
    };
})();
