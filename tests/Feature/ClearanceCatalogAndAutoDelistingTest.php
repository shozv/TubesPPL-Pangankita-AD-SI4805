<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\DiscountRule;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use App\Services\DiscountEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Pengujian PBI-05 (Publikasi Otomatis Katalog Clearance)
 * dan PBI-06 (Auto-Delisting Pangan Kedaluwarsa Zero-Tolerance).
 */
class ClearanceCatalogAndAutoDelistingTest extends TestCase
{
    use RefreshDatabase;

    private function createMerchantAndProduct(): array
    {
        $user = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $merchant = Merchant::create([
            'user_id' => $user->id,
            'store_name' => 'Toko Bahan Pangan Berkah',
            'address' => 'Jl. Pangan Sejahtera No. 10',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);

        $category = Category::firstOrCreate(['name' => 'Roti & Kue']);

        $product = Product::create([
            'merchant_id' => $merchant->id,
            'category_id' => $category->id,
            'name' => 'Roti Gandum Utuh',
            'unit' => 'bungkus',
            'weight_kg_per_unit' => 0.4,
        ]);

        return [$user, $merchant, $product];
    }

    /** PBI-05: Batch yang memasuki ambang otomatis mendapat clearance_price dan status clearance */
    public function test_batch_entering_threshold_gets_clearance_price_and_status(): void
    {
        [, , $product] = $this->createMerchantAndProduct();

        // Batch H-2 (rentang default 2-3 hari -> diskon 50%)
        $batch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-H2',
            'qty_available' => 15,
            'cost_price' => 8000,
            'normal_price' => 16000,
            'expiry_date' => Carbon::today()->addDays(2),
            'status' => Batch::STATUS_NORMAL,
        ]);

        $engine = new DiscountEngine();
        $outcome = $engine->evaluateBatch($batch);

