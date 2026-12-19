<?php

namespace Tests\Feature;

use App\Exceptions\HandoverException;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\HandoverService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Pengujian Langkah 2 PBI-10 — HandoverService, Controller, dan Route Serah Terima QR/OTP.
 */
class OrderHandoverServiceAndRouteTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private User $otherBuyer;
    private User $merchantUser;
    private Merchant $merchant;
    private User $otherMerchantUser;
    private Merchant $otherMerchant;
    private Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $this->otherBuyer = User::factory()->create(['role' => User::ROLE_BUYER]);

        $this->merchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $this->merchant = Merchant::create([
            'user_id'             => $this->merchantUser->id,
            'store_name'          => 'Toko Berkah Pangan',
            'address'             => 'Jl. Asia Afrika No. 12',
            'city'                => 'Bandung',
            'district'            => 'Lengkong',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);

        $this->otherMerchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $this->otherMerchant = Merchant::create([
            'user_id'             => $this->otherMerchantUser->id,
            'store_name'          => 'Toko Tetangga',
            'address'             => 'Jl. Braga No. 99',
            'city'                => 'Bandung',
            'district'            => 'Sumur Bandung',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);

        $category = Category::firstOrCreate(['name' => 'Bakery']);
        $product = Product::create([
            'merchant_id'        => $this->merchant->id,
            'category_id'        => $category->id,
            'name'               => 'Roti Gandum Utuh',
            'unit'               => 'bungkus',
            'weight_kg_per_unit' => 0.4,
            'is_active'          => true,
        ]);

        $this->batch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'BKY-20261206-000001',
            'qty_available'   => 10,
            'cost_price'      => 10000,
            'normal_price'    => 20000,
            'clearance_price' => 12000,
            'expiry_date'     => Carbon::today('Asia/Jakarta')->addDays(2),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);
    }

    private function createOrder(array $overrides = []): Order
    {
        $order = Order::create(array_merge([
            'user_id'       => $this->buyer->id,
            'merchant_id'   => $this->merchant->id,
            'status'        => Order::STATUS_PAID,
            'pickup_method' => 'pickup',
            'shipping_fee'  => 0,
            'service_fee'   => 1000,
        ], $overrides));

        OrderItem::create([
            'order_id'   => $order->id,
            'batch_id'   => $this->batch->id,
            'qty'        => 2,
            'unit_price' => 12000,
            'unit_cost'  => 10000,
        ]);

        return $order;
    }

    // ══════════════════════════════════════════════════════════════════════════
    // 1. UNIT / SERVICE TESTS (HandoverService)
    // ══════════════════════════════════════════════════════════════════════════

    public function test_service_dapat_menerbitkan_kode_qr_dan_otp_untuk_order_paid(): void
    {
        $service = app(HandoverService::class);
        $now = Carbon::parse('2026-12-06 10:00:00', 'Asia/Jakarta');

        $qrOrder = $this->createOrder();
        $issuedQr = $service->issuePickupCode($qrOrder, Order::CODE_TYPE_QR, 24, $now);

        $this->assertSame(Order::CODE_TYPE_QR, $issuedQr->code_type);
        $this->assertStringStartsWith(HandoverService::QR_PREFIX, $issuedQr->pickup_code);
        $this->assertTrue($issuedQr->pickup_code_issued_at->equalTo($now));
        $this->assertTrue($issuedQr->pickup_code_expires_at->equalTo($now->copy()->addHours(24)));

        // Pemanggilan ulang bertipe sama bersifat idempoten jika kode masih aktif
        $sameQr = $service->issuePickupCode($issuedQr, Order::CODE_TYPE_QR, 24, $now->copy()->addMinutes(5));
        $this->assertSame($issuedQr->pickup_code, $sameQr->pickup_code);

        // Pemanggilan dengan tipe OTP menerbitkan kode OTP 6 digit baru
        $otpOrder = $this->createOrder();
        $issuedOtp = $service->issuePickupCode($otpOrder, Order::CODE_TYPE_OTP, 12, $now);

        $this->assertSame(Order::CODE_TYPE_OTP, $issuedOtp->code_type);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $issuedOtp->pickup_code);
        $this->assertTrue($issuedOtp->pickup_code_expires_at->equalTo($now->copy()->addHours(12)));
    }

    public function test_service_menolak_penerbitan_kode_jika_status_order_bukan_paid_atau_tipe_salah(): void
    {
        $service = app(HandoverService::class);

        $pendingOrder = $this->createOrder(['status' => Order::STATUS_PENDING_PAYMENT]);
        try {
            $service->issuePickupCode($pendingOrder, Order::CODE_TYPE_QR);
            $this->fail('Seharusnya menolak order pending_payment.');
        } catch (HandoverException $e) {
            $this->assertSame(HandoverException::ORDER_NOT_PAID, $e->errorCode());
        }

        $paidOrder = $this->createOrder(['status' => Order::STATUS_PAID]);
        try {
            $service->issuePickupCode($paidOrder, 'barcode');
            $this->fail('Seharusnya menolak code_type yang tidak valid.');
        } catch (HandoverException $e) {
            $this->assertSame(HandoverException::INVALID_CODE_TYPE, $e->errorCode());
        }
    }

    public function test_service_memvalidasi_dan_menyelesaikan_serah_terima_dengan_waktu_dan_verifikator(): void
    {
        $service = app(HandoverService::class);
        $issuedAt = Carbon::parse('2026-12-06 09:00:00', 'Asia/Jakarta');
        $handoverAt = Carbon::parse('2026-12-06 11:30:00', 'Asia/Jakarta');

        $order = $this->createOrder();
        $order = $service->issuePickupCode($order, Order::CODE_TYPE_OTP, 24, $issuedAt);

        $completed = $service->verifyAndComplete(
            $order->pickup_code,
            $this->merchant,
            $this->merchantUser,
            $handoverAt
        );

        $this->assertSame(Order::STATUS_COMPLETED, $completed->status);
        $this->assertTrue($completed->completed_at->equalTo($handoverAt));
        $this->assertSame($this->merchantUser->id, $completed->pickup_verified_by);
        $this->assertTrue($completed->isHandedOver());

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->buyer->id,
            'type'    => 'order_completed_' . $order->id,
        ]);
    }

    public function test_service_menolak_kode_salah_kedaluwarsa_sudah_dipakai_dan_bukan_milik_toko(): void
    {
        $service = app(HandoverService::class);
        $issuedAt = Carbon::parse('2026-12-06 08:00:00', 'Asia/Jakarta');

        $order = $service->issuePickupCode($this->createOrder(), Order::CODE_TYPE_QR, 2, $issuedAt);

        // 1. Kode salah
        try {
            $service->verifyAndComplete('PK-QR-SALAH', $this->merchant, $this->merchantUser, $issuedAt);
            $this->fail('Kode salah harus ditolak.');
        } catch (HandoverException $e) {
            $this->assertSame(HandoverException::CODE_NOT_FOUND, $e->errorCode());
        }

        // 2. Bukan milik toko tersebut
        try {
            $service->verifyAndComplete($order->pickup_code, $this->otherMerchant, $this->otherMerchantUser, $issuedAt);
            $this->fail('Kode milik toko lain harus ditolak.');
        } catch (HandoverException $e) {
            $this->assertSame(HandoverException::MERCHANT_MISMATCH, $e->errorCode());
        }

        // 3. Kedaluwarsa
        try {
            $service->verifyAndComplete($order->pickup_code, $this->merchant, $this->merchantUser, $issuedAt->copy()->addHours(3));
            $this->fail('Kode kedaluwarsa harus ditolak.');
        } catch (HandoverException $e) {
            $this->assertSame(HandoverException::CODE_EXPIRED, $e->errorCode());
        }

        // 4. Selesaikan lalu coba pakai ulang (sudah dipakai)
        $service->verifyAndComplete($order->pickup_code, $this->merchant, $this->merchantUser, $issuedAt->copy()->addHour());

        try {
            $service->verifyAndComplete($order->pickup_code, $this->merchant, $this->merchantUser, $issuedAt->copy()->addMinutes(70));
            $this->fail('Kode yang sudah dipakai harus ditolak.');
        } catch (HandoverException $e) {
            $this->assertSame(HandoverException::ALREADY_COMPLETED, $e->errorCode());
        }
    }

    // ══════════════════════════════════════════════════════════════════════════
    // 2. FEATURE / ROUTE TESTS (Buyer & Merchant Endpoints)
    // ══════════════════════════════════════════════════════════════════════════

    public function test_pembeli_dapat_menerbitkan_dan_melihat_kode_serah_terima_pesanan_paid(): void
    {
        $order = $this->createOrder(['status' => Order::STATUS_PAID]);

        $issueResponse = $this->actingAs($this->buyer)
            ->postJson(route('orders.handover.issue', $order), [
                'code_type' => Order::CODE_TYPE_OTP,
            ]);

        $issueResponse->assertOk()
            ->assertJsonPath('order_id', $order->id)
            ->assertJsonPath('code_type', Order::CODE_TYPE_OTP);

        $order->refresh();
        $this->assertMatchesRegularExpression('/^\d{6}$/', $order->pickup_code);

        $showResponse = $this->actingAs($this->buyer)
            ->getJson(route('orders.handover.show', $order));

        $showResponse->assertOk()
            ->assertJsonPath('pickup_code', $order->pickup_code)
            ->assertJsonPath('is_valid', true);
    }

    public function test_pembeli_lain_dan_order_belum_paid_tidak_bisa_mengakses_kode_serah_terima(): void
    {
        $paidOrder = app(HandoverService::class)->issuePickupCode($this->createOrder(), Order::CODE_TYPE_QR);

        $this->actingAs($this->otherBuyer)
            ->getJson(route('orders.handover.show', $paidOrder))
            ->assertForbidden();

        $this->actingAs($this->otherBuyer)
            ->postJson(route('orders.handover.issue', $paidOrder))
            ->assertForbidden();

        $pendingOrder = $this->createOrder(['status' => Order::STATUS_PENDING_PAYMENT]);

        $this->actingAs($this->buyer)
            ->getJson(route('orders.handover.show', $pendingOrder))
            ->assertStatus(422)
            ->assertJsonPath('error_code', HandoverException::ORDER_NOT_PAID);

        $this->actingAs($this->buyer)
            ->postJson(route('orders.handover.issue', $pendingOrder))
            ->assertStatus(422)
            ->assertJsonPath('error_code', HandoverException::ORDER_NOT_PAID);
    }

    public function test_merchant_terverifikasi_dapat_melihat_daftar_dan_memvalidasi_serah_terima(): void
    {
        $order = app(HandoverService::class)->issuePickupCode($this->createOrder(), Order::CODE_TYPE_QR);

        $indexResponse = $this->actingAs($this->merchantUser)
            ->getJson(route('merchant.handover.index'));

        $indexResponse->assertOk()
            ->assertJsonPath('merchant_id', $this->merchant->id)
            ->assertJsonCount(1, 'ready_orders');

        $verifyResponse = $this->actingAs($this->merchantUser)
            ->postJson(route('merchant.handover.verify'), [
                'pickup_code' => $order->pickup_code,
            ]);

        $verifyResponse->assertOk()
            ->assertJsonPath('order.status', Order::STATUS_COMPLETED)
            ->assertJsonPath('order.pickup_verified_by', $this->merchantUser->id);

        $order->refresh();
        $this->assertSame(Order::STATUS_COMPLETED, $order->status);
        $this->assertNotNull($order->completed_at);
    }

    public function test_endpoint_validasi_menangani_semua_kasus_gagal_dan_otorisasi(): void
    {
        $order = app(HandoverService::class)->issuePickupCode($this->createOrder(), Order::CODE_TYPE_OTP);

        // Pembeli tidak boleh mengakses endpoint serah terima merchant
        $this->actingAs($this->buyer)
            ->postJson(route('merchant.handover.verify'), ['pickup_code' => $order->pickup_code])
            ->assertForbidden();

        // Merchant belum diverifikasi tidak boleh mengakses
        $pendingMerchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        Merchant::create([
            'user_id'             => $pendingMerchantUser->id,
            'store_name'          => 'Toko Pending',
            'address'             => 'Jl. Dipatiukur',
            'city'                => 'Bandung',
            'district'            => 'Coblong',
            'verification_status' => Merchant::STATUS_PENDING,
        ]);

        $this->actingAs($pendingMerchantUser)
            ->postJson(route('merchant.handover.verify'), ['pickup_code' => $order->pickup_code])
            ->assertForbidden();

        // Kode salah -> 422
        $this->actingAs($this->merchantUser)
            ->postJson(route('merchant.handover.verify'), ['pickup_code' => '999999'])
            ->assertStatus(422)
            ->assertJsonPath('error_code', HandoverException::CODE_NOT_FOUND);

        // Kepemilikan toko tidak sesuai -> 403
        $this->actingAs($this->otherMerchantUser)
            ->postJson(route('merchant.handover.verify'), ['pickup_code' => $order->pickup_code])
            ->assertForbidden()
            ->assertJsonPath('error_code', HandoverException::MERCHANT_MISMATCH);

        // Kode kedaluwarsa -> 422
        $expiredOrder = app(HandoverService::class)->issuePickupCode(
            $this->createOrder(),
            Order::CODE_TYPE_OTP,
            1,
            Carbon::now('Asia/Jakarta')->subHours(2)
        );

        $this->actingAs($this->merchantUser)
            ->postJson(route('merchant.handover.verify'), ['pickup_code' => $expiredOrder->pickup_code])
            ->assertStatus(422)
            ->assertJsonPath('error_code', HandoverException::CODE_EXPIRED);

        // Validasi sukses via form/web redirect, lalu ulangi untuk uji kode sudah dipakai
        $this->actingAs($this->merchantUser)
            ->from(route('merchant.handover.index'))
            ->post(route('merchant.handover.verify'), ['pickup_code' => $order->pickup_code])
            ->assertRedirect(route('merchant.handover.index'))
            ->assertSessionHas('status');

        $this->actingAs($this->merchantUser)
            ->from(route('merchant.handover.index'))
            ->post(route('merchant.handover.verify'), ['pickup_code' => $order->pickup_code])
            ->assertRedirect(route('merchant.handover.index'))
            ->assertSessionHas('error');
    }

    public function test_normalisasi_spasi_dan_huruf_kecil_kode_serah_terima_berfungsi(): void
    {
        $service = app(HandoverService::class);
        $now = Carbon::parse('2026-12-07 10:00:00', 'Asia/Jakarta');
        $this->travelTo($now);

        $qrOrder = $service->issuePickupCode($this->createOrder(), Order::CODE_TYPE_QR, 24, $now);
        $messyQrInput = '  ' . strtolower(substr($qrOrder->pickup_code, 0, 6)) . '  ' . strtolower(substr($qrOrder->pickup_code, 6)) . ' ';

        $completedQr = $service->verifyAndComplete($messyQrInput, $this->merchant, $this->merchantUser, $now);
        $this->assertSame(Order::STATUS_COMPLETED, $completedQr->status);

        $otpOrder = $service->issuePickupCode($this->createOrder(), Order::CODE_TYPE_OTP, 24, $now);
        $messyOtpInput = ' ' . substr($otpOrder->pickup_code, 0, 3) . ' ' . substr($otpOrder->pickup_code, 3) . '  ';

        $this->actingAs($this->merchantUser)
            ->postJson(route('merchant.handover.verify'), ['pickup_code' => $messyOtpInput])
            ->assertOk()
            ->assertJsonPath('order.status', Order::STATUS_COMPLETED);
    }

    public function test_edge_case_input_kosong_order_mismatch_dan_rotasi_kode_kedaluwarsa(): void
    {
        $service = app(HandoverService::class);
        $now = Carbon::parse('2026-12-07 10:00:00', 'Asia/Jakarta');

        // Input spasi saja ditolak validasi form
        $this->actingAs($this->merchantUser)
            ->postJson(route('merchant.handover.verify'), ['pickup_code' => '   '])
            ->assertStatus(422)
            ->assertJsonValidationErrors('pickup_code');

        // Penerbitan kode dengan code_type null atau huruf kapital/spasi tetap diterima
        $order = $this->createOrder(['status' => Order::STATUS_PAID]);
        $this->actingAs($this->buyer)
            ->postJson(route('orders.handover.issue', $order), ['code_type' => '  OTP  '])
            ->assertOk()
            ->assertJsonPath('code_type', Order::CODE_TYPE_OTP);

        $this->actingAs($this->buyer)
            ->postJson(route('orders.handover.issue', $order), ['code_type' => null])
            ->assertOk()
            ->assertJsonPath('code_type', Order::CODE_TYPE_OTP);

        // Kode kedaluwarsa otomatis diganti saat issuePickupCode dipanggil lagi
        $expiredOrder = $service->issuePickupCode($this->createOrder(), Order::CODE_TYPE_QR, 1, $now->copy()->subHours(2));
        $oldCode = $expiredOrder->pickup_code;
        $rotated = $service->issuePickupCode($expiredOrder, Order::CODE_TYPE_QR, 24, $now);
        $this->assertNotSame($oldCode, $rotated->pickup_code);
        $this->assertTrue($rotated->hasValidPickupCode($now));

        // expectedOrder yang tidak cocok atau milik toko lain ditolak
        $anotherOrder = $service->issuePickupCode($this->createOrder(), Order::CODE_TYPE_QR, 24, $now);
        $this->actingAs($this->merchantUser)
            ->postJson(route('merchant.handover.verify'), [
                'pickup_code' => $rotated->pickup_code,
                'order_id'    => $anotherOrder->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('error_code', HandoverException::ORDER_MISMATCH);

        $otherMerchantOrder = $this->createOrder(['merchant_id' => $this->otherMerchant->id]);
        $this->actingAs($this->merchantUser)
            ->postJson(route('merchant.handover.verify'), [
                'pickup_code' => $rotated->pickup_code,
                'order_id'    => $otherMerchantOrder->id,
            ])
            ->assertForbidden()
            ->assertJsonPath('error_code', HandoverException::MERCHANT_MISMATCH);

        // Order cancelled yang masih punya pickup_code ditolak
        $cancelledOrder = $this->createOrder([
            'status'      => Order::STATUS_CANCELLED,
            'pickup_code' => 'PK-QR-CANCELLED01',
        ]);
        try {
            $service->verifyAndComplete('PK-QR-CANCELLED01', $this->merchant, $this->merchantUser, $now);
            $this->fail('Order cancelled tidak boleh diselesaikan.');
        } catch (HandoverException $e) {
            $this->assertSame(HandoverException::ORDER_NOT_PAID, $e->errorCode());
        }
    }

    public function test_daftar_json_merchant_tidak_membocorkan_pickup_code_pembeli(): void
    {
        $order = app(HandoverService::class)->issuePickupCode($this->createOrder(), Order::CODE_TYPE_OTP);

        $response = $this->actingAs($this->merchantUser)
            ->getJson(route('merchant.handover.index'));

        $response->assertOk()
            ->assertJsonMissing(['pickup_code' => $order->pickup_code]);
    }

    public function test_json_rincian_pesanan_tidak_membocorkan_pickup_code_ke_penjual_atau_admin(): void
    {
        $qrOrder = app(HandoverService::class)->issuePickupCode($this->createOrder(), Order::CODE_TYPE_QR);
        $otpOrder = app(HandoverService::class)->issuePickupCode($this->createOrder(), Order::CODE_TYPE_OTP);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        // Penjual tidak boleh melihat pickup_code QR maupun OTP lewat orders.show JSON
        $this->actingAs($this->merchantUser)
            ->getJson(route('orders.show', $qrOrder))
            ->assertOk()
            ->assertJsonMissingPath('order.pickup_code')
            ->assertJsonMissing(['pickup_code' => $qrOrder->pickup_code]);

        $this->actingAs($this->merchantUser)
            ->getJson(route('orders.show', $otpOrder))
            ->assertOk()
            ->assertJsonMissingPath('order.pickup_code')
            ->assertJsonMissing(['pickup_code' => $otpOrder->pickup_code]);

        // Admin juga tidak menerima pickup_code lewat serialisasi Order JSON
        $this->actingAs($admin)
            ->getJson(route('orders.show', $qrOrder))
            ->assertOk()
            ->assertJsonMissingPath('order.pickup_code');

        // Pembeli tetap dapat mengambil pickup_code melalui endpoint khusus handover
        $this->actingAs($this->buyer)
            ->getJson(route('orders.handover.show', $qrOrder))
            ->assertOk()
            ->assertJsonPath('pickup_code', $qrOrder->pickup_code);

        // Pembeli pada endpoint orders.show JSON juga tidak membocorkan pickup_code dari model Order
        $this->actingAs($this->buyer)
            ->getJson(route('orders.show', $qrOrder))
            ->assertOk()
            ->assertJsonMissingPath('order.pickup_code');
    }

    public function test_validasi_serah_terima_dibatasi_rate_limiter_dan_mengembalikan_429(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->actingAs($this->merchantUser)
                ->postJson(route('merchant.handover.verify'), [
                    'pickup_code' => '00000' . $attempt,
                ])
                ->assertStatus(422);
        }

        $this->actingAs($this->merchantUser)
            ->postJson(route('merchant.handover.verify'), [
                'pickup_code' => '999999',
            ])
            ->assertStatus(429);
    }
}
