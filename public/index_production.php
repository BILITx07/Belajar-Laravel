<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// 1. Register Composer Autoloader
if (file_exists(__DIR__ . '/laravel_core/vendor/autoload.php')) {
    require __DIR__ . '/laravel_core/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
} else {
    die("<h3 style='color:red;'>Error: File vendor/autoload.php tidak ditemukan!</h3>");
}

// 2. Pengaman untuk Testing Provider (karena testing tidak ada di hosting)
if (!class_exists('Illuminate\Testing\ParallelTestingServiceProvider')) {
    eval('namespace Illuminate\Testing; class ParallelTestingServiceProvider extends \Illuminate\Support\ServiceProvider { public function register(): void {} public function boot(): void {} }');
}

// 3. Bootstrap Laravel
if (file_exists(__DIR__ . '/laravel_core/bootstrap/app.php')) {
    /** @var Application $app */
    $app = require_once __DIR__ . '/laravel_core/bootstrap/app.php';
} elseif (file_exists(__DIR__ . '/bootstrap/app.php')) {
    /** @var Application $app */
    $app = require_once __DIR__ . '/bootstrap/app.php';
} else {
    die("<h3 style='color:red;'>Error: File bootstrap/app.php tidak ditemukan!</h3>");
}

// 4. Pastikan public path mengarah ke /htdocs
$app->usePublicPath(__DIR__);

// 5. Jalankan Aplikasi Laravel
$app->handleRequest(Request::capture());
