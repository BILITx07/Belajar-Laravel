<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityLogger;
use App\Models\FileSubmission;
use App\Models\Notification;
use App\Models\User;
use App\Support\GisUploadGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ManualGisController extends Controller
{
    private const ALLOWED_TYPES = ['dir', 'bangunan', 'saluran'];

    private const KABUPATEN_KALBAR = [
        'SAMBAS',
        'BENGKAYANG',
        'LANDAK',
        'MEMPAWAH',
        'SANGGAU',
        'KETAPANG',
        'SINTANG',
        'KAPUAS HULU',
        'SEKADAU',
        'MELAWI',
        'KAYONG UTARA',
        'KUBU RAYA',
        'PONTIANAK',
        'SINGKAWANG',
    ];

    /**
     * Tampilkan halaman Input Data Manual (Tab: DIR / Bangunan Air / Saluran Air).
     */
    public function index(Request $request, string $type = 'dir')
    {
        $type = strtolower($type);
        if (!in_array($type, self::ALLOWED_TYPES, true)) {
            $type = 'dir';
        }

        $existingFiles = $this->listMatchingFiles($type);
        [$dirList, $dirFileMap] = $this->listDirData();
        $kabupatenList = self::KABUPATEN_KALBAR;

        return view('admin.manual_input', compact('type', 'existingFiles', 'dirList', 'dirFileMap', 'kabupatenList'));
    }

    /**
     * Simpan data manual menjadi GeoJSON:
     * - Superadmin: langsung aktif di public/geojson/
     * - Staff Admin: masuk antrean verifikasi (FileSubmission + Notifikasi Superadmin)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type'          => 'required|in:dir,bangunan,saluran',
            'geometry_json' => 'required|string',
            'target_mode'   => 'nullable|in:new,existing',
            'existing_file' => 'nullable|string|max:255',
            'new_file_name' => 'nullable|string|max:120',
            'catatan'       => 'nullable|string|max:500',
        ]);

        $type = $validated['type'];
        $geometry = json_decode($validated['geometry_json'], true);

        if (!is_array($geometry) || empty($geometry['type']) || empty($geometry['coordinates'])) {
            return redirect()->back()->withInput()->with('error', 'Lokasi atau bentuk pada peta belum ditentukan.');
        }

        $expectedGeoms = match ($type) {
            'bangunan' => ['Point'],
            'saluran'  => ['LineString', 'MultiLineString'],
            'dir'      => ['Polygon', 'MultiPolygon'],
        };

        if (!in_array($geometry['type'], $expectedGeoms, true)) {
            return redirect()->back()->withInput()->with('error', 'Tipe geometri peta tidak sesuai dengan tab yang dipilih.');
        }

        if ($type === 'bangunan') {
            $lng = $geometry['coordinates'][0] ?? null;
            $lat = $geometry['coordinates'][1] ?? null;
            if (!is_numeric($lat) || !is_numeric($lng) || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                return redirect()->back()->withInput()->with('error', 'Koordinat titik tidak valid (Latitude harus -90..90, Longitude -180..180).');
            }
        }

        [$properties, $kategori, $defaultFileName] = $this->buildPropertiesAndMeta($request, $type, $geometry);

        $feature = [
            'type'       => 'Feature',
            'properties' => $properties,
            'geometry'   => $geometry,
        ];

        $isSA = auth()->user()->isSuperAdmin();
        $targetMode = $request->input('target_mode', 'new');
        $existingFile = basename((string) $request->input('existing_file', ''));

        if ($isSA) {
            $geojsonDir = public_path('geojson');
            if (!File::exists($geojsonDir)) {
                File::makeDirectory($geojsonDir, 0755, true);
            }

            if ($targetMode === 'existing' && $existingFile !== '' && in_array($type, ['bangunan', 'saluran'], true)) {
                $existingPath = $geojsonDir . '/' . $existingFile;
                if (File::exists($existingPath)) {
                    $decoded = json_decode(File::get($existingPath), true);
                    if (is_array($decoded) && ($decoded['type'] ?? '') === 'FeatureCollection' && isset($decoded['features']) && is_array($decoded['features'])) {
                        $maxFid = -1;
                        foreach ($decoded['features'] as $f) {
                            $fid = $f['properties']['FID'] ?? -1;
                            if (is_numeric($fid) && (int) $fid > $maxFid) {
                                $maxFid = (int) $fid;
                            }
                        }
                        $feature['properties']['FID'] = $maxFid + 1;
                        $decoded['features'][] = $feature;

                        File::put($existingPath, json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                        ActivityLogger::log('manual_input', 'Menambahkan 1 fitur manual (' . strtoupper($type) . ') ke file: ' . $existingFile);

                        return redirect()->route('admin.manual-input', ['type' => $type])
                            ->with('success', 'Data ' . strtoupper($type) . ' berhasil ditambahkan ke "' . $existingFile . '" dan langsung aktif di Peta Spasial.');
                    }
                }
            }

            $fileName = $this->resolveUniqueFileName($geojsonDir, $defaultFileName);
            $collection = [
                'type'     => 'FeatureCollection',
                'features' => [$feature],
            ];

            File::put($geojsonDir . '/' . $fileName, json_encode($collection, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            ActivityLogger::log('manual_input', 'Membuat data spasial manual (' . strtoupper($type) . '): ' . $fileName);

            return redirect()->route('admin.manual-input', ['type' => $type])
                ->with('success', 'Data ' . strtoupper($type) . ' berhasil disimpan sebagai "' . $fileName . '" dan langsung aktif di Peta Spasial.');
        }

        // Staff Admin: simpan ke antrean verifikasi Superadmin (storage/app/pending)
        $pendingDir = storage_path('app/pending');
        if (!File::exists($pendingDir)) {
            File::makeDirectory($pendingDir, 0755, true);
        }

        $safeOriginal = GisUploadGuard::safeFileName($defaultFileName);
        $storedName = Str::uuid() . '.geojson';
        $collection = [
            'type'     => 'FeatureCollection',
            'features' => [$feature],
        ];

        File::put($pendingDir . '/' . $storedName, json_encode($collection, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $submission = FileSubmission::create([
            'user_id'       => auth()->id(),
            'original_name' => $safeOriginal,
            'stored_name'   => $storedName,
            'kategori'      => $kategori,
            'size'          => filesize($pendingDir . '/' . $storedName) ?: 0,
            'file_type'     => 'geojson',
            'status'        => 'pending',
            'catatan'       => trim(($request->input('catatan') ? $request->input('catatan') . ' — ' : '') . 'Input manual (' . strtoupper($type) . ')'),
        ]);

        $superadmins = User::where('role', 'superadmin')->get();
        foreach ($superadmins as $sa) {
            Notification::create([
                'user_id'       => $sa->id,
                'type'          => 'new_upload',
                'message'       => auth()->user()->name . ' mengirim data input manual (' . strtoupper($type) . ') menunggu verifikasi: ' . $safeOriginal,
                'submission_id' => $submission->id,
            ]);
        }

        ActivityLogger::log('upload_pending', 'Mengirim data input manual (' . strtoupper($type) . ') untuk verifikasi: ' . $safeOriginal);

        return redirect()->route('admin.manual-input', ['type' => $type])
            ->with('success', 'Data ' . strtoupper($type) . ' berhasil dikirim (' . $safeOriginal . ') ke Upload & Status File untuk diverifikasi Superadmin.');
    }

    private function buildPropertiesAndMeta(Request $request, string $type, array $geometry): array
    {
        $customBase = trim((string) $request->input('new_file_name', ''));
        $customBase = preg_replace('/\.(geojson|json)$/i', '', $customBase);
        $customBase = preg_replace('/[^A-Za-z0-9_\- ]/', '', $customBase);
        $customBase = preg_replace('/\s+/', '_', trim($customBase));

        if ($type === 'bangunan') {
            $data = $request->validate([
                'dir_terkait' => 'nullable|string|max:120',
                'name'        => 'required|string|max:180',
                'ket'         => 'nullable|string|max:120',
            ]);

            $coords = $geometry['coordinates'];
            $lng = (float) ($coords[0] ?? 0);
            $lat = (float) ($coords[1] ?? 0);
            $dirTerkait = trim((string) ($data['dir_terkait'] ?? ''));

            $props = [
                'FID'   => 0,
                'Id'    => 0,
                'Name'  => trim($data['name']),
                'D_I_R' => $dirTerkait !== '' ? $dirTerkait : null,
                'X'     => $this->formatDms($lng, true),
                'Y'     => $this->formatDms($lat, false),
                'Ket'   => trim((string) ($data['ket'] ?? 'Baik')) ?: 'Baik',
            ];
            if ($props['D_I_R'] === null) {
                unset($props['D_I_R']);
            }

            $slugSource = $customBase !== '' ? $customBase : trim(($dirTerkait ? $dirTerkait . '_' : '') . Str::limit($data['name'], 28, ''));
            $slug = Str::slug($slugSource, '_');
            $slug = preg_replace('/^Bangunan_/i', '', $slug ?: 'Manual');
            $fileName = 'Bangunan_' . $slug . '.geojson';

            return [$props, 'bangunan', $fileName];
        }

        if ($type === 'saluran') {
            $data = $request->validate([
                'dir_terkait' => 'nullable|string|max:120',
                'nomenklatu'  => 'required|string|max:180',
                'jenis'       => 'required|string|max:80',
                'panjang'     => 'nullable|numeric|min:0',
                'ket'         => 'nullable|string|max:120',
            ]);

            $panjang = isset($data['panjang']) ? (float) $data['panjang'] : 0.0;
            $pjgLabel = $panjang > 0 ? (round($panjang) . ' m') : '0 m';
            $dirTerkait = trim((string) ($data['dir_terkait'] ?? ''));

            $props = [
                'FID'        => 0,
                'Nomenklatu' => trim($data['nomenklatu']),
                'D_I_R'      => $dirTerkait !== '' ? $dirTerkait : null,
                'Jenis'      => trim($data['jenis']),
                'Panjang'    => $panjang,
                'Ket'        => trim((string) ($data['ket'] ?? 'Pemeliharaan Rutin')) ?: 'Pemeliharaan Rutin',
                'PJG'        => $pjgLabel,
            ];
            if ($props['D_I_R'] === null) {
                unset($props['D_I_R']);
            }

            $slugSource = $customBase !== '' ? $customBase : trim(($dirTerkait ? $dirTerkait . '_' : '') . Str::limit($data['nomenklatu'], 28, ''));
            $slug = Str::slug($slugSource, '_');
            $slug = preg_replace('/^Saluran_/i', '', $slug ?: 'Manual');
            $fileName = 'Saluran_' . $slug . '.geojson';

            return [$props, 'saluran', $fileName];
        }

        // DIR (Baku / Fungsional / Potensial)
        $data = $request->validate([
            'dir_kategori' => 'required|in:baku,fungsional,potensial',
            'nama_dir'     => 'required|string|max:180',
            'kabupaten'    => 'required|string|max:100',
            'kecamatan'    => 'nullable|string|max:100',
            'desa_kel'     => 'nullable|string|max:100',
            'provinsi'     => 'nullable|string|max:100',
            'kewenangan'   => 'nullable|string|max:60',
            'jenis_di'     => 'nullable|string|max:80',
            'nama_ws'      => 'nullable|string|max:100',
            'nama_das'     => 'nullable|string|max:100',
            'thn_dat'      => 'nullable|integer|min:1990|max:2100',
            'luas_ha'      => 'nullable|numeric|min:0',
            'renc_debit'   => 'nullable|numeric|min:0',
            'real_debit'   => 'nullable|numeric|min:0',
            'p_sal_ind'    => 'nullable|numeric|min:0',
            'p_sal_sek'    => 'nullable|numeric|min:0',
            'jml_p3a'      => 'nullable|integer|min:0',
        ]);

        [$centLng, $centLat] = $this->computePolygonCentroid($geometry['coordinates']);

        $props = [
            'FID'        => 0,
            'NAMOBJ'     => trim($data['nama_dir']),
            'Luas_Ha'    => isset($data['luas_ha']) ? (float) $data['luas_ha'] : 0,
            'KEWENANGAN' => strtoupper(trim((string) ($data['kewenangan'] ?? 'PUSAT'))) ?: 'PUSAT',
            'KABUPATEN'  => strtoupper(trim($data['kabupaten'])),
            'PROVINSI'   => strtoupper(trim((string) ($data['provinsi'] ?? 'KALIMANTAN BARAT'))) ?: 'KALIMANTAN BARAT',
            'Kl_Dat_Das' => 'DAERAH  IR & RA',
            'Thn_Dat'    => (int) ($data['thn_dat'] ?? date('Y')),
            'Nama_WS'    => strtoupper(trim((string) ($data['nama_ws'] ?? ''))) ?: ' ',
            'Nama_DAS'   => strtoupper(trim((string) ($data['nama_das'] ?? ''))) ?: ' ',
            'Kecamatan'  => trim((string) ($data['kecamatan'] ?? '')) ?: ' ',
            'Desa_Kel'   => trim((string) ($data['desa_kel'] ?? '')) ?: ' ',
            'Jenis_DI'   => strtoupper(trim((string) ($data['jenis_di'] ?? 'DAERAH RAWA'))) ?: 'DAERAH RAWA',
            'Renc_Debit' => isset($data['renc_debit']) ? (float) $data['renc_debit'] : 0,
            'Real_Debit' => isset($data['real_debit']) ? (float) $data['real_debit'] : 0,
            'P_Sal_Ind'  => isset($data['p_sal_ind']) ? (float) $data['p_sal_ind'] : 0,
            'P_Sal_Sek'  => isset($data['p_sal_sek']) ? (float) $data['p_sal_sek'] : 0,
            'Jml_P3A'    => isset($data['jml_p3a']) ? (int) $data['jml_p3a'] : 0,
            'Koord_X'    => round($centLng, 6),
            'Koord_Y'    => round($centLat, 6),
            'Nm_Dat_Das' => trim($data['nama_dir']),
        ];

        $prefix = match ($data['dir_kategori']) {
            'fungsional' => 'Fungsional_',
            'potensial'  => 'Potensial_',
            default      => 'Baku_',
        };

        $slug = $customBase !== '' ? $customBase : Str::slug(Str::limit($data['nama_dir'], 35, ''), '_');
        $slug = preg_replace('/^(Baku|Fungsional|Potensial)_/i', '', $slug ?: 'DIR_Manual');
        $fileName = $prefix . $slug . '.geojson';

        return [$props, $data['dir_kategori'], $fileName];
    }

    private function listMatchingFiles(string $type): array
    {
        $geojsonDir = public_path('geojson');
        if (!File::exists($geojsonDir)) {
            return [];
        }

        $result = [];
        foreach (File::files($geojsonDir) as $file) {
            $name = $file->getFilename();
            $upper = strtoupper($name);
            $match = match ($type) {
                'bangunan' => str_starts_with($upper, 'BANGUNAN'),
                'saluran'  => str_starts_with($upper, 'SALURAN'),
                'dir'      => str_starts_with($upper, 'BAKU') || str_starts_with($upper, 'FUNGSIONAL') || str_starts_with($upper, 'POTENSIAL'),
            };
            if ($match) {
                $result[] = $name;
            }
        }
        sort($result, SORT_NATURAL | SORT_FLAG_CASE);
        return $result;
    }

    private function listDirData(): array
    {
        $geojsonDir = public_path('geojson');
        if (!File::exists($geojsonDir)) {
            return [[], []];
        }

        $fileMap = [];
        foreach (File::files($geojsonDir) as $file) {
            $fname = $file->getFilename();
            if (!preg_match('/^(Baku|Fungsional|Potensial)_/i', $fname)) {
                continue;
            }
            $base = preg_replace('/\.(geojson|json)$/i', '', $fname);
            $clean = preg_replace('/^(Baku|Fungsional|Potensial)_/i', '', $base);
            $clean = preg_replace('/_+OVERLAP.*$/i', '', $clean);
            $clean = trim(str_replace('_', ' ', $clean));
            if ($clean !== '' && !isset($fileMap[$clean])) {
                $fileMap[$clean] = $fname;
            }
        }
        $list = array_keys($fileMap);
        sort($list, SORT_NATURAL | SORT_FLAG_CASE);
        return [$list, $fileMap];
    }

    private function resolveUniqueFileName(string $dir, string $fileName): string
    {
        $safe = GisUploadGuard::safeFileName($fileName);
        if (!File::exists($dir . '/' . $safe)) {
            return $safe;
        }
        $info = pathinfo($safe);
        $ext = $info['extension'] ?? 'geojson';
        return $info['filename'] . '_' . date('Ymd_His') . '.' . $ext;
    }

    private function formatDms(float $decimal, bool $isLon): string
    {
        $dir = $isLon ? ($decimal >= 0 ? 'E' : 'W') : ($decimal >= 0 ? 'N' : 'S');
        $abs = abs($decimal);
        $deg = (int) floor($abs);
        $minFloat = ($abs - $deg) * 60;
        $min = (int) floor($minFloat);
        $sec = ($minFloat - $min) * 60;
        return sprintf("%d° %d' %s\" %s", $deg, $min, number_format($sec, 3, ',', ''), $dir);
    }

    private function computePolygonCentroid(array $coords): array
    {
        $ring = $coords[0] ?? [];
        if (isset($ring[0][0]) && is_array($ring[0][0])) {
            $ring = $ring[0];
        }
        $sumX = 0.0;
        $sumY = 0.0;
        $count = 0;
        foreach ($ring as $pt) {
            if (is_array($pt) && count($pt) >= 2 && is_numeric($pt[0]) && is_numeric($pt[1])) {
                $sumX += (float) $pt[0];
                $sumY += (float) $pt[1];
                $count++;
            }
        }
        if ($count === 0) {
            return [109.3333, -0.0263];
        }
        return [$sumX / $count, $sumY / $count];
    }
}
