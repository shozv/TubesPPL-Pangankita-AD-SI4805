<?php

namespace Tests\Feature;

use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Pengujian Langkah Pertama PBI-10 — Migration & Penyesuaian Model Order.
 */
class OrderHandoverSchemaTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private User $merchantUser;
    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $this->merchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);

        $this->merchant = Merchant::create([
            'user_id'             => $this->merchantUser->id,
            'store_name'          => 'Toko Amanah Pangan',
            'address'             => 'Jl. Merdeka No. 10',
            'city'                => 'Bandung',
            'district'            => 'Sumur Bandung',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);
    }

    public function test_tabel_orders_memiliki_kolom_serah_terima_qr_otp_dan_waktu(): void
    {
        $this->assertTrue(Schema::hasColumns('orders', [
            'pickup_code',
            'code_type',
            'pickup_code_issued_at',
            'pickup_code_expires_at',
            'expires_at',
            'completed_at',
            'pickup_verified_by',
        ]));
    }

    public function test_pickup_code_mendukung_token_qr_panjang_dan_unik(): void
    {
        $qrToken = 'PK-QR-' . str_repeat('A1B2', 12); // 54 karakter (> 20)

        $order1 = Order::create([
            'user_id'                => $this->buyer->id,
            'merchant_id'            => $this->merchant->id,
            'status'                 => Order::STATUS_PAID,
            'pickup_code'            => $qrToken,
            'code_type'              => Order::CODE_TYPE_QR,
            'pickup_code_issued_at'  => Carbon::now('Asia/Jakarta'),
            'pickup_code_expires_at' => Carbon::now('Asia/Jakarta')->addHours(24),
        ]);

        $this->assertSame($qrToken, $order1->fresh()->pickup_code);

        $this->expectException(QueryException::class);

        Order::create([
            'user_id'                => $this->buyer->id,
            'merchant_id'            => $this->merchant->id,
            'status'                 => Order::STATUS_PAID,
            'pickup_code'            => $qrToken,
            'code_type'              => Order::CODE_TYPE_QR,
        ]);
    }

    public function test_banyak_order_tanpa_pickup_code_tetap_diperbolehkan(): void
    {
        $order1 = Order::create([
            'user_id'     => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'status'      => Order::STATUS_PENDING_PAYMENT,
        ]);

        $order2 = Order::create([
            'user_id'     => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'status'      => Order::STATUS_PENDING_PAYMENT,
        ]);

        $this->assertNull($order1->pickup_code);
        $this->assertNull($order2->pickup_code);
    }

    public function test_relasi_pickup_verifier_dan_cast_waktu_berfungsi(): void
    {
        $verifierUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $issuedAt = Carbon::parse('2026-12-03 10:00:00', 'Asia/Jakarta');
        $codeExpiresAt = Carbon::parse('2026-12-04 10:00:00', 'Asia/Jakarta');
        $completedAt = Carbon::parse('2026-12-03 14:30:00', 'Asia/Jakarta');

        $order = Order::create([
            'user_id'                => $this->buyer->id,
            'merchant_id'            => $this->merchant->id,
            'status'                 => Order::STATUS_COMPLETED,
            'pickup_code'            => '482910',
            'code_type'              => Order::CODE_TYPE_OTP,
            'pickup_code_issued_at'  => $issuedAt,
            'pickup_code_expires_at' => $codeExpiresAt,
            'completed_at'           => $completedAt,
            'pickup_verified_by'     => $verifierUser->id,
        ]);

        $order->refresh();

        $this->assertInstanceOf(Carbon::class, $order->pickup_code_issued_at);
        $this->assertInstanceOf(Carbon::class, $order->pickup_code_expires_at);
        $this->assertInstanceOf(Carbon::class, $order->completed_at);
        $this->assertTrue($order->isHandedOver());
        $this->assertSame($verifierUser->id, $order->pickupVerifier->id);
        $this->assertCount(1, $verifierUser->verifiedPickups);

        // Jika akun verifikator dihapus, data pesanan & waktu serah terima tetap terjaga (nullOnDelete)
        $verifierUser->delete();
        $order->refresh();

        $this->assertNull($order->pickup_verified_by);
        $this->assertNotNull($order->completed_at);
    }

    public function test_helper_dan_scope_serah_terima_pbi_10_berfungsi(): void
    {
        $now = Carbon::parse('2026-12-03 12:00:00', 'Asia/Jakarta');

        $validOrder = Order::create([
            'user_id'                => $this->buyer->id,
            'merchant_id'            => $this->merchant->id,
            'status'                 => Order::STATUS_PAID,
            'pickup_code'            => 'OTP-VALID-1',
            'code_type'              => Order::CODE_TYPE_OTP,
            'pickup_code_issued_at'  => $now->copy()->subHour(),
            'pickup_code_expires_at' => $now->copy()->addHours(2),
        ]);

        $expiredCodeOrder = Order::create([
            'user_id'                => $this->buyer->id,
            'merchant_id'            => $this->merchant->id,
            'status'                 => Order::STATUS_PAID,
            'pickup_code'            => 'OTP-EXPIRED-1',
            'code_type'              => Order::CODE_TYPE_OTP,
            'pickup_code_issued_at'  => $now->copy()->subHours(5),
            'pickup_code_expires_at' => $now->copy()->subMinute(),
        ]);

        $this->assertTrue($validOrder->hasPickupCode());
        $this->assertFalse($validOrder->isPickupCodeExpired($now));
        $this->assertTrue($validOrder->hasValidPickupCode($now));
        $this->assertFalse($validOrder->isHandedOver());

        $this->assertTrue($expiredCodeOrder->isPickupCodeExpired($now));
        $this->assertFalse($expiredCodeOrder->hasValidPickupCode($now));

        $found = Order::withPickupCode('OTP-VALID-1')->first();
        $this->assertNotNull($found);
        $this->assertSame($validOrder->id, $found->id);
        $this->assertCount(2, Order::readyForPickup()->get());
    }
}
