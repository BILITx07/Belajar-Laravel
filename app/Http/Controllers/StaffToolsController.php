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

        $activeFilesCount = count($allActiveFiles);
        $filtered = $allActiveFiles;
        if ($search !== '') {
            $filtered = array_values(array_filter($allActiveFiles, fn($af) => stripos($af['name'], $search) !== false));
        }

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
