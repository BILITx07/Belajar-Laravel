<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// 1. Pastikan composer.json ada di dalam laravel_core
$composerFile = __DIR__ . '/laravel_core/composer.json';
if (!file_exists($composerFile)) {
    @file_put_contents($composerFile, '{"name":"laravel/laravel","autoload":{"psr-4":{"App\\\\":"app/"}},"extra":{"laravel":{"dont-discover":[]}}}');
}

// 2. Pastikan ViewErrorBag dimuat secara langsung agar Blade tidak crash
$vebCache = __DIR__ . '/laravel_core/bootstrap/cache/ViewErrorBag.php';
if (!file_exists($vebCache)) {
    @file_put_contents($vebCache, '<?php namespace Illuminate\Support; use Countable, Stringable; if (!class_exists(\'Illuminate\Support\ViewErrorBag\')) { class ViewErrorBag implements Countable, Stringable { protected $bags = []; public function hasBag($key = \'default\') { return isset($this->bags[$key]); } public function getBag($key) { return $this->bags[$key] ?? (class_exists(\'Illuminate\Support\MessageBag\') ? new MessageBag : $this); } public function getBags() { return $this->bags; } public function put($key, $bag) { $this->bags[$key] = $bag; return $this; } public function any() { return $this->count() > 0; } public function count(): int { return 0; } public function __call($method, $parameters) { return \'\'; } public function __get($key) { return $this->getBag($key); } public function __set($key, $value) { $this->put($key, $value); } public function __toString() { return \'\'; } } }');
}
if (file_exists($vebCache)) {
    require_once $vebCache;
}

// 3. Register Composer Autoloader
if (file_exists(__DIR__ . '/laravel_core/vendor/autoload.php')) {
    require __DIR__ . '/laravel_core/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
} else {
    die("<h3 style='color:red;'>Error: File vendor/autoload.php tidak ditemukan!</h3>");
}

// 4. Pengaman untuk Testing Provider (karena testing tidak ada di hosting)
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

// 7. Jalankan Aplikasi Laravel
$app->handleRequest(Request::capture());
