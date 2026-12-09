<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use App\Http\Controllers\WebGisController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\RegistrasiController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CaptchaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\FileSubmissionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\StaffToolsController;

/*
|--------------------------------------------------------------------------
| Web Routes - WebGIS BWS Kalimantan I
|--------------------------------------------------------------------------
*/

// =========================================================================
// 1. HALAMAN PUBLIK / USER (TANPA LOGIN)
// =========================================================================
Route::get('/', [WebGisController::class, 'index'])->name('home');
Route::get('/peta', [WebGisController::class, 'index'])->name('peta');
Route::get('/kebijakan-privasi', function () {
    return view('kebijakan_privasi');
})->name('kebijakan-privasi');

// =========================================================================
// 2. SISTEM AUTENTIKASI (LOGIN & LOGOUT)
// =========================================================================
Route::middleware('guest')->group(function () {
    Route::get('/captcha', [CaptchaController::class, 'generate'])->name('captcha');
    Route::get('/login', [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate']);
    Route::get('/register', [RegistrasiController::class, 'index'])->name('register');
    Route::post('/register', [RegistrasiController::class, 'store']);
});

// Mendukung method POST (tombol form) maupun GET (akses langsung URL browser) agar tidak error 405
Route::match(['get', 'post'], '/logout', [LoginController::class, 'logout'])->name('logout');

// Reset Password
Route::get('/forgot-password', function () {
    return view('auth.forgot-password');
})->name('password.request');

Route::post('/forgot-password', [PasswordResetController::class, 'sendCode'])
    ->middleware('throttle:5,1')
    ->name('password.email');

Route::post('/reset-password-code', [PasswordResetController::class, 'verifyCode'])
    ->middleware('throttle:10,1')
    ->name('password.code.verify');

Route::get('/reset-password/{token}', function (Request $request, string $token) {
    return view('auth.reset-password', [
        'token' => $token,
        'email' => $request->query('email') ?? $request->email,
    ]);
})->name('password.reset');

Route::post('/reset-password', function (Request $request) {
    $request->validate([
        'token'    => ['required'],
        'email'    => ['required', 'email'],
        'password' => ['required', 'confirmed', 'min:8'],
    ]);

    $status = Password::reset(
        $request->only('email', 'password', 'password_confirmation', 'token'),
        function ($user, $password) {
            $user->forceFill(['password' => \Illuminate\Support\Facades\Hash::make($password)])->save();
        }
    );

    if ($status === Password::PasswordReset) {
        return redirect()->route('login')->with('success', 'Password berhasil diperbarui! Silakan login.');
    }

    return back()->withErrors(['email' => 'Token tidak valid atau sudah kedaluwarsa.']);
})->name('password.update');

// =========================================================================
// 3. HALAMAN ADMIN & DASHBOARD (TERPROTEKSI MIDDLEWARE AUTH)
//    Mendukung rute /dashboard dan /admin/dashboard tanpa error 404
// =========================================================================
Route::middleware('auth')->group(function () {

    // Route /dashboard utama (menghindari error 404 saat redirect login default Laravel)
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    // Grup rute /admin/*
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('index');
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/preview-peta', [AdminController::class, 'previewPeta'])->name('preview-peta');

        // Ekspor Rekapitulasi Data (Admin & Super Admin)
        Route::get('/export-rekap', [AdminController::class, 'exportRekap'])->name('export-rekap');

        // Manajemen Master Data GIS Langsung & Fitur Berisiko Tinggi (KHUSUS SUPER ADMIN)
        // Role 'admin' mengajukan file baru melalui menu Verifikasi File (/admin/submissions)
        Route::middleware('role:superadmin')->group(function () {
            Route::get('/superadmin/cek-file-gis', [AdminController::class, 'superadminPrecheckGis'])->name('superadmin.precheck');
            Route::get('/kelola-gis', [AdminController::class, 'kelolaGis'])->name('kelola-gis');
            Route::get('/data-gis', [AdminController::class, 'kelolaGis'])->name('data-gis');
            Route::post('/upload', [AdminController::class, 'upload'])->name('upload');
            Route::post('/rename', [AdminController::class, 'rename'])->name('rename');
            Route::delete('/delete', [AdminController::class, 'delete'])->name('delete');
            Route::post('/gis/restore', [AdminController::class, 'restoreGis'])->name('gis.restore');

            // Halaman & Pembersihan Log Aktivitas (Audit Trail Operasional Data)
            Route::get('/activity-logs', [AdminController::class, 'activityLogs'])->name('activity-logs');
            Route::delete('/activity-logs/clear', [AdminController::class, 'clearActivityLogs'])->name('activity-logs.clear');

            Route::delete('/delete-bulk', [AdminController::class, 'deleteBulk'])->name('delete-bulk');
            Route::delete('/gis/force-delete', [AdminController::class, 'forceDeleteGis'])->name('gis.force-delete');
            Route::delete('/gis/empty-trash', [AdminController::class, 'emptyTrashGis'])->name('gis.empty-trash');
            Route::get('/backup-gis', [AdminController::class, 'backupGis'])->name('backup-gis');
        });
    });

    // Profile & Akun
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/email/send-code', [ProfileController::class, 'sendEmailChangeCode'])
        ->middleware('throttle:5,1')
        ->name('profile.email.send-code');
    Route::post('/profile/email/verify-code', [ProfileController::class, 'verifyEmailChangeCode'])
        ->middleware('throttle:10,1')
        ->name('profile.email.verify-code');

    // ─── Verifikasi Upload File (Semua user auth) ───────────────────
    Route::prefix('admin')->name('admin.')->group(function () {
        // Admin & Superadmin: lihat riwayat submisi + upload baru + batalkan pending + unduh berkas aktif
        Route::get('/submissions', [FileSubmissionController::class, 'index'])->name('submissions.index');
        Route::post('/submissions', [FileSubmissionController::class, 'store'])->name('submissions.store');
        Route::delete('/submissions/{submission}', [FileSubmissionController::class, 'destroy'])->name('submissions.destroy');
        Route::get('/submissions/download-active/{filename}', [FileSubmissionController::class, 'downloadActive'])->name('submissions.download-active');

        // Alat Bantu Staff Admin (Data Spasial Aktif, Cek File GIS, Aktivitas Saya)
        Route::get('/data-spasial-aktif', [StaffToolsController::class, 'activeFiles'])->name('staff.active-files');
        Route::get('/data-spasial-aktif/export', [StaffToolsController::class, 'exportActiveFiles'])->name('staff.active-files.export');
        Route::get('/cek-file-gis', [StaffToolsController::class, 'precheckGis'])->name('staff.precheck');
        Route::get('/aktivitas-saya', [StaffToolsController::class, 'myActivities'])->name('staff.activities');
        Route::delete('/aktivitas-saya/{id}', [StaffToolsController::class, 'deleteMyActivity'])->name('staff.activities.delete');
        Route::delete('/aktivitas-saya', [StaffToolsController::class, 'clearMyActivities'])->name('staff.activities.clear');

        // Notifikasi
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
        Route::delete('/notifications', [NotificationController::class, 'destroyAll'])->name('notifications.destroy-all');

        // Superadmin only: panel review
        Route::middleware('role:superadmin')->group(function () {
            Route::get('/review-files', [FileSubmissionController::class, 'reviewList'])->name('review.index');
            Route::post('/review-files/{submission}/approve', [FileSubmissionController::class, 'approve'])->name('review.approve');
            Route::post('/review-files/{submission}/reject', [FileSubmissionController::class, 'reject'])->name('review.reject');
        });
    });

    // Manajemen User (Hanya Super Admin)
    Route::middleware('role:superadmin')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::put('/users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password.reset');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});

