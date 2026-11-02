<?php

namespace Database\Seeders;

use App\Models\Merchant;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * PBI-13 — data demo antrean verifikasi: dua merchant pending tambahan dan satu ditolak,
 * supaya halaman admin tidak kosong saat didemokan. Berkas dokumen tidak dibuat di sini;
 * untuk mendemokan tombol "Buka", daftar lewat /daftar-merchant.
 */
class MerchantVerificationDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@pangankita.test')->first();

        $stores = [
            ['pasar@pangankita.test', 'Pemilik Pasar Segar Mandiri', 'Pasar Segar Mandiri', 'Toko kelontong', 'Jl. Cihampelas No. 88', 'Cimahi', 'Cimahi Tengah', Merchant::STATUS_PENDING, null],
            ['sembako@pangankita.test', 'Pemilik Warung Sembako Sejahtera', 'Warung Sembako Sejahtera', 'Toko kelontong', 'Jl. Antapani No. 7', 'Bandung', 'Antapani', Merchant::STATUS_REJECTED, 'Dokumen NIB tidak terbaca jelas, mohon unggah ulang.'],
        ];

        foreach ($stores as [$email, $owner, $store, $category, $address, $city, $district, $status, $reason]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                ['name' => $owner, 'password' => 'password', 'role' => User::ROLE_MERCHANT]
            );

            Merchant::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'store_name' => $store,
                    'business_category' => $category,
                    'address' => $address,
                    'city' => $city,
                    'district' => $district,
                    'verification_status' => $status,
                    'rejection_reason' => $reason,
                    'verified_by' => $reason ? $admin?->id : null,
                ]
            );
        }
    }
}
