<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use Illuminate\Http\Request;

/**
 * Dasar untuk semua halaman merchant. Dua penjaga di satu tempat:
 * akun harus punya profil toko, dan tokonya harus sudah diverifikasi admin.
 * Merchant pending dapat 403 dengan pesan yang jelas, bukan halaman kosong.
 */
abstract class MerchantController extends Controller
{
    protected function currentMerchant(Request $request): Merchant
    {
        $merchant = $request->user()?->merchant;

        abort_if($merchant === null, 403, 'Akun ini belum punya profil toko. Hubungi admin.');

        abort_unless(
            $merchant->isVerified(),
            403,
            'Toko ini belum diverifikasi admin, jadi menu Inventaris masih terkunci.'
        );

        return $merchant;
    }
}
