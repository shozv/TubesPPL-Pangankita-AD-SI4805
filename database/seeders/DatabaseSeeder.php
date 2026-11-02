<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Akun login, profil toko, dan master kategori.
        // Data produk/batch sengaja tetap kosong: itu diisi lewat fitur PBI-01.
        $this->call([
            UserSeeder::class,
            MerchantSeeder::class,
            CategorySeeder::class,
            MerchantVerificationDemoSeeder::class,
        ]);
    }
}
