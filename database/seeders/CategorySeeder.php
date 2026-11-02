<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Data referensi master kategori. Bukan data demo: form produk butuh kategori,
 * jadi 5 baris ini wajib ada supaya merchant bisa membuat produk pertama.
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = ['Bakery', 'Dairy', 'Minuman', 'Bahan Kering', 'Sayur & Segar'];

        foreach ($categories as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}