        $this->assertEquals('discounted', $outcome);
        $batch->refresh();
        $this->assertEquals(Batch::STATUS_CLEARANCE, $batch->status);
        $this->assertEquals(8000, (float) $batch->clearance_price);
    }

    /** PBI-05: Katalog clearance menampilkan produk terdiskon lengkap dengan label potongan harga */
    public function test_clearance_catalog_displays_clearance_batches_and_discount_labels(): void
    {
        [, , $product] = $this->createMerchantAndProduct();

        $batch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-CLEAR-01',
            'qty_available' => 8,
            'cost_price' => 5000,
            'normal_price' => 10000,
            'clearance_price' => 5000,
            'expiry_date' => Carbon::today()->addDays(2),
            'status' => Batch::STATUS_CLEARANCE,
        ]);

        $response = $this->get(route('catalog.clearance'));

        $response->assertOk();
        $response->assertSee('Katalog Pangan Clearance');
        $response->assertSee('Roti Gandum Utuh');
        $response->assertSee('Toko Bahan Pangan Berkah');
        $response->assertSee('Rp10.000');
        $response->assertSee('Rp5.000');
        $response->assertSee('Hemat 50%');
        $response->assertSee('Sisa 2 Hari');
    }

    /** PBI-05: Katalog menampilkan banner disclaimer kepatuhan keamanan pangan (SKNF-07) */
    public function test_clearance_catalog_displays_safety_disclaimer_banner(): void
    {
        $response = $this->get(route('catalog.clearance'));

        $response->assertOk();
        $response->assertSee('Perhatian Keamanan Konsumsi Produk Pangan Clearance (SKNF-07)');
        $response->assertSee('Produk wajib segera dikonsumsi sebelum tanggal kedaluwarsa');
    }

    /** PBI-05 & PBI-06: Perintah console clearance:process berjalan sukses */
    public function test_clearance_process_artisan_command_executes_successfully(): void
    {
        [, , $product] = $this->createMerchantAndProduct();

        // 1 Batch H-1 (akan didiskon)
        Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-CMD-1',
            'qty_available' => 10,
            'cost_price' => 4000,
            'normal_price' => 10000,
            'expiry_date' => Carbon::today()->addDay(),
            'status' => Batch::STATUS_NORMAL,
        ]);

        // 1 Batch kedaluwarsa (akan didelist)
        Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-CMD-2',
            'qty_available' => 5,
            'cost_price' => 4000,
            'normal_price' => 10000,
            'expiry_date' => Carbon::yesterday(),
            'status' => Batch::STATUS_NORMAL,
        ]);

        $this->artisan('clearance:process')
            ->expectsOutputToContain('Memulai evaluasi batch clearance & auto-delisting...')
            ->expectsOutputToContain('Pembaruan batch clearance dan pembersihan produk kedaluwarsa selesai.')
            ->assertSuccessful();
    }

    /** PBI-06: Zero-Tolerance Auto-Delisting menandai batch kedaluwarsa sebagai expired */
    public function test_zero_tolerance_auto_delisting_marks_expired_batch(): void
    {
        [, , $product] = $this->createMerchantAndProduct();

        $expiredBatch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-EXPIRED-99',
            'qty_available' => 10,
            'cost_price' => 6000,
            'normal_price' => 12000,
            'clearance_price' => 6000,
            'expiry_date' => Carbon::yesterday(), // Melewati tanggal kedaluwarsa
            'status' => Batch::STATUS_CLEARANCE,
        ]);

        $engine = new DiscountEngine();
        $outcome = $engine->evaluateBatch($expiredBatch);

        $this->assertEquals('delisted', $outcome);
        $expiredBatch->refresh();
        $this->assertEquals(Batch::STATUS_EXPIRED, $expiredBatch->status);
        $this->assertNull($expiredBatch->clearance_price);
        $this->assertTrue($expiredBatch->isExpired());
    }

    /** PBI-06: Batch berstatus expired tidak muncul di katalog clearance publik */
    public function test_expired_batch_does_not_appear_in_clearance_catalog(): void
    {
        [, , $product] = $this->createMerchantAndProduct();

        Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-INVISIBLE',
            'qty_available' => 10,
            'cost_price' => 6000,
            'normal_price' => 12000,
            'expiry_date' => Carbon::yesterday(),
            'status' => Batch::STATUS_EXPIRED,
        ]);

        $response = $this->get(route('catalog.clearance'));

        $response->assertOk();
        $response->assertDontSee('LOT-INVISIBLE');
    }

    /** PBI-06: Pembeli tidak dapat membuka halaman detail batch expired (Zero-Tolerance 404) */
    public function test_buyer_cannot_access_expired_batch_detail(): void
    {
        [, , $product] = $this->createMerchantAndProduct();

        $expiredBatch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-DETAIL-EXP',
            'qty_available' => 10,
            'cost_price' => 6000,
            'normal_price' => 12000,
            'expiry_date' => Carbon::yesterday(),
            'status' => Batch::STATUS_EXPIRED,
        ]);

        $response = $this->get(route('catalog.clearance.show', $expiredBatch));

        $response->assertNotFound();
    }

    /** PBI-06: Batch dengan masa simpan masih panjang (> 7 hari) tidak masuk ke katalog clearance */
    public function test_batch_far_from_expiry_does_not_appear_in_clearance_catalog(): void
    {
        [, , $product] = $this->createMerchantAndProduct();

        $freshBatch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-FRESH-14',
            'qty_available' => 50,
            'cost_price' => 6000,
            'normal_price' => 12000,
            'expiry_date' => Carbon::today()->addDays(14),
            'status' => Batch::STATUS_NORMAL,
        ]);

        $engine = new DiscountEngine();
        $engine->evaluateBatch($freshBatch);

        $freshBatch->refresh();
        $this->assertEquals(Batch::STATUS_NORMAL, $freshBatch->status);
        $this->assertNull($freshBatch->clearance_price);

        $response = $this->get(route('catalog.clearance'));
        $response->assertDontSee('LOT-FRESH-14');
    }
}

