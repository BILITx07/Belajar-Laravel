<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityLogger;
use App\Models\FileSubmission;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\File;

class StaffToolsController extends Controller
{
    /**
     * 1. Halaman Cek & Uji File GIS (Pre-Check Sebelum Kirim).
     */
    public function precheckGis()
    {
        return view('admin.staff.precheck_gis');
    }

    /**
     * 2. Halaman Data Spasial Aktif (Hanya Lihat / Read-Only untuk Staff Admin).
     */
    public function activeFiles(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $allActiveFiles = $this->collectActiveFiles();

        $activeFilesCount = count($allActiveFiles);
        $filtered = $this->filterActiveFiles($allActiveFiles, $search);

        $perPage = 10;
        $page = max(1, (int) $request->input('page', 1));
        $slice = array_slice($filtered, ($page - 1) * $perPage, $perPage);
        $activeFiles = (new LengthAwarePaginator(
            $slice,
            count($filtered),
            $perPage,
            $page,
            ['path' => $request->url()]
        ))->withQueryString();

        return view('admin.staff.active_files', compact('activeFiles', 'activeFilesCount', 'search'));
    }

    /** Ekspor tepat daftar berkas pada tabel Data Spasial Aktif ke workbook Excel. */
    public function exportActiveFiles(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $files = $this->filterActiveFiles($this->collectActiveFiles(), $search);
        $fileName = 'DATA_SPASIAL_AKTIF_BWSK1_' . now()->format('Ymd_His') . '.xls';
        $tempPath = tempnam(sys_get_temp_dir(), 'sipdira-export-');

        if ($tempPath === false) {
            abort(500, 'Berkas ekspor Excel tidak dapat disiapkan.');
        }

        try {
            $this->writeActiveFilesExcel($tempPath, $files);
        } catch (\Throwable $exception) {
            @unlink($tempPath);
            report($exception);
            abort(500, 'Berkas ekspor Excel gagal dibuat.');
        }

        ActivityLogger::log('export', 'Mengunduh daftar data spasial aktif (' . count($files) . ' berkas)');

        return response()->download($tempPath, $fileName, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ])->deleteFileAfterSend(true);
    }

    private function collectActiveFiles(): array
    {
        $allActiveFiles = [];
        $geojsonDir = public_path('geojson');

        if (File::exists($geojsonDir)) {
            foreach (File::files($geojsonDir) as $file) {
                $fname = $file->getFilename();
                $ext = strtolower($file->getExtension());
                if (!in_array($ext, ['json', 'geojson'])) {
                    continue;
                }
                $upper = strtoupper($fname);
                $catLabel = match (true) {
                    str_starts_with($upper, 'BAKU')       => 'DIR Baku',
                    str_starts_with($upper, 'FUNGSIONAL') => 'DIR Fungsional',
                    str_starts_with($upper, 'POTENSIAL')  => 'DIR Potensial',
                    str_starts_with($upper, 'SALURAN')    => 'Jaringan Saluran',
                    str_starts_with($upper, 'BANGUNAN')   => 'Bangunan Air',
                    str_contains($upper, 'KAPUAS') || str_starts_with($upper, 'WS') => 'WS Kapuas',
                    default => 'Layer Lainnya',
                };
                $bytes = $file->getSize();
                $allActiveFiles[] = [
                    'name'       => $fname,
                    'category'   => $catLabel,
                    'size_label' => $bytes >= 1048576 ? number_format($bytes / 1048576, 2) . ' MB' : number_format($bytes / 1024, 1) . ' KB',
                    'updated_at' => date('d M Y H:i', $file->getMTime()),
                ];
            }
            usort($allActiveFiles, fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
        }

        return $allActiveFiles;
    }

    private function filterActiveFiles(array $files, string $search): array
    {
        if ($search === '') return $files;

        return array_values(array_filter($files, fn ($file) =>
            stripos($file['name'], $search) !== false
        ));
    }

    private function writeActiveFilesExcel(string $path, array $files): void
    {
        $escape = static function ($value): string {
            $value = (string) $value;
            $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';
            return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };

        $html = "\xEF\xBB\xBF" . '<!DOCTYPE html><html lang="id" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head>'
            . '<meta charset="UTF-8"><meta http-equiv="Content-Type" content="application/vnd.ms-excel; charset=UTF-8"><meta name="ProgId" content="Excel.Sheet">'
            . '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Data Spasial Aktif</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->'
            . '<style>'
            . 'body{font-family:Calibri,Arial,sans-serif;color:#0f172a}'
            . 'table{border-collapse:collapse;width:100%}'
            . 'th,td{border:1px solid #cbd5e1;padding:8px 10px;text-align:left;vertical-align:middle}'
            . '.title{background:#10143a;color:#fff;font-size:16pt;font-weight:bold;padding:14px}'
            . '.meta{color:#64748b;font-size:10pt;border:0;padding:4px 2px}'
            . '.header th{background:#10143a;color:#fff;font-weight:bold}'
            . '.even td{background:#f1f5f9}'
            . '.number{text-align:center;font-weight:bold;width:50px}'
            . '.file{min-width:340px;font-weight:bold}'
            .'</style></head><body><table>'
            . '<colgroup><col style="width:50px"><col style="width:380px"><col style="width:190px"><col style="width:110px"><col style="width:180px"></colgroup>'
            . '<tr><th class="title" colspan="5">DATA SPASIAL AKTIF — SIPDIRA BWS KALIMANTAN I</th></tr>'
            . '<tr><td class="meta" colspan="5">Daftar ' . count($files) . ' berkas pada tabel Data Spasial Aktif</td></tr>'
            . '<tr><td class="meta" colspan="5">Tanggal ekspor: ' . $escape(now()->format('d-m-Y H:i:s')) . '</td></tr>'
            . '<tr class="header"><th>No</th><th>Nama Berkas</th><th>Kategori</th><th>Ukuran</th><th>Diperbarui</th></tr>';

        foreach ($files as $index => $file) {
            $rowClass = $index % 2 === 0 ? 'even' : 'odd';
            $html .= '<tr class="' . $rowClass . '">'
                . '<td class="number">' . ($index + 1) . '</td>'
                . '<td class="file">' . $escape($file['name'] ?? '') . '</td>'
                . '<td>' . $escape($file['category'] ?? '') . '</td>'
                . '<td>' . $escape($file['size_label'] ?? '') . '</td>'
                . '<td>' . $escape($file['updated_at'] ?? '') . '</td>'
                . '</tr>';
        }

        $html .= '</table></body></html>';
        if (file_put_contents($path, $html, LOCK_EX) === false) {
            throw new \RuntimeException('Tidak dapat menulis berkas Excel.');
        }
    }

    /**
     * 4. Halaman Riwayat Aktivitas Saya (Khusus akun yang sedang login).
     */
    public function myActivities(Request $request)
    {
        $user = auth()->user();
        $search = trim((string) $request->input('search', ''));
        $filterAction = trim((string) $request->input('action', 'all'));

        $allLogs = ActivityLogger::getAll();
        $myLogs = array_values(array_filter($allLogs, function ($log) use ($user, $search, $filterAction) {
            if (strcasecmp((string) ($log['user'] ?? ''), $user->name) !== 0) {
                return false;
            }
            if ($filterAction !== 'all' && ($log['action'] ?? '') !== $filterAction) {
                return false;
            }
            if ($search !== '' && stripos((string) ($log['description'] ?? ''), $search) === false) {
                return false;
            }
            return true;
        }));

        $perPage = (int) $request->input('per_page', 5);
        if (!in_array($perPage, [5, 10, 25])) {
            $perPage = 5;
        }
        $page = max(1, (int) $request->input('page', 1));
        $slice = array_slice($myLogs, ($page - 1) * $perPage, $perPage);
        $logs = (new LengthAwarePaginator(
            $slice,
            count($myLogs),
            $perPage,
            $page,
            ['path' => $request->url()]
        ))->withQueryString();

        $submissionStats = [
            'total'      => FileSubmission::where('user_id', $user->id)->count(),
            'pending'    => FileSubmission::where('user_id', $user->id)->where('status', 'pending')->count(),
            'approved'   => FileSubmission::where('user_id', $user->id)->where('status', 'approved')->count(),
            'rejected'   => FileSubmission::where('user_id', $user->id)->where('status', 'rejected')->count(),
            'this_month' => FileSubmission::where('user_id', $user->id)
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->count(),
        ];

        return view('admin.staff.my_activities', compact(
            'logs',
            'submissionStats',
            'search',
            'filterAction',
            'perPage'
        ));
    }

    /**
     * Hapus 1 catatan aktivitas milik akun yang sedang login.
     */
    public function deleteMyActivity(string $id)
    {
        $deleted = ActivityLogger::deleteByIdForUser($id, auth()->user()->name);

        return redirect()->back()->with(
            $deleted ? 'success' : 'error',
            $deleted ? 'Catatan aktivitas berhasil dihapus.' : 'Catatan aktivitas tidak ditemukan.'
        );
    }

    /**
     * Hapus seluruh catatan aktivitas milik akun yang sedang login.
     */
    public function clearMyActivities()
    {
        $count = ActivityLogger::clearForUser(auth()->user()->name);

        return redirect()->back()->with(
            'success',
            $count > 0 ? "{$count} catatan aktivitas Anda berhasil dihapus." : 'Tidak ada catatan aktivitas untuk dihapus.'
        );
    }
}
