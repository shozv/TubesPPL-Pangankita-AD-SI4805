<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Category;
use App\Models\DiscountRule;
use App\Models\Merchant;
use App\Models\Notification;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data demo opsional. TIDAK dijalankan otomatis oleh DatabaseSeeder.
 * Pakai kalau butuh isi tampilan untuk demo/uji halaman:
 *   php artisan db:seed --class=DemoSeeder
 * Aman dijalankan berulang (memakai firstOrCreate).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $merchantUser = User::firstOrCreate(
            ['email' => 'merchant@pangankita.test'],
            ['name' => 'Ahmad Arif Fadhil', 'password' => 'password', 'role' => User::ROLE_MERCHANT, 'phone' => '081200000001']
        );

        $merchant = Merchant::firstOrCreate(
            ['user_id' => $merchantUser->id],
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
                'legal_doc_path' => 'legal/bakery-aneka-roti.pdf',
                'verification_status' => Merchant::STATUS_VERIFIED,
                'verified_at' => Carbon::now(),
            ]
        );

        $categoryNames = ['Bakery', 'Dairy', 'Minuman', 'Bahan Kering', 'Sayur & Segar'];
        $categories = [];
        foreach ($categoryNames as $name) {
            $categories[$name] = Category::firstOrCreate(['name' => $name]);
        }

        $productRows = [
            ['Roti Tawar Gandum', 'Bakery', 'pcs', 0.400],
            ['Yogurt Plain', 'Dairy', 'cup', 0.200],
            ['Keju Slice', 'Dairy', 'pack', 0.250],
            ['Susu UHT 1 Liter', 'Minuman', 'liter', 1.000],
        ];

        $products = [];
        foreach ($productRows as [$name, $category, $unit, $weight]) {
            $products[$name] = Product::firstOrCreate(
                ['merchant_id' => $merchant->id, 'name' => $name],
                ['category_id' => $categories[$category]->id, 'unit' => $unit, 'weight_kg_per_unit' => $weight]
            );
        }

        foreach ([[4, 7, 25], [2, 3, 50], [1, 1, 70]] as [$min, $max, $pct]) {
            DiscountRule::firstOrCreate(
                ['merchant_id' => $merchant->id, 'min_days' => $min, 'max_days' => $max],
                ['discount_pct' => $pct, 'min_price_floor' => 1000, 'is_active' => true]
            );
        }

        $batchRows = [
            ['Roti Tawar Gandum', 'L-231', 40, 8000, 15000, 1],
            ['Yogurt Plain', 'L-118', 18, 6000, 12000, 3],
            ['Keju Slice', 'L-054', 22, 25000, 42000, 6],
            ['Susu UHT 1 Liter', 'L-077', 60, 14000, 21000, 7],
        ];

        foreach ($batchRows as [$productName, $lot, $qty, $cost, $normal, $daysLeft]) {
            $discountPct = match (true) {
                $daysLeft <= 1 => 70,
                $daysLeft <= 3 => 50,
                $daysLeft <= 7 => 25,
                default => 0,
            };

            $batch = Batch::firstOrCreate(
                ['product_id' => $products[$productName]->id, 'lot_number' => $lot],
                [
                    'qty_available' => $qty,
                    'cost_price' => $cost,
                    'normal_price' => $normal,
                    'clearance_price' => $discountPct > 0 ? round($normal * (1 - $discountPct / 100)) : null,
                    'expiry_date' => Carbon::today()->addDays($daysLeft),
                    'status' => Batch::statusFromDaysLeft($daysLeft),
                    'received_at' => Carbon::today()->subDays(3),
                ]
            );

            if ($daysLeft <= 7) {
                Notification::firstOrCreate(
                    ['user_id' => $merchantUser->id, 'batch_id' => $batch->id],
                    [
                        'type' => $daysLeft <= 1 ? 'expiry_h1' : ($daysLeft <= 3 ? 'expiry_h3' : 'expiry_h7'),
                        'title' => "Batch {$lot} tersisa H-{$daysLeft}",
                        'body' => "{$productName} lot {$lot} mendekati kedaluwarsa.",
                        'is_read' => false,
                    ]
                );
            }
        }

        $this->command->info('DemoSeeder selesai: 1 merchant, 4 produk, 4 batch, 3 aturan diskon.');
    }
}