// =========================================================================
// 4. ROUTE UTILITAS
// =========================================================================
Route::get('/geojson-data/{fileName}', function (string $fileName) {
    if (
        basename($fileName) !== $fileName ||
        str_contains($fileName, '\\') ||
        !in_array(strtolower(pathinfo($fileName, PATHINFO_EXTENSION)), ['json', 'geojson'], true)
    ) {
        return response()->json(['message' => 'GeoJSON tidak ditemukan.'], 404);
    }

    $directory = realpath(public_path('geojson'));
    $filePath = realpath(public_path('geojson/' . $fileName));
    if (!$directory || !$filePath || dirname($filePath) !== $directory || !is_file($filePath)) {
        return response()->json(['message' => 'GeoJSON tidak ditemukan.'], 404);
    }

    return response()->file($filePath, [
        'Content-Type' => 'application/json',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->where('fileName', '[^/]+')->name('geojson.data');

Route::get('/storage/{path}', function ($path) {
    $filePath = storage_path('app/public/' . $path);
    if (!file_exists($filePath)) {
        abort(404);
    }
    return response()->file($filePath);
})->where('path', '.*')->name('storage.file');

Route::get('/health-check', function () {
    return response()->json([
        'status' => 'ok',
        'php'    => PHP_VERSION,
        'app_key'=> !empty(config('app.key')),
        'db'     => config('database.default'),
    ]);
});
