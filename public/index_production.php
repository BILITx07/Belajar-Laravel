<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// 1. Pastikan folder sistem ada dan memiliki izin penuh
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

// 2. Self-healing bootstrap/providers.php (HANYA AppServiceProvider agar tidak terjadi mismatch 51 vs 31)
$providersFile = __DIR__ . '/laravel_core/bootstrap/providers.php';
@file_put_contents($providersFile, "<?php\n\nreturn [\n    App\\Providers\\AppServiceProvider::class,\n];\n");

// 3. Self-healing bootstrap/app.php
$appFile = __DIR__ . '/laravel_core/bootstrap/app.php';
$cleanAppContent = <<<'PHP'
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'role' => \App\Http\Middleware\CekRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Exception handling
    })->create();
PHP;
@file_put_contents($appFile, $cleanAppContent);

// 4. Siapkan file manifest awal (packages.php dan services.php) yang sinkron 100%
$cacheDir = __DIR__ . '/laravel_core/bootstrap/cache';
$packagesFile = $cacheDir . '/packages.php';
$servicesFile = $cacheDir . '/services.php';

@file_put_contents($packagesFile, '<?php return array (
  \'laravel/pail\' => array (\'providers\' => array (0 => \'Laravel\\\\Pail\\\\PailServiceProvider\',),),
  \'laravel/sail\' => array (\'providers\' => array (0 => \'Laravel\\\\Sail\\\\SailServiceProvider\',),),
  \'laravel/tinker\' => array (\'providers\' => array (0 => \'Laravel\\\\Tinker\\\\TinkerServiceProvider\',),),
  \'milon/barcode\' => array (\'aliases\' => array (\'DNS1D\' => \'Milon\\\\Barcode\\\\Facades\\\\DNS1DFacade\', \'DNS2D\' => \'Milon\\\\Barcode\\\\Facades\\\\DNS2DFacade\',), \'providers\' => array (0 => \'Milon\\\\Barcode\\\\BarcodeServiceProvider\',),),
  \'nesbot/carbon\' => array (\'providers\' => array (0 => \'Carbon\\\\Laravel\\\\ServiceProvider\',),),
  \'nunomaduro/collision\' => array (\'providers\' => array (0 => \'NunoMaduro\\\\Collision\\\\Adapters\\\\Laravel\\\\CollisionServiceProvider\',),),
  \'nunomaduro/termwind\' => array (\'providers\' => array (0 => \'Termwind\\\\Laravel\\\\TermwindServiceProvider\',),),
);');

$gzServices = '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';
@file_put_contents($servicesFile, @gzuncompress(base64_decode($gzServices)));

// 5. Register Composer Autoloader
if (file_exists(__DIR__ . '/laravel_core/vendor/autoload.php')) {
    require __DIR__ . '/laravel_core/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
} else {
    die("<h3 style='color:red;'>Error: File vendor/autoload.php tidak ditemukan!</h3>");
}

// 6. Bootstrap Laravel
if (file_exists(__DIR__ . '/laravel_core/bootstrap/app.php')) {
    /** @var Application $app */
    $app = require_once __DIR__ . '/laravel_core/bootstrap/app.php';
} elseif (file_exists(__DIR__ . '/bootstrap/app.php')) {
    /** @var Application $app */
    $app = require_once __DIR__ . '/bootstrap/app.php';
} else {
    die("<h3 style='color:red;'>Error: File bootstrap/app.php tidak ditemukan!</h3>");
}

// 7. Pastikan public path mengarah ke /htdocs
$app->usePublicPath(__DIR__);

// 8. Jalankan Aplikasi Laravel
try {
    $kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
    $response = $kernel->handle(
        $request = Request::capture()
    );
    $response->send();
    $kernel->terminate($request, $response);
} catch (\Throwable $e) {
    $root = $e;
    while ($root->getPrevious()) {
        $root = $root->getPrevious();
    }

    echo "<div style='font-family:Segoe UI,Tahoma,sans-serif; padding:25px; background:#fff1f2; border:2px solid #e11d48; border-radius:10px; margin:25px; max-width:900px;'>";
    echo "<h2 style='color:#be123c; margin-top:0;'>⚠️ Terjadi Error pada Laravel:</h2>";
    echo "<p style='font-size:16px;'><b>Pesan:</b> <span style='color:#e11d48; font-weight:bold;'>" . htmlspecialchars($root->getMessage()) . "</span></p>";
    echo "<p style='font-size:14px; color:#475569;'><b>File:</b> <code>" . htmlspecialchars($root->getFile()) . "</code> (Baris: " . $root->getLine() . ")</p>";
    echo "<details open style='margin-top:15px;'><summary style='font-weight:bold; cursor:pointer;'>Rincian Pelacakan (Trace):</summary>";
    echo "<pre style='background:#ffffff; color:#0f172a; padding:15px; border-radius:6px; overflow:auto; max-height:350px; font-size:12px; border:1px solid #cbd5e1; margin-top:10px;'>" . htmlspecialchars($root->getTraceAsString()) . "</pre></details>";
    echo "</div>";
}
