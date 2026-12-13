<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use App\Helpers\ActivityLogger;
use App\Helpers\PotentialAreaAggregator;
use App\Models\User;
use App\Support\GisDuplicateDetector;
use App\Support\GisUploadGuard;
use JsonException;

class AdminController extends Controller
{
    /**
     * Halaman Depan Admin (WebGIS Interactive Dashboard Sesuai Gambar Referensi SIPERISDA & FEWS)
     */
    public function dashboard(Request $request)
    {
        $lokasi = WebGisController::getLokasiData();
        $kabupatenList = array_values(array_unique(array_map(fn($item) => $item['kabupaten'], $lokasi)));
        sort($kabupatenList);

        $geojsonFiles = [];
        $path = public_path('geojson');
        if (file_exists($path)) {
            $files = File::files($path);
            foreach ($files as $file) {
                $ext = strtolower($file->getExtension());
                if (in_array($ext, ['json', 'geojson'])) {
                    $geojsonFiles[] = $file->getFilename();
                }
            }
        }

        $totalLuasBaku = array_sum(array_column($lokasi, 'luas_baku'));
        $totalLuasFung = array_sum(array_column($lokasi, 'luas_fung'));
        $statistik = [
            'total_dir'       => count($lokasi),
            'total_luas_baku' => number_format($totalLuasBaku, 0, ',', '.') . ' Ha',
            'total_luas_fung' => number_format($totalLuasFung, 0, ',', '.') . ' Ha',
            'total_file'      => count($geojsonFiles),
        ];

        $availableTypes = [
            'ws_kapuas'  => true,
            'baku'       => true,
            'fungsional' => true,
            'potensial'  => true,
            'saluran'    => true,
            'bangunan'   => true,
            'custom'     => false,
        ];

        $stats = $this->getGisStats();
        $allGisFiles = $this->scanGeojsonFiles();

        // Data Agregat per Kabupaten untuk Grafik SIPERISDA
        $chartKabupaten = [];
        foreach ($lokasi as $item) {
            $kab = $item['kabupaten'];
            if (!isset($chartKabupaten[$kab])) {
                $chartKabupaten[$kab] = ['baku' => 0, 'fungsional' => 0, 'potensial' => 0];
            }
            $chartKabupaten[$kab]['baku'] += (float) ($item['luas_baku'] ?? 0);
            $chartKabupaten[$kab]['fungsional'] += (float) ($item['luas_fung'] ?? 0);
        }

        $potentialAreas = array_fill_keys($kabupatenList, 0.0);
        foreach ($allGisFiles as $gisFile) {
            if ($gisFile['category'] !== 'potensial') {
                continue;
            }

            try {
                $geoJson = json_decode(
                    File::get(public_path('geojson/' . $gisFile['name'])),
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );
            } catch (JsonException $exception) {
                Log::warning('File GeoJSON potensial tidak dapat dibaca untuk grafik dashboard.', [
                    'file' => $gisFile['name'],
                    'error' => $exception->getMessage(),
                ]);
                continue;
            }

            if (!is_array($geoJson) || !is_array($geoJson['features'] ?? null)) {
                Log::warning('Struktur FeatureCollection GeoJSON potensial tidak valid.', [
                    'file' => $gisFile['name'],
                ]);
                continue;
            }

            PotentialAreaAggregator::addFeatures(
                $potentialAreas,
                $geoJson['features'],
                $gisFile['kabupaten'],
                $gisFile['name']
            );
        }

        foreach ($potentialAreas as $kabupaten => $area) {
            $chartKabupaten[$kabupaten]['potensial'] = $area;
        }

        $recentFiles = array_slice($allGisFiles, 0, 5);
        $totalUsers = User::count();
        $recentActivities = ActivityLogger::getRecent(6);

        $mySubmissionStats = null;
        if (auth()->check() && !auth()->user()->isSuperAdmin()) {
            $uid = auth()->id();
            $mySubmissionStats = [
                'total'    => \App\Models\FileSubmission::where('user_id', $uid)->count(),
                'pending'  => \App\Models\FileSubmission::where('user_id', $uid)->where('status', 'pending')->count(),
                'approved' => \App\Models\FileSubmission::where('user_id', $uid)->where('status', 'approved')->count(),
                'rejected' => \App\Models\FileSubmission::where('user_id', $uid)->where('status', 'rejected')->count(),
                'latest_rejected' => \App\Models\FileSubmission::where('user_id', $uid)->where('status', 'rejected')->latest()->first(),
            ];
        }

        return view('admin.dashboard', compact(
            'lokasi',
            'kabupatenList',
            'geojsonFiles',
            'availableTypes',
            'statistik',
            'stats',
            'chartKabupaten',
            'recentFiles',
            'totalUsers',
            'recentActivities',
            'mySubmissionStats'
        ));
    }

