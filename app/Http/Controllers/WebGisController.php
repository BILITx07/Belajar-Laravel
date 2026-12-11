<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class WebGisController extends Controller
{
    /**
     * Data Daerah Irigasi (DIR) Kewenangan BWS Kalimantan I
     */
    public static function getLokasiData(): array
    {
        return [
            // ── KABUPATEN KETAPANG ──
            [
                'kode'       => 'SKJ',
                'nama'       => 'DIR SUNGAI KINJIL',
                'kabupaten'  => 'Ketapang',
                'lat'        => -1.8590,
                'lng'        => 109.9855,
                'luas_baku'  => 2779,
                'luas_fung'  => 980,
                'ikon'       => 'tint',
                'warna'      => '#27ae60',
                'status'     => 'Kabupaten Ketapang',
                'badge'      => 'success',
                'keterangan' => 'DATA IGT DIR KEWENANGAN BWSK I PTK - KETAPANG (GeoJSON Terverifikasi)',
            ],
            [
                'kode'       => 'PGII',
                'nama'       => 'DIR PEMATANG GADUNG II',
                'kabupaten'  => 'Ketapang',
                'lat'        => -1.8210,
                'lng'        => 109.9400,
                'luas_baku'  => 5033,
                'luas_fung'  => 1150,
                'ikon'       => 'tint',
                'warna'      => '#27ae60',
                'status'     => 'Kabupaten Ketapang',
                'badge'      => 'success',
                'keterangan' => 'DATA IGT DIR KEWENANGAN BWSK I PTK - KETAPANG (GeoJSON Terverifikasi)',
            ],
            [
                'kode'       => 'PGI',
                'nama'       => 'DIR PEMATANG GADUNG I',
                'kabupaten'  => 'Ketapang',
                'lat'        => -1.7820,
                'lng'        => 109.9700,
                'luas_baku'  => 7701,
                'luas_fung'  => 1200,
                'ikon'       => 'tint',
                'warna'      => '#27ae60',
                'status'     => 'Kabupaten Ketapang',
                'badge'      => 'success',
                'keterangan' => 'DATA IGT DIR KEWENANGAN BWSK I PTK - KETAPANG (GeoJSON Terverifikasi)',
            ],

            // ── KABUPATEN KUBU RAYA ──
            [
                'kode'       => 'KK',
                'nama'       => 'DIR KUBU KOMPLEK',
                'kabupaten'  => 'Kubu Raya',
                'lat'        => -0.5280,
                'lng'        => 109.4300,
                'luas_baku'  => 6532,
                'luas_fung'  => 897,
                'ikon'       => 'layer-group',
                'warna'      => '#e74c3c',
                'status'     => 'Kabupaten Kubu Raya',
                'badge'      => 'danger',
                'keterangan' => 'DATA IGT DIR KEWENANGAN BWSK I PTK - KUBU RAYA (GeoJSON Terverifikasi)',
            ],
            [
                'kode'       => 'TB',
                'nama'       => 'DIR TELUK BAYUR',
                'kabupaten'  => 'Kubu Raya',
                'lat'        => -0.2150,
                'lng'        => 109.2800,
                'luas_baku'  => 3755,
                'luas_fung'  => 1450,
                'ikon'       => 'layer-group',
                'warna'      => '#e74c3c',
                'status'     => 'Kabupaten Kubu Raya',
                'badge'      => 'danger',
                'keterangan' => 'DATA IGT DIR KEWENANGAN BWSK I PTK - KUBU RAYA (GeoJSON Terverifikasi)',
            ],

            // ── KABUPATEN SAMBAS ──
            [
                'kode'       => 'SML',
                'nama'       => 'DIR SEMELAGI KOMPLEK',
                'kabupaten'  => 'Sambas',
                'lat'        => 1.0086,
                'lng'        => 109.0109,
                'luas_baku'  => 10368,
                'luas_fung'  => 1820,
                'ikon'       => 'map-marker-alt',
                'warna'      => '#2980b9',
                'status'     => 'Kabupaten Sambas',
                'badge'      => 'primary',
                'keterangan' => 'DATA IGT DIR KEWENANGAN BWSK I PTK - SAMBAS (GeoJSON Terverifikasi)',
            ],
            [
                'kode'       => 'KRW',
                'nama'       => 'DIR KERAWANG KOMPLEK',
                'kabupaten'  => 'Kubu Raya',
                'lat'        => -0.8139,
                'lng'        => 109.8317,
                'luas_baku'  => 9924,
                'luas_fung'  => 2100,
                'ikon'       => 'map-marker-alt',
                'warna'      => '#e74c3c',
                'status'     => 'Kabupaten Kubu Raya',
                'badge'      => 'danger',
                'keterangan' => 'DATA IGT DIR KEWENANGAN BWSK I PTK - KUBU RAYA (GeoJSON Terverifikasi)',
            ],
            [
                'kode'       => 'PMK',
                'nama'       => 'DIR PEMANGKAT KOMPLEK',
                'kabupaten'  => 'Sambas',
                'lat'        => 1.1820,
                'lng'        => 108.9800,
                'luas_baku'  => 7277,
                'luas_fung'  => 1812,
                'ikon'       => 'map-marker-alt',
                'warna'      => '#2980b9',
                'status'     => 'Kabupaten Sambas',
                'badge'      => 'primary',
                'keterangan' => 'DATA IGT DIR KEWENANGAN BWSK I PTK - SAMBAS (GeoJSON Terverifikasi)',
            ],
            [
                'kode'       => 'SBB',
                'nama'       => 'DIR SEBUBUS',
                'kabupaten'  => 'Sambas',
                'lat'        => 1.7839,
                'lng'        => 109.3584,
                'luas_baku'  => 6037,
                'luas_fung'  => 538,
                'ikon'       => 'map-marker-alt',
                'warna'      => '#2980b9',
                'status'     => 'Kabupaten Sambas',
                'badge'      => 'primary',
                'keterangan' => 'DATA IGT DIR KEWENANGAN BWSK I PTK - SAMBAS (GeoJSON Terverifikasi)',
            ],
            [
                'kode'       => 'PPK',
                'nama'       => 'DIR PIMPINAN KOMPLEK',
                'kabupaten'  => 'Sambas',
                'lat'        => 1.4850,
                'lng'        => 109.1500,
                'luas_baku'  => 5442,
                'luas_fung'  => 2488,
                'ikon'       => 'map-marker-alt',
                'warna'      => '#2980b9',
                'status'     => 'Kabupaten Sambas',
                'badge'      => 'primary',
                'keterangan' => 'DATA IGT DIR KEWENANGAN BWSK I PTK - SAMBAS (GeoJSON Terverifikasi)',
            ],
            [
                'kode'       => 'SBK',
                'nama'       => 'DIR SARANG BURUNG',
                'kabupaten'  => 'Sambas',
                'lat'        => 1.4774,
                'lng'        => 109.0775,
                'luas_baku'  => 4670,
                'luas_fung'  => 428,
                'ikon'       => 'map-marker-alt',
                'warna'      => '#2980b9',
                'status'     => 'Kabupaten Sambas',
                'badge'      => 'primary',
                'keterangan' => 'DATA IGT DIR KEWENANGAN BWSK I PTK - SAMBAS (GeoJSON Terverifikasi)',
            ],
            [
                'kode'       => 'SBU',
                'nama'       => 'DIR SEBANGKAU',
                'kabupaten'  => 'Sambas',
                'lat'        => 1.2500,
                'lng'        => 109.0500,
                'luas_baku'  => 3266,
                'luas_fung'  => 1019,
                'ikon'       => 'map-marker-alt',
                'warna'      => '#2980b9',
                'status'     => 'Kabupaten Sambas',
                'badge'      => 'primary',
                'keterangan' => 'DATA IGT DIR KEWENANGAN BWSK I PTK - SAMBAS (GeoJSON Terverifikasi)',
            ],
            [
                'kode'       => 'SLK',
                'nama'       => 'DIR SELAKAU KOMPLEK',
                'kabupaten'  => 'Sambas',
                'lat'        => 1.0450,
                'lng'        => 108.9950,
                'luas_baku'  => 2600,
                'luas_fung'  => 2050,
                'ikon'       => 'map-marker-alt',
                'warna'      => '#2980b9',
                'status'     => 'Kabupaten Sambas',
                'badge'      => 'primary',
                'keterangan' => 'DATA IGT DIR KEWENANGAN BWSK I PTK - SAMBAS (GeoJSON Terverifikasi)',
            ],
            [
                'kode'       => 'SBW',
                'nama'       => 'DIR SAMBAS WET (SEBAWI)',
                'kabupaten'  => 'Sambas',
                'lat'        => 1.3600,
                'lng'        => 109.2800,
                'luas_baku'  => 2150,
                'luas_fung'  => 1700,
                'ikon'       => 'map-marker-alt',
                'warna'      => '#2980b9',
                'status'     => 'Kabupaten Sambas',
                'badge'      => 'primary',
                'keterangan' => 'DATA IGT DIR KEWENANGAN BWSK I PTK - SAMBAS (GeoJSON Terverifikasi)',
            ],
        ];
    }

    /**
     * Halaman Publik WebGIS Interaktif (Tanpa Login)
     * Layout dengan Sidebar Kiri Fungsional (Filter Kabupaten, Layer Control, Search, Statistik, Legenda)
     */
    public function index()
    {
        if (auth()->check() && auth()->user()->isAdmin()) {
            return redirect()->route('dashboard');
        }

        // 1. Data Daerah Irigasi (DIR) Kewenangan BWS Kalimantan I
        $lokasi = self::getLokasiData();

        // 2. Daftar Kabupaten unik
        $kabupatenList = array_values(array_unique(array_map(fn($item) => $item['kabupaten'], $lokasi)));
        sort($kabupatenList);

        // 3. Scan File GeoJSON di public/geojson
        $geojsonFiles   = [];
        $fileList       = [];
        $defaultFiles   = ['baku', 'fungsional', 'potensial', 'saluran', 'bangunan'];
        $availableTypes = [
            'ws_kapuas'  => false,
            'baku'       => false,
            'fungsional' => false,
            'potensial'  => false,
            'saluran'    => false,
            'bangunan'   => false,
            'custom'     => false,
        ];

        $path = public_path('geojson');
        if (file_exists($path)) {
            $files = File::files($path);
            foreach ($files as $file) {
                $ext = strtolower($file->getExtension());
                if (in_array($ext, ['json', 'geojson'])) {
                    $geojsonFiles[] = $file->getFilename();

                    $nameLower = strtolower($file->getFilenameWithoutExtension());
                    $isDefault = false;

                    if (str_contains($nameLower, 'kapuas') || str_starts_with($nameLower, 'ws') || str_contains($nameLower, 'das')) {
                        $isDefault = true;
                        $availableTypes['ws_kapuas'] = true;
                    } else {
                        foreach ($defaultFiles as $prefix) {
                            if (str_starts_with($nameLower, $prefix)) {
                                $isDefault = true;
                                $availableTypes[$prefix] = true;
                                break;
                            }
                        }
                    }

                    if (!$isDefault) {
                        $availableTypes['custom'] = true;
                    }

                    $bytes = $file->getSize();
                    if ($bytes >= 1048576)      $sizeStr = number_format($bytes / 1048576, 2) . ' MB';
                    elseif ($bytes >= 1024)     $sizeStr = number_format($bytes / 1024, 2) . ' KB';
                    else                        $sizeStr = $bytes . ' B';

                    $fileList[] = [
                        'name'       => $file->getFilename(),
                        'size'       => $sizeStr,
                        'date'       => date('d/m/Y H:i', $file->getMTime()),
                        'is_default' => $isDefault,
                    ];
                }
            }
        }

        $hasFiles = count($geojsonFiles) > 0;

        // 4. Hitung Statistik Ringkasan
        $totalLuasBaku = array_sum(array_column($lokasi, 'luas_baku'));
        $totalLuasFung = array_sum(array_column($lokasi, 'luas_fung'));
        $statistik = [
            'total_dir'       => count($lokasi),
            'total_luas_baku' => number_format($totalLuasBaku, 0, ',', '.') . ' Ha',
            'total_luas_fung' => number_format($totalLuasFung, 0, ',', '.') . ' Ha',
            'total_file'      => count($geojsonFiles),
        ];

        return view('peta', compact(
            'lokasi',
            'kabupatenList',
            'geojsonFiles',
            'fileList',
            'hasFiles',
            'availableTypes',
            'statistik'
        ));
    }
}
