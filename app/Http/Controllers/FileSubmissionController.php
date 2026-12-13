<?php

namespace App\Http\Controllers;

use App\Models\FileSubmission;
use App\Models\Notification;
use App\Models\User;
use App\Helpers\ActivityLogger;
use App\Support\GisDuplicateDetector;
use App\Support\GisUploadGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class FileSubmissionController extends Controller
{
    // ─────────────────────────────────────────────────────────────────
    // ADMIN: Lihat riwayat file yang sudah dikirim
    // ─────────────────────────────────────────────────────────────────
    public function index(Request $request)
    {
        $activeTab    = $request->input('tab', 'submissions');
        $search       = trim($request->input('search', ''));
        $filterStatus = $request->input('status', 'all');
        $perPage      = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [10, 25, 50])) $perPage = 10;

        $query = FileSubmission::with(['uploader', 'reviewer'])
            ->when(!auth()->user()->isSuperAdmin(), fn($q) => $q->where('user_id', auth()->id()))
            ->when($search && $activeTab === 'submissions', fn($q) => $q->where('original_name', 'like', "%{$search}%"))
            ->when($filterStatus !== 'all', fn($q) => $q->where('status', $filterStatus))
            ->latest();

        $submissions = $query->paginate($perPage)->withQueryString();

        $stats = [
            'pending'  => FileSubmission::when(!auth()->user()->isSuperAdmin(), fn($q) => $q->where('user_id', auth()->id()))->where('status', 'pending')->count(),
            'approved' => FileSubmission::when(!auth()->user()->isSuperAdmin(), fn($q) => $q->where('user_id', auth()->id()))->where('status', 'approved')->count(),
            'rejected' => FileSubmission::when(!auth()->user()->isSuperAdmin(), fn($q) => $q->where('user_id', auth()->id()))->where('status', 'rejected')->count(),
            'total'    => FileSubmission::when(!auth()->user()->isSuperAdmin(), fn($q) => $q->where('user_id', auth()->id()))->count(),
        ];

        // Daftar file aktif di public/geojson/ (Read-Only untuk Staff Admin) + Pagination
        $allActiveFiles = [];
        $geojsonDir = public_path('geojson');
        if (File::exists($geojsonDir)) {
            foreach (File::files($geojsonDir) as $file) {
                $fname = $file->getFilename();
                $ext = strtolower($file->getExtension());
                if (!in_array($ext, ['json', 'geojson'])) continue;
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

        $filteredActive = $allActiveFiles;
        if ($activeTab === 'active_files' && $search !== '') {
            $filteredActive = array_values(array_filter($allActiveFiles, fn($af) => stripos($af['name'], $search) !== false));
        }

        $activePerPage = 10;
        $activePage = max(1, (int) $request->input('active_page', 1));
        $activeSlice = array_slice($filteredActive, ($activePage - 1) * $activePerPage, $activePerPage);
        $activeFiles = (new \Illuminate\Pagination\LengthAwarePaginator(
            $activeSlice,
            count($filteredActive),
            $activePerPage,
            $activePage,
            ['path' => $request->url(), 'pageName' => 'active_page']
        ))->withQueryString();

        return view('admin.submissions.index', compact(
            'submissions',
            'stats',
            'search',
            'filterStatus',
            'perPage',
            'activeTab',
            'activeFiles',
            'activeFilesCount'
        ));
    }

    // ─────────────────────────────────────────────────────────────────
    // ADMIN/STAFF: Upload file → masuk antrian PENDING
    // Dipanggil dari: form upload kelola_gis (via AdminController)
    //                 dan form upload halaman submissions
    // ─────────────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        @ini_set('memory_limit', '1024M');
        @set_time_limit(300);
        $request->validate([
            'kategori' => 'nullable|string|in:auto,baku,fungsional,potensial,saluran,bangunan,ws_kapuas,custom',
        ]);

        // Ambil file dari salah satu field (kompatibel dengan form lama & baru)
        $rawFiles = $request->file('file_geojson') ?? $request->file('geojson_files');

        if (!$rawFiles) {
            $msg = 'Silakan pilih minimal satu file untuk diunggah.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        $files      = is_array($rawFiles) ? $rawFiles : [$rawFiles];
        $kategori   = $request->input('kategori', 'auto');
        $catatan    = $request->input('catatan');
        $pendingDisk = Storage::disk('local');

        $submitted = [];
        $skipped   = [];
        $failed    = [];
        $knownHashes = GisDuplicateDetector::hashesInDirectory(public_path('geojson'));
        foreach (FileSubmission::query()->where('status', 'pending')->get(['stored_name', 'file_type']) as $pending) {
            if (!in_array(strtolower($pending->file_type), ['json', 'geojson'], true)) {
                continue;
            }

            $pendingPath = $pendingDisk->path('pending/' . $pending->stored_name);
            if (File::exists($pendingPath)) {
                $hash = GisDuplicateDetector::geoJsonHash(File::get($pendingPath));
                if ($hash !== null) {
                    $knownHashes[$hash] = true;
                }
            }
        }

        foreach ($files as $file) {
            if (!$file || !$file->isValid()) {
                $failed[] = ($file ? $file->getClientOriginalName() : '?') . ' (file tidak valid)';
                continue;
            }

            $originalName = GisUploadGuard::safeFileName($file->getClientOriginalName());
            $ext          = strtolower($file->getClientOriginalExtension());

            if (!in_array($ext, ['json', 'geojson', 'zip'])) {
                $failed[] = $originalName . ' (format harus .geojson, .json, atau .zip)';
                continue;
            }

            $uploadError = GisUploadGuard::errorFor($file);
            if ($uploadError) {
                $failed[] = $originalName . ' (' . $uploadError . ')';
                continue;
            }

            $contentHash = null;
            if (in_array($ext, ['json', 'geojson'], true)) {
                $contentHash = GisDuplicateDetector::geoJsonHash(File::get($file->getRealPath()));
                if ($contentHash !== null && isset($knownHashes[$contentHash])) {
                    $skipped[] = $originalName;
                    continue;
                }
            }

            // Nama unik agar tidak bentrok
            $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
            $storedPath = $pendingDisk->putFileAs('pending', $file, $storedName);
            if (!$storedPath) {
                $failed[] = $originalName . ' (server tidak dapat menyimpan berkas sementara)';
                continue;
            }
            $absolutePath = $pendingDisk->path($storedPath);

            $submission = FileSubmission::create([
                'user_id'       => auth()->id(),
                'original_name' => $originalName,
                'stored_name'   => $storedName,
                'kategori'      => $kategori,
                'size'          => File::size($absolutePath),
                'file_type'     => $ext,
                'status'        => 'pending',
                'catatan'       => $catatan,
            ]);

            // Notifikasi ke semua Superadmin
            $superadmins = User::where('role', 'superadmin')->get();
            foreach ($superadmins as $sa) {
                Notification::create([
                    'user_id'       => $sa->id,
                    'type'          => 'new_upload',
                    'message'       => auth()->user()->name . ' mengunggah file baru menunggu verifikasi: ' . $originalName,
                    'submission_id' => $submission->id,
                ]);
            }

            $submitted[] = $originalName;
            if ($contentHash !== null) {
                $knownHashes[$contentHash] = true;
            }
        }

        if (count($submitted) > 0) {
            ActivityLogger::log('upload_pending', 'Mengirimkan ' . count($submitted) . ' file untuk verifikasi: ' . implode(', ', array_slice($submitted, 0, 3)));
        }

        if (count($submitted) === 0) {
            if (count($failed) > 0) {
                $errMsg = count($skipped) > 0
                    ? count($skipped) . ' file duplikat dilewati. '
                    : '';
                $errMsg .= 'Gagal mengirim file: ' . implode(', ', $failed);
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $errMsg,
                        'submitted' => $submitted,
                        'skipped' => $skipped,
                    ], 422);
                }
                return redirect()->back()->with('error', $errMsg);
            }
        }

        $msg = count($submitted) > 0
            ? count($submitted) . ' file berhasil dikirim dan menunggu verifikasi Superadmin.'
            : 'Tidak ada file baru untuk dikirim.';
        if (count($skipped) > 0) {
            $msg .= ' ' . count($skipped) . ' file duplikat dilewati.';
        }
        if (count($failed) > 0) {
            $msg .= ' Gagal: ' . implode(', ', $failed);
        }

        if ($request->wantsJson() || $request->ajax()) {
            $request->session()->flash('success', $msg);

            return response()->json([
                'success'   => true,
                'message'   => $msg,
                'submitted' => $submitted,
                'skipped'   => $skipped,
                'pending'   => true,
            ]);
        }

        // Jika dari halaman kelola-gis, kembali ke sana dengan pesan info
        // Jika dari halaman submissions, kembali ke submissions
        $backRoute = request()->headers->get('referer');
        if ($backRoute && str_contains($backRoute, 'kelola-gis')) {
            return redirect()->route('admin.kelola-gis')
                ->with('info', $msg);
        }

        return redirect()->route('admin.submissions.index')
            ->with('success', $msg);
    }

    // ─────────────────────────────────────────────────────────────────
    // SUPERADMIN: Halaman review semua file pending
    // ─────────────────────────────────────────────────────────────────
    public function reviewList(Request $request)
    {
        if (!auth()->user()->isSuperAdmin()) abort(403);

        $search       = trim($request->input('search', ''));
        $filterStatus = $request->input('status', 'pending');
        $perPage      = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [10, 25, 50])) $perPage = 10;

        $query = FileSubmission::with(['uploader', 'reviewer'])
            ->when($search, fn($q) => $q->where('original_name', 'like', "%{$search}%")
                ->orWhereHas('uploader', fn($u) => $u->where('name', 'like', "%{$search}%")))
            ->when($filterStatus !== 'all', fn($q) => $q->where('status', $filterStatus))
            ->latest();

        $submissions = $query->paginate($perPage)->withQueryString();

        $stats = [
            'pending'  => FileSubmission::where('status', 'pending')->count(),
            'approved' => FileSubmission::where('status', 'approved')->count(),
            'rejected' => FileSubmission::where('status', 'rejected')->count(),
            'total'    => FileSubmission::count(),
        ];

        return view('admin.submissions.review', compact('submissions', 'stats', 'search', 'filterStatus', 'perPage'));
    }

    // ─────────────────────────────────────────────────────────────────
    // SUPERADMIN: Setujui file
    // ─────────────────────────────────────────────────────────────────
    public function approve(FileSubmission $submission)
    {
        if (!auth()->user()->isSuperAdmin()) abort(403);

        if (!$submission->isPending()) {
            return redirect()->back()->with('error', 'File ini sudah diproses sebelumnya.');
        }

        $pendingPath = $this->pendingPath($submission->stored_name);

        if (!File::exists($pendingPath)) {
            return redirect()->back()->with('error', 'File tidak ditemukan di server. Mungkin sudah dihapus.');
        }

        // Pindahkan file ke public/geojson/ agar aktif di peta
        $targetDir = public_path('geojson');
        if (!File::exists($targetDir)) {
            File::makeDirectory($targetDir, 0755, true);
        }

        // Hindari overwrite — tambahkan suffix jika nama sudah ada
        $targetName = GisUploadGuard::safeFileName($submission->original_name);
        $targetPath = $targetDir . '/' . $targetName;
        if (File::exists($targetPath)) {
            $info = pathinfo($targetName);
            $targetName = $info['filename'] . '_' . time() . '.' . ($info['extension'] ?? 'geojson');
            $targetPath = $targetDir . '/' . $targetName;
        }

        File::move($pendingPath, $targetPath);

        $submission->update([
            'status'      => 'approved',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        // Notifikasi ke Admin pengunggah
        Notification::create([
            'user_id'       => $submission->user_id,
            'type'          => 'approved',
            'message'       => 'File "' . $submission->original_name . '" Anda telah DISETUJUI oleh ' . auth()->user()->name . ' dan kini aktif di peta WebGIS.',
            'submission_id' => $submission->id,
        ]);

        ActivityLogger::log('approve', 'Menyetujui file spasial: ' . $submission->original_name . ' (dari ' . $submission->uploader->name . ')');

        return redirect()->back()->with('success', "File \"{$submission->original_name}\" disetujui dan kini aktif di peta WebGIS.");
    }

    // ─────────────────────────────────────────────────────────────────
    // SUPERADMIN: Tolak file + alasan
    // ─────────────────────────────────────────────────────────────────
    public function reject(Request $request, FileSubmission $submission)
    {
        if (!auth()->user()->isSuperAdmin()) abort(403);

        if (!$submission->isPending()) {
            return redirect()->back()->with('error', 'File ini sudah diproses sebelumnya.');
        }

        $request->validate([
            'rejection_reason' => 'required|string|min:5|max:1000',
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
            'rejection_reason.min'      => 'Alasan penolakan minimal 5 karakter.',
        ]);

        // Hapus file dari pending
        $pendingPath = $this->pendingPath($submission->stored_name);
        if (File::exists($pendingPath)) {
            File::delete($pendingPath);
        }

        $submission->update([
            'status'           => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'reviewed_by'      => auth()->id(),
            'reviewed_at'      => now(),
        ]);

        // Notifikasi ke Admin pengunggah
        Notification::create([
            'user_id'       => $submission->user_id,
            'type'          => 'rejected',
            'message'       => 'File "' . $submission->original_name . '" Anda DITOLAK oleh ' . auth()->user()->name . '. Alasan: ' . $request->rejection_reason,
            'submission_id' => $submission->id,
        ]);

        ActivityLogger::log('reject', 'Menolak file spasial: ' . $submission->original_name . ' (dari ' . $submission->uploader->name . ')');

        return redirect()->back()->with('success', "File \"{$submission->original_name}\" ditolak. Admin telah diberitahu.");
    }

    // ─────────────────────────────────────────────────────────────────
    // STAFF ADMIN: Batalkan pengajuan pending atau hapus riwayat
    // ─────────────────────────────────────────────────────────────────
    public function destroy(FileSubmission $submission)
    {
        if ($submission->user_id !== auth()->id() && !auth()->user()->isSuperAdmin()) {
            abort(403);
        }

        if ($submission->isPending()) {
            $pendingPath = $this->pendingPath($submission->stored_name);
            if (File::exists($pendingPath)) {
                File::delete($pendingPath);
            }
        }

        Notification::where('submission_id', $submission->id)->delete();
        $name = $submission->original_name;
        $wasPending = $submission->isPending();
        $submission->delete();

        ActivityLogger::log(
            $wasPending ? 'cancel_submission' : 'delete_submission',
            ($wasPending ? 'Membatalkan pengajuan file pending: ' : 'Menghapus riwayat pengajuan file: ') . $name
        );

        return redirect()->back()->with('success', $wasPending
            ? "Pengajuan file \"{$name}\" berhasil dibatalkan."
            : "Riwayat pengajuan \"{$name}\" berhasil dihapus.");
    }

    // ─────────────────────────────────────────────────────────────────
    // STAFF ADMIN / SUPERADMIN: Unduh file aktif (Read-Only)
    // ─────────────────────────────────────────────────────────────────
    public function downloadActive(string $filename)
    {
        $safe = basename($filename);
        $path = public_path('geojson/' . $safe);
        if (!File::exists($path)) {
            return redirect()->back()->with('error', 'Berkas spasial tidak ditemukan.');
        }

        return response()->download($path, $safe);
    }

    private function pendingPath(string $storedName): string
    {
        $safeName = basename($storedName);
        $diskPath = Storage::disk('local')->path('pending/' . $safeName);

        return File::exists($diskPath)
            ? $diskPath
            : storage_path('app/pending/' . $safeName);
    }
}