    /**
     * Halaman Manajemen Master Data GIS (CRUD File Spasial & Kotak Sampah)
     */
    public function kelolaGis(Request $request)
    {
        $search = $request->input('search');
        $filterType = $request->input('type', 'semua');
        $currentTab = $request->input('tab', 'active'); // 'active' atau 'trash'
        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $activeFiles = $this->scanGeojsonFiles();
        $trashFiles  = $this->scanTrashFiles();

        $targetFiles = ($currentTab === 'trash') ? $trashFiles : $activeFiles;

        // Filter pencarian teks
        if ($search) {
            $targetFiles = array_filter($targetFiles, function ($f) use ($search) {
                return stripos($f['name'], $search) !== false;
            });
        }

        // Filter kategori spasial (hanya berlaku di tab file aktif)
        if ($currentTab === 'active' && $filterType !== 'semua' && !empty($filterType)) {
            if ($filterType === 'irigasi') {
                $targetFiles = array_filter($targetFiles, function ($f) {
                    return in_array($f['category'], ['baku', 'fungsional', 'potensial']);
                });
            } elseif ($filterType === 'infrastruktur') {
                $targetFiles = array_filter($targetFiles, function ($f) {
                    return in_array($f['category'], ['saluran', 'bangunan']);
                });
            } elseif ($filterType === 'ws_kapuas' || $filterType === 'skema_sungai') {
                $targetFiles = array_filter($targetFiles, function ($f) {
                    return $f['category'] === 'ws_kapuas' || stripos($f['name'], 'kapuas') !== false || stripos($f['name'], 'ws') !== false;
                });
            } else {
                $targetFiles = array_filter($targetFiles, function ($f) use ($filterType) {
                    return $f['category'] === $filterType || stripos($f['name'], $filterType) !== false;
                });
            }
        }

        $targetFiles = array_values($targetFiles);
        $totalItems = count($targetFiles);

        // Pagination
        $currentPage = max(1, (int) $request->input('page', 1));
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }
        $offset = ($currentPage - 1) * $perPage;
        $fileList = array_slice($targetFiles, $offset, $perPage);

        $stats = $this->getGisStats();

