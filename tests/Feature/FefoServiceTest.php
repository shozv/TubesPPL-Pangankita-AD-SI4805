<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use App\Services\FefoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * PBI-02 — Alokasi stok berbasis FEFO.
 */
class FefoServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => User::ROLE_MERCHANT]);

        Merchant::create([
            'user_id' => $this->user->id,
            'store_name' => 'Toko FEFO',
            'address' => 'Jl. Uji 2',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => Merchant::STATUS_VERIFIED,
            'verified_at' => Carbon::now(),
        ]);

        $this->product = Product::create([
            'merchant_id' => $this->user->fresh()->merchant->id,
            'category_id' => Category::create(['name' => 'Bakery'])->id,
            'name' => 'Roti FEFO',
            'unit' => 'pack',
            'weight_kg_per_unit' => 0.4,
        ]);
    }

    private function batch(string $lot, int $daysToExpiry, float $qty, float $normal = 12000, float $cost = 8000): Batch
    {
        return Batch::create([
            'product_id' => $this->product->id,
            'lot_number' => $lot,
            'qty_available' => $qty,
            'cost_price' => $cost,
            'normal_price' => $normal,
            'expiry_date' => Carbon::today()->addDays($daysToExpiry),
            'status' => Batch::statusFromDaysLeft($daysToExpiry),
        ]);
    }

    public function test_daftar_stok_urut_kedaluwarsa_terdekat(): void
    {
        $this->batch('LOT-C', 20, 5);
        $this->batch('LOT-A', 2, 5);
        $this->batch('LOT-B', 9, 5);

        $lots = app(FefoService::class)
            ->orderedBatchesForMerchant($this->user->fresh()->merchant)
            ->pluck('lot_number')
            ->all();

        $this->assertSame(['LOT-A', 'LOT-B', 'LOT-C'], $lots);
    }

    public function test_urutan_tetap_benar_setelah_batch_baru_dan_dihapus(): void
    {
        $a = $this->batch('LOT-A', 10, 5);
        $this->batch('LOT-B', 30, 5);

        // batch baru dengan kedaluwarsa lebih dekat harus naik ke atas
        $baru = $this->batch('LOT-0', 1, 5);
        $lots = app(FefoService::class)
            ->orderedBatchesForMerchant($this->user->fresh()->merchant)
            ->pluck('lot_number')
            ->all();
        $this->assertSame(['LOT-0', 'LOT-A', 'LOT-B'], $lots);

        // setelah batch teratas dihapus, urutan tetap
        $baru->delete();
        $a->update(['qty_available' => 3]);
        $lots = app(FefoService::class)
            ->orderedBatchesForMerchant($this->user->fresh()->merchant)
            ->pluck('lot_number')
            ->all();
        $this->assertSame(['LOT-A', 'LOT-B'], $lots);
    }

    public function test_urutan_ikut_berubah_setelah_tanggal_kedaluwarsa_diubah(): void
    {
        $this->batch('LOT-A', 5, 5);
        $b = $this->batch('LOT-B', 30, 5);

        // tanggal LOT-B dimajukan sehingga kini paling dekat kedaluwarsa
        $b->update(['expiry_date' => Carbon::today()->addDay()]);

        $lots = app(FefoService::class)
            ->orderedBatchesForMerchant($this->user->fresh()->merchant)
            ->pluck('lot_number')
            ->all();
        $this->assertSame(['LOT-B', 'LOT-A'], $lots);
        $this->assertSame('LOT-B', app(FefoService::class)->allocate($this->product, 1)['lines'][0]['lot_number']);
    }

    public function test_alokasi_memakai_batch_terdekat_dulu(): void
    {
        $dekat = $this->batch('LOT-DEKAT', 2, 4);
        $this->batch('LOT-JAUH', 25, 10);

        $result = app(FefoService::class)->allocate($this->product, 3);

        $this->assertTrue($result['complete']);
        $this->assertCount(1, $result['lines']);
        $this->assertSame($dekat->id, $result['lines'][0]['batch_id']);
        $this->assertSame(3.0, $result['lines'][0]['qty']);
    }

    public function test_alokasi_lanjut_ke_batch_berikutnya_kalau_kurang(): void
    {
        $dekat = $this->batch('LOT-DEKAT', 2, 4);
        $jauh = $this->batch('LOT-JAUH', 25, 10);

        $result = app(FefoService::class)->allocate($this->product, 9);

        $this->assertTrue($result['complete']);
        $this->assertSame(9.0, $result['allocated']);
        $this->assertCount(2, $result['lines']);
        $this->assertSame($dekat->id, $result['lines'][0]['batch_id']);
        $this->assertSame(4.0, $result['lines'][0]['qty']);
        $this->assertSame($jauh->id, $result['lines'][1]['batch_id']);
        $this->assertSame(5.0, $result['lines'][1]['qty']);
    }

    public function test_stok_kurang_dilaporkan_sebagai_shortfall(): void
    {
        $this->batch('LOT-A', 5, 3);

        $result = app(FefoService::class)->allocate($this->product, 10);

        $this->assertFalse($result['complete']);
        $this->assertSame(3.0, $result['allocated']);
        $this->assertSame(7.0, $result['shortfall']);
    }

    public function test_batch_lewat_tanggal_tidak_dialokasikan_walau_status_belum_diperbarui(): void
    {
        // Status masih 'normal' (scheduler belum jalan), tetapi tanggal sudah lewat.
        Batch::create([
            'product_id' => $this->product->id,
            'lot_number' => 'LOT-BASI',
            'qty_available' => 20,
            'cost_price' => 8000,
            'normal_price' => 12000,
            'expiry_date' => Carbon::today()->subDay(),
            'status' => Batch::STATUS_NORMAL,
        ]);
        $this->batch('LOT-SAH', 10, 3);

        $result = app(FefoService::class)->allocate($this->product, 3);

        $this->assertCount(1, $result['lines']);
        $this->assertSame('LOT-SAH', $result['lines'][0]['lot_number']);
        $this->assertCount(1, app(FefoService::class)->orderedBatchesForProduct($this->product));
    }

    public function test_batch_berstatus_final_tidak_dialokasikan_walau_ada_stok_dan_tanggal_aman(): void
    {
        foreach ([Batch::STATUS_WASTED, Batch::STATUS_EXPIRED, Batch::STATUS_SOLD] as $i => $status) {
            Batch::create([
                'product_id' => $this->product->id,
                'lot_number' => "LOT-{$status}",
                'qty_available' => 9,
                'cost_price' => 8000,
                'normal_price' => 12000,
                'expiry_date' => Carbon::today()->addDays(2 + $i),
                'status' => $status,
            ]);
        }
        $this->batch('LOT-SAH', 9, 4);

        $result = app(FefoService::class)->allocate($this->product, 4);

        $this->assertSame(['LOT-SAH'], array_column($result['lines'], 'lot_number'));
        $this->assertCount(1, app(FefoService::class)->orderedBatchesForMerchant($this->user->merchant, true));
    }

    public function test_batch_kedaluwarsa_dan_qty_nol_tidak_dialokasikan(): void
    {
        $this->batch('LOT-EXPIRED', -2, 50);
        $this->batch('LOT-KOSONG', 5, 0);
        $this->batch('LOT-SAH', 8, 6);

        $result = app(FefoService::class)->allocate($this->product, 5);

        $this->assertTrue($result['complete']);
        $this->assertCount(1, $result['lines']);
        $this->assertSame('LOT-SAH', $result['lines'][0]['lot_number']);
    }

    public function test_harga_pakai_clearance_kalau_sudah_ada(): void
    {
        $batch = $this->batch('LOT-DISKON', 3, 5, 12000);
        $batch->update(['clearance_price' => 6000]);

        $result = app(FefoService::class)->allocate($this->product, 1);

        $this->assertSame(6000.0, $result['lines'][0]['unit_price']);
    }

    public function test_halaman_inventaris_memakai_urutan_fefo(): void
    {
        $this->batch('LOT-JAUH', 30, 5);
        $this->batch('LOT-DEKAT', 3, 5);

        $this->actingAs($this->user->fresh())
            ->get('/merchant/inventaris')
            ->assertOk()
            ->assertSeeInOrder(['LOT-DEKAT', 'LOT-JAUH']);
    }

    public function test_request_nol_tidak_mengambil_apa_pun(): void
    {
        $this->batch('LOT-A', 5, 5);

        $result = app(FefoService::class)->allocate($this->product, 0);

        $this->assertTrue($result['complete']);
        $this->assertSame(0.0, $result['allocated']);
        $this->assertCount(0, $result['lines']);
    }
}
