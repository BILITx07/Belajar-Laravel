<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityLogger;
use App\Models\FileSubmission;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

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
     * 2. Halaman Konverter Koordinat (CSV / DMS / Daftar Titik ke GeoJSON).
     */
    public function converterGis()
    {
        return view('admin.staff.converter_gis');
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

        $perPage = 10;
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
            'filterAction'
        ));
    }
}
