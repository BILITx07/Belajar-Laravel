<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// 1. Pastikan folder bootstrap/cache dan storage ada dan writable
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

// 2. Siapkan file manifest awal jika belum ada agar Laravel tidak gagal saat bootstrapping
$packagesFile = __DIR__ . '/laravel_core/bootstrap/cache/packages.php';
if (!file_exists($packagesFile)) {
    @file_put_contents($packagesFile, '<?php return array (
  \'laravel/pail\' => array (\'providers\' => array (0 => \'Laravel\\\\Pail\\\\PailServiceProvider\',),),
  \'laravel/sail\' => array (\'providers\' => array (0 => \'Laravel\\\\Sail\\\\SailServiceProvider\',),),
  \'laravel/tinker\' => array (\'providers\' => array (0 => \'Laravel\\\\Tinker\\\\TinkerServiceProvider\',),),
  \'milon/barcode\' => array (\'aliases\' => array (\'DNS1D\' => \'Milon\\\\Barcode\\\\Facades\\\\DNS1DFacade\', \'DNS2D\' => \'Milon\\\\Barcode\\\\Facades\\\\DNS2DFacade\',), \'providers\' => array (0 => \'Milon\\\\Barcode\\\\BarcodeServiceProvider\',),),
  \'nesbot/carbon\' => array (\'providers\' => array (0 => \'Carbon\\\\Laravel\\\\ServiceProvider\',),),
  \'nunomaduro/collision\' => array (\'providers\' => array (0 => \'NunoMaduro\\\\Collision\\\\Adapters\\\\Laravel\\\\CollisionServiceProvider\',),),
  \'nunomaduro/termwind\' => array (\'providers\' => array (0 => \'Termwind\\\\Laravel\\\\TermwindServiceProvider\',),),
);');
}

// 3. Register Composer Autoloader
if (file_exists(__DIR__ . '/laravel_core/vendor/autoload.php')) {
    require __DIR__ . '/laravel_core/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
} else {
    die("<h3 style='color:red;'>Error: File vendor/autoload.php tidak ditemukan!</h3>");
}

// 4. Bootstrap Laravel
if (file_exists(__DIR__ . '/laravel_core/bootstrap/app.php')) {
    /** @var Application $app */
    $app = require_once __DIR__ . '/laravel_core/bootstrap/app.php';
} elseif (file_exists(__DIR__ . '/bootstrap/app.php')) {
    /** @var Application $app */
    $app = require_once __DIR__ . '/bootstrap/app.php';
} else {
    die("<h3 style='color:red;'>Error: File bootstrap/app.php tidak ditemukan!</h3>");
}

// 5. Pastikan public path mengarah ke /htdocs
$app->usePublicPath(__DIR__);

// 6. Jalankan Aplikasi Laravel
try {
    $app->handleRequest(Request::capture());
} catch (\Throwable $e) {
    // Cari akar error utama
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
