<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\ImpactCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * PBI-15 — Analitik Metrik Penyelamatan Pangan (SKF-13).
 *
 * Kriteria penerimaan:
 * 1. Metrik menampilkan total berat pangan terselamatkan dalam kilogram.
 * 2. Angka dihitung hanya dari pesanan berstatus completed.
 * 3. Metrik menampilkan estimasi reduksi emisi/jejak karbon beserta satuan yang jelas.
 * 4. Penjual melihat metrik tokonya; Admin melihat metrik lingkungan global.
 * 5. Nilai metrik bertambah setelah ada pesanan baru yang selesai.
 */
class FoodImpactTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private User $merchantUser;

    private Merchant $merchant;

    private Batch $roti; // 0,4 kg per pcs

    private Batch $susu; // 1,0 kg per liter

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 11, 20, 10, 0, 0, 'Asia/Jakarta'));
        config(['impact.co2e_per_kg_food' => 2.5]);

        $this->buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        [$this->merchantUser, $this->merchant, $batches] = $this->makeShop('Toko Berkah Jaya', [['Roti', 'pcs', 0.4], ['Susu', 'liter', 1.0]]);
        [$this->roti, $this->susu] = $batches;
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: float}>  $products  [nama, satuan, kg per unit]
     * @return array{0: User, 1: Merchant, 2: array<int, Batch>}
     */
    private function makeShop(string $name, array $products, string $status = Merchant::STATUS_VERIFIED): array
    {
        $user = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $merchant = Merchant::create([
            'user_id' => $user->id,
            'store_name' => $name,
            'address' => 'Jl. Uji 1',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => $status,
        ]);
        $category = Category::firstOrCreate(['name' => 'Bakery']);

        $batches = [];
        foreach ($products as $i => [$productName, $unit, $weight]) {
            $product = Product::create([
                'merchant_id' => $merchant->id,
                'category_id' => $category->id,
                'name' => $productName.' '.$name,
                'unit' => $unit,
                'weight_kg_per_unit' => $weight,
            ]);
            $batches[] = Batch::create([
                'product_id' => $product->id,
                'lot_number' => 'LOT-'.$merchant->id.'-'.$i,
                'qty_available' => 50,
                'cost_price' => 10000,
                'normal_price' => 15000,
                'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(5),
                'status' => Batch::STATUS_WARNING,
            ]);
        }

        return [$user, $merchant, $batches];
    }

    private function order(Merchant $merchant, Batch $batch, string $status, float $qty, ?Carbon $at = null): Order
    {
        $order = Order::create([
            'user_id' => $this->buyer->id,
            'merchant_id' => $merchant->id,
            'status' => $status,
            'completed_at' => $status === Order::STATUS_COMPLETED ? ($at ?? Carbon::now('Asia/Jakarta')) : null,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'batch_id' => $batch->id,
            'qty' => $qty,
            'unit_cost' => 6000,
            'unit_price' => 9000,
        ]);

        return $order;
    }

    // ── Akses ────────────────────────────────────────────────────────────────

    public function test_merchant_terverifikasi_bisa_membuka_halaman_dampak(): void
    {
        $this->actingAs($this->merchantUser)
            ->get('/merchant/dampak')
            ->assertOk()
            ->assertSee('Dampak Penyelamatan Pangan');
    }

    public function test_halaman_dampak_penjual_tertutup_untuk_tamu_pembeli_admin_dan_merchant_pending(): void
    {
        $this->get('/merchant/dampak')->assertRedirect(route('login'));
        $this->actingAs($this->buyer)->get('/merchant/dampak')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))->get('/merchant/dampak')->assertForbidden();

        [$pendingUser] = $this->makeShop('Toko Pending', [['Roti', 'pcs', 0.4]], Merchant::STATUS_PENDING);
        $this->actingAs($pendingUser)->get('/merchant/dampak')->assertForbidden();
    }

    public function test_halaman_global_hanya_untuk_admin(): void
    {
        $this->get('/admin/metrik-lingkungan')->assertRedirect(route('login'));
        $this->actingAs($this->merchantUser)->get('/admin/metrik-lingkungan')->assertForbidden();
        $this->actingAs($this->buyer)->get('/admin/metrik-lingkungan')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))->get('/admin/metrik-lingkungan')->assertOk();
    }

    // ── Kriteria 1: berat dalam kilogram ─────────────────────────────────────

    public function test_berat_terselamatkan_adalah_qty_kali_berat_per_unit_dalam_kg(): void
    {
        $this->order($this->merchant, $this->roti, Order::STATUS_COMPLETED, 10); // 10 × 0,4 = 4,0
        $this->order($this->merchant, $this->susu, Order::STATUS_COMPLETED, 3);  // 3 × 1,0 = 3,0

        $this->actingAs($this->merchantUser)
            ->get('/merchant/dampak')
            ->assertSeeInOrder(['data-testid="food-kg"', '7,0 kg'], false);

        $this->assertSame(7.0, app(ImpactCalculator::class)->foodSaved($this->merchant)['kg']);
    }

    // ── Kriteria 2: hanya completed ──────────────────────────────────────────

    public function test_hanya_pesanan_completed_yang_dihitung(): void
    {
        $this->order($this->merchant, $this->roti, Order::STATUS_COMPLETED, 5); // 2,0 kg
        foreach ([Order::STATUS_PENDING_PAYMENT, Order::STATUS_PAID, Order::STATUS_CANCELLED, Order::STATUS_DISPUTED] as $status) {
            $this->order($this->merchant, $this->susu, $status, 100);
        }

        $saved = app(ImpactCalculator::class)->foodSaved($this->merchant);

        $this->assertSame(2.0, $saved['kg']);
        $this->assertSame(1, $saved['orders_count']);
    }

    // ── Kriteria 3: jejak karbon dengan satuan jelas ─────────────────────────

    public function test_estimasi_emisi_memakai_faktor_di_config_dan_satuan_kg_co2e(): void
    {
        $this->order($this->merchant, $this->susu, Order::STATUS_COMPLETED, 8); // 8 kg → 20,0 kg CO2e (faktor 2,5)

        $this->actingAs($this->merchantUser)
            ->get('/merchant/dampak')
            ->assertSeeInOrder(['data-testid="food-co2e"', '20,0 kg CO₂e'], false);

        config(['impact.co2e_per_kg_food' => 3.0]);
        $this->assertSame(24.0, app(ImpactCalculator::class)->foodSaved($this->merchant)['co2e_kg']);
    }

    public function test_faktor_emisi_bawaan_ada_di_config(): void
    {
        $config = require base_path('config/impact.php');

        $this->assertSame(2.5, (float) $config['co2e_per_kg_food']);
    }

    // ── Kriteria 4: penjual dan admin ────────────────────────────────────────

    public function test_penjual_hanya_melihat_metrik_tokonya_sendiri(): void
    {
        $this->order($this->merchant, $this->susu, Order::STATUS_COMPLETED, 2); // 2,0 kg

        [, $other, $otherBatches] = $this->makeShop('Toko Lain', [['Beras', 'kg', 1.0]]);
        $this->order($other, $otherBatches[0], Order::STATUS_COMPLETED, 500);

        $this->actingAs($this->merchantUser)
            ->get('/merchant/dampak')
            ->assertSeeInOrder(['data-testid="food-kg"', '2,0 kg'], false)
            ->assertDontSee('500,0')
            ->assertDontSee('Beras Toko Lain');
    }

    public function test_admin_melihat_metrik_global_semua_toko_dan_peringkat(): void
    {
        $this->order($this->merchant, $this->susu, Order::STATUS_COMPLETED, 2); // 2,0 kg

        [, $other, $otherBatches] = $this->makeShop('Toko Lain', [['Beras', 'kg', 1.0]]);
        $this->order($other, $otherBatches[0], Order::STATUS_COMPLETED, 30);   // 30,0 kg

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->get('/admin/metrik-lingkungan')
            ->assertOk()
            ->assertSeeInOrder(['data-testid="global-kg"', '32,0 kg'], false)
            ->assertSeeInOrder(['data-testid="global-co2e"', '80,0 kg CO₂e'], false)
            ->assertSeeInOrder(['data-testid="global-ranking"', 'Toko Lain', 'Toko Berkah Jaya'], false);
    }

    // ── Kriteria 5: bertambah setelah pesanan baru selesai ───────────────────

    public function test_nilai_bertambah_setelah_pesanan_baru_selesai(): void
    {
        $this->order($this->merchant, $this->susu, Order::STATUS_COMPLETED, 1);

        $this->actingAs($this->merchantUser)->get('/merchant/dampak')
            ->assertSeeInOrder(['data-testid="food-kg"', '1,0 kg'], false);

        $paid = $this->order($this->merchant, $this->susu, Order::STATUS_PAID, 4);
        $this->actingAs($this->merchantUser)->get('/merchant/dampak')
            ->assertSeeInOrder(['data-testid="food-kg"', '1,0 kg'], false); // belum diambil: belum bertambah

        $paid->update(['status' => Order::STATUS_COMPLETED, 'completed_at' => Carbon::now('Asia/Jakarta')]);

        $this->actingAs($this->merchantUser)->get('/merchant/dampak')
            ->assertSeeInOrder(['data-testid="food-kg"', '5,0 kg'], false);
    }

    // ── Tren, produk, dan produk tanpa berat ─────────────────────────────────

    public function test_tren_bulanan_memisahkan_bulan_dan_produk_terurut_menurut_kg(): void
    {
        $this->order($this->merchant, $this->susu, Order::STATUS_COMPLETED, 6, Carbon::create(2026, 11, 2, 9, 0, 0, 'Asia/Jakarta'));
        $this->order($this->merchant, $this->roti, Order::STATUS_COMPLETED, 10, Carbon::create(2026, 10, 2, 9, 0, 0, 'Asia/Jakarta')); // 4,0

        $calc = app(ImpactCalculator::class);
        $monthly = $calc->monthlyFoodSaved($this->merchant, Carbon::now(), 6);

        $this->assertCount(6, $monthly);
        $this->assertSame(6.0, $monthly[0]['kg']);
        $this->assertSame(4.0, $monthly[1]['kg']);
        $this->assertSame(0.0, $monthly[2]['kg']);

        $products = $calc->topProducts($this->merchant, 5);
        $this->assertSame('Susu Toko Berkah Jaya', $products[0]['name']);
        $this->assertSame(6.0, $products[0]['kg']);
        $this->assertSame(4.0, $products[1]['kg']);

        $this->assertSame(6.0, $calc->foodSaved($this->merchant, Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth())['kg']);
    }

    public function test_produk_tanpa_berat_dihitung_nol_dan_diberi_peringatan(): void
    {
        $this->roti->product->update(['weight_kg_per_unit' => 0]);
        $this->order($this->merchant, $this->roti, Order::STATUS_COMPLETED, 10);
        $this->order($this->merchant, $this->susu, Order::STATUS_COMPLETED, 2);

        $saved = app(ImpactCalculator::class)->foodSaved($this->merchant);
        $this->assertSame(2.0, $saved['kg']);
        $this->assertSame(1, $saved['items_without_weight']);

        $this->actingAs($this->merchantUser)->get('/merchant/dampak')
            ->assertSee('belum dihitung beratnya')
            ->assertSee('data-testid="weight-warning"', false);
    }

    public function test_tanpa_pesanan_selesai_menampilkan_keterangan_kosong(): void
    {
        $this->actingAs($this->merchantUser)
            ->get('/merchant/dampak')
            ->assertOk()
            ->assertSee('Belum ada pesanan selesai')
            ->assertSeeInOrder(['data-testid="food-kg"', '0,0 kg'], false);
    }
}
