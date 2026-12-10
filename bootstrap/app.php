<?php

use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsureMerchantVerified;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'webhooks/*',
            'api/webhooks/*',
        ]);

        $middleware->alias([
            'role' => CheckRole::class,
            'merchant.verified' => EnsureMerchantVerified::class,
        ]);

        // Browser tidak menyimpan salinan halaman, supaya tombol Back setelah Keluar tidak menampilkan data akun.
        $middleware->web(append: ['cache.headers:no_store;private']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Token CSRF basi (tombol Back/tab lama setelah login atau logout): request tetap ditolak,
        // pengguna diarahkan ke login. Guest middleware meneruskan yang masih masuk ke dashboard.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            return redirect()->route('login')
                ->with('status', 'Halaman sudah kedaluwarsa. Silakan ulangi.');
        });
    })->create();
