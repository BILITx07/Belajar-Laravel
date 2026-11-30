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
        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
            // Jika ada query debug atau APP_DEBUG=true, tampilkan rincian error yang jelas
            if (config('app.debug', true)) {
                return response(
                    "<div style='font-family:Segoe UI,Tahoma,sans-serif; padding:25px; background:#fff1f2; border:2px solid #e11d48; border-radius:10px; margin:25px; max-width:900px;'>"
                    . "<h2 style='color:#be123c; margin-top:0;'>⚠️ Terjadi Error pada Laravel:</h2>"
                    . "<p style='font-size:16px;'><b>Pesan:</b> <span style='color:#e11d48; font-weight:bold;'>" . htmlspecialchars($e->getMessage()) . "</span></p>"
                    . "<p style='font-size:14px; color:#475569;'><b>File:</b> <code>" . htmlspecialchars($e->getFile()) . "</code> (Baris: " . $e->getLine() . ")</p>"
                    . "<details open style='margin-top:15px;'><summary style='font-weight:bold; cursor:pointer;'>Rincian Pelacakan (Trace):</summary>"
                    . "<pre style='background:#ffffff; color:#0f172a; padding:15px; border-radius:6px; overflow:auto; max-height:350px; font-size:12px; border:1px solid #cbd5e1; margin-top:10px;'>" . htmlspecialchars($e->getTraceAsString()) . "</pre></details>"
                    . "</div>",
                    500
                );
            }
        });
    })->create();
