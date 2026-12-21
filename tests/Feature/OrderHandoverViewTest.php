<?php

namespace Tests\Feature;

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
 * Pengujian Langkah 3 PBI-10 — Tampilan Blade & Interaksi HTTP Serah Terima QR/OTP.
 */
class OrderHandoverViewTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private User $merchantUser;
    private Merchant $merchant;
    private Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buyer = User::factory()->create(['role' => User::ROLE_BUYER, 'name' => 'Siti Pembeli']);
        $this->merchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT, 'name' => 'Budi Penjual']);

        $this->merchant = Merchant::create([
            'user_id'             => $this->merchantUser->id,
            'store_name'          => 'Toko Pangan Sejahtera',
            'address'             => 'Jl. Dago No. 50',
            'city'                => 'Bandung',
            'district'            => 'Coblong',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);

        $category = Category::firstOrCreate(['name' => 'Dairy']);
        $product = Product::create([
            'merchant_id'        => $this->merchant->id,
            'category_id'        => $category->id,
            'name'               => 'Susu UHT 1 Liter',
            'unit'               => 'kotak',
            'weight_kg_per_unit' => 1.0,
            'is_active'          => true,
        ]);

        $this->batch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'DAI-20261206-000001',
            'qty_available'   => 12,
            'cost_price'      => 12000,
            'normal_price'    => 20000,
            'clearance_price' => 14000,
            'expiry_date'     => Carbon::today('Asia/Jakarta')->addDays(2),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);
    }

    private function createOrder(string $status = Order::STATUS_PAID): Order
    {
        $order = Order::create([
            'user_id'       => $this->buyer->id,
            'merchant_id'   => $this->merchant->id,
            'status'        => $status,
            'pickup_method' => 'pickup',
            'shipping_fee'  => 0,
            'service_fee'   => 1000,
        ]);

        OrderItem::create([
            'order_id'   => $order->id,
            'batch_id'   => $this->batch->id,
            'qty'        => 2,
            'unit_price' => 14000,
            'unit_cost'  => 12000,
        ]);

        return $order;
    }

    public function test_pembeli_melihat_kode_qr_dan_masa_berlaku_pada_halaman_handover_dan_rincian_pesanan(): void
    {
        $order = app(HandoverService::class)->issuePickupCode($this->createOrder(), Order::CODE_TYPE_QR);

        $handoverResponse = $this->actingAs($this->buyer)
            ->get(route('orders.handover.show', $order));

        $handoverResponse->assertOk()
            ->assertSee('Kode Verifikasi Pengambilan (QR Code)')
            ->assertSee($order->pickup_code)
            ->assertSee('<svg', false)
            ->assertSee('Aktif · Siap dipindai')
            ->assertSee('Ganti ke Kode OTP');

        // Muncul juga di halaman detail pesanan pembeli (orders.show) dan daftar pesanan (orders.index)
        $this->actingAs($this->buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->pickup_code)
            ->assertSee(route('orders.handover.show', $order), false);

        $this->actingAs($this->buyer)
            ->get(route('orders.index', ['tab' => 'selesai']))
            ->assertOk()
            ->assertSee('Kode QR/OTP')
            ->assertSee(route('orders.handover.show', $order), false);
    }

    public function test_pembeli_dapat_mengganti_jenis_kode_qr_ke_otp_lewat_form_web(): void
    {
        $order = app(HandoverService::class)->issuePickupCode($this->createOrder(), Order::CODE_TYPE_QR);

        $this->actingAs($this->buyer)
            ->from(route('orders.handover.show', $order))
            ->post(route('orders.handover.issue', $order), [
                'code_type'  => Order::CODE_TYPE_OTP,
                'regenerate' => 1,
            ])
            ->assertRedirect(route('orders.handover.show', $order))
            ->assertSessionHas('status');

        $order->refresh();
        $this->assertSame(Order::CODE_TYPE_OTP, $order->code_type);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $order->pickup_code);

        $this->actingAs($this->buyer)
            ->get(route('orders.handover.show', $order))
            ->assertOk()
            ->assertSee('Kode OTP 6 Digit')
            ->assertSee($order->pickup_code)
            ->assertSee('Ganti ke QR Code');
    }

    public function test_pembeli_mendapat_peringatan_jika_kode_sudah_kedaluwarsa_di_tampilan(): void
    {
        $order = app(HandoverService::class)->issuePickupCode(
            $this->createOrder(),
            Order::CODE_TYPE_OTP,
            1,
            Carbon::now('Asia/Jakarta')->subHours(2)
        );

        $this->actingAs($this->buyer)
            ->get(route('orders.handover.show', $order))
            ->assertOk()
            ->assertSee('Kode kedaluwarsa')
            ->assertSee('Terbitkan Kode Baru');
    }

    public function test_halaman_serah_terima_merchant_tampil_dengan_form_dan_tanpa_membocorkan_kode_rahasia(): void
    {
        $order = app(HandoverService::class)->issuePickupCode($this->createOrder(), Order::CODE_TYPE_OTP);

        $response = $this->actingAs($this->merchantUser)
            ->get(route('merchant.handover.index'));

        $response->assertOk()
            ->assertSee('Serah Terima QR/OTP')
            ->assertSee(route('merchant.handover.verify'), false)
            ->assertSee($order->formattedOrderNumber())
            ->assertSee($this->buyer->name)
            ->assertDontSee($order->pickup_code);
    }

    public function test_merchant_dapat_memvalidasi_kode_lewat_form_dan_melihat_riwayat_selesai(): void
    {
        $order = app(HandoverService::class)->issuePickupCode($this->createOrder(), Order::CODE_TYPE_QR);

        // Input salah -> tampil pesan gagal di redirect
        $this->actingAs($this->merchantUser)
            ->from(route('merchant.handover.index'))
            ->post(route('merchant.handover.verify'), ['pickup_code' => 'PK-QR-TIDAKADA'])
            ->assertRedirect(route('merchant.handover.index'))
            ->assertSessionHas('error')
            ->assertSessionHasErrors('pickup_code');

        // Input benar -> sukses & order completed
        $this->actingAs($this->merchantUser)
            ->from(route('merchant.handover.index'))
            ->post(route('merchant.handover.verify'), ['pickup_code' => $order->pickup_code])
            ->assertRedirect(route('merchant.handover.index'))
            ->assertSessionHas('status');

        $order->refresh();
        $this->assertSame(Order::STATUS_COMPLETED, $order->status);
        $this->assertNotNull($order->completed_at);

        // Halaman merchant menampilkan order di Riwayat Serah Terima Selesai
        $this->actingAs($this->merchantUser)
            ->get(route('merchant.handover.index'))
            ->assertOk()
            ->assertSee('Riwayat Serah Terima Selesai')
            ->assertSeeInOrder([$order->formattedOrderNumber(), $this->merchantUser->name, 'Selesai'])
            ->assertDontSee('Completed');

        // Halaman pembeli menampilkan status serah terima selesai dan waktu serah terima
        $this->actingAs($this->buyer)
            ->get(route('orders.handover.show', $order))
            ->assertOk()
            ->assertSee('Pesanan Selesai Diserahkan')
            ->assertSee($this->merchantUser->name);
    }

    public function test_navigasi_merchant_menampilkan_menu_serah_terima_sesuai_status_verifikasi(): void
    {
        $this->actingAs($this->merchantUser)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Serah Terima QR/OTP')
            ->assertSee(route('merchant.handover.index'), false);

        $pendingUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        Merchant::create([
            'user_id'             => $pendingUser->id,
            'store_name'          => 'Toko Belum Verified',
            'address'             => 'Jl. Kebon Jati',
            'city'                => 'Bandung',
            'district'            => 'Andir',
            'verification_status' => Merchant::STATUS_PENDING,
        ]);

        $this->actingAs($pendingUser)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Serah Terima QR/OTP')
            ->assertDontSee(route('merchant.handover.index'), false);
    }

    public function test_pembeli_order_pending_diarahkan_ke_rincian_pesanan_saat_buka_halaman_handover(): void
    {
        $pendingOrder = $this->createOrder(Order::STATUS_PENDING_PAYMENT);

        $this->actingAs($this->buyer)
            ->get(route('orders.handover.show', $pendingOrder))
            ->assertRedirect(route('orders.show', $pendingOrder))
            ->assertSessionHas('error');
    }

    public function test_halaman_rincian_pesanan_tidak_menampilkan_pickup_code_ke_penjual_atau_admin(): void
    {
        $order = app(HandoverService::class)->issuePickupCode($this->createOrder(), Order::CODE_TYPE_OTP);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($this->merchantUser)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee($order->pickup_code)
            ->assertDontSee(route('orders.handover.show', $order), false)
            ->assertSee('Kode serah terima QR/OTP hanya ditampilkan kepada pembeli');

        $this->actingAs($admin)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee($order->pickup_code)
            ->assertDontSee(route('orders.handover.show', $order), false);

        // Pembeli tetap melihat kode QR/OTP di halaman rincian pesanan miliknya
        $this->actingAs($this->buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->pickup_code)
            ->assertSee(route('orders.handover.show', $order), false);
    }
}
