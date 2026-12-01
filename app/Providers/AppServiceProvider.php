<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Paksa HTTPS di lingkungan non-lokal / reverse proxy cloud hosting (Render, Railway, Fly.io, Cloudflare, VPS)
        if (
            !app()->isLocal() ||
            config('app.env') === 'production' ||
            env('APP_ENV') === 'production' ||
            request()->header('x-forwarded-proto') === 'https' ||
            request()->isSecure() ||
            str_contains(request()->header('host', ''), 'railway.app') ||
            str_contains(request()->header('host', ''), 'onrender.com')
        ) {
            URL::forceScheme('https');
        }

        // Auto-bersihkan cache Blade views jika ada file view yang baru di-deploy (mengatasi clock skew FTP)
        try {
            $viewsDir = resource_path('views/admin');
            $cacheDir = storage_path('framework/views');
            $markerFile = $cacheDir . '/.view_sync_hash';
            if (is_dir($viewsDir) && is_dir($cacheDir)) {
                $sigParts = [];
                foreach (['preview_peta.blade.php', 'kelola_gis.blade.php', 'layout.blade.php', 'dashboard.blade.php'] as $vf) {
                    $vp = $viewsDir . '/' . $vf;
                    if (file_exists($vp)) {
                        $sigParts[] = $vf . ':' . filesize($vp) . ':' . filemtime($vp);
                    }
                }
                $currentHash = md5(implode('|', $sigParts));
                $savedHash = file_exists($markerFile) ? @file_get_contents($markerFile) : '';
                if ($currentHash !== $savedHash) {
                    foreach (glob($cacheDir . '/*.php') ?: [] as $cachedPhp) {
                        @unlink($cachedPhp);
                    }
                    @file_put_contents($markerFile, $currentHash);
                }
            }
        } catch (\Throwable $e) {
            // Abaikan jika permission terbatas
        }
    }
}
