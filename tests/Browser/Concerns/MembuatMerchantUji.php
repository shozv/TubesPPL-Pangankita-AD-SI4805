<?php

namespace Tests\Browser\Concerns;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Data uji untuk test Dusk sisi merchant. Database tidak dikosongkan, jadi tiap test
 * membuat merchant terverifikasi sendiri; menghapus user ikut menghapus toko, produk,
 * batch, dan notifikasinya (foreign key cascade).
 */
trait MembuatMerchantUji
{
    protected function buatMerchant(string $email): User
    {
        $this->hapusMerchant($email);

        $user = User::factory()->create(['email' => $email, 'role' => User::ROLE_MERCHANT]);
        Merchant::create([
            'user_id' => $user->id,
            'store_name' => 'Toko Uji Dusk',
            'address' => 'Jl. Uji 1',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => Merchant::STATUS_VERIFIED,
            'verified_at' => Carbon::now(),
        ]);

        return $user->load('merchant');
    }

    protected function buatProduk(User $merchant, string $nama): Product
    {
        return Product::create([
            'merchant_id' => $merchant->merchant->id,
            'category_id' => Category::firstOrCreate(['name' => 'Bakery'])->id,
            'name' => $nama,
            'unit' => 'pack',
            'weight_kg_per_unit' => 0.4,
        ]);
    }

    protected function buatBatch(Product $product, string $lot, int $sisaHari): Batch
    {
        return Batch::create([
            'product_id' => $product->id,
            'lot_number' => $lot,
            'qty_available' => 10,
            'cost_price' => 8000,
            'normal_price' => 12000,
            'expiry_date' => Carbon::today()->addDays($sisaHari),
            'status' => Batch::statusFromDaysLeft($sisaHari),
        ]);
    }

    protected function hapusMerchant(string $email): void
    {
        User::where('email', $email)->delete();
    }
}
