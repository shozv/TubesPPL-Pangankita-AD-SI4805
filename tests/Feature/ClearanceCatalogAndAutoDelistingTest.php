<?php

namespace Tests\Feature;

use App\Jobs\RefreshBatchStatuses;
use App\Models\Batch;
use App\Models\Category;
use App\Models\DiscountRule;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use App\Services\DiscountEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * PBI-05 — Publikasi Otomatis ke Katalog Pangan Clearance
 * PBI-06 — Auto-Delisting Produk Kedaluwarsa (Zero-Tolerance)
 *
 * Mencakup:
 *   - DiscountEngine: evaluateBatch, processAllBatches, resolveApplicableRule
 *   - ClearanceCatalogController: index (listing + cache), show (detail + guard PBI-06)
 *   - BatchController: clearance price dihitung langsung saat store/update
 *   - RefreshBatchStatuses: tidak menimpa status clearance
 *   - Command clearance:process
 *   - Cache Redis: flush setelah processAllBatches
 */
class ClearanceCatalogAndAutoDelistingTest extends TestCase
{
    use RefreshDatabase;

    // ── Helper factories ──────────────────────────────────────────────────────

    private function createMerchantAndProduct(string $storeName = 'Toko Pangan Berkah'): array
    {
        $user = User::factory()->create(['role' => User::ROLE_MERCHANT]);

        $merchant = Merchant::create([
            'user_id'             => $user->id,
            'store_name'          => $storeName,
            'address'             => 'Jl. Pangan Sejahtera No. 10',
            'city'                => 'Bandung',
            'district'            => 'Coblong',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);

        $category = Category::firstOrCreate(['name' => 'Roti & Kue']);

        $product = Product::create([
            'merchant_id'       => $merchant->id,
            'category_id'       => $category->id,
            'name'              => 'Roti Gandum Utuh',
            'unit'              => 'bungkus',
            'weight_kg_per_unit'=> 0.4,
        ]);

        return [$user->fresh(), $merchant->fresh(), $product];
    }

    private function makeBatch(Product $product, array $overrides = []): Batch
    {
        return Batch::create(array_merge([
            'product_id'    => $product->id,
            'lot_number'    => 'LOT-' . uniqid(),
            'qty_available' => 10,
            'cost_price'    => 5000,
            'normal_price'  => 20000,
            'expiry_date'   => Carbon::today()->addDays(3),
            'status'        => Batch::STATUS_NORMAL,
        ], $overrides));
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PBI-05 — DiscountEngine: evaluasi batch individual
    // ══════════════════════════════════════════════════════════════════════════

    /** H-7 pakai aturan default 25% → clearance_price = 15.000, status = clearance */
    public function test_batch_H7_gets_25pct_discount_from_default_rules(): void
    {
        [,, $product] = $this->createMerchantAndProduct();
        $batch = $this->makeBatch($product, [
            'normal_price' => 20000,
            'expiry_date'  => Carbon::today()->addDays(7),
        ]);

        $engine  = new DiscountEngine();
        $outcome = $engine->evaluateBatch($batch);

        $this->assertSame('discounted', $outcome);
        $batch->refresh();
        $this->assertSame(Batch::STATUS_CLEARANCE, $batch->status);
        $this->assertEqualsWithDelta(15000, (float) $batch->clearance_price, 0.01);
    }

    /** H-3 pakai aturan default 50% → clearance_price = 10.000 */
    public function test_batch_H3_gets_50pct_discount_from_default_rules(): void
    {
        [,, $product] = $this->createMerchantAndProduct();
        $batch = $this->makeBatch($product, [
            'normal_price' => 20000,
            'expiry_date'  => Carbon::today()->addDays(3),
        ]);

        (new DiscountEngine())->evaluateBatch($batch);

        $batch->refresh();
        $this->assertEqualsWithDelta(10000, (float) $batch->clearance_price, 0.01);
    }

    /** H-1 pakai aturan default 70% → clearance_price = 6.000 */
    public function test_batch_H1_gets_70pct_discount_from_default_rules(): void
    {
        [,, $product] = $this->createMerchantAndProduct();
        $batch = $this->makeBatch($product, [
            'normal_price' => 20000,
            'expiry_date'  => Carbon::today()->addDays(1),
        ]);

        (new DiscountEngine())->evaluateBatch($batch);

        $batch->refresh();
        $this->assertEqualsWithDelta(6000, (float) $batch->clearance_price, 0.01);
    }

    /** H-10 (di luar ambang > 7) tidak masuk clearance, status kembali normal */
    public function test_batch_H10_does_not_get_discount_and_stays_outside_clearance(): void
    {
        [,, $product] = $this->createMerchantAndProduct();
        $batch = $this->makeBatch($product, [
            'expiry_date' => Carbon::today()->addDays(10),
        ]);

        $outcome = (new DiscountEngine())->evaluateBatch($batch);

        $this->assertSame('normalized', $outcome);
        $batch->refresh();
        $this->assertNotSame(Batch::STATUS_CLEARANCE, $batch->status);
        $this->assertNull($batch->clearance_price);
    }

    /** min_price_floor menahan harga: normal 10.000, diskon 70%, floor 4.000 → harga 4.000 */
    public function test_min_price_floor_applied_correctly(): void
    {
        [, $merchant, $product] = $this->createMerchantAndProduct();

        DiscountRule::create([
            'merchant_id'    => $merchant->id,
            'min_days'       => 0,
            'max_days'       => 1,
            'discount_pct'   => 70,
            'min_price_floor'=> 4000,
            'is_active'      => true,
        ]);

        $batch = $this->makeBatch($product, [
            'normal_price' => 10000,
            'expiry_date'  => Carbon::today()->addDay(),
        ]);

        (new DiscountEngine())->evaluateBatch($batch);

        $batch->refresh();
        $this->assertEqualsWithDelta(4000, (float) $batch->clearance_price, 0.01);
    }

    /** Dua aturan cocok → yang dipakai persentase terbesar, bukan dijumlah */
    public function test_overlapping_rules_uses_highest_discount_not_stacked(): void
    {
        [, $merchant, $product] = $this->createMerchantAndProduct();

        DiscountRule::create([
            'merchant_id'  => $merchant->id,
            'min_days'     => 0,
            'max_days'     => 3,
            'discount_pct' => 40,
            'is_active'    => true,
        ]);

        DiscountRule::create([
            'merchant_id'  => $merchant->id,
            'min_days'     => 0,
            'max_days'     => 1,
            'discount_pct' => 65,
            'is_active'    => true,
        ]);

        $batch = $this->makeBatch($product, [
            'normal_price' => 10000,
            'expiry_date'  => Carbon::today()->addDay(), // masuk kedua aturan
        ]);

        (new DiscountEngine())->evaluateBatch($batch);

        $batch->refresh();
        // 10.000 × (1 - 65/100) = 3.500 — BUKAN 10.000 × (1 - 105/100)
        $this->assertEqualsWithDelta(3500, (float) $batch->clearance_price, 0.01);
    }

    /** Aturan is_active = false diabaikan → fallback ke default */
    public function test_inactive_rule_is_ignored_and_falls_back_to_default(): void
    {
        [, $merchant, $product] = $this->createMerchantAndProduct();

        DiscountRule::create([
            'merchant_id'  => $merchant->id,
            'min_days'     => 0,
            'max_days'     => 7,
            'discount_pct' => 90,
            'is_active'    => false, // non-aktif, harus diabaikan
        ]);

        $batch = $this->makeBatch($product, [
            'normal_price' => 20000,
            'expiry_date'  => Carbon::today()->addDays(1), // H-1 → default 70%
        ]);

        (new DiscountEngine())->evaluateBatch($batch);

        $batch->refresh();
        // Karena aturan merchant tidak aktif → fallback default 70%: 20.000 × 0.3 = 6.000
        $this->assertEqualsWithDelta(6000, (float) $batch->clearance_price, 0.01);
    }

    /** Stok 0 → status sold, clearance_price = null, outcome = skipped */
    public function test_zero_stock_batch_becomes_sold_not_clearance(): void
    {
        [,, $product] = $this->createMerchantAndProduct();
        $batch = $this->makeBatch($product, [
            'qty_available' => 0,
            'expiry_date'   => Carbon::today()->addDays(2),
        ]);

        $outcome = (new DiscountEngine())->evaluateBatch($batch);

        $this->assertSame('skipped', $outcome);
        $batch->refresh();
        $this->assertSame(Batch::STATUS_SOLD, $batch->status);
        $this->assertNull($batch->clearance_price);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PBI-05 — processAllBatches: statistik & flush cache
    // ══════════════════════════════════════════════════════════════════════════

    /** processAllBatches mengembalikan statistik yang benar */
    public function test_process_all_batches_returns_correct_stats(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        // 1 batch akan didiskon (H-1)
        $this->makeBatch($product, ['expiry_date' => Carbon::today()->addDay()]);

        // 1 batch akan di-delist (kedaluwarsa)
        $this->makeBatch($product, [
            'expiry_date'   => Carbon::yesterday(),
            'clearance_price'=> 5000,
        ]);

        // 1 batch akan dinormalisasi (H-14)
        $this->makeBatch($product, ['expiry_date' => Carbon::today()->addDays(14)]);

        $stats = (new DiscountEngine())->processAllBatches();

        $this->assertSame(1, $stats['discounted']);
        $this->assertSame(1, $stats['delisted']);
        $this->assertSame(1, $stats['normalized']);
    }

    /** processAllBatches flush cache setelah selesai */
    public function test_process_all_batches_flushes_catalog_cache(): void
    {
        // Isi cache dengan data dummy
        try {
            Cache::tags(['clearance_catalog'])->put('clearance_catalog_p1_cat_all', 'test-data', 60);
        } catch (\Exception) {
            Cache::put('clearance_catalog_p1_cat_all', 'test-data', 60);
        }

        (new DiscountEngine())->processAllBatches();

        // Setelah flush, key tidak boleh ada
        try {
            $val = Cache::tags(['clearance_catalog'])->get('clearance_catalog_p1_cat_all');
        } catch (\Exception) {
            $val = Cache::get('clearance_catalog_p1_cat_all');
        }
        $this->assertNull($val);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PBI-05 — Katalog publik: tampilan & konten
    // ══════════════════════════════════════════════════════════════════════════

    /** Halaman katalog dapat diakses publik dan menampilkan banner SKNF-07 */
    public function test_clearance_catalog_is_publicly_accessible_with_disclaimer_banner(): void
    {
        $response = $this->get(route('catalog.clearance'));

        $response->assertOk();
        $response->assertSee('Katalog Pangan Clearance');
        $response->assertSee('Perhatian Keamanan Konsumsi Produk Pangan Clearance (SKNF-07)');
        $response->assertSee('Produk wajib segera dikonsumsi sebelum tanggal kedaluwarsa');
    }

    /** Produk clearance muncul di katalog dengan label diskon, harga, dan sisa hari */
    public function test_clearance_batch_appears_in_catalog_with_correct_labels(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-SHOW-01',
            'qty_available'   => 8,
            'cost_price'      => 5000,
            'normal_price'    => 10000,
            'clearance_price' => 5000,
            'expiry_date'     => Carbon::today()->addDays(2),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);

        $response = $this->get(route('catalog.clearance'));

        $response->assertOk();
        $response->assertSee('Roti Gandum Utuh');
        $response->assertSee('Toko Pangan Berkah');
        $response->assertSee('Rp10.000');   // harga normal (coret)
        $response->assertSee('Rp5.000');    // harga clearance
        $response->assertSee('Hemat 50%');  // badge diskon
        $response->assertSee('Sisa 2 Hari'); // badge urgensi
    }

    /** Katalog kosong menampilkan pesan yang tepat */
    public function test_empty_catalog_shows_appropriate_message(): void
    {
        $response = $this->get(route('catalog.clearance'));

        $response->assertOk();
        $response->assertSee('Belum ada produk pangan clearance saat ini');
    }

    /** Filter kategori: hanya tampilkan batch dari kategori yang dipilih */
    public function test_category_filter_shows_only_matching_batches(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $otherCategory = Category::firstOrCreate(['name' => 'Minuman']);
        $otherProduct  = Product::create([
            'merchant_id'       => $product->merchant_id,
            'category_id'       => $otherCategory->id,
            'name'              => 'Jus Jeruk Segar',
            'unit'              => 'botol',
            'weight_kg_per_unit'=> 0.5,
        ]);

        // Batch dari kategori Roti & Kue
        Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-CAT-ROTI',
            'qty_available'   => 5,
            'cost_price'      => 5000,
            'normal_price'    => 10000,
            'clearance_price' => 5000,
            'expiry_date'     => Carbon::today()->addDays(2),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);

        // Batch dari kategori Minuman
        Batch::create([
            'product_id'      => $otherProduct->id,
            'lot_number'      => 'LOT-CAT-JUS',
            'qty_available'   => 5,
            'cost_price'      => 5000,
            'normal_price'    => 15000,
            'clearance_price' => 7500,
            'expiry_date'     => Carbon::today()->addDays(3),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);

        // Filter ke kategori Minuman
        $response = $this->get(route('catalog.clearance', ['category_id' => $otherCategory->id]));

        $response->assertOk();
        $response->assertSee('Jus Jeruk Segar');
        $response->assertDontSee('Roti Gandum Utuh');
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PBI-05 — Halaman detail produk clearance
    // ══════════════════════════════════════════════════════════════════════════

    /** Halaman detail produk clearance yang valid dapat diakses */
    public function test_valid_clearance_batch_detail_page_is_accessible(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $batch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-DETAIL-OK',
            'qty_available'   => 5,
            'cost_price'      => 5000,
            'normal_price'    => 20000,
            'clearance_price' => 10000,
            'expiry_date'     => Carbon::today()->addDays(3),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);

        $response = $this->get(route('catalog.clearance.show', $batch));

        $response->assertOk();
        $response->assertSee('Roti Gandum Utuh');
        $response->assertSee('LOT-DETAIL-OK');
        $response->assertSee('Rp20.000');       // harga normal
        $response->assertSee('Rp10.000');       // harga clearance
        $response->assertSee('Hemat 50%');      // badge diskon
        $response->assertSee('Peringatan Keamanan Konsumsi (SKNF-07)'); // banner SKNF-07
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PBI-06 — Auto-Delisting Zero-Tolerance
    // ══════════════════════════════════════════════════════════════════════════

    /** evaluateBatch: batch kedaluwarsa (daysLeft < 0) → STATUS_EXPIRED, clearance_price = null */
    public function test_expired_batch_is_delisted_with_null_clearance_price(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $batch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-EXPIRED-01',
            'qty_available'   => 10,
            'cost_price'      => 6000,
            'normal_price'    => 12000,
            'clearance_price' => 6000,  // sudah ada harga clearance sebelumnya
            'expiry_date'     => Carbon::yesterday(),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);

        $outcome = (new DiscountEngine())->evaluateBatch($batch);

        $this->assertSame('delisted', $outcome);
        $batch->refresh();
        $this->assertSame(Batch::STATUS_EXPIRED, $batch->status);
        $this->assertNull($batch->clearance_price);
        $this->assertTrue($batch->isExpired());
    }

    /** Batch expired tidak muncul di listing katalog */
    public function test_expired_batch_does_not_appear_in_clearance_catalog(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        Batch::create([
            'product_id'    => $product->id,
            'lot_number'    => 'LOT-INVISIBLE',
            'qty_available' => 10,
            'cost_price'    => 6000,
            'normal_price'  => 12000,
            'expiry_date'   => Carbon::yesterday(),
            'status'        => Batch::STATUS_EXPIRED,
        ]);

        $response = $this->get(route('catalog.clearance'));

        $response->assertOk();
        $response->assertDontSee('LOT-INVISIBLE');
    }

    /** Pembeli tidak bisa buka halaman detail batch yang sudah expired (→ 404) */
    public function test_buyer_cannot_access_expired_batch_detail_page(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $expiredBatch = Batch::create([
            'product_id'    => $product->id,
            'lot_number'    => 'LOT-EXP-DETAIL',
            'qty_available' => 10,
            'cost_price'    => 6000,
            'normal_price'  => 12000,
            'expiry_date'   => Carbon::yesterday(),
            'status'        => Batch::STATUS_EXPIRED,
        ]);

        $response = $this->get(route('catalog.clearance.show', $expiredBatch));

        $response->assertNotFound();
    }

    /** Pembeli tidak bisa buka halaman detail batch berstatus non-clearance (normal/warning) */
    public function test_buyer_cannot_access_non_clearance_batch_detail(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $normalBatch = Batch::create([
            'product_id'    => $product->id,
            'lot_number'    => 'LOT-NORMAL-NOSHOW',
            'qty_available' => 20,
            'cost_price'    => 6000,
            'normal_price'  => 12000,
            'expiry_date'   => Carbon::today()->addDays(30),
            'status'        => Batch::STATUS_NORMAL,
        ]);

        $response = $this->get(route('catalog.clearance.show', $normalBatch));

        $response->assertNotFound();
    }

    /** Batch kedaluwarsa tidak mendapat clearance_price baru (guard di evaluateBatch) */
    public function test_expired_batch_never_receives_new_clearance_price(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $batch = $this->makeBatch($product, [
            'expiry_date' => Carbon::yesterday(),
            'status'      => Batch::STATUS_EXPIRED,
        ]);

        (new DiscountEngine())->processAllBatches();

        $batch->refresh();
        $this->assertNull($batch->clearance_price);
        $this->assertSame(Batch::STATUS_EXPIRED, $batch->status);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PBI-05 — BatchController: clearance price dihitung langsung saat store/update
    // ══════════════════════════════════════════════════════════════════════════

    /** Menyimpan batch dengan expiry H-2 langsung dievaluasi → masuk clearance */
    public function test_store_batch_within_threshold_immediately_gets_clearance_price(): void
    {
        [$user, $merchant, $product] = $this->createMerchantAndProduct();

        $response = $this->actingAs($user)->post(route('merchant.inventory.store'), [
            'product_id'    => $product->id,
            'lot_number'    => 'LOT-STORE-CLR',
            'qty_available' => 10,
            'cost_price'    => 5000,
            'normal_price'  => 20000,
            'expiry_date'   => Carbon::today()->addDays(2)->format('Y-m-d'),
        ]);

        $response->assertRedirect(route('merchant.inventory.index'));

        $batch = Batch::where('lot_number', 'LOT-STORE-CLR')->firstOrFail();
        $this->assertSame(Batch::STATUS_CLEARANCE, $batch->status);
        $this->assertNotNull($batch->clearance_price);
        // H-2 → default 50% → 20.000 × 0.5 = 10.000
        $this->assertEqualsWithDelta(10000, (float) $batch->clearance_price, 0.01);
    }

    /** Update batch dari H-14 ke H-3 → langsung masuk clearance */
    public function test_update_batch_into_threshold_immediately_gets_clearance_price(): void
    {
        [$user,, $product] = $this->createMerchantAndProduct();

        $batch = $this->makeBatch($product, [
            'lot_number'   => 'LOT-UPD-CLR',
            'normal_price' => 20000,
            'expiry_date'  => Carbon::today()->addDays(14),
            'status'       => Batch::STATUS_NORMAL,
        ]);

        $response = $this->actingAs($user)->put(route('merchant.inventory.update', $batch), [
            'lot_number'    => 'LOT-UPD-CLR',
            'qty_available' => 10,
            'cost_price'    => 5000,
            'normal_price'  => 20000,
            'expiry_date'   => Carbon::today()->addDays(3)->format('Y-m-d'), // H-3 → 50%
        ]);

        $response->assertRedirect(route('merchant.inventory.index'));

        $batch->refresh();
        $this->assertSame(Batch::STATUS_CLEARANCE, $batch->status);
        $this->assertEqualsWithDelta(10000, (float) $batch->clearance_price, 0.01);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PBI-03 × PBI-05 — RefreshBatchStatuses tidak menimpa status clearance
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * RefreshBatchStatuses (PBI-03) TIDAK boleh mengubah status clearance menjadi
     * warning/critical/normal. Status clearance hanya boleh berubah oleh DiscountEngine.
     */
    public function test_refresh_batch_statuses_does_not_overwrite_clearance_status(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $clearanceBatch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-CLR-SAFE',
            'qty_available'   => 5,
            'cost_price'      => 5000,
            'normal_price'    => 10000,
            'clearance_price' => 5000,
            'expiry_date'     => Carbon::today()->addDays(3), // H-3 → normalnya jadi 'critical'
            'status'          => Batch::STATUS_CLEARANCE,     // sudah clearance
        ]);

        // Simulasi RefreshBatchStatuses (PBI-03) berjalan setelah clearance:process
        $notifier = $this->createMock(\App\Services\ExpiryNotificationService::class);
        $notifier->method('notifyFor')->willReturn(null);

        $job = new RefreshBatchStatuses();
        $job->handle($notifier);

        $clearanceBatch->refresh();

        // Status HARUS tetap clearance — tidak berubah ke critical
        $this->assertSame(
            Batch::STATUS_CLEARANCE,
            $clearanceBatch->status,
            'RefreshBatchStatuses tidak boleh menimpa status clearance dengan warning/critical.'
        );
        $this->assertNotNull($clearanceBatch->clearance_price);
    }

    /** RefreshBatchStatuses BOLEH menimpa clearance dengan expired (batch sudah lewat) */
    public function test_refresh_batch_statuses_can_mark_expired_clearance_batch(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $expiredClearanceBatch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-CLR-EXPIRED',
            'qty_available'   => 5,
            'cost_price'      => 5000,
            'normal_price'    => 10000,
            'clearance_price' => 3000,
            'expiry_date'     => Carbon::yesterday(),
            'status'          => Batch::STATUS_CLEARANCE, // masih clearance tapi sudah expired
        ]);

        $notifier = $this->createMock(\App\Services\ExpiryNotificationService::class);
        $notifier->method('notifyFor')->willReturn(null);

        $job = new RefreshBatchStatuses();
        $job->handle($notifier);

        $expiredClearanceBatch->refresh();

        // RefreshBatchStatuses boleh menimpa ke expired karena itu status final
        $this->assertSame(Batch::STATUS_EXPIRED, $expiredClearanceBatch->status);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PBI-05 — Command clearance:process
    // ══════════════════════════════════════════════════════════════════════════

    /** Perintah clearance:process berjalan sukses dan output yang benar */
    public function test_clearance_process_artisan_command_executes_successfully(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        // 1 batch akan didiskon (H-1)
        $this->makeBatch($product, [
            'lot_number'  => 'LOT-CMD-DISC',
            'expiry_date' => Carbon::today()->addDay(),
        ]);

        // 1 batch akan didelist (kedaluwarsa kemarin)
        $this->makeBatch($product, [
            'lot_number'  => 'LOT-CMD-EXP',
            'expiry_date' => Carbon::yesterday(),
        ]);

        $this->artisan('clearance:process')
            ->expectsOutputToContain('Memulai evaluasi batch clearance')
            ->expectsOutputToContain('Pembaruan selesai')
            ->assertSuccessful();
    }

    /** Mode --dry-run tidak mengubah data di database */
    public function test_clearance_process_dry_run_does_not_modify_database(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $batch = $this->makeBatch($product, [
            'lot_number'  => 'LOT-DRY-RUN',
            'expiry_date' => Carbon::today()->addDays(1),
            'status'      => Batch::STATUS_NORMAL,
        ]);

        $this->artisan('clearance:process --dry-run')
            ->expectsOutputToContain('DRY RUN')
            ->assertSuccessful();

        $batch->refresh();
        // Dengan --dry-run, status tidak berubah
        $this->assertSame(Batch::STATUS_NORMAL, $batch->status);
        $this->assertNull($batch->clearance_price);
    }
}
