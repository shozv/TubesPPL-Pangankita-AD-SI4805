<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * PBI-09 — Integrasi payment gateway dan verifikasi webhook.
 *
 * Strategi pengujian (partisi dan kondisi batas):
 * - Tanda tangan: valid | salah | server key kosong (semua webhook ditolak) | kunci contoh lama.
 * - Signature key terpisah: tanda tangan dengan signature key diterima | dengan server key ditolak.
 * - gross_amount: sama dengan total pesanan | berbeda 1 rupiah (batas) -> ditolak.
 * - Status transaksi: settlement | pending | expire | tidak dikenal.
 * - Status pesanan: pending_payment | paid (webhook duplikat) | cancelled.
 * - Halaman bayar: pemilik | pembeli lain (403).
 * - Simulasi bayar: mode sandbox (boleh) | mode produksi (404).
 */
class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'kunci-server-uji';

    private User $buyer;

    private Merchant $merchant;

    private Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => self::SERVER_KEY, 'services.midtrans.is_production' => false]);
        Http::fake();

        $merchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $this->merchant = Merchant::create([
            'user_id' => $merchantUser->id,
            'store_name' => 'Toko Uji Bayar',
            'address' => 'Jl. Uji 1',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);

        $product = Product::create([
            'merchant_id' => $this->merchant->id,
            'category_id' => Category::firstOrCreate(['name' => 'Bakery'])->id,
            'name' => 'Roti Tawar',
            'unit' => 'pcs',
            'weight_kg_per_unit' => 0.4,
            'is_active' => true,
        ]);

        $this->batch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-BAYAR-01',
            'qty_available' => 10,
            'cost_price' => 5000,
            'normal_price' => 15000,
            'clearance_price' => 7500,
            'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(2),
            'status' => Batch::STATUS_CLEARANCE,
        ]);

        $this->buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
    }

    /** Pesanan 2 x Rp7.500 + biaya layanan Rp1.000 = Rp16.000. */
    private function createOrder(string $status = Order::STATUS_PENDING_PAYMENT): Order
    {
        $order = Order::create([
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'status' => $status,
            'pickup_method' => 'pickup',
            'shipping_fee' => 0,
            'service_fee' => 1000,
            'expires_at' => Carbon::now('Asia/Jakarta')->addMinutes(15),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'batch_id' => $this->batch->id,
            'qty' => 2,
            'unit_price' => 7500,
            'unit_cost' => 5000,
        ]);

        return $order;
    }

    private function payload(Order $order, string $status = 'settlement', string $gross = '16000.00', string $key = self::SERVER_KEY): array
    {
        return [
            'order_id' => (string) $order->id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => $status,
            'transaction_id' => 'TRX-UJI-1',
            'payment_type' => 'qris',
            'signature_key' => hash('sha512', $order->id.'200'.$gross.$key),
        ];
    }

    public function test_webhook_settlement_bertanda_tangan_valid_membuat_pesanan_lunas(): void
    {
        $order = $this->createOrder();

        $this->postJson(route('webhooks.payment'), $this->payload($order))
            ->assertOk()
            ->assertJson(['status' => 'paid']);

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertNotNull($order->pickup_code);
        $this->assertSame(Payment::STATUS_SETTLEMENT, $order->payment->status);
    }

    public function test_webhook_dengan_tanda_tangan_salah_ditolak(): void
    {
        $order = $this->createOrder();

        $this->postJson(route('webhooks.payment'), $this->payload($order, key: 'kunci-palsu'))
            ->assertStatus(400);

        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->fresh()->status);
    }

    public function test_tanpa_server_key_semua_webhook_ditolak_termasuk_kunci_contoh_lama(): void
    {
        config(['services.midtrans.server_key' => null]);
        $order = $this->createOrder();

        $this->postJson(route('webhooks.payment'), $this->payload($order, key: 'SB-Mid-server-TESTKEY123456789'))
            ->assertStatus(400);
        $this->postJson(route('webhooks.payment'), $this->payload($order, key: ''))
            ->assertStatus(400);

        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->fresh()->status);
    }

    public function test_signature_key_terpisah_dipakai_untuk_memeriksa_webhook(): void
    {
        config(['services.midtrans.signature_key' => 'kunci-tanda-tangan-uji']);
        $order = $this->createOrder();

        $this->postJson(route('webhooks.payment'), $this->payload($order, key: self::SERVER_KEY))
            ->assertStatus(400);
        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->fresh()->status);

        $this->postJson(route('webhooks.payment'), $this->payload($order, key: 'kunci-tanda-tangan-uji'))
            ->assertOk();
        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
    }

    public function test_gross_amount_berbeda_satu_rupiah_dari_total_pesanan_ditolak(): void
    {
        $order = $this->createOrder();

        $this->postJson(route('webhooks.payment'), $this->payload($order, gross: '15999.00'))
            ->assertStatus(400);

        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->fresh()->status);
    }

    public function test_webhook_duplikat_tidak_menggandakan_pembayaran(): void
    {
        $order = $this->createOrder();

        $this->postJson(route('webhooks.payment'), $this->payload($order))->assertOk();
        $code = $order->fresh()->pickup_code;

        $this->postJson(route('webhooks.payment'), $this->payload($order))
            ->assertOk()
            ->assertJson(['status' => 'already_processed']);

        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
        $this->assertSame($code, $order->fresh()->pickup_code);
    }

    public function test_settlement_untuk_pesanan_dibatalkan_diabaikan(): void
    {
        $order = $this->createOrder(Order::STATUS_CANCELLED);

        $this->postJson(route('webhooks.payment'), $this->payload($order))
            ->assertOk()
            ->assertJson(['status' => 'already_cancelled']);

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
    }

    public function test_webhook_expire_membatalkan_pesanan_dan_mengembalikan_stok(): void
    {
        $order = $this->createOrder();

        $this->postJson(route('webhooks.payment'), $this->payload($order, 'expire'))->assertOk();

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertEquals(12, (float) $this->batch->fresh()->qty_available);
    }

    public function test_status_transaksi_tidak_dikenal_diabaikan(): void
    {
        $order = $this->createOrder();

        $this->postJson(route('webhooks.payment'), $this->payload($order, 'refund'))
            ->assertOk()
            ->assertJson(['status' => 'unrecognized']);

        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->fresh()->status);
    }

    public function test_halaman_bayar_tampil_untuk_pemilik_dan_ditolak_untuk_pembeli_lain(): void
    {
        $order = $this->createOrder();

        $this->actingAs($this->buyer)->get(route('payments.show', $order))
            ->assertOk()
            ->assertSee('Selesaikan pembayaran')
            ->assertSee('Rp16.000');

        $other = User::factory()->create(['role' => User::ROLE_BUYER]);
        $this->actingAs($other)->get(route('payments.show', $order))->assertForbidden();
    }

    public function test_simulasi_bayar_berjalan_di_mode_sandbox(): void
    {
        $order = $this->createOrder();

        $this->actingAs($this->buyer)->post(route('payments.simulate', $order))
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
    }

    public function test_simulasi_bayar_tidak_tersedia_di_mode_produksi(): void
    {
        config(['services.midtrans.is_production' => true]);
        $order = $this->createOrder();

        $this->actingAs($this->buyer)->post(route('payments.simulate', $order))->assertNotFound();

        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->fresh()->status);
    }

    public function test_webhook_duplikat_untuk_pesanan_disputed_tidak_mengubah_status_menjadi_paid(): void
    {
        $order = $this->createOrder(Order::STATUS_DISPUTED);
        $order->update(['pickup_code' => 'PK-QR-DISPUTED']);

        Payment::create([
            'order_id'    => $order->id,
            'gateway_ref' => 'TRX-AWAL-1',
            'method'      => 'qris',
            'status'      => Payment::STATUS_SETTLEMENT,
            'paid_at'     => Carbon::now('Asia/Jakarta')->subHour(),
        ]);

        foreach (['settlement', 'pending', 'expire'] as $incomingStatus) {
            $this->postJson(route('webhooks.payment'), $this->payload($order, $incomingStatus))
                ->assertOk()
                ->assertJson(['status' => 'already_processed']);
        }

        $order->refresh();
        $this->assertSame(Order::STATUS_DISPUTED, $order->status);
        $this->assertSame('PK-QR-DISPUTED', $order->pickup_code);
        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
        $this->assertSame(Payment::STATUS_SETTLEMENT, $order->payment->status);
        $this->assertSame('TRX-AWAL-1', $order->payment->gateway_ref);
    }

    public function test_webhook_pending_dan_expire_tidak_membuat_status_order_dan_payment_tidak_sinkron(): void
    {
        $order = $this->createOrder();

        // Pending lalu settlement berurutan harus tetap menghasilkan 1 rekam payment yang sinkron.
        $this->postJson(route('webhooks.payment'), $this->payload($order, 'pending'))
            ->assertOk()
            ->assertJson(['status' => 'pending']);
        $this->postJson(route('webhooks.payment'), $this->payload($order, 'settlement'))
            ->assertOk()
            ->assertJson(['status' => 'paid']);

        // Webhook pending/expire susulan setelah order paid tidak boleh menimpa status payment.
        $this->postJson(route('webhooks.payment'), $this->payload($order, 'pending'))
            ->assertOk()
            ->assertJson(['status' => 'already_processed']);
        $this->postJson(route('webhooks.payment'), $this->payload($order, 'expire'))
            ->assertOk()
            ->assertJson(['status' => 'already_processed']);

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
        $this->assertSame(Payment::STATUS_SETTLEMENT, $order->payment->status);
    }

    public function test_webhook_expire_batal_sinkron_jika_order_berubah_status_sebelum_dikunci(): void
    {
        $order = $this->createOrder();

        Payment::create([
            'order_id'    => $order->id,
            'gateway_ref' => 'TRX-SYNC-1',
            'method'      => 'qris',
            'status'      => Payment::STATUS_PENDING,
        ]);

        // Simulasikan skenario konkurensi: cancelOrder menolak karena di dalam transaksi status sudah berubah.
        $this->mock(\App\Services\CheckoutService::class, function ($mock) {
            $mock->shouldReceive('cancelOrder')->once()->andReturn(false);
        });

        $this->postJson(route('webhooks.payment'), $this->payload($order, 'expire'))
            ->assertOk();

        // Karena pembatalan order ditolak, status payment tidak boleh berubah sepihak menjadi expire.
        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->fresh()->status);
        $this->assertSame(Payment::STATUS_PENDING, $order->payment->fresh()->status);
    }

    public function test_settlement_untuk_pesanan_dibatalkan_mencatat_dana_dan_mengirim_notifikasi_refund(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $order = $this->createOrder(Order::STATUS_CANCELLED);

        $payload = $this->payload($order, 'settlement');
        $payload['transaction_id'] = 'TRX-TELAT-REFUND-1';

        $this->postJson(route('webhooks.payment'), $payload)
            ->assertOk()
            ->assertJson(['status' => 'already_cancelled']);

        // Kirim ulang duplikat webhook yang sama: tetap idempoten.
        $this->postJson(route('webhooks.payment'), $payload)
            ->assertOk()
            ->assertJson(['status' => 'already_cancelled']);

        $order->refresh();
        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
        $this->assertNull($order->pickup_code);

        // Uang pembeli tetap tercatat di tabel payments.
        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
        $this->assertSame(Payment::STATUS_SETTLEMENT, $order->payment->status);
        $this->assertSame('TRX-TELAT-REFUND-1', $order->payment->gateway_ref);
        $this->assertNotNull($order->payment->paid_at);

        // Notifikasi refund terbit untuk pembeli dan admin tanpa duplikasi.
        $this->assertSame(1, Notification::where('user_id', $this->buyer->id)->where('type', 'payment_refund_' . $order->id)->count());
        $this->assertSame(1, Notification::where('user_id', $admin->id)->where('type', 'payment_refund_' . $order->id)->count());

        // Halaman rincian pesanan menampilkan keterangan refund kepada pembeli.
        $this->actingAs($this->buyer)->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('TRX-TELAT-REFUND-1')
            ->assertSee('refund');
    }

    public function test_webhook_expire_untuk_pesanan_dibatalkan_tidak_mencatat_settlement_atau_refund(): void
    {
        $order = $this->createOrder(Order::STATUS_CANCELLED);

        $this->postJson(route('webhooks.payment'), $this->payload($order, 'expire'))
            ->assertOk()
            ->assertJson(['status' => 'already_cancelled']);

        $this->assertSame(0, Payment::where('order_id', $order->id)->count());
        $this->assertSame(0, Notification::where('type', 'payment_refund_' . $order->id)->count());
    }
}
