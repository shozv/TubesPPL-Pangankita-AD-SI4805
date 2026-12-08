<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Exceptions;
use Tests\TestCase;

/**
 * Pengujian Terpadu PBI-08 — Keranjang Multi-Item dan Checkout (SKF-08 & SKNF-04).
 *
 * Kriteria Penerimaan:
 * 1. Pembeli dapat menambah, mengubah jumlah, dan menghapus item keranjang.
 * 2. Keranjang berisi item dari dua merchant menghasilkan dua dokumen pesanan terpisah.
 * 3. Checkout mengunci baris batch (pessimistic locking) dan mereservasi stok tanpa overselling.
 * 4. Dokumen pesanan dibuat berstatus pending_payment dengan expires_at 15 menit.
 * 5. Snapshot unit_price dan unit_cost tersimpan di order_items.
 * 6. Jika stok tidak mencukupi atau produk kedaluwarsa, checkout dibatalkan secara aman.
 */
class CartAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private Merchant $merchantA;
    private Merchant $merchantB;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buyer = User::factory()->create(['role' => User::ROLE_BUYER]);

        $this->category = Category::firstOrCreate(['name' => 'Sayur & Buah']);

        // Merchant A
        $userA = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $this->merchantA = Merchant::create([
            'user_id'             => $userA->id,
            'store_name'          => 'Toko Berkah Sayur',
            'address'             => 'Jl. Sukajadi No. 10',
            'city'                => 'Bandung',
            'district'            => 'Sukajadi',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);

        // Merchant B
        $userB = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $this->merchantB = Merchant::create([
            'user_id'             => $userB->id,
            'store_name'          => 'Pasar Segar Dago',
            'address'             => 'Jl. Dago No. 88',
            'city'                => 'Bandung',
            'district'            => 'Coblong',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);
    }

    private function createBatch(Merchant $merchant, array $overrides = []): Batch
    {
        $product = Product::create([
            'merchant_id'        => $merchant->id,
            'category_id'        => $this->category->id,
            'name'               => $overrides['product_name'] ?? ('Produk ' . uniqid()),
            'unit'               => 'pcs',
            'weight_kg_per_unit' => 0.5,
            'is_active'          => true,
        ]);

        unset($overrides['product_name']);

        return Batch::create(array_merge([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-' . uniqid(),
            'qty_available'   => 10,
            'cost_price'      => 4000,
            'normal_price'    => 10000,
            'clearance_price' => 5000,
            'expiry_date'     => Carbon::today('Asia/Jakarta')->addDays(3),
            'status'          => Batch::STATUS_CLEARANCE,
        ], $overrides));
    }

    public function test_guest_cannot_access_cart_or_checkout(): void
    {
        $this->get('/keranjang')->assertRedirect('/login');
        $this->get('/checkout')->assertRedirect('/login');
    }

    public function test_buyer_can_view_cart_page(): void
    {
        $response = $this->actingAs($this->buyer)->get('/keranjang');
        $response->assertStatus(200);
        $response->assertSee('Keranjang Belanja');
    }

    public function test_buyer_can_add_item_to_cart(): void
    {
        $batch = $this->createBatch($this->merchantA, [
            'product_name'  => 'Roti Gandum Manis',
            'qty_available' => 5,
        ]);

        $response = $this->actingAs($this->buyer)->post("/keranjang/tambah/{$batch->id}", [
            'qty' => 2,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('cart_items', [
            'batch_id' => $batch->id,
            'qty'      => 2,
        ]);
    }

    public function test_buyer_can_update_cart_item_quantity(): void
    {
        $batch = $this->createBatch($this->merchantA, [
            'qty_available' => 10,
        ]);

        $cart = Cart::create(['user_id' => $this->buyer->id]);
        $cartItem = $cart->items()->create([
            'batch_id' => $batch->id,
            'qty'      => 2,
        ]);

        $response = $this->actingAs($this->buyer)->patch("/keranjang/{$cartItem->id}", [
            'qty' => 5,
        ]);

        $response->assertRedirect();
        $this->assertEquals(5, (float) $cartItem->fresh()->qty);
    }

    public function test_buyer_cannot_update_cart_item_beyond_stock(): void
    {
        $batch = $this->createBatch($this->merchantA, [
            'qty_available' => 4,
        ]);

        $cart = Cart::create(['user_id' => $this->buyer->id]);
        $cartItem = $cart->items()->create([
            'batch_id' => $batch->id,
            'qty'      => 2,
        ]);

        $response = $this->actingAs($this->buyer)->patch("/keranjang/{$cartItem->id}", [
            'qty' => 10, // Melebihi stok 4
        ]);

        $response->assertSessionHasErrors('qty');
        $this->assertEquals(2, (float) $cartItem->fresh()->qty);
    }

    public function test_buyer_can_delete_cart_item(): void
    {
        $batch = $this->createBatch($this->merchantA);

        $cart = Cart::create(['user_id' => $this->buyer->id]);
        $cartItem = $cart->items()->create([
            'batch_id' => $batch->id,
            'qty'      => 1,
        ]);

        $response = $this->actingAs($this->buyer)->delete("/keranjang/{$cartItem->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('cart_items', ['id' => $cartItem->id]);
    }

    public function test_checkout_splits_orders_for_different_merchants(): void
    {
        $batchA = $this->createBatch($this->merchantA, [
            'product_name'    => 'Bayam Toko A',
            'qty_available'   => 10,
            'clearance_price' => 3000,
            'cost_price'      => 2000,
        ]);

        $batchB = $this->createBatch($this->merchantB, [
            'product_name'    => 'Wortel Toko B',
            'qty_available'   => 8,
            'clearance_price' => 4000,
            'cost_price'      => 2500,
        ]);

        $cart = Cart::create(['user_id' => $this->buyer->id]);
        $cart->items()->create(['batch_id' => $batchA->id, 'qty' => 2]);
        $cart->items()->create(['batch_id' => $batchB->id, 'qty' => 3]);

        // Verifikasi halaman checkout bisa dibuka
        $viewResponse = $this->actingAs($this->buyer)->get('/checkout');
        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('Toko Berkah Sayur');
        $viewResponse->assertSee('Pasar Segar Dago');

        // Lakukan proses checkout
        $response = $this->actingAs($this->buyer)->post('/checkout', [
            'note' => 'Ambil mandiri sore hari jam 17.00',
        ]);

        $response->assertRedirect(route('orders.index', ['tab' => 'aktif']));

        // Memastikan terbentuk 2 dokumen order terpisah
        $orders = Order::where('user_id', $this->buyer->id)->get();
        $this->assertCount(2, $orders);

        $orderA = $orders->firstWhere('merchant_id', $this->merchantA->id);
        $orderB = $orders->firstWhere('merchant_id', $this->merchantB->id);

        $this->assertNotNull($orderA);
        $this->assertNotNull($orderB);

        // Periksa status dan timeout
        $this->assertEquals(Order::STATUS_PENDING_PAYMENT, $orderA->status);
        $this->assertEquals('pickup', $orderA->pickup_method);
        $this->assertEquals(1000, (float) $orderA->service_fee);
        $this->assertEquals('Ambil mandiri sore hari jam 17.00', $orderA->note);
        $this->assertNotNull($orderA->expires_at);

        // Periksa snapshot harga
        $this->assertCount(1, $orderA->items);
        $this->assertEquals(2, (float) $orderA->items->first()->qty);
        $this->assertEquals(3000, (float) $orderA->items->first()->unit_price);
        $this->assertEquals(2000, (float) $orderA->items->first()->unit_cost);

        $this->assertCount(1, $orderB->items);
        $this->assertEquals(3, (float) $orderB->items->first()->qty);
        $this->assertEquals(4000, (float) $orderB->items->first()->unit_price);
        $this->assertEquals(2500, (float) $orderB->items->first()->unit_cost);

        // Pastikan keranjang belanja sudah bersih
        $this->assertCount(0, $cart->fresh()->items);
    }

    public function test_checkout_reserves_stock_and_prevents_overselling(): void
    {
        $batch = $this->createBatch($this->merchantA, [
            'qty_available' => 5,
        ]);

        $cart = Cart::create(['user_id' => $this->buyer->id]);
        $cart->items()->create(['batch_id' => $batch->id, 'qty' => 5]);

        $this->actingAs($this->buyer)->post('/checkout');

        $freshBatch = $batch->fresh();
        // Stok berkurang menjadi 0 dan status otomatis 'sold'
        $this->assertEquals(0, (float) $freshBatch->qty_available);
        $this->assertEquals(Batch::STATUS_SOLD, $freshBatch->status);
    }

    public function test_checkout_fails_and_rolls_back_if_stock_is_insufficient(): void
    {
        $batch = $this->createBatch($this->merchantA, [
            'qty_available' => 2,
        ]);

        $cart = Cart::create(['user_id' => $this->buyer->id]);
        $cart->items()->create(['batch_id' => $batch->id, 'qty' => 5]); // Permintaan melebihi stok

        $response = $this->actingAs($this->buyer)->post('/checkout');

        $response->assertRedirect(route('cart.index'));
        $response->assertSessionHas('error');

        // Pastikan tidak ada order yang terbuat
        $this->assertDatabaseCount('orders', 0);
        // Pastikan kuota stok batch tidak berkurang
        $this->assertEquals(2, (float) $batch->fresh()->qty_available);
    }

    public function test_checkout_fails_if_batch_has_expired_zero_tolerance(): void
    {
        $batch = $this->createBatch($this->merchantA, [
            'expiry_date' => Carbon::today('Asia/Jakarta')->subDay(),
            'status'      => Batch::STATUS_EXPIRED,
        ]);

        $cart = Cart::create(['user_id' => $this->buyer->id]);
        $cart->items()->create(['batch_id' => $batch->id, 'qty' => 1]);

        $response = $this->actingAs($this->buyer)->post('/checkout');

        $response->assertRedirect(route('cart.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_page_total_matches_billed_orders_for_two_stores(): void
    {
        $batchA = $this->createBatch($this->merchantA, ['clearance_price' => 3000]);
        $batchB = $this->createBatch($this->merchantB, ['clearance_price' => 4000]);

        $cart = Cart::create(['user_id' => $this->buyer->id]);
        $cart->items()->create(['batch_id' => $batchA->id, 'qty' => 2]);
        $cart->items()->create(['batch_id' => $batchB->id, 'qty' => 1]);

        // Subtotal 10.000 ditambah biaya layanan dua pesanan (satu pesanan per toko).
        $expectedTotal = 10000 + 2 * CheckoutService::SERVICE_FEE;

        $this->actingAs($this->buyer)->get('/checkout')
            ->assertViewHas('serviceFee', 2 * CheckoutService::SERVICE_FEE)
            ->assertViewHas('total', $expectedTotal);

        $this->actingAs($this->buyer)->post('/checkout');

        $billed = Order::with('items')->where('user_id', $this->buyer->id)->get()
            ->sum(fn (Order $order) => $order->totalAmount());
        $this->assertEquals($expectedTotal, $billed);
    }

    public function test_checkout_rejects_batch_that_left_clearance_after_added_to_cart(): void
    {
        $batch = $this->createBatch($this->merchantA);

        $cart = Cart::create(['user_id' => $this->buyer->id]);
        $cart->items()->create(['batch_id' => $batch->id, 'qty' => 1]);

        // Setelah masuk keranjang, batch keluar dari program clearance (mis. tanggal kedaluwarsa diubah merchant).
        Batch::whereKey($batch->id)->update(['status' => Batch::STATUS_NORMAL, 'clearance_price' => null]);

        $this->actingAs($this->buyer)->post('/checkout')
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error', fn ($message) => str_contains($message, 'Pangan Clearance'));

        $this->assertDatabaseCount('orders', 0);
        $this->assertEquals(10, (float) $batch->fresh()->qty_available);
    }

    public function test_unexpected_checkout_error_is_reported_and_not_shown_to_buyer(): void
    {
        Exceptions::fake();
        $this->mock(CheckoutService::class, function ($mock) {
            $mock->shouldReceive('processCheckout')
                ->andThrow(new \RuntimeException('SQLSTATE[40001]: Deadlock found (SQL: select * from `batches` for update)'));
        });

        $this->actingAs($this->buyer)->post('/checkout')
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error', 'Checkout gagal diproses. Silakan coba lagi.');

        Exceptions::assertReported(\RuntimeException::class);
    }

    public function test_buyer_cannot_change_or_remove_another_buyers_cart_item(): void
    {
        $batch = $this->createBatch($this->merchantA);
        $otherBuyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $cartItem = Cart::create(['user_id' => $otherBuyer->id])->items()->create([
            'batch_id' => $batch->id,
            'qty'      => 1,
        ]);

        $this->actingAs($this->buyer)->patch("/keranjang/{$cartItem->id}", ['qty' => 3])->assertForbidden();
        $this->actingAs($this->buyer)->delete("/keranjang/{$cartItem->id}")->assertForbidden();

        $this->assertEquals(1, (float) $cartItem->fresh()->qty);
    }

    public function test_merchant_cannot_use_cart_or_checkout(): void
    {
        $batch = $this->createBatch($this->merchantA);
        $merchantUser = User::find($this->merchantA->user_id);

        // Termasuk membeli stok tokonya sendiri (F-11).
        $this->actingAs($merchantUser)->post("/keranjang/tambah/{$batch->id}", ['qty' => 1])->assertForbidden();
        $this->actingAs($merchantUser)->get('/checkout')->assertForbidden();

        $this->assertDatabaseCount('cart_items', 0);
    }
}
