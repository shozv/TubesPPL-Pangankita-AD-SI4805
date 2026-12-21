<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Dispute;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * Regression test temuan pemeriksaan keamanan akhir Sprint 2.
 *
 * Strategi pengujian:
 * - JSON pesanan: peran pembeli | merchant pemilik toko; endpoint rincian | daftar.
 *   Data internal (harga pokok, dokumen legal) dan kontak pihak lain tidak boleh ikut, data pesanan tetap ada.
 * - Log webhook: order_id berisi baris log palsu pada request tanpa tanda tangan valid.
 * - Pendaftaran merchant: request ke-10 (batas) masih diproses, request ke-11 ditolak 429.
 * - Seeder akun demo: lingkungan production (ditolak) | testing (berjalan).
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private User $merchantUser;

    private User $admin;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buyer = User::factory()->create(['role' => User::ROLE_BUYER, 'phone' => '081311110000']);
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'phone' => '081322220000']);
        $this->merchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT, 'phone' => '081333330000']);

        $merchant = Merchant::create([
            'user_id' => $this->merchantUser->id,
            'store_name' => 'Toko Uji Keamanan',
            'address' => 'Jl. Uji 2',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'legal_doc_path' => 'legal-docs/rahasia.pdf',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);

        $product = Product::create([
            'merchant_id' => $merchant->id,
            'category_id' => Category::firstOrCreate(['name' => 'Bakery'])->id,
            'name' => 'Roti Uji',
            'unit' => 'bungkus',
            'weight_kg_per_unit' => 0.4,
            'is_active' => true,
        ]);

        $batch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'BKY-20261221-000001',
            'qty_available' => 10,
            'cost_price' => 7777,
            'normal_price' => 20000,
            'clearance_price' => 12000,
            'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(2),
            'status' => Batch::STATUS_CLEARANCE,
        ]);

        $this->order = Order::create([
            'user_id' => $this->buyer->id,
            'merchant_id' => $merchant->id,
            'status' => Order::STATUS_COMPLETED,
            'pickup_method' => 'pickup',
            'shipping_fee' => 0,
            'service_fee' => 1000,
            'completed_at' => now(),
            'pickup_verified_by' => $this->merchantUser->id,
        ]);

        OrderItem::create([
            'order_id' => $this->order->id,
            'batch_id' => $batch->id,
            'qty' => 2,
            'unit_price' => 12000,
            'unit_cost' => 7777,
        ]);

        Dispute::create([
            'order_id' => $this->order->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $merchant->id,
            'reason' => 'Kemasan rusak',
            'status' => Dispute::STATUS_RESOLVED,
            'resolved_at' => now(),
            'resolved_by' => $this->admin->id,
        ]);
    }

    public function test_json_rincian_pesanan_untuk_pembeli_tanpa_harga_pokok_dan_kontak_pihak_lain(): void
    {
        $response = $this->actingAs($this->buyer)
            ->getJson(route('orders.show', $this->order))
            ->assertOk()
            ->assertJsonPath('order.id', $this->order->id)
            ->assertJsonPath('order.items.0.qty', '2.00')
            ->assertJsonMissingPath('order.items.0.unit_cost')
            ->assertJsonMissingPath('order.items.0.batch.cost_price')
            ->assertJsonMissingPath('order.merchant.legal_doc_path')
            ->assertJsonMissingPath('order.pickup_verifier.email')
            ->assertJsonMissingPath('order.pickup_verifier.phone')
            ->assertJsonMissingPath('order.dispute.resolver.email');

        $this->assertStringNotContainsString($this->merchantUser->email, $response->getContent());
        $this->assertStringNotContainsString($this->admin->email, $response->getContent());
    }

    public function test_json_rincian_pesanan_untuk_merchant_tanpa_kontak_pembeli(): void
    {
        $response = $this->actingAs($this->merchantUser)
            ->getJson(route('orders.show', $this->order))
            ->assertOk()
            ->assertJsonPath('order.id', $this->order->id)
            ->assertJsonMissingPath('order.user.email')
            ->assertJsonMissingPath('order.user.phone');

        $this->assertStringNotContainsString($this->buyer->email, $response->getContent());
    }

    public function test_json_daftar_pesanan_pembeli_tanpa_harga_pokok(): void
    {
        $this->actingAs($this->buyer)
            ->getJson(route('orders.index', ['tab' => 'semua']))
            ->assertOk()
            ->assertJsonPath('orders.data.0.id', $this->order->id)
            ->assertJsonMissingPath('orders.data.0.items.0.unit_cost')
            ->assertJsonMissingPath('orders.data.0.items.0.batch.cost_price')
            ->assertJsonMissingPath('orders.data.0.merchant.legal_doc_path');
    }

    public function test_webhook_tanpa_tanda_tangan_valid_tidak_bisa_menyisipkan_baris_log_palsu(): void
    {
        config(['services.midtrans.server_key' => 'kunci-server-uji']);
        $palsu = "1'.\n[2026-12-21 10:00:00] production.CRITICAL: Admin login dari IP asing";

        $logs = [];
        Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$logs) {
            $logs[] = $event->message.' '.json_encode($event->context);
        });

        $this->postJson(route('webhooks.payment'), [
            'order_id' => $palsu,
            'status_code' => '200',
            'gross_amount' => '1000',
            'signature_key' => 'tanda-tangan-palsu',
        ])->assertStatus(400);

        $this->assertNotEmpty($logs);
        foreach ($logs as $line) {
            $this->assertStringNotContainsString("\n", $line);
            $this->assertStringNotContainsString('tanda-tangan-palsu', $line);
        }
    }

    public function test_pendaftaran_merchant_dibatasi_sepuluh_request_per_menit(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->post('/daftar-merchant', [])->assertStatus(302);
        }

        $this->post('/daftar-merchant', [])->assertStatus(429);
    }

    public function test_seeder_akun_demo_ditolak_di_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        try {
            $this->app->make(UserSeeder::class)->run();
            $this->fail('Seeder akun demo seharusnya ditolak di production.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('production', $e->getMessage());
        }

        $this->assertDatabaseMissing('users', ['email' => 'admin@pangankita.test']);
    }

    public function test_seeder_akun_demo_tetap_berjalan_di_luar_production(): void
    {
        $this->seed(UserSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'admin@pangankita.test']);
    }
}
