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
 * PBI-04 — Konfigurasi aturan dynamic pricing bertingkat.
 * Memvalidasi seluruh kriteria penerimaan di docs/backlog/PBI-04-aturan-diskon-bertingkat.md
 * dan docs/DECISIONS-DISKON.md.
 */
class DiscountRuleTest extends TestCase
{
    use RefreshDatabase;

    private function createMerchant(string $storeName = 'Toko Roti Demo'): array
    {
        $user = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $merchant = Merchant::create([
            'user_id' => $user->id,
            'store_name' => $storeName,
            'address' => 'Jl. Pangan 123',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);

        return [$user->fresh(), $merchant->fresh()];
    }

    private function createProduct(Merchant $merchant): Product
    {
        $category = Category::firstOrCreate(['name' => 'Bakery']);

        return Product::create([
            'merchant_id' => $merchant->id,
            'category_id' => $category->id,
            'name' => 'Roti Tawar Gandum',
            'unit' => 'pack',
            'weight_kg_per_unit' => 0.5,
        ]);
    }

    /** 1. Penjual dapat mengakses halaman aturan diskon dan melihat aturan tokonya */
    public function test_merchant_can_view_discount_rules_index(): void
    {
        [$user, $merchant] = $this->createMerchant();

        DiscountRule::create([
            'merchant_id' => $merchant->id,
            'min_days' => 0,
            'max_days' => 1,
            'discount_pct' => 60,
            'min_price_floor' => 5000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('merchant.discount-rules.index'));

        $response->assertOk();
        $response->assertSee('Aturan Dynamic Pricing Bertingkat');
        $response->assertSee('60%');
        $response->assertSee('Rp5.000');
    }

    /** 2. Penjual dapat menambah aturan diskon baru */
    public function test_merchant_can_store_new_discount_rule(): void
    {
        [$user, $merchant] = $this->createMerchant();

        $response = $this->actingAs($user)->post(route('merchant.discount-rules.store'), [
            'min_days' => 2,
            'max_days' => 4,
            'discount_pct' => 35,
            'min_price_floor' => 7500,
        ]);

        $response->assertRedirect(route('merchant.discount-rules.index'));
        $this->assertDatabaseHas('discount_rules', [
            'merchant_id' => $merchant->id,
            'min_days' => 2,
            'max_days' => 4,
            'discount_pct' => 35,
            'min_price_floor' => 7500,
            'is_active' => true,
        ]);
    }

    /** 3. Validasi: Menolak min_days > max_days */
    public function test_validation_rejects_min_days_greater_than_max_days(): void
    {
        [$user, $merchant] = $this->createMerchant();

        $response = $this->actingAs($user)->post(route('merchant.discount-rules.store'), [
            'min_days' => 5,
            'max_days' => 2,
            'discount_pct' => 40,
        ]);

        $response->assertSessionHasErrors('max_days');
    }

    /** 4. Validasi: Menolak discount_pct di luar rentang 1 - 100% */
    public function test_validation_rejects_invalid_discount_percentage(): void
    {
        [$user, $merchant] = $this->createMerchant();

        $response = $this->actingAs($user)->post(route('merchant.discount-rules.store'), [
            'min_days' => 0,
            'max_days' => 2,
            'discount_pct' => 150, // Lebih dari 100
        ]);

        $response->assertSessionHasErrors('discount_pct');

        $responseZero = $this->actingAs($user)->post(route('merchant.discount-rules.store'), [
            'min_days' => 0,
            'max_days' => 2,
            'discount_pct' => 0, // Kurang dari 1
        ]);

        $responseZero->assertSessionHasErrors('discount_pct');
    }

    /** 5. Penjual dapat memperbarui aturan diskon tokonya */
    public function test_merchant_can_update_own_discount_rule(): void
    {
        [$user, $merchant] = $this->createMerchant();

        $rule = DiscountRule::create([
            'merchant_id' => $merchant->id,
            'min_days' => 1,
            'max_days' => 3,
            'discount_pct' => 30,
            'min_price_floor' => 5000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->put(route('merchant.discount-rules.update', $rule), [
            'min_days' => 1,
            'max_days' => 3,
            'discount_pct' => 45,
            'min_price_floor' => 6000,
        ]);

        $response->assertRedirect(route('merchant.discount-rules.index'));
        $rule->refresh();
        $this->assertEquals(45, (float) $rule->discount_pct);
        $this->assertEquals(6000, (float) $rule->min_price_floor);
    }

    /** 6. Penjual dapat menghapus aturan diskon tokonya */
    public function test_merchant_can_delete_own_discount_rule(): void
    {
        [$user, $merchant] = $this->createMerchant();

        $rule = DiscountRule::create([
            'merchant_id' => $merchant->id,
            'min_days' => 0,
            'max_days' => 1,
            'discount_pct' => 70,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->delete(route('merchant.discount-rules.destroy', $rule));

        $response->assertRedirect(route('merchant.discount-rules.index'));
        $this->assertDatabaseMissing('discount_rules', ['id' => $rule->id]);
    }

    /** 7. Isolasi: Penjual A tidak dapat mengedit atau menghapus aturan milik Penjual B */
    public function test_merchant_cannot_modify_or_delete_other_merchants_rule(): void
    {
        [$userA, $merchantA] = $this->createMerchant('Toko A');
        [$userB, $merchantB] = $this->createMerchant('Toko B');

        $ruleA = DiscountRule::create([
            'merchant_id' => $merchantA->id,
            'min_days' => 0,
            'max_days' => 1,
            'discount_pct' => 70,
            'is_active' => true,
        ]);

        // Toko B mencoba mengubah aturan Toko A
        $responseUpdate = $this->actingAs($userB)->put(route('merchant.discount-rules.update', $ruleA), [
            'min_days' => 0,
            'max_days' => 1,
            'discount_pct' => 90,
        ]);
        $responseUpdate->assertForbidden();

        // Toko B mencoba menghapus aturan Toko A
        $responseDelete = $this->actingAs($userB)->delete(route('merchant.discount-rules.destroy', $ruleA));
        $responseDelete->assertForbidden();

        $this->assertDatabaseHas('discount_rules', ['id' => $ruleA->id]);
    }

    /** 8. Fallback default: Merchant tanpa aturan kustom otomatis memakai aturan default sistem (25/50/70%) */
    public function test_merchant_without_custom_rules_uses_system_default_rules(): void
    {
        [$user, $merchant] = $this->createMerchant();
        $product = $this->createProduct($merchant);

        // Batch H-7 (rentang 4–7 hari -> diskon default 25%)
        $batchH7 = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-H7',
            'qty_available' => 10,
            'cost_price' => 5000,
            'normal_price' => 20000,
            'expiry_date' => Carbon::today()->addDays(7),
            'status' => Batch::STATUS_NORMAL,
        ]);

        // Batch H-3 (rentang 2–3 hari -> diskon default 50%)
        $batchH3 = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-H3',
            'qty_available' => 10,
            'cost_price' => 5000,
            'normal_price' => 20000,
            'expiry_date' => Carbon::today()->addDays(3),
            'status' => Batch::STATUS_NORMAL,
        ]);

        // Batch H-1 (rentang 0–1 hari -> diskon default 70%)
        $batchH1 = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-H1',
            'qty_available' => 10,
            'cost_price' => 5000,
            'normal_price' => 20000,
            'expiry_date' => Carbon::today()->addDay(),
            'status' => Batch::STATUS_NORMAL,
        ]);

        $engine = new DiscountEngine();
        $engine->evaluateBatch($batchH7);
        $engine->evaluateBatch($batchH3);
        $engine->evaluateBatch($batchH1);

        $batchH7->refresh();
        $batchH3->refresh();
        $batchH1->refresh();

        // 20.000 - 25% = 15.000
        $this->assertEquals(15000, (float) $batchH7->clearance_price);
        // 20.000 - 50% = 10.000
        $this->assertEquals(10000, (float) $batchH3->clearance_price);
        // 20.000 - 70% = 6.000
        $this->assertEquals(6000, (float) $batchH1->clearance_price);
    }

