<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * PBI-09 — Pembuatan transaksi dan pengecekan status di Midtrans (HTTP dipalsukan).
 *
 * Strategi pengujian (partisi dan kondisi batas):
 * - Server key: terisi (memanggil gateway) | kosong (tidak ada panggilan).
 * - Jawaban gateway: sukses (dipakai ulang) | ditolak (halaman tetap tampil, boleh dicoba lagi).
 * - Pesanan: menunggu bayar | lewat batas waktu (diarahkan, bukan error 500).
 * - Cek status: lunas | belum ada transaksi | pembeli lain (403).
 * - Nomor transaksi: milik pesanan ini | pesanan bernomor sama dari instalasi lain (ditolak).
 */
class PaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'kunci-server-uji';

    private const SNAP = 'app.sandbox.midtrans.com/snap/v1/transactions';

    private User $buyer;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => self::SERVER_KEY, 'services.midtrans.is_production' => false]);
        Http::preventStrayRequests();

        $merchant = Merchant::create([
            'user_id' => User::factory()->create(['role' => User::ROLE_MERCHANT])->id,
            'store_name' => 'Toko Uji Gateway',
            'address' => 'Jl. Uji 1',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);

        $product = Product::create([
            'merchant_id' => $merchant->id,
            'category_id' => Category::firstOrCreate(['name' => 'Bakery'])->id,
            'name' => 'Roti Tawar',
            'unit' => 'pcs',
            'weight_kg_per_unit' => 0.4,
            'is_active' => true,
        ]);

        $batch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-GATEWAY-01',
            'qty_available' => 10,
            'cost_price' => 5000,
            'normal_price' => 15000,
            'clearance_price' => 7500,
            'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(2),
            'status' => Batch::STATUS_CLEARANCE,
        ]);

        $this->buyer = User::factory()->create(['role' => User::ROLE_BUYER]);

        $this->order = Order::create([
            'user_id' => $this->buyer->id,
            'merchant_id' => $merchant->id,
            'status' => Order::STATUS_PENDING_PAYMENT,
            'pickup_method' => 'pickup',
            'shipping_fee' => 0,
            'service_fee' => 1000,
            'expires_at' => Carbon::now('Asia/Jakarta')->addMinutes(15),
        ]);

        OrderItem::create([
            'order_id' => $this->order->id,
            'batch_id' => $batch->id,
            'qty' => 2,
            'unit_price' => 7500,
            'unit_cost' => 5000,
        ]);
    }

    private function gatewayId(): string
    {
        return app(PaymentService::class)->gatewayOrderId($this->order->fresh());
    }

    private function instruction(): array
    {
        return app(PaymentService::class)->createPaymentInstruction($this->order->fresh());
    }

    private function statusResponse(string $orderId, string $status = 'settlement'): array
    {
        return [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => '16000.00',
            'transaction_status' => $status,
            'transaction_id' => 'TRX-GW-1',
            'payment_type' => 'qris',
            'signature_key' => hash('sha512', $orderId.'200'.'16000.00'.self::SERVER_KEY),
        ];
    }

    public function test_transaksi_dibuat_di_gateway_dan_dipakai_ulang(): void
    {
        Http::fake([self::SNAP => Http::response(['token' => 't1', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/t1'], 201)]);

        $this->assertSame('https://app.sandbox.midtrans.com/snap/v2/vtweb/t1', $this->instruction()['redirect_url']);
        $this->assertSame('https://app.sandbox.midtrans.com/snap/v2/vtweb/t1', $this->instruction()['redirect_url']);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SERVER_KEY.':'))
            && $request['transaction_details'] === ['order_id' => $this->gatewayId(), 'gross_amount' => 16000]);
        $this->assertSame($this->gatewayId(), $this->order->fresh()->payment->gateway_ref);
    }

    public function test_gateway_menolak_halaman_tetap_tampil_dan_bisa_dicoba_lagi(): void
    {
        Http::fake([self::SNAP => Http::response(['error_messages' => ['Access denied']], 401)]);

        $this->actingAs($this->buyer)->get(route('payments.show', $this->order))->assertOk();
        $this->assertNull($this->instruction()['redirect_url']);

        Http::assertSentCount(2);
    }

    public function test_tanpa_server_key_gateway_tidak_dipanggil(): void
    {
        config(['services.midtrans.server_key' => null]);

        $this->assertNull($this->instruction()['redirect_url']);

        Http::assertNothingSent();
    }

    public function test_pesanan_lewat_batas_waktu_diarahkan_ke_detail_pesanan(): void
    {
        $this->order->update(['expires_at' => Carbon::now('Asia/Jakarta')->subMinute()]);

        $this->actingAs($this->buyer)->get(route('payments.show', $this->order))
            ->assertRedirect(route('orders.show', $this->order))
            ->assertSessionHas('error');

        $this->assertSame(Order::STATUS_CANCELLED, $this->order->fresh()->status);
    }

    public function test_cek_status_melunasi_pesanan_yang_sudah_dibayar(): void
    {
        Http::fake(['api.sandbox.midtrans.com/v2/*' => Http::response($this->statusResponse($this->gatewayId()))]);

        $this->actingAs($this->buyer)->post(route('payments.status', $this->order))
            ->assertRedirect(route('orders.show', $this->order));

        $this->assertSame(Order::STATUS_PAID, $this->order->fresh()->status);
    }

    public function test_cek_status_tanpa_transaksi_tidak_mengubah_pesanan(): void
    {
        Http::fake(['api.sandbox.midtrans.com/v2/*' => Http::response(['status_code' => '404'])]);

        $this->actingAs($this->buyer)->post(route('payments.status', $this->order))
            ->assertRedirect(route('payments.show', $this->order));

        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $this->order->fresh()->status);
    }

    public function test_cek_status_tanpa_transaksi_tidak_menampilkan_pesan_berhasil(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.sandbox.midtrans.com/v2/*' => Http::response(['status_code' => '404']),
            self::SNAP => Http::response(['token' => 't1', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/t1'], 201),
        ]);

        $this->actingAs($this->buyer)->followingRedirects()
            ->post(route('payments.status', $this->order))
            ->assertOk()
            ->assertSee('Pembayaran belum kami terima')
            ->assertDontSee('Berhasil.');
    }

    public function test_cek_status_ditolak_untuk_pembeli_lain(): void
    {
        $other = User::factory()->create(['role' => User::ROLE_BUYER]);

        $this->actingAs($other)->post(route('payments.status', $this->order))->assertForbidden();
    }

    public function test_notifikasi_dengan_nomor_transaksi_pesanan_ini_diterima(): void
    {
        $this->postJson(route('webhooks.payment'), $this->statusResponse($this->gatewayId()))
            ->assertOk()
            ->assertJson(['status' => 'paid']);
    }

    public function test_notifikasi_pesanan_bernomor_sama_dari_instalasi_lain_ditolak(): void
    {
        $asing = preg_replace('/\d+$/', '1', $this->gatewayId());

        $this->postJson(route('webhooks.payment'), $this->statusResponse($asing))->assertNotFound();

        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $this->order->fresh()->status);
    }

    public function test_halaman_bayar_menautkan_ke_midtrans_dan_menyediakan_cek_status(): void
    {
        Http::fake([self::SNAP => Http::response(['redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/abc'], 201)]);

        $this->actingAs($this->buyer)->get(route('payments.show', $this->order))
            ->assertOk()
            ->assertSee('href="https://app.sandbox.midtrans.com/snap/v4/redirection/abc"', false)
            ->assertSee('Bayar sekarang')
            ->assertSee(route('payments.status', $this->order))
            ->assertSee(route('payments.simulate', $this->order));
    }

    public function test_halaman_bayar_memberi_tahu_saat_midtrans_tidak_bisa_dibuka(): void
    {
        Http::fake([self::SNAP => Http::response([], 500)]);

        $this->actingAs($this->buyer)->get(route('payments.show', $this->order))
            ->assertOk()
            ->assertSee('Halaman pembayaran belum bisa dibuka')
            ->assertDontSee('Bayar sekarang');
    }

    public function test_tombol_simulasi_tidak_tampil_di_mode_produksi(): void
    {
        config(['services.midtrans.is_production' => true]);
        Http::fake(['app.midtrans.com/snap/v1/transactions' => Http::response(['redirect_url' => 'https://app.midtrans.com/x'], 201)]);

        $this->actingAs($this->buyer)->get(route('payments.show', $this->order))
            ->assertOk()
            ->assertDontSee(route('payments.simulate', $this->order));
    }

    public function test_rincian_pesanan_yang_belum_dibayar_menautkan_ke_halaman_bayar(): void
    {
        $this->actingAs($this->buyer)->get(route('orders.show', $this->order))
            ->assertOk()
            ->assertSee(route('payments.show', $this->order));
    }

    public function test_halaman_bayar_menampilkan_referensi_transaksi_dan_tautan_kembali(): void
    {
        Http::fake([self::SNAP => Http::response(['redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/abc'], 201)]);

        $this->actingAs($this->buyer)->get(route('payments.show', $this->order))
            ->assertOk()
            ->assertSee('Ref transaksi: '.$this->gatewayId())
            ->assertSee('Kembali ke rincian pesanan')
            ->assertSee(route('orders.show', $this->order));
    }

    public function test_daftar_pesanan_menautkan_ke_halaman_bayar_hanya_untuk_pesanan_pending(): void
    {
        $paidOrder = Order::create([
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->order->merchant_id,
            'status' => Order::STATUS_PAID,
            'pickup_method' => 'pickup',
            'shipping_fee' => 0,
            'service_fee' => 1000,
            'expires_at' => Carbon::now('Asia/Jakarta')->addMinutes(15),
        ]);

        $this->actingAs($this->buyer)->get(route('orders.index', ['tab' => 'semua']))
            ->assertOk()
            ->assertSee(route('payments.show', $this->order))
            ->assertSee('Bayar sekarang')
            ->assertDontSee(route('payments.show', $paidOrder));
    }
}
