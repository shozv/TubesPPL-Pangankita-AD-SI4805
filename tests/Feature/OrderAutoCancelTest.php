<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\DiscountEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Pengujian Terpadu PBI-11 — Auto-Cancel Timeout Pesanan (SKF-11 & UC-11).
 *
 * Kriteria Penerimaan:
 * 1. Order pending_payment melewati batas 15–30 menit (expires_at) berubah otomatis menjadi cancelled.
 * 2. Jumlah stok yang sempat direservasi kembali ke batch dan tampil di katalog clearance.
 * 3. Pesanan yang sudah paid atau completed tidak ikut dibatalkan.
 * 4. Pembeli dapat melihat status pesanan yang dibatalkan beserta alasannya.
 * 5. Notifikasi pembatalan otomatis terkirim ke pembeli.
 */
class OrderAutoCancelTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private User $merchantUser;
    private Merchant $merchant;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);

        $this->merchant = Merchant::create([
            'user_id'             => $this->merchantUser->id,
            'store_name'          => 'Toko Sayur & Buah Lestari',
            'address'             => 'Jl. Sukajadi No. 45',
            'city'                => 'Bandung',
            'district'            => 'Sukajadi',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);

        $category = Category::firstOrCreate(['name' => 'Sayur & Buah']);

        $this->product = Product::create([
            'merchant_id'        => $this->merchant->id,
            'category_id'        => $category->id,
            'name'               => 'Bayam Organik Segar',
            'unit'               => 'ikat',
            'weight_kg_per_unit' => 0.25,
            'is_active'          => true,
        ]);

        $this->buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
    }

    private function createBatch(array $overrides = []): Batch
    {
        return Batch::create(array_merge([
            'product_id'      => $this->product->id,
            'lot_number'      => 'LOT-' . uniqid(),
            'qty_available'   => 10,
            'cost_price'      => 3000,
            'normal_price'    => 6000,
            'clearance_price' => 3000, // diskon 50%
            'expiry_date'     => Carbon::today('Asia/Jakarta')->addDays(3),
            'status'          => Batch::STATUS_CLEARANCE,
        ], $overrides));
    }

    private function createOrderWithItem(Batch $batch, float $qty, string $status = Order::STATUS_PENDING_PAYMENT, ?Carbon $expiresAt = null): Order
    {
        $order = Order::create([
            'user_id'       => $this->buyer->id,
            'merchant_id'   => $this->merchant->id,
            'status'        => $status,
            'pickup_method' => 'pickup',
            'shipping_fee'  => 0,
            'service_fee'   => 1000,
            'expires_at'    => $expiresAt ?? Carbon::now('Asia/Jakarta')->subMinutes(5), // default: sudah expired
        ]);

        OrderItem::create([
            'order_id'   => $order->id,
            'batch_id'   => $batch->id,
            'qty'        => $qty,
            'unit_price' => $batch->clearance_price ?: $batch->normal_price,
            'unit_cost'  => $batch->cost_price,
        ]);

        return $order;
    }

    // ══════════════════════════════════════════════════════════════════════════
    // 1. PENGUJIAN LOGIKA SERVICE (CheckoutService::cancelExpiredOrders)
    // ══════════════════════════════════════════════════════════════════════════

    public function test_pesanan_pending_melewati_batas_waktu_otomatis_dibatalkan(): void
    {
        $batch = $this->createBatch(['qty_available' => 5]);
        $order = $this->createOrderWithItem($batch, 3, Order::STATUS_PENDING_PAYMENT, Carbon::now('Asia/Jakarta')->subMinutes(16));

        $service = app(CheckoutService::class);
        $cancelledCount = $service->cancelExpiredOrders();

        $this->assertEquals(1, $cancelledCount);

        $order->refresh();
        $this->assertEquals(Order::STATUS_CANCELLED, $order->status);
        $this->assertStringContainsString('Batas waktu pembayaran habis', $order->cancellation_reason);
    }

    public function test_kuota_stok_batch_dikembalikan_ke_katalog_setelah_pembatalan(): void
    {
        // Awal stok tersisa 4 (karena 6 unit dipesan)
        $batch = $this->createBatch(['qty_available' => 4]);
        $order = $this->createOrderWithItem($batch, 6, Order::STATUS_PENDING_PAYMENT, Carbon::now('Asia/Jakarta')->subMinutes(20));

        $service = app(CheckoutService::class);
        $service->cancelExpiredOrders();

        $batch->refresh();
        // Stok harus kembali bertambah 6 menjadi 10
        $this->assertEquals(10.0, (float) $batch->qty_available);
    }

    public function test_batch_yang_stoknya_habis_kembali_aktif_di_katalog_setelah_pembatalan(): void
    {
        // Batch habis (qty 0) sehingga status sempat menjadi 'sold'
        $batch = $this->createBatch([
            'qty_available'   => 0,
            'status'          => Batch::STATUS_SOLD,
            'clearance_price' => null,
            'expiry_date'     => Carbon::today('Asia/Jakarta')->addDays(3),
        ]);

        $order = $this->createOrderWithItem($batch, 5, Order::STATUS_PENDING_PAYMENT, Carbon::now('Asia/Jakarta')->subMinutes(15));

        $service = app(CheckoutService::class);
        $service->cancelExpiredOrders();

        $batch->refresh();
        $this->assertEquals(5.0, (float) $batch->qty_available);
        // Status harus kembali ke clearance dan harga diskon dihitung ulang
        $this->assertEquals(Batch::STATUS_CLEARANCE, $batch->status);
        $this->assertNotNull($batch->clearance_price);
    }

    public function test_zero_tolerance_batch_yang_sudah_kedaluwarsa_tetap_expired(): void
    {
        // Batch yang telah melampaui tanggal kedaluwarsa saat order dibatalkan (SKNF-07)
        $batch = $this->createBatch([
            'qty_available' => 0,
            'status'        => Batch::STATUS_SOLD,
            'expiry_date'   => Carbon::today('Asia/Jakarta')->subDay(), // kemarin
        ]);

        $order = $this->createOrderWithItem($batch, 2, Order::STATUS_PENDING_PAYMENT, Carbon::now('Asia/Jakarta')->subMinutes(30));

        $service = app(CheckoutService::class);
        $service->cancelExpiredOrders();

        $batch->refresh();
        $this->assertEquals(2.0, (float) $batch->qty_available);
        // Karena tanggal sudah lewat, zero-tolerance PBI-06 harus menandainya expired, bukan clearance
        $this->assertEquals(Batch::STATUS_EXPIRED, $batch->status);
        $this->assertNull($batch->clearance_price);
    }

    public function test_pesanan_yang_sudah_paid_atau_completed_tidak_ikut_dibatalkan(): void
    {
        $batch = $this->createBatch(['qty_available' => 10]);

        $paidOrder = $this->createOrderWithItem($batch, 2, Order::STATUS_PAID, Carbon::now('Asia/Jakarta')->subHour());
        $completedOrder = $this->createOrderWithItem($batch, 3, Order::STATUS_COMPLETED, Carbon::now('Asia/Jakarta')->subHour());

        $service = app(CheckoutService::class);
        $cancelledCount = $service->cancelExpiredOrders();

        $this->assertEquals(0, $cancelledCount);

        $paidOrder->refresh();
        $completedOrder->refresh();
        $this->assertEquals(Order::STATUS_PAID, $paidOrder->status);
        $this->assertEquals(Order::STATUS_COMPLETED, $completedOrder->status);

        // Stok tidak berubah
        $batch->refresh();
        $this->assertEquals(10.0, (float) $batch->qty_available);
    }

    public function test_pesanan_pending_yang_belum_melewati_batas_waktu_tidak_dibatalkan(): void
    {
        $batch = $this->createBatch(['qty_available' => 5]);

        // Batas waktu masih 10 menit ke depan
        $order = $this->createOrderWithItem($batch, 2, Order::STATUS_PENDING_PAYMENT, Carbon::now('Asia/Jakarta')->addMinutes(10));

        $service = app(CheckoutService::class);
        $cancelledCount = $service->cancelExpiredOrders();

        $this->assertEquals(0, $cancelledCount);

        $order->refresh();
        $this->assertEquals(Order::STATUS_PENDING_PAYMENT, $order->status);
    }

    public function test_notifikasi_pembatalan_dikirimkan_ke_pembeli(): void
    {
        $batch = $this->createBatch(['qty_available' => 5]);
        $order = $this->createOrderWithItem($batch, 1, Order::STATUS_PENDING_PAYMENT, Carbon::now('Asia/Jakarta')->subMinutes(25));

        $service = app(CheckoutService::class);
        $service->cancelExpiredOrders();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->buyer->id,
            'title'   => 'Pesanan Dibatalkan Otomatis',
        ]);

        $notification = Notification::where('user_id', $this->buyer->id)
            ->where('type', 'order_cancelled_' . $order->id)
            ->firstOrFail();
        $this->assertStringContainsString('dibatalkan otomatis oleh sistem', $notification->body);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // 2. PENGUJIAN ARTISAN COMMAND (php artisan orders:cancel-expired)
    // ══════════════════════════════════════════════════════════════════════════

    public function test_command_artisan_orders_cancel_expired_membatalkan_pesanan(): void
    {
        $batch = $this->createBatch(['qty_available' => 10]);
        $order = $this->createOrderWithItem($batch, 4, Order::STATUS_PENDING_PAYMENT, Carbon::now('Asia/Jakarta')->subMinutes(20));

        $this->artisan('orders:cancel-expired')
            ->expectsOutputToContain('Auto-Cancel Timeout Pesanan')
            ->expectsOutputToContain('Berhasil membatalkan 1 pesanan')
            ->assertExitCode(0);

        $order->refresh();
        $this->assertEquals(Order::STATUS_CANCELLED, $order->status);

        $batch->refresh();
        $this->assertEquals(14.0, (float) $batch->qty_available);
    }

    public function test_command_artisan_orders_cancel_expired_dry_run_tidak_mengubah_database(): void
    {
        $batch = $this->createBatch(['qty_available' => 10]);
        $order = $this->createOrderWithItem($batch, 4, Order::STATUS_PENDING_PAYMENT, Carbon::now('Asia/Jakarta')->subMinutes(20));

        $this->artisan('orders:cancel-expired', ['--dry-run' => true])
            ->expectsOutputToContain('DRY RUN')
            ->assertExitCode(0);

        $order->refresh();
        // Status tetap pending_payment
        $this->assertEquals(Order::STATUS_PENDING_PAYMENT, $order->status);

        $batch->refresh();
        $this->assertEquals(10.0, (float) $batch->qty_available);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // 3. PENGUJIAN WEB INTERFACE (OrderController & Mockup Pesanan Saya)
    // ══════════════════════════════════════════════════════════════════════════

    public function test_pembeli_bisa_melihat_riwayat_pesanan_dan_alasan_pembatalan(): void
    {
        $batch = $this->createBatch(['qty_available' => 10]);
        $order = $this->createOrderWithItem($batch, 2, Order::STATUS_PENDING_PAYMENT, Carbon::now('Asia/Jakarta')->subMinutes(20));

        // Jalankan pembatalan
        app(CheckoutService::class)->cancelExpiredOrders();

        $response = $this->actingAs($this->buyer)->get(route('orders.index', ['tab' => 'dibatalkan']));

        $response->assertStatus(200);
        $response->assertSee('Pesanan Saya');
        $response->assertSee('Dibatalkan');
        $response->assertSee('Batas waktu pembayaran habis');
        $response->assertSee($batch->product->name);
    }

    public function test_halaman_pesanan_otomatis_membatalkan_order_expired_saat_dibuka(): void
    {
        $batch = $this->createBatch(['qty_available' => 8]);
        // Order sudah expired tapi belum dijalankan scheduler
        $order = $this->createOrderWithItem($batch, 3, Order::STATUS_PENDING_PAYMENT, Carbon::now('Asia/Jakarta')->subMinutes(16));

        // Pembeli membuka halaman pesanan
        $response = $this->actingAs($this->buyer)->get(route('orders.index'));

        $response->assertStatus(200);

        $order->refresh();
        $this->assertEquals(Order::STATUS_CANCELLED, $order->status);

        $batch->refresh();
        $this->assertEquals(11.0, (float) $batch->qty_available);
    }

    public function test_pembeli_bisa_melihat_detail_pesanan(): void
    {
        $batch = $this->createBatch(['qty_available' => 10]);
        $order = $this->createOrderWithItem($batch, 2, Order::STATUS_CANCELLED);
        $order->update(['cancellation_reason' => 'Batas waktu pembayaran habis (Auto-cancel timeout)']);

        $response = $this->actingAs($this->buyer)->get(route('orders.show', $order));

        $response->assertStatus(200);
        $response->assertSee('Rincian Pesanan');
        $response->assertSee('Batas waktu pembayaran habis');
        $response->assertSee($this->merchant->store_name);
    }

    public function test_pembeli_lain_tidak_bisa_melihat_pesanan_orang_lain(): void
    {
        $otherBuyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $batch = $this->createBatch(['qty_available' => 10]);
        $order = $this->createOrderWithItem($batch, 1, Order::STATUS_PENDING_PAYMENT);

        $response = $this->actingAs($otherBuyer)->get(route('orders.show', $order));

        $response->assertStatus(403);
    }

    public function test_pembeli_bisa_membatalkan_pesanan_pending_secara_manual(): void
    {
        $batch = $this->createBatch(['qty_available' => 5]);
        $order = $this->createOrderWithItem($batch, 2, Order::STATUS_PENDING_PAYMENT, Carbon::now('Asia/Jakarta')->addMinutes(10));

        $response = $this->actingAs($this->buyer)->post(route('orders.cancel', $order));

        $response->assertRedirect(route('orders.index', ['tab' => 'dibatalkan']));

        $order->refresh();
        $this->assertEquals(Order::STATUS_CANCELLED, $order->status);
        $this->assertStringContainsString('Dibatalkan atas permintaan pembeli', $order->cancellation_reason);

        $batch->refresh();
        $this->assertEquals(7.0, (float) $batch->qty_available);

        $notification = Notification::where('user_id', $this->buyer->id)
            ->where('type', 'order_cancelled_' . $order->id)
            ->firstOrFail();
        $this->assertSame('Pesanan Dibatalkan', $notification->title);
        $this->assertStringContainsString('dibatalkan atas permintaan Anda', $notification->body);
        $this->assertStringNotContainsString('dibatalkan otomatis oleh sistem', $notification->body);
    }

    public function test_tampilan_pesanan_dibatalkan_pembeli_tidak_menyebut_auto_cancel_otomatis(): void
    {
        $batch = $this->createBatch(['qty_available' => 5]);
        $order = $this->createOrderWithItem($batch, 1, Order::STATUS_PENDING_PAYMENT, Carbon::now('Asia/Jakarta')->addMinutes(10));

        $this->actingAs($this->buyer)
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.index', ['tab' => 'dibatalkan']));

        $this->actingAs($this->buyer)
            ->get(route('orders.index', ['tab' => 'dibatalkan']))
            ->assertOk()
            ->assertSee(Order::REASON_BUYER_CANCELLED)
            ->assertSee('dibatalkan atas permintaan Anda')
            ->assertDontSee('secara otomatis (SKF-11)');

        $this->actingAs($this->buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee(Order::REASON_BUYER_CANCELLED)
            ->assertSee('dibatalkan atas permintaan Anda sebelum pembayaran')
            ->assertDontSee('Dibatalkan otomatis karena batas waktu bayar habis')
            ->assertDontSee('otomatis dibatalkan');
    }

    public function test_tampilan_rincian_pesanan_auto_cancel_tetap_menampilkan_keterangan_timeout(): void
    {
        $batch = $this->createBatch(['qty_available' => 5]);
        $order = $this->createOrderWithItem($batch, 1, Order::STATUS_PENDING_PAYMENT, Carbon::now('Asia/Jakarta')->subMinutes(20));

        app(CheckoutService::class)->cancelExpiredOrders();

        $this->actingAs($this->buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee(Order::REASON_AUTO_CANCEL_TIMEOUT)
            ->assertSee('Dibatalkan otomatis karena batas waktu bayar habis')
            ->assertSee('otomatis dibatalkan');
    }

    public function test_pembatalan_manual_oleh_pembeli_membersihkan_cache_katalog(): void
    {
        $batch = $this->createBatch([
            'qty_available'   => 0,
            'status'          => Batch::STATUS_SOLD,
            'clearance_price' => null,
            'expiry_date'     => Carbon::today('Asia/Jakarta')->addDays(3),
        ]);
        $order = $this->createOrderWithItem($batch, 5, Order::STATUS_PENDING_PAYMENT, Carbon::now('Asia/Jakarta')->addMinutes(10));

        // Hangatkan cache katalog saat batch masih habis (sold)
        $this->get(route('catalog.clearance'))
            ->assertOk()
            ->assertDontSee($this->product->name);

        // Pembeli membatalkan pesanan secara manual
        $this->actingAs($this->buyer)
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.index', ['tab' => 'dibatalkan']));

        // Cache katalog harus langsung bersih sehingga stok tampil kembali tanpa menunggu TTL 1 jam
        $this->get(route('catalog.clearance'))
            ->assertOk()
            ->assertSee($this->product->name);

        $batch->refresh();
        $this->assertEquals(5.0, (float) $batch->qty_available);
        $this->assertEquals(Batch::STATUS_CLEARANCE, $batch->status);
    }

    public function test_cancel_order_gagal_tidak_membersihkan_cache_katalog(): void
    {
        $batch = $this->createBatch(['qty_available' => 5]);
        $paidOrder = $this->createOrderWithItem($batch, 2, Order::STATUS_PAID, Carbon::now('Asia/Jakarta')->addMinutes(10));

        $cacheKey = DiscountEngine::CACHE_PREFIX . 'sentinel';
        Cache::tags(['clearance_catalog'])->put($cacheKey, 'masih-ada', 300);

        $cancelled = app(CheckoutService::class)->cancelOrder($paidOrder, Order::REASON_BUYER_CANCELLED, false);

        $this->assertFalse($cancelled);
        $this->assertSame('masih-ada', Cache::tags(['clearance_catalog'])->get($cacheKey));
    }

    // ══════════════════════════════════════════════════════════════════════════
    // 4. PENGUJIAN RESTORASI MULTI-ITEM PESANAN (SKF-11)
    // ══════════════════════════════════════════════════════════════════════════

    public function test_pesanan_multi_item_auto_cancel_mengembalikan_seluruh_stok_batch(): void
    {
        $batch1 = $this->createBatch(['qty_available' => 6]);
        $batch2 = $this->createBatch(['qty_available' => 3]);

        $order = Order::create([
            'user_id'       => $this->buyer->id,
            'merchant_id'   => $this->merchant->id,
            'status'        => Order::STATUS_PENDING_PAYMENT,
            'pickup_method' => 'pickup',
            'expires_at'    => Carbon::now('Asia/Jakarta')->subMinutes(16),
        ]);

        OrderItem::create([
            'order_id'   => $order->id,
            'batch_id'   => $batch1->id,
            'qty'        => 4,
            'unit_price' => $batch1->clearance_price ?: $batch1->normal_price,
            'unit_cost'  => $batch1->cost_price,
        ]);

        OrderItem::create([
            'order_id'   => $order->id,
            'batch_id'   => $batch2->id,
            'qty'        => 2,
            'unit_price' => $batch2->clearance_price ?: $batch2->normal_price,
            'unit_cost'  => $batch2->cost_price,
        ]);

        $service = app(CheckoutService::class);
        $cancelledCount = $service->cancelExpiredOrders();

        $this->assertEquals(1, $cancelledCount);

        $order->refresh();
        $this->assertEquals(Order::STATUS_CANCELLED, $order->status);

        // Stok kedua batch berhasil dipulihkan
        $batch1->refresh();
        $batch2->refresh();
        $this->assertEquals(10.0, (float) $batch1->qty_available);
        $this->assertEquals(5.0, (float) $batch2->qty_available);
    }
}
