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
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'menu.access' => \App\Http\Middleware\EnsureMenuAccess::class,
        ]);

        // Sebarkan kos aktif + daftar kos milik owner ke seluruh view (sidebar/switcher).
        $middleware->web(append: [
            \App\Http\Middleware\ShareKosContext::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Halaman kedaluwarsa. Muat ulang lalu coba lagi.'], 419);
            }

            // Aktivasi (langkah 2): kembalikan pendaftar ke halaman kode dengan email yang sama
            // agar ia tinggal memasukkan kode lagi tanpa mengulang langkah 1.
            if ($request->isMethod('post') && $request->is('register') && $request->filled('code') && $request->filled('email')) {
                return redirect()->route('register.code', ['email' => $request->input('email')])
                    ->with('status', 'Sesi Anda telah berakhir (419) sehingga halaman kedaluwarsa. Silakan masuk kembali dan masukkan kode unik Anda.');
            }

            return redirect()->back()
                ->with('status', 'Halaman kedaluwarsa (419). Silakan muat ulang halaman lalu coba lagi.');
        });
    })->create();
