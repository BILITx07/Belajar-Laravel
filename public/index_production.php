<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// 1. Cek keberadaan folder penting
if (!is_dir(__DIR__ . '/laravel_core/app')) {
    die("<div style='font-family:Segoe UI,sans-serif; padding:25px; background:#fff1f2; border:2px solid #e11d48; margin:25px; border-radius:10px; max-width:800px;'>"
        . "<h2 style='color:#be123c; margin-top:0;'>⚠️ Folder `app` Belum Ter-upload di Server!</h2>"
        . "<p style='font-size:16px;'>Folder <b><code>app</code></b> belum ada di dalam <b><code>/htdocs/laravel_core/</code></b>.</p>"
        . "<p style='font-size:15px;'>Silakan buka <b>FileZilla</b>, lalu upload folder <b><code>app</code></b> dan <b><code>resources</code></b> dari komputer abang ke <b><code>/htdocs/laravel_core/</code></b>.</p>"
        . "</div>");
}

if (!is_dir(__DIR__ . '/laravel_core/resources')) {
    die("<div style='font-family:Segoe UI,sans-serif; padding:25px; background:#fff1f2; border:2px solid #e11d48; margin:25px; border-radius:10px; max-width:800px;'>"
        . "<h2 style='color:#be123c; margin-top:0;'>⚠️ Folder `resources` Belum Ter-upload di Server!</h2>"
        . "<p style='font-size:16px;'>Folder <b><code>resources</code></b> (berisi template halaman view peta) belum ada di <b><code>/htdocs/laravel_core/</code></b>.</p>"
        . "<p style='font-size:15px;'>Silakan upload folder <b><code>resources</code></b> lewat FileZilla ke <b><code>/htdocs/laravel_core/</code></b>.</p>"
        . "</div>");
}

// 2. Pastikan folder sistem ada dan memiliki izin penuh
$dirs = [
    __DIR__ . '/laravel_core/bootstrap/cache',
    __DIR__ . '/laravel_core/storage/framework/views',
    __DIR__ . '/laravel_core/storage/framework/sessions',
    __DIR__ . '/laravel_core/storage/framework/cache',
    __DIR__ . '/laravel_core/storage/logs',
];
foreach ($dirs as $d) {
    if (!is_dir($d)) {
        @mkdir($d, 0777, true);
    }
}

// 3. Register Composer Autoloader
if (file_exists(__DIR__ . '/laravel_core/vendor/autoload.php')) {
    require __DIR__ . '/laravel_core/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
} else {
    die("<h3 style='color:red;'>Error: File vendor/autoload.php tidak ditemukan!</h3>");
}

// 4. Dummy class untuk Testing Provider (karena testing tidak dipakai di server hosting)
if (!class_exists('Illuminate\Testing\ParallelTestingServiceProvider')) {
    eval('namespace Illuminate\Testing; class ParallelTestingServiceProvider extends \Illuminate\Support\ServiceProvider { public function register(): void {} public function boot(): void {} }');
}

// 5. Bootstrap Laravel
if (file_exists(__DIR__ . '/laravel_core/bootstrap/app.php')) {
    /** @var Application $app */
    $app = require_once __DIR__ . '/laravel_core/bootstrap/app.php';
} elseif (file_exists(__DIR__ . '/bootstrap/app.php')) {
    /** @var Application $app */
    $app = require_once __DIR__ . '/bootstrap/app.php';
} else {
    die("<h3 style='color:red;'>Error: File bootstrap/app.php tidak ditemukan!</h3>");
}

// 6. Pastikan public path mengarah ke /htdocs
$app->usePublicPath(__DIR__);

// 7. Muat Environment & Konfigurasi terlebih dahulu
(new \Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables)->bootstrap($app);
(new \Illuminate\Foundation\Bootstrap\LoadConfiguration)->bootstrap($app);

// 8. Daftarkan Service Provider Inti secara eksplisit agar modul tidak pernah hilang
$providers = [
    \Illuminate\Events\EventServiceProvider::class,
    \Illuminate\Log\LogServiceProvider::class,
    \Illuminate\Routing\RoutingServiceProvider::class,
    \Illuminate\Filesystem\FilesystemServiceProvider::class,
    \Illuminate\View\ViewServiceProvider::class,
    \Illuminate\Database\DatabaseServiceProvider::class,
    \Illuminate\Session\SessionServiceProvider::class,
    \Illuminate\Cookie\CookieServiceProvider::class,
    \Illuminate\Encryption\EncryptionServiceProvider::class,
    \Illuminate\Auth\AuthServiceProvider::class,
    \Illuminate\Validation\ValidationServiceProvider::class,
    \Illuminate\Translation\TranslationServiceProvider::class,
    \Illuminate\Pagination\PaginationServiceProvider::class,
];
foreach ($providers as $provider) {
    $app->register($provider);
}

if (class_exists(\App\Providers\AppServiceProvider::class)) {
    $app->register(\App\Providers\AppServiceProvider::class);
}

// 9. Handler Khusus untuk membongkar akar error sebenarnya
class DirectExceptionHandler implements \Illuminate\Contracts\Debug\ExceptionHandler
{
    public function report(\Throwable $e) {}
    public function shouldReport(\Throwable $e) { return true; }
    public function render($request, \Throwable $e) {
        $root = $e;
        while ($root->getPrevious()) {
            $root = $root->getPrevious();
        }

        echo "<div style='font-family:Segoe UI,Tahoma,sans-serif; padding:25px; background:#fff1f2; border:3px solid #e11d48; border-radius:10px; margin:25px; max-width:950px;'>";
        echo "<h2 style='color:#be123c; margin-top:0;'>⚠️ Detail Error Sebenarnya:</h2>";
        echo "<p style='font-size:16px;'><b>Pesan:</b> <span style='color:#e11d48; font-weight:bold;'>" . htmlspecialchars($root->getMessage()) . "</span></p>";
        echo "<p style='font-size:14px; color:#475569;'><b>File:</b> <code>" . htmlspecialchars($root->getFile()) . "</code> (Baris: " . $root->getLine() . ")</p>";
        echo "<p style='font-size:13px; color:#64748b;'><b>Tipe:</b> " . get_class($root) . "</p>";
        echo "<details open style='margin-top:15px;'><summary style='font-weight:bold; cursor:pointer;'>Rincian Pelacakan (Trace):</summary>";
        echo "<pre style='background:#ffffff; color:#0f172a; padding:15px; border-radius:6px; overflow:auto; max-height:350px; font-size:12px; border:1px solid #cbd5e1; margin-top:10px;'>" . htmlspecialchars($root->getTraceAsString()) . "</pre></details>";
        echo "</div>";
        exit;
    }
    public function renderForConsole($output, \Throwable $e) {}
}
$app->instance(\Illuminate\Contracts\Debug\ExceptionHandler::class, new DirectExceptionHandler);

// 10. Jalankan Aplikasi Laravel
try {
    $kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
    $response = $kernel->handle(
        $request = Request::capture()
    );
    $response->send();
    $kernel->terminate($request, $response);
} catch (\Throwable $e) {
    (new DirectExceptionHandler)->render(Request::capture(), $e);
}
