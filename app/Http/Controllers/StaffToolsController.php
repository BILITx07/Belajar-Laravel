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
        $fileName = 'DATA_SPASIAL_AKTIF_BWSK1_' . now()->format('Ymd_His') . '.xlsx';
        $tempPath = tempnam(sys_get_temp_dir(), 'sipdira-export-');

        if ($tempPath === false) {
            abort(500, 'Berkas ekspor Excel tidak dapat disiapkan.');
        }

        try {
            $this->writeActiveFilesWorkbook($tempPath, $files);
        } catch (\Throwable $exception) {
            @unlink($tempPath);
            report($exception);
            abort(500, 'Berkas ekspor Excel gagal dibuat.');
        }

        ActivityLogger::log('export', 'Mengunduh daftar data spasial aktif (' . count($files) . ' berkas)');

        return response()->download($tempPath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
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

    private function writeActiveFilesWorkbook(string $path, array $files): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Tidak dapat membuka paket Excel.');
        }

        $columnNames = ['No', 'Nama Berkas', 'Kategori', 'Ukuran', 'Diperbarui'];
        $rows = [];
        $rows[] = '<row r="1" ht="30" customHeight="1">' . $this->xlsxCell('A1', 'DATA SPASIAL AKTIF — SIPDIRA BWS KALIMANTAN I', 1) . '</row>';
        $rows[] = '<row r="2" ht="22" customHeight="1">' . $this->xlsxCell('A2', 'Daftar berkas yang aktif pada tabel Data Spasial' . ($files ? ' • ' . count($files) . ' berkas' : ' • Tidak ada data'), 2) . '</row>';
        $rows[] = '<row r="3" ht="20" customHeight="1">' . $this->xlsxCell('A3', 'Tanggal ekspor: ' . now()->format('d-m-Y H:i:s'), 2) . '</row>';
        $rows[] = '<row r="4" ht="8" customHeight="1"></row>';

        $headerRow = 5;
        $headerCells = '';
        foreach ($columnNames as $index => $label) {
            $headerCells .= $this->xlsxCell(chr(65 + $index) . $headerRow, $label, 3);
        }
        $rows[] = '<row r="' . $headerRow . '" ht="24" customHeight="1">' . $headerCells . '</row>';

        foreach ($files as $index => $file) {
            $rowNumber = $headerRow + $index + 1;
            $style = $index % 2 === 0 ? 4 : 5;
            $cells = '<c r="A' . $rowNumber . '" s="' . $style . '"><v>' . ($index + 1) . '</v></c>';
            $cells .= $this->xlsxCell('B' . $rowNumber, $file['name'], $style);
            $cells .= $this->xlsxCell('C' . $rowNumber, $file['category'], $style);
            $cells .= $this->xlsxCell('D' . $rowNumber, $file['size_label'], $style);
            $cells .= $this->xlsxCell('E' . $rowNumber, $file['updated_at'], $style);
            $rows[] = '<row r="' . $rowNumber . '" ht="21" customHeight="1">' . $cells . '</row>';
        }

        $lastRow = max($headerRow, $headerRow + count($files));
        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="5" topLeftCell="A6" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols><col min="1" max="1" width="7" customWidth="1"/><col min="2" max="2" width="48" customWidth="1"/><col min="3" max="3" width="24" customWidth="1"/><col min="4" max="4" width="16" customWidth="1"/><col min="5" max="5" width="22" customWidth="1"/></cols>'
            . '<sheetData>' . implode('', $rows) . '</sheetData>'
            . '<autoFilter ref="A5:E' . $lastRow . '"/>'
            . '<mergeCells count="1"><mergeCell ref="A1:E1"/></mergeCells>'
            . '<pageMargins left="0.3" right="0.3" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>'
            . '</worksheet>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4"><font><sz val="10"/><name val="Aptos"/></font><font><b/><sz val="16"/><color rgb="FFFFFFFF"/><name val="Aptos Display"/></font><font><sz val="10"/><color rgb="FF64748B"/><name val="Aptos"/></font><font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Aptos"/></font></fonts>'
            . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF10143A"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right><top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf><xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="3" fillId="2" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf><xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';

        $entries = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Data Spasial Aktif" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => $styles,
            'xl/worksheets/sheet1.xml' => $sheet,
        ];

        foreach ($entries as $name => $contents) {
            if (!$zip->addFromString($name, $contents)) {
                $zip->close();
                throw new \RuntimeException('Gagal menulis komponen workbook: ' . $name);
            }
        }

        if (!$zip->close()) throw new \RuntimeException('Gagal menyelesaikan berkas Excel.');
    }

    private function xlsxCell(string $reference, string $value, int $style): string
    {
        $safeValue = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return '<c r="' . $reference . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . $safeValue . '</t></is></c>';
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
