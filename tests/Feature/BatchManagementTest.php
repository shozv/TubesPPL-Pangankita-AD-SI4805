<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * PBI-01 — Pengelolaan data batch dan masa simpan.
 * Menguji kriteria penerimaan, bukan sekadar route hidup.
 */
class BatchManagementTest extends TestCase
{
    use RefreshDatabase;

    private function merchantUser(string $status = Merchant::STATUS_VERIFIED): User
    {
        $user = User::factory()->create(['role' => User::ROLE_MERCHANT]);

        Merchant::create([
            'user_id' => $user->id,
            'store_name' => 'Toko Uji',
            'address' => 'Jl. Uji 1',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => $status,
            'verified_at' => $status === Merchant::STATUS_VERIFIED ? Carbon::now() : null,
        ]);

        return $user->fresh();
    }

    private function product(User $user): Product
    {
        $category = Category::firstOrCreate(['name' => 'Bakery']);

        return Product::create([
            'merchant_id' => $user->merchant->id,
            'category_id' => $category->id,
            'name' => 'Roti Tawar',
            'unit' => 'pack',
            'weight_kg_per_unit' => 0.4,
        ]);
    }

    private function payload(Product $product, array $override = []): array
    {
        return array_merge([
            'product_id' => $product->id,
            'lot_number' => 'LOT-001',
            'qty_available' => 10,
            'cost_price' => 8000,
            'normal_price' => 12000,
            'expiry_date' => Carbon::today()->addDays(5)->toDateString(),
        ], $override);
    }

    public function test_merchant_terverifikasi_bisa_membuka_inventaris(): void
    {
        $user = $this->merchantUser();

        $this->actingAs($user)
            ->get('/merchant/inventaris')
            ->assertOk()
            ->assertSee('Tambah batch');
    }

    public function test_merchant_belum_verifikasi_ditolak(): void
    {
        $user = $this->merchantUser(Merchant::STATUS_PENDING);

        $this->actingAs($user)
            ->get('/merchant/inventaris')
            ->assertForbidden();
    }

    public function test_batch_tersimpan_dengan_status_hasil_hitungan_sistem(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);

        $this->actingAs($user)
            ->post('/merchant/inventaris', $this->payload($product))
            ->assertRedirect('/merchant/inventaris');

        $batch = Batch::where('lot_number', 'LOT-001')->firstOrFail();

        $this->assertContains($batch->status, ['warning', 'clearance']);
        $this->assertSame(5, $batch->daysLeft());
    }

    public function test_tanggal_kedaluwarsa_lampau_ditolak(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);

        $this->actingAs($user)
            ->post('/merchant/inventaris', $this->payload($product, [
                'expiry_date' => Carbon::today()->subDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('expiry_date');

        $this->assertSame(0, Batch::count());
    }

    public function test_kuantitas_nol_atau_negatif_ditolak(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);

        foreach ([0, -3] as $qty) {
            $this->actingAs($user)
                ->post('/merchant/inventaris', $this->payload($product, ['qty_available' => $qty]))
                ->assertSessionHasErrors('qty_available');
        }

        $this->assertSame(0, Batch::count());
    }

    public function test_lot_number_duplikat_untuk_produk_sama_ditolak(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);

        $this->actingAs($user)->post('/merchant/inventaris', $this->payload($product));
        $this->actingAs($user)
            ->post('/merchant/inventaris', $this->payload($product))
            ->assertSessionHasErrors('lot_number');

        $this->assertSame(1, Batch::count());
    }

    public function test_produk_merchant_lain_tidak_bisa_dipakai(): void
    {
        $user = $this->merchantUser();
        $other = $this->merchantUser();
        $otherProduct = $this->product($other);

        $this->actingAs($user)
            ->post('/merchant/inventaris', $this->payload($otherProduct, ['lot_number' => 'LOT-X']))
            ->assertSessionHasErrors('product_id');

        $this->assertSame(0, Batch::count());
    }

    public function test_batch_terikat_pesanan_aktif_tidak_bisa_dihapus(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);
        $batch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-AKTIF',
            'qty_available' => 4,
            'cost_price' => 8000,
            'normal_price' => 12000,
            'expiry_date' => Carbon::today()->addDays(6),
            'status' => Batch::STATUS_WARNING,
        ]);

        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $order = Order::create([
            'user_id' => $buyer->id,
            'merchant_id' => $user->merchant->id,
            'status' => Order::STATUS_PAID,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'batch_id' => $batch->id,
            'qty' => 1,
            'unit_price' => 12000,
            'unit_cost' => 8000,
        ]);

        $this->actingAs($user)
            ->delete("/merchant/inventaris/{$batch->id}")
            ->assertRedirect('/merchant/inventaris')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('batches', ['id' => $batch->id]);
    }

    public function test_batch_tanpa_pesanan_bisa_dihapus(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);
        $batch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-BEBAS',
            'qty_available' => 2,
            'cost_price' => 8000,
            'normal_price' => 12000,
            'expiry_date' => Carbon::today()->addDays(9),
            'status' => Batch::STATUS_NORMAL,
        ]);

        $this->actingAs($user)
            ->delete("/merchant/inventaris/{$batch->id}")
            ->assertRedirect('/merchant/inventaris');

        $this->assertDatabaseMissing('batches', ['id' => $batch->id]);
    }

    public function test_buyer_tidak_bisa_membuka_menu_merchant(): void
    {
        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);

        $this->actingAs($buyer)
            ->get('/merchant/inventaris')
            ->assertForbidden();
    }
}
