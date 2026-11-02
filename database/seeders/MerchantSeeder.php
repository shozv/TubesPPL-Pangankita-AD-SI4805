<?php

namespace Database\Seeders;

use App\Models\Merchant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Profil toko untuk akun merchant. Tanpa baris di tabel merchants,
 * menu Inventaris tidak bisa dibuka sama sekali.
 *
 * Satu akun sengaja dibiarkan pending supaya jalur penolakan akses
 * (merchant belum terverifikasi) bisa diuji tanpa mengubah data.
 * Tidak membuat produk maupun batch.
 */
class MerchantSeeder extends Seeder
{
    public function run(): void
    {
        $verified = User::where('email', 'merchant@pangankita.test')->first();
        $pending = User::where('email', 'pending@pangankita.test')->first();

        if ($verified) {
            Merchant::firstOrCreate(
                ['user_id' => $verified->id],
                [
                    'store_name' => 'Bakery Aneka Roti',
                    'business_category' => 'Bakery',
                    'address' => 'Jl. Cendana No. 12',
                    'city' => 'Bandung',
                    'district' => 'Coblong',
                    'latitude' => -6.8957000,
                    'longitude' => 107.6191000,
                    'phone' => '081200000001',
                    'operating_hours' => '08.00-21.00',
                    'verification_status' => Merchant::STATUS_VERIFIED,
                    'verified_at' => Carbon::now(),
                ]
            );
        }

        if ($pending) {
            Merchant::firstOrCreate(
                ['user_id' => $pending->id],
                [
                    'store_name' => 'Frozen Food Makmur',
                    'business_category' => 'Bahan Kering',
                    'address' => 'Jl. Melati No. 3',
                    'city' => 'Bandung',
                    'district' => 'Sukajadi',
                    'phone' => '081200000002',
                    'operating_hours' => '09.00-20.00',
                    'verification_status' => Merchant::STATUS_PENDING,
                ]
            );
        }
    }
}
