<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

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
        // Daftarkan fungsi trigonometri pada SQLite untuk kompatibilitas rumus Haversine saat pengujian (Feature Test)
        if (\Illuminate\Support\Facades\DB::connection()->getDriverName() === 'sqlite') {
            try {
                /** @var \PDO $pdo */
                $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
                $pdo->sqliteCreateFunction('radians', fn ($deg) => deg2rad((float) $deg), 1);
                $pdo->sqliteCreateFunction('acos', fn ($val) => acos(max(-1.0, min(1.0, (float) $val))), 1);
                $pdo->sqliteCreateFunction('cos', fn ($val) => cos((float) $val), 1);
                $pdo->sqliteCreateFunction('sin', fn ($val) => sin((float) $val), 1);
            } catch (\Throwable $e) {
                // Abaikan jika koneksi belum aktif saat bootstrap awal
            }
        }
    }
}
