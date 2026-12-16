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
 * PBI-14 — Dashboard Laporan Finansial dan Cost Recovery (SKF-12, UC-13).
 *
 * Kriteria penerimaan:
 * 1. Halaman laporan menampilkan total recovered revenue dalam format rupiah.
 * 2. Perhitungan memakai snapshot unit_cost dan kuantitas, bukan harga batch terkini.
 * 3. Laporan menyajikan riwayat penjualan harian dan bulanan.
 * 4. Penjual hanya melihat data tokonya sendiri.
 * 5. Angka laporan ikut berubah setelah ada pesanan baru berstatus completed.
 */
class FinancialReportTest extends TestCase
{
    use RefreshDatabase;

    private User $merchantUser;

    private Merchant $merchant;

    private Product $product;

    private Batch $batch;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 11, 20, 10, 0, 0, 'Asia/Jakarta'));

        $this->buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        [$this->merchantUser, $this->merchant, $this->product, $this->batch] = $this->makeShop('Toko Berkah Jaya');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @return array{0: User, 1: Merchant, 2: Product, 3: Batch} */
    private function makeShop(string $name, string $status = Merchant::STATUS_VERIFIED): array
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
        $product = Product::create([
            'merchant_id' => $merchant->id,
            'category_id' => $category->id,
            'name' => 'Roti '.$name,
            'unit' => 'pcs',
            'weight_kg_per_unit' => 0.4,
        ]);
        $batch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-'.$merchant->id,
            'qty_available' => 50,
            'cost_price' => 10000,
            'normal_price' => 15000,
            'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(5),
            'status' => Batch::STATUS_WARNING,
        ]);

        return [$user, $merchant, $product, $batch];
    }

    /**
     * Buat pesanan dengan satu item. $cost dan $price adalah SNAPSHOT saat transaksi.
     */
    private function makeOrder(Merchant $merchant, Batch $batch, string $status, float $qty, float $cost, float $price, ?Carbon $completedAt = null): Order
    {
        $order = Order::create([
            'user_id' => $this->buyer->id,
            'merchant_id' => $merchant->id,
            'status' => $status,
            'completed_at' => $status === Order::STATUS_COMPLETED ? ($completedAt ?? Carbon::now('Asia/Jakarta')) : null,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'batch_id' => $batch->id,
            'qty' => $qty,
            'unit_cost' => $cost,
            'unit_price' => $price,
        ]);

        return $order;
    }

    private function completed(float $qty, float $cost, float $price, ?Carbon $at = null): Order
    {
        return $this->makeOrder($this->merchant, $this->batch, Order::STATUS_COMPLETED, $qty, $cost, $price, $at);
    }

    // ── Akses ────────────────────────────────────────────────────────────────

    public function test_merchant_terverifikasi_bisa_membuka_laporan(): void
    {
        $this->actingAs($this->merchantUser)
            ->get('/merchant/laporan')
            ->assertOk()
            ->assertSee('Laporan Finansial')
            ->assertSee('Toko Berkah Jaya');
    }

    public function test_tamu_diarahkan_login_dan_peran_lain_ditolak(): void
    {
        $this->get('/merchant/laporan')->assertRedirect(route('login'));
        $this->actingAs($this->buyer)->get('/merchant/laporan')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))->get('/merchant/laporan')->assertForbidden();
    }

    public function test_merchant_belum_terverifikasi_tidak_bisa_membuka_laporan(): void
    {
        [$pendingUser] = $this->makeShop('Toko Pending', Merchant::STATUS_PENDING);

        $this->actingAs($pendingUser)->get('/merchant/laporan')->assertForbidden();
    }

    // ── Kriteria 1: total recovered revenue dalam rupiah ─────────────────────

    public function test_recovered_revenue_tampil_dalam_format_rupiah(): void
    {
        // 3 × 6.000 = 18.000 dan 2 × 10.000 = 20.000 → 38.000
        $this->completed(3, 6000, 9000);
        $this->completed(2, 10000, 15000);

        $this->actingAs($this->merchantUser)
            ->get('/merchant/laporan')
            ->assertOk()
            ->assertSeeInOrder(['data-testid="recovered-revenue"', 'Rp38.000'], false);
    }

    // ── Kriteria 2: snapshot unit_cost, bukan harga batch terkini ────────────

    public function test_perhitungan_memakai_snapshot_unit_cost_bukan_harga_batch_terkini(): void
    {
        $this->completed(3, 6000, 9000);

        // Harga batch berubah setelah transaksi: laporan tidak boleh ikut berubah.
        $this->batch->update(['cost_price' => 99999, 'normal_price' => 88888, 'clearance_price' => 77777]);

        $this->actingAs($this->merchantUser)
            ->get('/merchant/laporan')
            ->assertSeeInOrder(['data-testid="recovered-revenue"', 'Rp18.000'], false)
            ->assertDontSee('Rp299.997');
    }

    public function test_total_penjualan_memakai_snapshot_unit_price(): void
    {
        $this->completed(3, 6000, 9000); // 27.000

        $this->actingAs($this->merchantUser)
            ->get('/merchant/laporan')
            ->assertSeeInOrder(['data-testid="sales-total"', 'Rp27.000'], false);
    }

    public function test_hanya_pesanan_completed_yang_dihitung(): void
    {
        $this->completed(1, 6000, 9000);
        foreach ([Order::STATUS_PENDING_PAYMENT, Order::STATUS_PAID, Order::STATUS_CANCELLED, Order::STATUS_DISPUTED] as $status) {
            $this->makeOrder($this->merchant, $this->batch, $status, 5, 6000, 9000);
        }

        $summary = app(ImpactCalculator::class)->summary(
            $this->merchant, Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()
        );

        $this->assertSame(6000.0, $summary['recovered_revenue']);
        $this->assertSame(1, $summary['orders_count']);
        $this->assertSame(1.0, $summary['units_sold']);
    }

    // ── Kriteria 3: riwayat harian dan bulanan ───────────────────────────────

    public function test_riwayat_harian_menampilkan_hari_yang_ada_penjualan(): void
    {
        $this->completed(2, 6000, 9000, Carbon::create(2026, 11, 3, 14, 0, 0, 'Asia/Jakarta'));
        $this->completed(1, 6000, 9000, Carbon::create(2026, 11, 3, 16, 0, 0, 'Asia/Jakarta'));
        $this->completed(4, 5000, 8000, Carbon::create(2026, 11, 10, 9, 0, 0, 'Asia/Jakarta'));

        $daily = app(ImpactCalculator::class)->dailyHistory($this->merchant, Carbon::now());

        $day3 = $daily->first(fn ($row) => $row['date']->day === 3);
        $this->assertSame(2, $day3['orders_count']);
        $this->assertSame(3.0, $day3['units_sold']);
        $this->assertSame(18000.0, $day3['recovered_revenue']);

        $day10 = $daily->first(fn ($row) => $row['date']->day === 10);
        $this->assertSame(20000.0, $day10['recovered_revenue']);

        // Bulan berjalan berhenti di hari ini (20 Nov), hari tanpa penjualan bernilai 0.
        $this->assertSame(20, $daily->count());
        $this->assertSame(0.0, $daily->first(fn ($row) => $row['date']->day === 5)['recovered_revenue']);

        $this->actingAs($this->merchantUser)
            ->get('/merchant/laporan')
            ->assertSeeInOrder(['data-testid="daily-rows"', '10 November 2026', '03 November 2026'], false);
    }

    public function test_riwayat_bulanan_memuat_enam_bulan_terakhir(): void
    {
        $this->completed(1, 6000, 9000, Carbon::create(2026, 11, 5, 9, 0, 0, 'Asia/Jakarta'));
        $this->completed(2, 6000, 9000, Carbon::create(2026, 10, 5, 9, 0, 0, 'Asia/Jakarta'));
        $this->completed(3, 6000, 9000, Carbon::create(2026, 5, 5, 9, 0, 0, 'Asia/Jakarta')); // Mei: di luar 6 bulan

        $monthly = app(ImpactCalculator::class)->monthlyHistory($this->merchant, Carbon::now(), 6);

        $this->assertCount(6, $monthly);
        $this->assertSame('2026-11', $monthly[0]['month']->format('Y-m'));
        $this->assertSame(6000.0, $monthly[0]['recovered_revenue']);
        $this->assertSame(12000.0, $monthly[1]['recovered_revenue']);
        $this->assertSame('2026-06', $monthly->last()['month']->format('Y-m'));
        $this->assertSame(0.0, $monthly->last()['recovered_revenue']);
        $this->assertSame(18000.0, $monthly->sum('recovered_revenue')); // pesanan Mei tidak ikut
    }

    // ── Filter periode ───────────────────────────────────────────────────────

    public function test_filter_periode_memisahkan_bulan(): void
    {
        $this->completed(1, 6000, 9000, Carbon::create(2026, 11, 5, 9, 0, 0, 'Asia/Jakarta'));
        $this->completed(2, 6000, 9000, Carbon::create(2026, 10, 5, 9, 0, 0, 'Asia/Jakarta'));

        // Default = bulan berjalan (November): hanya Rp6.000.
        $this->actingAs($this->merchantUser)->get('/merchant/laporan')
            ->assertSeeInOrder(['data-testid="recovered-revenue"', 'Rp6.000'], false);

        // Oktober: hanya Rp12.000.
        $this->actingAs($this->merchantUser)->get('/merchant/laporan?bulan=2026-10')
            ->assertSeeInOrder(['data-testid="recovered-revenue"', 'Rp12.000'], false);
    }

    public function test_filter_bulan_benar_saat_dibuka_tanggal_31(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 31, 10, 0, 0, 'Asia/Jakarta'));

        $response = $this->actingAs($this->merchantUser)->get('/merchant/laporan?bulan=2026-11')->assertOk();

        $this->assertSame('2026-11', $response->viewData('month')->format('Y-m'));
    }

    public function test_pesanan_di_batas_awal_dan_akhir_bulan_masuk_periode_yang_benar(): void
    {
        $this->completed(1, 6000, 9000, Carbon::create(2026, 10, 31, 23, 59, 59, 'Asia/Jakarta'));
        $this->completed(1, 7000, 9000, Carbon::create(2026, 11, 1, 0, 0, 0, 'Asia/Jakarta'));

        $calc = app(ImpactCalculator::class);

        $this->assertSame(6000.0, $calc->summary($this->merchant, Carbon::create(2026, 10, 1), Carbon::create(2026, 10, 31)->endOfMonth())['recovered_revenue']);
        $this->assertSame(7000.0, $calc->summary($this->merchant, Carbon::create(2026, 11, 1), Carbon::create(2026, 11, 30)->endOfMonth())['recovered_revenue']);
    }

    public function test_periode_tidak_valid_ditolak_dengan_pesan(): void
    {
        $this->actingAs($this->merchantUser)
            ->from('/merchant/laporan')
            ->get('/merchant/laporan?bulan=bukan-bulan')
            ->assertRedirect('/merchant/laporan')
            ->assertSessionHasErrors('bulan');
    }

    public function test_bulan_tanpa_penjualan_menampilkan_keterangan_kosong(): void
    {
        $this->actingAs($this->merchantUser)
            ->get('/merchant/laporan')
            ->assertOk()
            ->assertSee('Belum ada pesanan selesai')
            ->assertSeeInOrder(['data-testid="recovered-revenue"', 'Rp0'], false);
    }

    // ── Kriteria 4: hanya data toko sendiri ──────────────────────────────────

    public function test_penjual_hanya_melihat_data_tokonya_sendiri(): void
    {
        $this->completed(1, 6000, 9000); // milik toko ini: Rp6.000

        [, $otherMerchant, , $otherBatch] = $this->makeShop('Toko Lain');
        $this->makeOrder($otherMerchant, $otherBatch, Order::STATUS_COMPLETED, 100, 50000, 70000); // Rp5.000.000

        $this->actingAs($this->merchantUser)
            ->get('/merchant/laporan')
            ->assertSeeInOrder(['data-testid="recovered-revenue"', 'Rp6.000'], false)
            ->assertDontSee('Rp5.000.000')
            ->assertDontSee('Toko Lain');
    }

    // ── Kriteria 5: angka berubah setelah pesanan baru completed ─────────────

    public function test_angka_bertambah_setelah_ada_pesanan_completed_baru(): void
    {
        $this->completed(1, 6000, 9000);

        $this->actingAs($this->merchantUser)->get('/merchant/laporan')
            ->assertSeeInOrder(['data-testid="recovered-revenue"', 'Rp6.000'], false);

        $this->completed(4, 5000, 8000); // +20.000

        $this->actingAs($this->merchantUser)->get('/merchant/laporan')
            ->assertSeeInOrder(['data-testid="recovered-revenue"', 'Rp26.000'], false);
    }

    public function test_pesanan_belum_completed_menjadi_terhitung_setelah_serah_terima(): void
    {
        $order = $this->makeOrder($this->merchant, $this->batch, Order::STATUS_PAID, 2, 6000, 9000);
        $calc = app(ImpactCalculator::class);
        $from = Carbon::now()->startOfMonth();
        $to = Carbon::now()->endOfMonth();

        $this->assertSame(0.0, $calc->summary($this->merchant, $from, $to)['recovered_revenue']);

        $order->update(['status' => Order::STATUS_COMPLETED, 'completed_at' => Carbon::now('Asia/Jakarta')]);

        $this->assertSame(12000.0, $calc->summary($this->merchant, $from, $to)['recovered_revenue']);
    }

    public function test_completed_tanpa_completed_at_memakai_updated_at(): void
    {
        $order = $this->makeOrder($this->merchant, $this->batch, Order::STATUS_COMPLETED, 1, 6000, 9000);
        $order->forceFill(['completed_at' => null])->save();

        $summary = app(ImpactCalculator::class)->summary($this->merchant, Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth());

        $this->assertSame(6000.0, $summary['recovered_revenue']);
    }

    // ── Perputaran stok ──────────────────────────────────────────────────────

    public function test_perputaran_stok_unit_terjual_dibagi_total_terjual_dan_stok_aktif(): void
    {
        $this->batch->update(['qty_available' => 70]);
        $this->completed(30, 6000, 9000);

        // Batch kedaluwarsa dan batch toko lain tidak boleh ikut stok aktif.
        Batch::create([
            'product_id' => $this->product->id, 'lot_number' => 'LOT-OLD', 'qty_available' => 500,
            'cost_price' => 1, 'normal_price' => 2, 'expiry_date' => Carbon::today()->subDay(), 'status' => Batch::STATUS_EXPIRED,
        ]);
        [, , , $otherBatch] = $this->makeShop('Toko Lain');
        $otherBatch->update(['qty_available' => 999]);

        $turnover = app(ImpactCalculator::class)->stockTurnover($this->merchant, Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth());

        $this->assertSame(30.0, $turnover['units_sold']);
        $this->assertSame(70.0, $turnover['stock_on_hand']);
        $this->assertSame(30.0, $turnover['rate']);
    }

    public function test_perputaran_stok_kosong_bila_tidak_ada_stok_dan_penjualan(): void
    {
        $this->batch->update(['qty_available' => 0, 'status' => Batch::STATUS_SOLD]);

        $turnover = app(ImpactCalculator::class)->stockTurnover($this->merchant, Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth());

        $this->assertNull($turnover['rate']);
    }
}
