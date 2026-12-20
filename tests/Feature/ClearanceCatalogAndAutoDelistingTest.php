<?php

namespace Tests\Feature;

use App\Jobs\RefreshBatchStatuses;
use App\Models\Batch;
use App\Models\Cart;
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
 * Pengujian Terpadu:
 * PBI-05 — Publikasi Otomatis ke Katalog Pangan Clearance
 * PBI-06 — Auto-Delisting Produk Kedaluwarsa (Zero-Tolerance Expired Delisting, SKNF-07)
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
            'expiry_date'   => Carbon::today('Asia/Jakarta')->addDays(3),
            'status'        => Batch::STATUS_NORMAL,
        ], $overrides));
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PBI-05 — DISCOUNT ENGINE & PUBLIKASI KATALOG CLEARANCE
    // ══════════════════════════════════════════════════════════════════════════

    /** PBI-05: H-7 memakai diskon bawaan 25% */
    public function test_batch_H7_gets_25pct_discount_from_default_rules(): void
    {
        [,, $product] = $this->createMerchantAndProduct();
        $batch = $this->makeBatch($product, [
            'normal_price' => 20000,
            'expiry_date'  => Carbon::today('Asia/Jakarta')->addDays(7),
        ]);

        $engine  = new DiscountEngine();
        $outcome = $engine->evaluateBatch($batch);

        $this->assertSame('discounted', $outcome);
        $batch->refresh();
        $this->assertSame(Batch::STATUS_CLEARANCE, $batch->status);
        $this->assertEqualsWithDelta(15000, (float) $batch->clearance_price, 0.01);
    }

    /** PBI-05: H-3 memakai diskon bawaan 50% */
    public function test_batch_H3_gets_50pct_discount_from_default_rules(): void
    {
        [,, $product] = $this->createMerchantAndProduct();
        $batch = $this->makeBatch($product, [
            'normal_price' => 20000,
            'expiry_date'  => Carbon::today('Asia/Jakarta')->addDays(3),
        ]);

        (new DiscountEngine())->evaluateBatch($batch);

        $batch->refresh();
        $this->assertEqualsWithDelta(10000, (float) $batch->clearance_price, 0.01);
    }

    /** PBI-05: H-1 memakai diskon bawaan 70% */
    public function test_batch_H1_gets_70pct_discount_from_default_rules(): void
    {
        [,, $product] = $this->createMerchantAndProduct();
        $batch = $this->makeBatch($product, [
            'normal_price' => 20000,
            'expiry_date'  => Carbon::today('Asia/Jakarta')->addDays(1),
        ]);

        (new DiscountEngine())->evaluateBatch($batch);

        $batch->refresh();
        $this->assertEqualsWithDelta(6000, (float) $batch->clearance_price, 0.01);
    }

    /** PBI-05: H-10 di luar ambang batas tidak mendapat clearance_price */
    public function test_batch_H10_does_not_get_discount_and_stays_outside_clearance(): void
    {
        [,, $product] = $this->createMerchantAndProduct();
        $batch = $this->makeBatch($product, [
            'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(10),
        ]);

        $outcome = (new DiscountEngine())->evaluateBatch($batch);

        $this->assertSame('normalized', $outcome);
        $batch->refresh();
        $this->assertNotSame(Batch::STATUS_CLEARANCE, $batch->status);
        $this->assertNull($batch->clearance_price);
    }

    /** PBI-05: min_price_floor menahan penurunan harga */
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
            'expiry_date'  => Carbon::today('Asia/Jakarta')->addDay(),
        ]);

        (new DiscountEngine())->evaluateBatch($batch);

        $batch->refresh();
        $this->assertEqualsWithDelta(4000, (float) $batch->clearance_price, 0.01);
    }

    /** PBI-05: Aturan tumpang tindih memakai diskon tertinggi (tidak ditumpuk) */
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
            'expiry_date'  => Carbon::today('Asia/Jakarta')->addDay(),
        ]);

        (new DiscountEngine())->evaluateBatch($batch);

        $batch->refresh();
        $this->assertEqualsWithDelta(3500, (float) $batch->clearance_price, 0.01);
    }

    /** PBI-05: Tampilan katalog publik dengan label diskon dan disclaimer banner SKNF-07 */
    public function test_clearance_catalog_displays_clearance_batches_and_discount_labels(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-CLEAR-01',
            'qty_available'   => 8,
            'cost_price'      => 5000,
            'normal_price'    => 10000,
            'clearance_price' => 5000,
            'expiry_date'     => Carbon::today('Asia/Jakarta')->addDays(2),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);

        $response = $this->get(route('catalog.clearance'));

        $response->assertOk();
        $response->assertSee('Katalog Pangan Clearance');
        $response->assertSee('Roti Gandum Utuh');
        $response->assertSee('Toko Pangan Berkah');
        $response->assertSee('Rp10.000');
        $response->assertSee('Rp5.000');
        $response->assertSee('-50%');
        $response->assertSee('H-2');
        $response->assertSee('Perhatian Keamanan Konsumsi Produk Pangan Clearance (SKNF-07)');
    }

    /** PBI-05: Katalog clearance mendukung caching baik dengan tag maupun driver non-tag */
    public function test_clearance_catalog_cache_works_reliably(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-CACHE-TEST',
            'qty_available'   => 5,
            'cost_price'      => 4000,
            'normal_price'    => 10000,
            'clearance_price' => 5000,
            'expiry_date'     => Carbon::today('Asia/Jakarta')->addDays(2),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);

        // Request pertama (warm cache)
        $first = $this->get(route('catalog.clearance'));
        $first->assertOk();
        $first->assertSee('Roti Gandum Utuh');

        // Request kedua (serve from cache)
        $second = $this->get(route('catalog.clearance'));
        $second->assertOk();
        $second->assertSee('Roti Gandum Utuh');
    }

    /** PBI-05: hanya tampilan utama yang di-cache; pencarian, filter, lokasi, dan nilai URL bebas selalu membaca database */
    public function test_only_main_catalog_view_is_cached(): void
    {
        [,, $product] = $this->createMerchantAndProduct();
        Batch::create([
            'product_id' => $product->id, 'lot_number' => 'LOT-CACHE', 'qty_available' => 5, 'cost_price' => 5000,
            'normal_price' => 10000, 'clearance_price' => 5000, 'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(2),
            'status' => Batch::STATUS_CLEARANCE,
        ]);
        $url = fn (string $query) => route('catalog.clearance') . $query;
        $utama = ['', '?tab=kritis'];
        $langsung = ['?search=Berkah', '?category_id=' . $product->category_id, '?diskon=acak', '?sort=harga_asc',
            '?lat=-6.9&lng=107.6', '?sort=acak', '?tab=acak'];

        foreach ([...$utama, ...$langsung] as $query) {
            $this->get($url($query))->assertOk()->assertSee('Roti Gandum Utuh');
        }

        // diubah tanpa membersihkan cache
        $product->update(['name' => 'Nama Setelah Diubah']);

        foreach ($utama as $query) {
            $this->get($url($query))->assertSee('Roti Gandum Utuh')->assertDontSee('Nama Setelah Diubah');
        }
        foreach ($langsung as $query) {
            $this->get($url($query))->assertSee('Nama Setelah Diubah');
        }
    }

    /** PBI-05: BatchController store & update langsung menghitung clearance_price */
    public function test_batch_controller_calculates_clearance_price_on_store_and_update(): void
    {
        [$user, , $product] = $this->createMerchantAndProduct();

        $storeResponse = $this->actingAs($user)->post(route('merchant.inventory.store'), [
            'product_id'    => $product->id,
            'lot_number'    => 'LOT-DIRECT-01',
            'qty_available' => 15,
            'cost_price'    => 5000,
            'normal_price'  => 20000,
            'expiry_date'   => Carbon::today('Asia/Jakarta')->addDays(2)->format('Y-m-d'),
        ]);

        $storeResponse->assertRedirect(route('merchant.inventory.index'));
        $batch = Batch::where('product_id', $product->id)->latest('id')->firstOrFail();
        $this->assertSame(Batch::STATUS_CLEARANCE, $batch->status);
        $this->assertEqualsWithDelta(10000, (float) $batch->clearance_price, 0.01);

        // Update ke H-1 (diskon 70%)
        $updateResponse = $this->actingAs($user)->put(route('merchant.inventory.update', $batch), [
            'lot_number'    => 'LOT-DIRECT-01',
            'qty_available' => 12,
            'cost_price'    => 5000,
            'normal_price'  => 20000,
            'expiry_date'   => Carbon::today('Asia/Jakarta')->addDay()->format('Y-m-d'),
        ]);

        $updateResponse->assertRedirect(route('merchant.inventory.index'));
        $batch->refresh();
        $this->assertSame(Batch::STATUS_CLEARANCE, $batch->status);
        $this->assertEqualsWithDelta(6000, (float) $batch->clearance_price, 0.01);
    }

    /** PBI-03 × PBI-05: Job batches:refresh-status TIDAK menimpa status clearance */
    public function test_refresh_batch_statuses_job_does_not_overwrite_clearance_status(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $batch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-PROTECT-CLR',
            'qty_available'   => 10,
            'cost_price'      => 4000,
            'normal_price'    => 10000,
            'clearance_price' => 5000,
            'expiry_date'     => Carbon::today('Asia/Jakarta')->addDays(3),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);

        $notifier = $this->createMock(\App\Services\ExpiryNotificationService::class);
        $notifier->method('notifyFor')->willReturn(null);

        (new RefreshBatchStatuses())->handle($notifier);

        $batch->refresh();
        $this->assertSame(Batch::STATUS_CLEARANCE, $batch->status);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PBI-06 — ZERO-TOLERANCE AUTO-DELISTING PRODUK KEDALUWARSA
    // ══════════════════════════════════════════════════════════════════════════

    /** PBI-06: Batch kedaluwarsa otomatis berubah menjadi status expired dan clearance_price dikosongkan */
    public function test_expired_batch_is_delisted_and_clearance_price_is_nulled(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $batch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-EXPIRED-NOW',
            'qty_available'   => 10,
            'cost_price'      => 6000,
            'normal_price'    => 12000,
            'clearance_price' => 6000,
            'expiry_date'     => Carbon::yesterday('Asia/Jakarta'),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);

        $outcome = (new DiscountEngine())->evaluateBatch($batch);

        $this->assertSame('delisted', $outcome);
        $batch->refresh();
        $this->assertSame(Batch::STATUS_EXPIRED, $batch->status);
        $this->assertNull($batch->clearance_price);
        $this->assertTrue($batch->isExpired());
    }

    /** PBI-06: Batch expired tidak muncul di katalog clearance publik */
    public function test_expired_batch_does_not_appear_in_clearance_catalog(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        Batch::create([
            'product_id'    => $product->id,
            'lot_number'    => 'LOT-EXPIRED-HIDDEN',
            'qty_available' => 10,
            'cost_price'    => 6000,
            'normal_price'  => 12000,
            'expiry_date'   => Carbon::yesterday('Asia/Jakarta'),
            'status'        => Batch::STATUS_EXPIRED,
        ]);

        $response = $this->get(route('catalog.clearance'));

        $response->assertOk();
        $response->assertDontSee('LOT-EXPIRED-HIDDEN');
    }

    /** PBI-06: Batch expired tidak muncul dalam hasil pencarian kata kunci katalog */
    public function test_expired_batch_does_not_appear_in_catalog_search_results(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        Batch::create([
            'product_id'    => $product->id,
            'lot_number'    => 'LOT-SEARCH-EXPIRED',
            'qty_available' => 10,
            'cost_price'    => 6000,
            'normal_price'  => 12000,
            'expiry_date'   => Carbon::yesterday('Asia/Jakarta'),
            'status'        => Batch::STATUS_EXPIRED,
        ]);

        $response = $this->get(route('catalog.clearance', ['search' => 'Roti Gandum']));

        $response->assertOk();
        $response->assertDontSee('LOT-SEARCH-EXPIRED');
    }

    /** PBI-06: Pembeli tidak dapat membuka halaman detail batch expired (Zero-Tolerance 404) */
    public function test_buyer_cannot_access_expired_batch_detail(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $expiredBatch = Batch::create([
            'product_id'    => $product->id,
            'lot_number'    => 'LOT-DETAIL-EXPIRED',
            'qty_available' => 10,
            'cost_price'    => 6000,
            'normal_price'  => 12000,
            'expiry_date'   => Carbon::yesterday('Asia/Jakarta'),
            'status'        => Batch::STATUS_EXPIRED,
        ]);

        $response = $this->get(route('catalog.clearance.show', $expiredBatch));

        $response->assertNotFound();
    }

    /** PBI-06: Pembeli tidak dapat menambahkan batch expired ke keranjang belanja walau tahu linknya */
    public function test_buyer_cannot_add_expired_batch_to_cart(): void
    {
        [,, $product] = $this->createMerchantAndProduct();
        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);

        $expiredBatch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-CART-EXP',
            'qty_available'   => 10,
            'cost_price'      => 6000,
            'normal_price'    => 12000,
            'clearance_price' => null,
            'expiry_date'     => Carbon::yesterday('Asia/Jakarta'),
            'status'          => Batch::STATUS_EXPIRED,
        ]);

        $response = $this->actingAs($buyer)->post(route('cart.add', $expiredBatch), [
            'qty' => 1,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('cart_items', [
            'batch_id' => $expiredBatch->id,
        ]);
    }

    /** PBI-06: Pembeli dapat menambahkan batch clearance aktif yang sah ke keranjang */
    public function test_buyer_can_add_valid_clearance_batch_to_cart(): void
    {
        [,, $product] = $this->createMerchantAndProduct();
        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);

        $validBatch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-CART-VALID',
            'qty_available'   => 10,
            'cost_price'      => 5000,
            'normal_price'    => 10000,
            'clearance_price' => 5000,
            'expiry_date'     => Carbon::today('Asia/Jakarta')->addDays(2),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);

        $response = $this->actingAs($buyer)->post(route('cart.add', $validBatch), [
            'qty' => 2,
        ]);

        $response->assertSessionHas('status');
        $this->assertDatabaseHas('cart_items', [
            'batch_id' => $validBatch->id,
            'qty'      => 2,
        ]);
    }

    /** PBI-06: Data batch expired tetap tersimpan utuh di database (Audit & Laporan) */
    public function test_expired_batches_remain_in_database_for_audit(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $batch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-AUDIT-PERSIST',
            'qty_available'   => 5,
            'cost_price'      => 5000,
            'normal_price'    => 10000,
            'clearance_price' => 5000,
            'expiry_date'     => Carbon::yesterday('Asia/Jakarta'),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);

        (new DiscountEngine())->processAllBatches();

        // Pastikan baris data tidak terhapus (tetap ada di tabel batches)
        $this->assertDatabaseHas('batches', [
            'id'              => $batch->id,
            'lot_number'      => 'LOT-AUDIT-PERSIST',
            'status'          => Batch::STATUS_EXPIRED,
            'clearance_price' => null,
        ]);
    }

    /** PBI-06: Command batches:delist-expired berjalan sukses dan mendukung mode --dry-run */
    public function test_delist_expired_batches_command_executes_successfully(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $batch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-CMD-DELIST',
            'qty_available'   => 5,
            'cost_price'      => 4000,
            'normal_price'    => 8000,
            'clearance_price' => 4000,
            'expiry_date'     => Carbon::yesterday('Asia/Jakarta'),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);

        // Tes mode --dry-run
        $this->artisan('batches:delist-expired --dry-run')
            ->expectsOutputToContain('Mode --dry-run aktif')
            ->assertSuccessful();

        $batch->refresh();
        $this->assertSame(Batch::STATUS_CLEARANCE, $batch->status); // tidak berubah saat dry-run

        // Tes eksekusi sebenarnya
        $this->artisan('batches:delist-expired')
            ->expectsOutputToContain('Sukses mendelist')
            ->assertSuccessful();

        $batch->refresh();
        $this->assertSame(Batch::STATUS_EXPIRED, $batch->status);
        $this->assertNull($batch->clearance_price);
    }

    /** PBI-06: batch sold dan wasted yang lewat tanggal tidak diubah menjadi expired (B-06) */
    public function test_delist_expired_batches_command_skips_sold_and_wasted_batches(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $soldBatch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-SOLD-EXPIRED',
            'qty_available'   => 0,
            'cost_price'      => 4000,
            'normal_price'    => 8000,
            'clearance_price' => null,
            'expiry_date'     => Carbon::yesterday('Asia/Jakarta'),
            'status'          => Batch::STATUS_SOLD,
        ]);

        $wastedBatch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-WASTED-EXPIRED',
            'qty_available'   => 3,
            'cost_price'      => 4000,
            'normal_price'    => 8000,
            'clearance_price' => null,
            'expiry_date'     => Carbon::yesterday('Asia/Jakarta'),
            'status'          => Batch::STATUS_WASTED,
        ]);

        $this->artisan('batches:delist-expired')->assertSuccessful();

        $soldBatch->refresh();
        $wastedBatch->refresh();

        $this->assertSame(Batch::STATUS_SOLD, $soldBatch->status);
        $this->assertSame(Batch::STATUS_WASTED, $wastedBatch->status);
    }

    /** PBI-06: Zero-tolerance tetap berlaku jika expiry_date sudah lewat walau status belum sempat diubah ke expired */
    public function test_buyer_cannot_access_detail_or_add_to_cart_when_expiry_passed_even_if_status_still_clearance(): void
    {
        [,, $product] = $this->createMerchantAndProduct();
        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);

        $staleBatch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-STALE-CLEARANCE',
            'qty_available'   => 8,
            'cost_price'      => 5000,
            'normal_price'    => 10000,
            'clearance_price' => 5000,
            'expiry_date'     => Carbon::yesterday('Asia/Jakarta'),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);

        $this->get(route('catalog.clearance.show', $staleBatch))
            ->assertNotFound();

        $this->actingAs($buyer)
            ->post(route('cart.add', $staleBatch), ['qty' => 1])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('cart_items', [
            'batch_id' => $staleBatch->id,
        ]);
    }

    /** PBI-06: Command batches:delist-expired tidak menonaktifkan batch yang kedaluwarsanya masih hari ini (H-0) */
    public function test_delist_expired_batches_command_does_not_affect_valid_today_batch(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $todayBatch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-VALID-TODAY',
            'qty_available'   => 5,
            'cost_price'      => 4000,
            'normal_price'    => 8000,
            'clearance_price' => 2400,
            'expiry_date'     => Carbon::today('Asia/Jakarta'),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);

        $this->artisan('batches:delist-expired')
            ->assertSuccessful();

        $todayBatch->refresh();
        $this->assertSame(Batch::STATUS_CLEARANCE, $todayBatch->status);
        $this->assertEqualsWithDelta(2400, (float) $todayBatch->clearance_price, 0.01);
    }

    /** PBI-05: Command clearance:process --dry-run tidak mengubah status dan clearance_price batch di database */
    public function test_clearance_process_dry_run_does_not_modify_batches(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $normalBatch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-DRYRUN-NORMAL',
            'qty_available'   => 10,
            'cost_price'      => 5000,
            'normal_price'    => 20000,
            'clearance_price' => null,
            'expiry_date'     => Carbon::today('Asia/Jakarta')->addDays(2),
            'status'          => Batch::STATUS_NORMAL,
        ]);

        $this->artisan('clearance:process --dry-run')
            ->expectsOutputToContain('DRY RUN')
            ->assertSuccessful();

        $normalBatch->refresh();
        $this->assertSame(Batch::STATUS_NORMAL, $normalBatch->status);
        $this->assertNull($normalBatch->clearance_price);
    }

    /** PBI-05: Command clearance:process --flush-only hanya membersihkan cache tanpa mengubah data batch */
    public function test_clearance_process_flush_only_clears_cache_without_modifying_batches(): void
    {
        [,, $product] = $this->createMerchantAndProduct();

        $batch = Batch::create([
            'product_id'      => $product->id,
            'lot_number'      => 'LOT-FLUSH-ONLY',
            'qty_available'   => 10,
            'cost_price'      => 5000,
            'normal_price'    => 20000,
            'clearance_price' => null,
            'expiry_date'     => Carbon::today('Asia/Jakarta')->addDays(2),
            'status'          => Batch::STATUS_NORMAL,
        ]);

        $this->get(route('catalog.clearance'))->assertOk();

        $this->artisan('clearance:process --flush-only')
            ->expectsOutputToContain('Cache katalog clearance berhasil dibersihkan')
            ->assertSuccessful();

        $batch->refresh();
        $this->assertSame(Batch::STATUS_NORMAL, $batch->status);
        $this->assertNull($batch->clearance_price);
    }

    /** PBI-05: Batch dari merchant yang belum terverifikasi tidak masuk scopeClearance dan ditolak 404 pada halaman detail */
    public function test_unverified_merchant_batch_is_excluded_from_clearance_scope_and_detail(): void
    {
        [,, $verifiedProduct] = $this->createMerchantAndProduct('Toko Terverifikasi');

        $pendingUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $pendingMerchant = Merchant::create([
            'user_id'             => $pendingUser->id,
            'store_name'          => 'Toko Pending',
            'address'             => 'Jl. Belum Verified No. 1',
            'city'                => 'Bandung',
            'district'            => 'Coblong',
            'verification_status' => Merchant::STATUS_PENDING,
        ]);
        $pendingProduct = Product::create([
            'merchant_id'        => $pendingMerchant->id,
            'category_id'        => $verifiedProduct->category_id,
            'name'               => 'Roti Toko Pending',
            'unit'               => 'pcs',
            'weight_kg_per_unit' => 0.3,
        ]);

        $pendingBatch = Batch::create([
            'product_id'      => $pendingProduct->id,
            'lot_number'      => 'LOT-UNVERIFIED-MERCHANT',
            'qty_available'   => 10,
            'cost_price'      => 4000,
            'normal_price'    => 10000,
            'clearance_price' => 5000,
            'expiry_date'     => Carbon::today('Asia/Jakarta')->addDays(2),
            'status'          => Batch::STATUS_CLEARANCE,
        ]);

        $this->assertFalse(Batch::clearance()->whereKey($pendingBatch->id)->exists());

        $this->get(route('catalog.clearance.show', $pendingBatch))
            ->assertNotFound();
    }
}
