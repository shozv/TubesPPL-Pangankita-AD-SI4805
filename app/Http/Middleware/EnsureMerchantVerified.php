<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * PBI-13 — fitur penjualan (produk, inventaris, aturan diskon) hanya untuk merchant
 * yang tokonya sudah diverifikasi Admin. Rute yang dibutuhkan merchant pending/rejected
 * (login, dashboard, notifikasi penolakan) sengaja tidak diberi middleware ini.
 */
class EnsureMerchantVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $merchant = $request->user()?->merchant;

        abort_if($merchant === null, 403, 'Akun ini belum punya profil toko. Hubungi admin.');

        abort_unless(
            $merchant->isVerified(),
            403,
            'Toko ini belum diverifikasi admin, jadi menu penjualan masih terkunci.'
        );

        return $next($request);
    }
}