    /** 9. Batas harga terendah (min_price_floor) menahan penurunan harga */
    public function test_min_price_floor_prevents_price_from_dropping_too_low(): void
    {
        [$user, $merchant] = $this->createMerchant();
        $product = $this->createProduct($merchant);

        // Aturan: H-0 s/d H-1 diskon 70%, tetapi floor Rp4.000
        DiscountRule::create([
            'merchant_id' => $merchant->id,
            'min_days' => 0,
            'max_days' => 1,
            'discount_pct' => 70,
            'min_price_floor' => 4000,
            'is_active' => true,
        ]);

        // Normal 10.000, diskon 70% seharusnya 3.000. Karena floor 4.000, harga harus 4.000.
        $batch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-FLOOR',
            'qty_available' => 5,
            'cost_price' => 3500,
            'normal_price' => 10000,
            'expiry_date' => Carbon::today()->addDay(),
            'status' => Batch::STATUS_NORMAL,
        ]);

        $engine = new DiscountEngine();
        $engine->evaluateBatch($batch);

        $batch->refresh();
        $this->assertEquals(4000, (float) $batch->clearance_price);
    }

    /** 9b. Batas: floor lebih tinggi dari harga normal tidak boleh membuat harga clearance melebihi harga normal */
    public function test_min_price_floor_above_normal_price_caps_at_normal_price(): void
    {
        [$user, $merchant] = $this->createMerchant();
        $product = $this->createProduct($merchant);

        DiscountRule::create([
            'merchant_id' => $merchant->id,
            'min_days' => 0,
            'max_days' => 1,
            'discount_pct' => 50,
            'min_price_floor' => 25000,
            'is_active' => true,
        ]);

        $batch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-FLOOR-ATAS',
            'qty_available' => 5,
            'cost_price' => 8000,
            'normal_price' => 20000,
            'expiry_date' => Carbon::today()->addDay(),
            'status' => Batch::STATUS_NORMAL,
        ]);

        (new DiscountEngine())->evaluateBatch($batch);

        $batch->refresh();
        $this->assertEquals(20000, (float) $batch->clearance_price);
    }

    /** 10. Jika dua aturan aktif cocok sekaligus, pilih persentase diskon terbesar (bukan dijumlah) */
    public function test_overlapping_rules_take_highest_discount_pct(): void
    {
        [$user, $merchant] = $this->createMerchant();
        $product = $this->createProduct($merchant);

        // Aturan 1: sisa 0-3 hari diskon 40%
        DiscountRule::create([
            'merchant_id' => $merchant->id,
            'min_days' => 0,
            'max_days' => 3,
            'discount_pct' => 40,
            'is_active' => true,
        ]);

        // Aturan 2: sisa 0-1 hari diskon 65%
        DiscountRule::create([
            'merchant_id' => $merchant->id,
            'min_days' => 0,
            'max_days' => 1,
            'discount_pct' => 65,
            'is_active' => true,
        ]);

        // Batch H-1 cocok dengan kedua aturan. Harus memilih 65%.
        $batch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-OVERLAP',
            'qty_available' => 5,
            'cost_price' => 5000,
            'normal_price' => 10000,
            'expiry_date' => Carbon::today()->addDay(),
            'status' => Batch::STATUS_NORMAL,
        ]);

        $engine = new DiscountEngine();
        $engine->evaluateBatch($batch);

        $batch->refresh();
        // 10.000 - 65% = 3.500
        $this->assertEquals(3500, (float) $batch->clearance_price);
    }

    /** 11. Aturan kustom yang nonaktif diabaikan dan tetap memakai aturan default sistem */
    public function test_inactive_custom_rule_is_ignored_and_falls_back_to_default(): void
    {
        [$user, $merchant] = $this->createMerchant();
        $product = $this->createProduct($merchant);

        DiscountRule::create([
            'merchant_id' => $merchant->id,
            'min_days' => 0,
            'max_days' => 1,
            'discount_pct' => 20,
            'is_active' => false,
        ]);

        $batch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-INACTIVE-RULE',
            'qty_available' => 5,
            'cost_price' => 5000,
            'normal_price' => 20000,
            'expiry_date' => Carbon::today()->addDay(),
            'status' => Batch::STATUS_NORMAL,
        ]);

        (new DiscountEngine())->evaluateBatch($batch);

        $batch->refresh();
        // Karena aturan kustom nonaktif, H-1 memakai default 70% -> 6.000
        $this->assertEquals(6000, (float) $batch->clearance_price);
    }

    /** 12. Pembeli tidak dapat mengakses halaman maupun endpoint aturan diskon merchant */
    public function test_buyer_cannot_access_merchant_discount_rules(): void
    {
        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);

        $this->actingAs($buyer)
            ->get(route('merchant.discount-rules.index'))
            ->assertForbidden();

        $this->actingAs($buyer)
            ->post(route('merchant.discount-rules.store'), [
                'min_days' => 0,
                'max_days' => 2,
                'discount_pct' => 50,
            ])
            ->assertForbidden();
    }

    /** 13. Menyimpan atau mengubah aturan diskon otomatis mengevaluasi ulang harga batch aktif merchant */
    public function test_storing_and_updating_discount_rule_recalculates_merchant_batches(): void
    {
        [$user, $merchant] = $this->createMerchant();
        $product = $this->createProduct($merchant);

        $batch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-RECALC-01',
            'qty_available' => 10,
            'cost_price' => 5000,
            'normal_price' => 20000,
            'expiry_date' => Carbon::today()->addDays(2),
            'status' => Batch::STATUS_NORMAL,
        ]);

        // Simpan aturan baru (0-3 hari diskon 40%) -> harga clearance harus langsung Rp12.000
        $this->actingAs($user)->post(route('merchant.discount-rules.store'), [
            'min_days' => 0,
            'max_days' => 3,
            'discount_pct' => 40,
            'is_active' => true,
        ])->assertRedirect(route('merchant.discount-rules.index'));

        $batch->refresh();
        $this->assertSame(Batch::STATUS_CLEARANCE, $batch->status);
        $this->assertEquals(12000, (float) $batch->clearance_price);

        $rule = DiscountRule::where('merchant_id', $merchant->id)->firstOrFail();

        // Ubah diskon menjadi 60% -> harga clearance langsung turun ke Rp8.000
        $this->actingAs($user)->put(route('merchant.discount-rules.update', $rule), [
            'min_days' => 0,
            'max_days' => 3,
            'discount_pct' => 60,
            'is_active' => true,
        ])->assertRedirect(route('merchant.discount-rules.index'));

        $batch->refresh();
        $this->assertEquals(8000, (float) $batch->clearance_price);
    }
}