        return view('admin.kelola_gis', [
            'title'        => 'Manajemen Master Data GIS — BWS Kalimantan I',
            'fileList'     => $fileList,
            'activeFiles'  => $activeFiles,
            'stats'        => $stats,
            'search'       => $search,
            'filterType'   => $filterType,
            'currentTab'   => $currentTab,
            'totalActive'  => count($activeFiles),
            'totalTrash'   => count($trashFiles),
            'perPage'      => $perPage,
            'currentPage'  => $currentPage,
            'totalPages'   => $totalPages,
            'totalItems'   => $totalItems,
            'offset'       => $offset,
        ]);
    }

    /**
     * Halaman pemeriksaan GIS khusus Super Admin sebelum unggah langsung.
     */
    public function superadminPrecheckGis()
    {
        return view('admin.superadmin.precheck_gis', [
            'title' => 'Cek File GIS — SIPDIRA Spasial',
        ]);
    }

    /**
     * Halaman Uji Coba & Pratinjau Peta Khusus Administrator (Laboratorium Spasial Admin)
     * Digunakan oleh Admin untuk memeriksa apakah file GIS yang baru diunggah nimbul/muncul di peta atau tidak.
     */
    public function previewPeta(Request $request)
    {
        $allFiles = $this->scanGeojsonFiles();
        $stats = $this->getGisStats();
        $lokasi = WebGisController::getLokasiData();

        $geojsonFiles = array_map(fn($f) => $f['name'], $allFiles);

        return view('admin.preview_peta', [
            'title'        => 'Uji Coba & Pratinjau Peta Spasial Admin — BWS Kalimantan I',
            'allFiles'     => $allFiles,
            'geojsonFiles' => $geojsonFiles,
            'stats'        => $stats,
            'lokasi'       => $lokasi,
        ]);
    }

    /**
     * Upload File Spasial Baru (Mendukung .geojson, .json, dan arsip .zip)
     */
    public function upload(Request $request)
    {
        @ini_set('memory_limit', '1024M');
        @set_time_limit(300);
        $request->validate([
            'kategori' => 'nullable|string|in:auto,baku,fungsional,potensial,saluran,bangunan,ws_kapuas,custom',
        ]);

        // ══════════════════════════════════════════════════════════════
        // STAFF/ADMIN → File masuk antrian PENDING (butuh persetujuan)
        // SUPERADMIN  → File langsung aktif di peta (seperti biasa)
        // ══════════════════════════════════════════════════════════════
        $isSuperAdmin = auth()->check() && auth()->user()->isSuperAdmin();

        if (!$isSuperAdmin) {
            // Redirect staff ke controller verifikasi
            return app(\App\Http\Controllers\FileSubmissionController::class)->store($request);
        }

        // ── Alur SUPERADMIN: Upload langsung ke public/geojson/ ───────
        $rawFiles = $request->file('file_geojson') ?? $request->file('geojson_files');

        if (!$rawFiles || count((array) $rawFiles) === 0) {
            $msg = 'Silakan pilih minimal satu file ZIP atau GeoJSON terlebih dahulu.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        $destinationPath = public_path('geojson');
        if (!file_exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true);
        }

        $files    = is_array($rawFiles) ? $rawFiles : [$rawFiles];
        $uploaded = [];
        $skipped  = [];
        $failed   = [];
        $kategori = $request->input('kategori', 'auto');
        $knownHashes = GisDuplicateDetector::hashesInDirectory($destinationPath);

        $applyKategoriPrefix = function ($fileName, $cat) {
            if (!$cat || $cat === 'auto') return $fileName;
            $cat = GisUploadGuard::safeFileName((string) $cat);
            $prefix = strtolower($cat) . '_';
            $knownPrefixes = ['baku_', 'fungsional_', 'potensial_', 'saluran_', 'bangunan_', 'ws_kapuas_', 'ws_'];
            foreach ($knownPrefixes as $kp) {
                if (str_starts_with(strtolower($fileName), $kp)) return $fileName;
            }
            return $prefix . $fileName;
        };

        $writeGeoJson = function (string $targetName, string $content, ?string $hash) use ($destinationPath, &$knownHashes): array {
            if ($hash !== null && isset($knownHashes[$hash])) {
                return ['status' => 'duplicate', 'name' => $targetName];
            }

            $info = pathinfo($targetName);
            $baseName = $info['filename'] ?? 'spatial-data';
            $extension = $info['extension'] ?? 'geojson';
            $targetPath = $destinationPath . '/' . $targetName;
            $suffix = 2;
            while (file_exists($targetPath)) {
                $targetName = $baseName . '_' . $suffix . '.' . $extension;
                $targetPath = $destinationPath . '/' . $targetName;
                $suffix++;
            }

            if (File::put($targetPath, $content) === false) {
                return ['status' => 'failed', 'name' => $targetName];
            }

            if ($hash !== null) {
                $knownHashes[$hash] = true;
            }

            return ['status' => 'uploaded', 'name' => $targetName];
        };

        foreach ($files as $file) {
            if (!$file || !$file->isValid()) {
                $failed[] = ($file ? $file->getClientOriginalName() : '?') . ' (file tidak valid)';
                continue;
            }

            $namaFile = GisUploadGuard::safeFileName($file->getClientOriginalName());
            $ext      = strtolower($file->getClientOriginalExtension());

            if (!in_array($ext, ['json', 'geojson', 'zip'])) {
                $failed[] = $namaFile . ' (format harus .zip, .geojson, atau .json)';
                continue;
            }

            $uploadError = GisUploadGuard::errorFor($file);
            if ($uploadError) {
                $failed[] = $namaFile . ' (' . $uploadError . ')';
                continue;
            }

            if ($ext === 'zip') {
                $zip = new \ZipArchive();
                if ($zip->open($file->getRealPath()) === true) {
                    $extractedInZip = 0;
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $stat      = $zip->statIndex($i);
                        $entryName = GisUploadGuard::safeFileName($stat['name']);
                        $entryExt  = strtolower(pathinfo($entryName, PATHINFO_EXTENSION));
                        if (str_starts_with($entryName, '.') || str_contains($stat['name'], '__MACOSX')) continue;
                        if (in_array($entryExt, ['json', 'geojson'])) {
                            $fileContent = $zip->getFromIndex($i);
                            if ($fileContent !== false) {
                                [$isValid, $cleanContent, $err] = $this->sanitizeAndValidateGeoJson($fileContent);
                                if ($isValid) {
                                    $targetName = $applyKategoriPrefix($entryName, $kategori);
                                    $result = $writeGeoJson(
                                        $targetName,
                                        $cleanContent,
                                        GisDuplicateDetector::geoJsonHash($cleanContent)
                                    );
                                    if ($result['status'] === 'uploaded') {
                                        $uploaded[] = $result['name'];
                                    } elseif ($result['status'] === 'duplicate') {
                                        $skipped[] = $result['name'];
                                    } else {
                                        $failed[] = $result['name'] . ' (server tidak dapat menyimpan file)';
                                    }
                                    $extractedInZip++;
                                } else {
                                    $failed[] = $entryName . ' (' . $err . ')';
                                }
                            }
                        }
                    }
                    $zip->close();
                    if ($extractedInZip === 0 && count($failed) === 0) {
                        $failed[] = $namaFile . ' (tidak ditemukan file .geojson/.json di dalam arsip ZIP)';
                    }
                } else {
                    $failed[] = $namaFile . ' (file arsip ZIP tidak dapat dibuka)';
                }
            } else {
                $rawContent = file_get_contents($file->getRealPath());
                [$isValid, $cleanContent, $err] = $this->sanitizeAndValidateGeoJson($rawContent);
                if (!$isValid) {
                    $failed[] = $namaFile . ' (' . $err . ')';
                    continue;
                }
                $targetName = $applyKategoriPrefix($namaFile, $kategori);
                $result = $writeGeoJson(
                    $targetName,
                    $cleanContent,
                    GisDuplicateDetector::geoJsonHash($cleanContent)
                );
                if ($result['status'] === 'uploaded') {
                    $uploaded[] = $result['name'];
                } elseif ($result['status'] === 'duplicate') {
                    $skipped[] = $result['name'];
                } else {
                    $failed[] = $result['name'] . ' (server tidak dapat menyimpan file)';
                }
            }
        }

        if (count($uploaded) === 0 && count($failed) > 0) {
            $errMsg = count($skipped) > 0
                ? count($skipped) . ' file duplikat dilewati. '
                : '';
            $errMsg .= 'Gagal mengunggah file: ' . implode(', ', $failed);
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $errMsg,
                    'uploaded' => $uploaded,
                    'skipped' => $skipped,
                ], 422);
            }
            return redirect()->back()->with('error', $errMsg);
        }

        $msg = count($uploaded) > 0
            ? count($uploaded) . ' file spasial baru berhasil ditambahkan (' . implode(', ', array_slice($uploaded, 0, 4)) . (count($uploaded) > 4 ? '...' : '') . ').'
            : 'Tidak ada file baru untuk ditambahkan.';
        if (count($skipped) > 0) {
            $msg .= ' ' . count($skipped) . ' file duplikat dilewati.';
        }
        if (count($failed) > 0) {
            $msg .= ' Catatan: ' . implode(', ', $failed);
        }

        if (count($uploaded) > 0) {
            ActivityLogger::log('upload', 'Mengunggah ' . count($uploaded) . ' file spasial (langsung): ' . implode(', ', array_slice($uploaded, 0, 3)));
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'uploaded' => $uploaded,
                'skipped' => $skipped,
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Sanitasi dan validasi konten GeoJSON secara mendalam.
     * Membersihkan UTF-8 / UTF-16 BOM, mengonversi encoding non-UTF8 (seperti ANSI dari ArcMap/QGIS),
     * memperbaiki trailing comma / NaN, serta memastikan struktur FeatureCollection yang valid.
     *
     * @param string $content
     * @return array [bool $isValid, string $cleanedContent, ?string $errorMessage]
     */
    private function sanitizeAndValidateGeoJson(string $content): array
    {
        // 1. Bersihkan UTF-8 BOM jika ada
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        // 2. Bersihkan UTF-16 LE / BE BOM jika ada
        if (str_starts_with($content, "\xFF\xFE")) {
            $content = mb_convert_encoding(substr($content, 2), 'UTF-8', 'UTF-16LE');
        } elseif (str_starts_with($content, "\xFE\xFF")) {
            $content = mb_convert_encoding(substr($content, 2), 'UTF-8', 'UTF-16BE');
        }

        $content = trim($content);

        if (empty($content)) {
            return [false, $content, 'file kosong'];
        }

        // 3. Coba decode pertama
        $decoded = json_decode($content, true);

        // 4. Jika gagal karena UTF-8 encoding (sangat sering pada ekspor Shapefile ke GeoJSON dengan simbol derajat ° atau aksen ANSI)
        if ($decoded === null && json_last_error() === JSON_ERROR_UTF8) {
            $converted = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
            $decoded = json_decode($converted, true);
            if ($decoded !== null) {
                $content = $converted;
            } else {
                $converted = @iconv('UTF-8', 'UTF-8//IGNORE', $content);
                if ($converted) {
                    $decoded = json_decode($converted, true);
                    if ($decoded !== null) {
                        $content = $converted;
                    }
                }
            }
        }

        // 5. Jika gagal karena sintaks (misal: NaN atau trailing comma dari script Python GIS)
        if ($decoded === null && json_last_error() === JSON_ERROR_SYNTAX) {
            $fixed = preg_replace('/:\s*NaN\b/i', ': null', $content);
            $fixed = preg_replace('/:\s*Infinity\b/i', ': null', $fixed);
            $fixed = preg_replace('/,\s*([\]}])/m', '$1', $fixed);
            $decoded = json_decode($fixed, true);
            if ($decoded !== null) {
                $content = $fixed;
            }
        }

        // 6. Validasi struktur spasial GeoJSON
        if (!is_array($decoded)) {
            $err = json_last_error_msg();
            return [false, $content, "format JSON tidak terbaca ({$err})"];
        }

        // Cek 'type' atau perbaiki jika ada 'features'
        $typeKey = null;
        foreach (['type', 'Type', 'TYPE'] as $tk) {
            if (!empty($decoded[$tk])) {
                $typeKey = $tk;
                break;
            }
        }

        if ($typeKey) {
            if ($typeKey !== 'type') {
                $decoded['type'] = $decoded[$typeKey];
                unset($decoded[$typeKey]);
                $content = json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            }
            return [true, $content, null];
        }

        // Jika tidak ada 'type', tapi memiliki array 'features'
        if (!empty($decoded['features']) && is_array($decoded['features'])) {
            $decoded['type'] = 'FeatureCollection';
            $content = json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return [true, $content, null];
        }

        // Jika berupa array langsung dari feature objects
        if (array_is_list($decoded) && count($decoded) > 0 && (isset($decoded[0]['geometry']) || isset($decoded[0]['type']))) {
            $wrapped = [
                'type' => 'FeatureCollection',
                'features' => $decoded
            ];
            $content = json_encode($wrapped, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return [true, $content, null];
        }

        return [false, $content, 'tidak memiliki struktur spasial GeoJSON (type / features tidak ditemukan)'];
    }

    /**
     * Edit / Ubah Nama File GeoJSON
     */
    public function rename(Request $request)
    {
        $request->validate([
            'old_name' => 'required|string',
            'new_name' => 'required|string|regex:/^[a-zA-Z0-9_\-\s\.]+$/',
        ], [
            'new_name.required' => 'Nama file baru wajib diisi.',
            'new_name.regex'    => 'Nama file hanya boleh mengandung huruf, angka, spasi, titik, underscore, dan strip.',
        ]);

        $oldName = basename($request->input('old_name'));
        $newName = basename($request->input('new_name'));

        // Pastikan ekstensi tetap .geojson atau .json
        $ext = pathinfo($newName, PATHINFO_EXTENSION);
        if (!in_array(strtolower($ext), ['json', 'geojson'])) {
            $newName .= '.geojson';
        }

        $oldPath = public_path('geojson/' . $oldName);
        $newPath = public_path('geojson/' . $newName);

        if (!file_exists($oldPath)) {
            return redirect()->back()->with('error', 'File "' . $oldName . '" tidak ditemukan.');
        }

        if (file_exists($newPath) && $oldName !== $newName) {
            return redirect()->back()->with('error', 'File dengan nama "' . $newName . '" sudah ada di server.');
        }

        rename($oldPath, $newPath);
        ActivityLogger::log('rename', "Mengubah nama file dari '{$oldName}' menjadi '{$newName}'");

        return redirect()->back()->with('success', 'File berhasil diubah nama menjadi "' . $newName . '".');
    }

    /**
     * Soft Delete: Pindahkan File GeoJSON ke Kotak Sampah
     */
    public function delete(Request $request)
    {
        $request->validate(['file_name' => 'required|string']);

        $fileName = basename($request->input('file_name'));
        $filePath = public_path('geojson/' . $fileName);

        if (!file_exists($filePath)) {
            return redirect()->back()->with('error', 'File "' . $fileName . '" tidak ditemukan.');
        }

        $trashPath = $this->getTrashPath();
        $targetTrashFile = $trashPath . '/' . $fileName;

        // Pindahkan file ke folder kotak sampah (Soft Delete)
        File::move($filePath, $targetTrashFile);

        // Catat metadata file di kotak sampah
        $meta = $this->getTrashMeta();
        $meta[$fileName] = [
            'original_name' => $fileName,
            'deleted_at'    => now()->format('d-M-Y H:i'),
            'deleted_by'    => auth()->check() ? auth()->user()->name : 'Petugas BWSK',
            'role'          => auth()->check() ? auth()->user()->role : 'Admin',
            'size'          => number_format(filesize($targetTrashFile) / 1024, 1) . ' KB',
        ];
        $this->saveTrashMeta($meta);

        ActivityLogger::log('delete', "Memindahkan file spasial '{$fileName}' ke Kotak Sampah");

        return redirect()->route('admin.kelola-gis', ['tab' => 'trash'])->with('success', 'File "' . $fileName . '" berhasil dipindahkan ke Kotak Sampah.');
    }

    /**
     * Hapus Banyak File Sekaligus ke Kotak Sampah (Bulk Soft Delete - Khusus Super Admin)
     */
    public function deleteBulk(Request $request)
    {
        if (auth()->check() && strtolower(auth()->user()->role ?? '') !== 'superadmin') {
            return redirect()->back()->with('error', 'Akses Ditolak: Fitur penghapusan massal hanya dapat dilakukan oleh Super Admin.');
        }

        $request->validate([
            'file_names'   => 'required|array|min:1',
            'file_names.*' => 'required|string',
        ], [
            'file_names.required' => 'Pilih minimal satu file untuk dihapus.',
        ]);

        $trashPath = $this->getTrashPath();
        $meta = $this->getTrashMeta();
        $deleted = [];

        foreach ($request->input('file_names') as $rawName) {
            $fileName = basename($rawName);
            $filePath = public_path('geojson/' . $fileName);
            if (File::exists($filePath)) {
                $targetTrashFile = $trashPath . '/' . $fileName;
                File::move($filePath, $targetTrashFile);
                $meta[$fileName] = [
                    'original_name' => $fileName,
                    'deleted_at'    => now()->format('d-M-Y H:i'),
                    'deleted_by'    => auth()->check() ? auth()->user()->name : 'Super Admin',
                    'role'          => 'superadmin',
                    'size'          => number_format(filesize($targetTrashFile) / 1024, 1) . ' KB',
                ];
                $deleted[] = $fileName;
            }
        }

        $this->saveTrashMeta($meta);

        if (count($deleted) > 0) {
            ActivityLogger::log('delete', "Memindahkan massal " . count($deleted) . " file ke Kotak Sampah");
            return redirect()->route('admin.kelola-gis', ['tab' => 'trash'])->with('success', count($deleted) . ' file GeoJSON dipindahkan ke Kotak Sampah.');
        }

        return redirect()->back()->with('error', 'Tidak ada file yang berhasil dipindahkan.');
    }

    /**
     * Pulihkan File dari Kotak Sampah (Restore)
     */
    public function restoreGis(Request $request)
    {
        $request->validate(['file_name' => 'required|string']);
        $fileName = basename($request->input('file_name'));
        $trashPath = $this->getTrashPath();
        $trashFile = $trashPath . '/' . $fileName;

        if (!File::exists($trashFile)) {
            return redirect()->back()->with('error', 'File "' . $fileName . '" tidak ditemukan di Kotak Sampah.');
        }

        $destination = public_path('geojson/' . $fileName);
        File::move($trashFile, $destination);

        $meta = $this->getTrashMeta();
        unset($meta[$fileName]);
        $this->saveTrashMeta($meta);

        ActivityLogger::log('restore', "Memulihkan file spasial '{$fileName}' dari Kotak Sampah kembali aktif ke peta");

        return redirect()->route('admin.kelola-gis', ['tab' => 'active'])->with('success', 'File "' . $fileName . '" berhasil dipulihkan dan aktif kembali di peta WebGIS.');
    }

    /**
     * Hapus Permanen File dari Kotak Sampah (Force Delete - Khusus Super Admin)
     */
    public function forceDeleteGis(Request $request)
    {
        if (auth()->check() && strtolower(auth()->user()->role ?? '') !== 'superadmin') {
            return redirect()->back()->with('error', 'Akses Ditolak: Penghapusan permanen hanya diizinkan untuk Super Admin.');
        }

        $request->validate(['file_name' => 'required|string']);
        $fileName = basename($request->input('file_name'));
        $trashPath = $this->getTrashPath();
        $trashFile = $trashPath . '/' . $fileName;

        if (File::exists($trashFile)) {
            File::delete($trashFile);
        }

        $meta = $this->getTrashMeta();
        unset($meta[$fileName]);
        $this->saveTrashMeta($meta);

        ActivityLogger::log('force_delete', "Menghapus permanen file spasial '{$fileName}' dari server");

        return redirect()->route('admin.kelola-gis', ['tab' => 'trash'])->with('success', 'File "' . $fileName . '" telah dihapus permanen selamanya.');
    }

    /**
     * Kosongkan Seluruh Kotak Sampah (Empty Trash - Khusus Super Admin)
     */
    public function emptyTrashGis(Request $request)
    {
        if (auth()->check() && strtolower(auth()->user()->role ?? '') !== 'superadmin') {
            return redirect()->back()->with('error', 'Akses Ditolak: Pengosongan tempat sampah hanya diizinkan untuk Super Admin.');
        }

        $trashPath = $this->getTrashPath();
        $files = File::files($trashPath);
        $count = count($files);

        foreach ($files as $file) {
            File::delete($file->getRealPath());
        }

        $this->saveTrashMeta([]);

        ActivityLogger::log('force_delete', "Mengosongkan kotak sampah ({$count} file dihapus permanen)");

        return redirect()->route('admin.kelola-gis', ['tab' => 'trash'])->with('success', 'Seluruh kotak sampah berhasil dibersihkan (' . $count . ' file terhapus permanen).');
    }

    /**
     * Unduh Cadangan Penuh Seluruh File GeoJSON (.ZIP) — Khusus Super Admin
     */
    public function backupGis(Request $request)
    {
        if (!auth()->check() || strtolower(auth()->user()->role ?? '') !== 'superadmin') {
            return redirect()->back()->with('error', 'Akses Ditolak: Fitur cadangan penuh sistem hanya diizinkan untuk Super Admin.');
        }

        $geojsonPath = public_path('geojson');
        if (!File::exists($geojsonPath)) {
            return redirect()->back()->with('error', 'Direktori data geospasial tidak ditemukan.');
        }

        $files = File::files($geojsonPath);
        if (empty($files)) {
            return redirect()->back()->with('error', 'Tidak ada data spasial yang tersedia untuk dicadangkan.');
        }

        $zipFileName = 'BACKUP_SPASIAL_BWSK1_' . date('Ymd_His') . '.zip';
        $tempDir = storage_path('app/temp');
        if (!File::exists($tempDir)) {
            File::makeDirectory($tempDir, 0755, true);
        }
        $zipFilePath = $tempDir . '/' . $zipFileName;

        $zip = new \ZipArchive();
        if ($zip->open($zipFilePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
            foreach ($files as $file) {
                $zip->addFile($file->getRealPath(), $file->getFilename());
            }
            $zip->close();

            ActivityLogger::log('backup', "Mengunduh cadangan penuh " . count($files) . " file geospasial (.zip)");

            return response()->download($zipFilePath, $zipFileName, [
                'Content-Type' => 'application/zip',
            ])->deleteFileAfterSend(true);
        }

        return redirect()->back()->with('error', 'Gagal membuat file arsip ZIP cadangan.');
    }

    /**
     * Ekspor Rekapitulasi Data Luasan Daerah Irigasi (.CSV Excel)
     */
    public function exportRekap(Request $request)
    {
        $lokasi = WebGisController::getLokasiData();
        $fileName = 'REKAP_DAERAH_IRIGASI_BWSK1_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($lokasi) {
            $handle = fopen('php://output', 'w');
            // Tulis UTF-8 BOM agar Microsoft Excel di Windows membaca karakter & angka secara sempurna
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Judul Dokumen
            fputcsv($handle, ['REKAPITULASI DATA SPASIAL DAERAH IRIGASI (DIR)']);
            fputcsv($handle, ['BALAI WILAYAH SUNGAI KALIMANTAN I PONTIANAK']);
            fputcsv($handle, ['Tanggal Unduh:', date('d-m-Y H:i:s')]);
            fputcsv($handle, ['Petugas Pengunduh:', auth()->check() ? auth()->user()->name . ' (' . auth()->user()->role_label . ')' : 'Petugas']);
            fputcsv($handle, []);

            // Header Kolom
            fputcsv($handle, [
                'No',
                'Nama Daerah Irigasi (DIR)',
                'Kabupaten',
                'Luas Baku (Ha)',
                'Luas Fungsional (Ha)',
                'Luas Potensial (Ha)',
                'Persentase Fungsional (%)',
                'Kewenangan Pengelolaan'
            ]);

            $totalBaku = 0;
            $totalFung = 0;
            $no = 1;

            foreach ($lokasi as $item) {
                $baku = (float) ($item['luas_baku'] ?? 0);
                $fung = (float) ($item['luas_fung'] ?? 0);
                $potensial = max(0, $baku - $fung);
                $persen = $baku > 0 ? round(($fung / $baku) * 100, 1) . '%' : '0%';

                $totalBaku += $baku;
                $totalFung += $fung;

                fputcsv($handle, [
                    $no++,
                    $item['nama'] ?? '-',
                    $item['kabupaten'] ?? '-',
                    number_format($baku, 0, ',', '.'),
                    number_format($fung, 0, ',', '.'),
                    number_format($potensial, 0, ',', '.'),
                    $persen,
                    'BWS Kalimantan I'
                ]);
            }

            // Baris Total Akumulasi
            fputcsv($handle, []);
            fputcsv($handle, [
                '',
                'TOTAL KESELURUHAN',
                count($lokasi) . ' DIR',
                number_format($totalBaku, 0, ',', '.'),
                number_format($totalFung, 0, ',', '.'),
                number_format(max(0, $totalBaku - $totalFung), 0, ',', '.'),
                $totalBaku > 0 ? round(($totalFung / $totalBaku) * 100, 1) . '%' : '0%',
                ''
            ]);

            fclose($handle);
        };

        ActivityLogger::log('export', 'Mengunduh rekapitulasi data luasan daerah irigasi (.csv)');

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Halaman Log Aktivitas Audit Petugas & Operasional (Khusus Super Admin)
     */
    public function activityLogs(Request $request)
    {
        if (!auth()->check() || !auth()->user()->isSuperAdmin()) {
            abort(403, 'Akses Ditolak: Halaman Log Aktivitas hanya dapat diakses oleh Super Admin.');
        }

        $search       = trim((string) $request->input('search', ''));
        $actionFilter = $request->input('action', 'all');
        $allLogs      = ActivityLogger::getAll();

        if ($search !== '') {
            $allLogs = array_filter($allLogs, function($l) use ($search) {
                return stripos($l['description'] ?? '', $search) !== false ||
                       stripos($l['user'] ?? '', $search) !== false ||
                       stripos($l['action'] ?? '', $search) !== false ||
                       stripos($l['role'] ?? '', $search) !== false;
            });
        }

        if ($actionFilter !== 'all' && !empty($actionFilter)) {
            $allLogs = array_filter($allLogs, function($l) use ($actionFilter) {
                return ($l['action'] ?? '') === $actionFilter;
            });
        }

        $allLogs = array_values($allLogs);
        $totalLogs = count($allLogs);

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 25, 50, 100])) {
            $perPage = 15;
        }

        $currentPage = max(1, (int) $request->input('page', 1));
        $totalPages  = max(1, (int) ceil($totalLogs / $perPage));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }
        $offset = ($currentPage - 1) * $perPage;
        $logs   = array_slice($allLogs, $offset, $perPage);

        // Rekap hitungan kategori aksi
        $rawLogs = ActivityLogger::getAll();
        $statsAksi = [
            'total'        => count($rawLogs),
            'upload'       => count(array_filter($rawLogs, fn($l) => ($l['action'] ?? '') === 'upload')),
            'delete'       => count(array_filter($rawLogs, fn($l) => ($l['action'] ?? '') === 'delete')),
            'restore'      => count(array_filter($rawLogs, fn($l) => ($l['action'] ?? '') === 'restore')),
            'force_delete' => count(array_filter($rawLogs, fn($l) => ($l['action'] ?? '') === 'force_delete')),
        ];

        return view('admin.activity_logs', compact(
            'logs',
            'search',
            'actionFilter',
            'perPage',
            'currentPage',
            'totalPages',
            'totalLogs',
            'statsAksi',
            'offset'
        ));
    }

    /**
     * Bersihkan Seluruh Riwayat Log Aktivitas (Khusus Super Admin)
     */
    public function clearActivityLogs(Request $request)
    {
        if (!auth()->check() || strtolower(auth()->user()->role ?? '') !== 'superadmin') {
            return redirect()->back()->with('error', 'Akses Ditolak: Hanya Super Admin yang diizinkan mengosongkan log audit.');
        }

        ActivityLogger::clear();
        ActivityLogger::log('clear_logs', 'Mengosongkan riwayat log aktivitas audit');

        return redirect()->back()->with('success', 'Riwayat log aktivitas berhasil dibersihkan.');
    }

    // ─────────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ─────────────────────────────────────────────────────────────

    private function getTrashPath(): string
    {
        $path = storage_path('app/trash_geojson');
        if (!File::exists($path)) {
            File::makeDirectory($path, 0755, true);
        }
        return $path;
    }

    private function getTrashMeta(): array
    {
        $metaFile = storage_path('app/trash_geojson_meta.json');
        if (!File::exists($metaFile)) {
            return [];
        }
        $data = json_decode(File::get($metaFile), true);
        return is_array($data) ? $data : [];
    }

    private function saveTrashMeta(array $meta): void
    {
        $metaFile = storage_path('app/trash_geojson_meta.json');
        File::put($metaFile, json_encode($meta, JSON_PRETTY_PRINT));
    }

    private function scanTrashFiles(): array
    {
        $trashPath = $this->getTrashPath();
        $meta = $this->getTrashMeta();
        $files = File::files($trashPath);
        $list = [];

        foreach ($files as $file) {
            $name = $file->getFilename();
            $bytes = $file->getSize();
            $sizeStr = $bytes >= 1048576 ? number_format($bytes / 1048576, 2) . ' MB' : number_format($bytes / 1024, 2) . ' KB';
            $fileMeta = $meta[$name] ?? [];

            $list[] = [
                'name'        => $name,
                'size'        => $sizeStr,
                'size_bytes'  => $bytes,
                'deleted_at'  => $fileMeta['deleted_at'] ?? date('d-M-Y H:i', $file->getMTime()),
                'deleted_by'  => $fileMeta['deleted_by'] ?? 'Petugas BWSK',
                'role'        => $fileMeta['role'] ?? 'Admin',
                'extension'   => strtolower($file->getExtension()),
            ];
        }

        // Urutkan waktu terhapus paling baru
        usort($list, function ($a, $b) {
            return strcasecmp($b['deleted_at'], $a['deleted_at']);
        });

        return $list;
    }

    private function scanGeojsonFiles(): array
    {
        $fileList = [];
        $path = public_path('geojson');
        $defaultPrefixes = ['baku', 'fungsional', 'potensial', 'saluran', 'bangunan'];

        if (!file_exists($path)) {
            return [];
        }

        $now = time();
        $files = File::files($path);
        foreach ($files as $file) {
            $ext = strtolower($file->getExtension());
            if (!in_array($ext, ['json', 'geojson'])) {
                continue;
            }

            $nameLower = strtolower($file->getFilenameWithoutExtension());
            $category = 'custom';

            if (str_contains($nameLower, 'kapuas') || str_starts_with($nameLower, 'ws') || str_contains($nameLower, 'das')) {
                $category = 'ws_kapuas';
            } else {
                foreach ($defaultPrefixes as $prefix) {
                    if (str_starts_with($nameLower, $prefix) || str_contains($nameLower, $prefix)) {
                        $category = $prefix;
                        break;
                    }
                }
            }

            // Deteksi Kabupaten otomatis berdasarkan pola nama daerah irigasi
            $kabupaten = 'Kalbar';
            if (preg_match('/(sambas|pemangkat|sebangkau|sarang_burung|sebubus|semelagi|samalagi|kerawang|pimpinan|selakau|sebawi|sbw|sbb|sbk|sbu|sml|slk|pmk|ppk|krw)/i', $nameLower)) {
                $kabupaten = 'Sambas';
            } elseif (preg_match('/(kubu|teluk_bayur|kk|tb)/i', $nameLower)) {
                $kabupaten = 'Kubu Raya';
            } elseif (preg_match('/(ketapang|pematang_gadung|sungai_kinjil|pgi|pgii|skj)/i', $nameLower)) {
                $kabupaten = 'Ketapang';
            }

            $bytes = $file->getSize();
            if ($bytes >= 1048576) {
                $sizeStr = number_format($bytes / 1048576, 2) . ' MB';
            } elseif ($bytes >= 1024) {
                $sizeStr = number_format($bytes / 1024, 2) . ' KB';
            } else {
                $sizeStr = $bytes . ' B';
            }

            $mtime = $file->getMTime();
            // Berkas ditandai 'Baru' jika diunggah dalam kurun 7 hari terakhir
            $isRecent = ($now - $mtime) < (7 * 86400);

            $fileList[] = [
                'name'        => $file->getFilename(),
                'size'        => $sizeStr,
                'size_bytes'  => $bytes,
                'timestamp'   => $mtime,
                'date'        => date('d/m/Y H:i', $mtime),
                'is_recent'   => $isRecent,
                'category'    => $category,
                'kabupaten'   => $kabupaten,
                'extension'   => $ext,
            ];
        }

        // ── LOGIKA UTAMA: Urutkan WAKTU TERBARU DI PALING PERTAMA (Jam & Tanggal Paling Baru) ──
        usort($fileList, function ($a, $b) {
            return $b['timestamp'] <=> $a['timestamp'];
        });

        return $fileList;
    }

    private function getGisStats(): array
    {
        $files = $this->scanGeojsonFiles();
        $totalSize = array_sum(array_column($files, 'size_bytes'));

        $categories = [
            'baku'       => 0,
            'fungsional' => 0,
            'potensial'  => 0,
            'saluran'    => 0,
            'bangunan'   => 0,
            'ws_kapuas'  => 0,
            'custom'     => 0,
        ];

        foreach ($files as $f) {
            $cat = $f['category'];
            if (!isset($categories[$cat])) {
                $categories[$cat] = 0;
            }
            $categories[$cat]++;
        }

        return [
            'total_files' => count($files),
            'total_size'  => $totalSize >= 1048576
                ? number_format($totalSize / 1048576, 1) . ' MB'
                : number_format($totalSize / 1024, 1) . ' KB',
            'categories'  => $categories,
        ];
    }
}
