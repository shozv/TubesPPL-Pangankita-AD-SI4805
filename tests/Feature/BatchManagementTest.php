<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * PBI-01 — Pengelolaan data batch dan masa simpan.
 * Menguji kriteria penerimaan, bukan sekadar route hidup.
 */
class BatchManagementTest extends TestCase
{
    use RefreshDatabase;

    private function merchantUser(string $status = Merchant::STATUS_VERIFIED): User
    {
        $user = User::factory()->create(['role' => User::ROLE_MERCHANT]);

        Merchant::create([
            'user_id' => $user->id,
            'store_name' => 'Toko Uji',
            'address' => 'Jl. Uji 1',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => $status,
            'verified_at' => $status === Merchant::STATUS_VERIFIED ? Carbon::now() : null,
        ]);

        return $user->fresh();
    }

    private function product(User $user): Product
    {
        $category = Category::firstOrCreate(['name' => 'Bakery']);

        return Product::create([
            'merchant_id' => $user->merchant->id,
            'category_id' => $category->id,
            'name' => 'Roti Tawar',
            'unit' => 'pack',
            'weight_kg_per_unit' => 0.4,
        ]);
    }

    private function payload(Product $product, array $override = []): array
    {
        return array_merge([
            'product_id' => $product->id,
            'qty_available' => 10,
            'cost_price' => 8000,
            'normal_price' => 12000,
            'expiry_date' => Carbon::today()->addDays(5)->toDateString(),
        ], $override);
    }

    public function test_merchant_terverifikasi_bisa_membuka_inventaris(): void
    {
        $user = $this->merchantUser();

        $this->actingAs($user)
            ->get('/merchant/inventaris')
            ->assertOk()
            ->assertSee('Tambah batch');
    }

    public function test_merchant_belum_verifikasi_ditolak(): void
    {
        $user = $this->merchantUser(Merchant::STATUS_PENDING);

        $this->actingAs($user)
            ->get('/merchant/inventaris')
            ->assertForbidden();
    }

    public function test_batch_tersimpan_dengan_status_hasil_hitungan_sistem(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);

        // 20 hari: di luar rentang diskon, status normal.
        $this->actingAs($user)
            ->post('/merchant/inventaris', $this->payload($product, [
                'expiry_date' => Carbon::today()->addDays(20)->toDateString(),
            ]))
            ->assertRedirect('/merchant/inventaris');

        $normal = Batch::latest('id')->firstOrFail();
        $this->assertSame(Batch::STATUS_NORMAL, $normal->status);
        $this->assertSame('normal', $normal->shelfLifeLevel());

        // 5 hari: PBI-05 langsung menetapkan status clearance; tingkat masa simpan tetap warning.
        $this->actingAs($user)
            ->post('/merchant/inventaris', $this->payload($product))
            ->assertRedirect('/merchant/inventaris');

        $batch = Batch::latest('id')->firstOrFail();
        $this->assertSame(Batch::STATUS_CLEARANCE, $batch->status);
        $this->assertSame('warning', $batch->shelfLifeLevel());
        $this->assertSame(5, $batch->daysLeft());
    }

    public function test_tingkat_masa_simpan_critical_dan_hitungan_kritis_tampil_untuk_batch_clearance(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);

        $this->actingAs($user)
            ->post('/merchant/inventaris', $this->payload($product, [
                'expiry_date' => Carbon::today()->addDays(2)->toDateString(),
            ]))
            ->assertRedirect('/merchant/inventaris');

        $batch = Batch::latest('id')->firstOrFail();
        $this->assertSame(Batch::STATUS_CLEARANCE, $batch->status);
        $this->assertSame('critical', $batch->shelfLifeLevel());

        $this->actingAs($user)
            ->get('/merchant/inventaris')
            ->assertOk()
            ->assertSee('Critical')
            ->assertSee('Clearance');

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('1 batch kritis', false);
    }

    public function test_tanggal_kedaluwarsa_lampau_ditolak(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);

        $this->actingAs($user)
            ->post('/merchant/inventaris', $this->payload($product, [
                'expiry_date' => Carbon::today()->subDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('expiry_date');

        $this->assertSame(0, Batch::count());
    }

    public function test_kuantitas_nol_atau_negatif_ditolak(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);

        foreach ([0, -3] as $qty) {
            $this->actingAs($user)
                ->post('/merchant/inventaris', $this->payload($product, ['qty_available' => $qty]))
                ->assertSessionHasErrors('qty_available');
        }

        $this->assertSame(0, Batch::count());
    }

    public function test_produk_merchant_lain_tidak_bisa_dipakai(): void
    {
        $user = $this->merchantUser();
        $other = $this->merchantUser();
        $otherProduct = $this->product($other);

        $this->actingAs($user)
            ->post('/merchant/inventaris', $this->payload($otherProduct))
            ->assertSessionHasErrors('product_id');

        $this->assertSame(0, Batch::count());
    }

    public function test_batch_terikat_pesanan_aktif_tidak_bisa_dihapus(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);
        $batch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-AKTIF',
            'qty_available' => 4,
            'cost_price' => 8000,
            'normal_price' => 12000,
            'expiry_date' => Carbon::today()->addDays(6),
            'status' => Batch::STATUS_WARNING,
        ]);

        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $order = Order::create([
            'user_id' => $buyer->id,
            'merchant_id' => $user->merchant->id,
            'status' => Order::STATUS_PAID,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'batch_id' => $batch->id,
            'qty' => 1,
            'unit_price' => 12000,
            'unit_cost' => 8000,
        ]);

        $this->actingAs($user)
            ->delete("/merchant/inventaris/{$batch->id}")
            ->assertRedirect('/merchant/inventaris')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('batches', ['id' => $batch->id]);
    }

    public function test_batch_tanpa_pesanan_bisa_dihapus(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);
        $batch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'LOT-BEBAS',
            'qty_available' => 2,
            'cost_price' => 8000,
            'normal_price' => 12000,
            'expiry_date' => Carbon::today()->addDays(9),
            'status' => Batch::STATUS_NORMAL,
        ]);

        $this->actingAs($user)
            ->delete("/merchant/inventaris/{$batch->id}")
            ->assertRedirect('/merchant/inventaris');

        $this->assertDatabaseMissing('batches', ['id' => $batch->id]);
    }

    // ── Perbaikan PBI-01: update qty 0, batch expired, penghapusan aman ─────────

    private function makeBatch(Product $product, array $override = []): Batch
    {
        return Batch::create(array_merge([
            'product_id' => $product->id,
            'lot_number' => 'LOT-UPD',
            'qty_available' => 10,
            'cost_price' => 8000,
            'normal_price' => 12000,
            'expiry_date' => Carbon::today()->addDays(20),
            'status' => Batch::STATUS_NORMAL,
        ], $override));
    }

    private function updatePayload(Batch $batch, array $override = []): array
    {
        return array_merge([
            'qty_available' => $batch->qty_available,
            'cost_price' => 8000,
            'normal_price' => 12000,
            'expiry_date' => $batch->expiry_date->toDateString(),
        ], $override);
    }

    private function orderFor(User $merchantUser, Batch $batch, string $status): OrderItem
    {
        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $order = Order::create([
            'user_id' => $buyer->id,
            'merchant_id' => $merchantUser->merchant->id,
            'status' => $status,
        ]);

        return OrderItem::create([
            'order_id' => $order->id,
            'batch_id' => $batch->id,
            'qty' => 1,
            'unit_price' => 12000,
            'unit_cost' => 8000,
        ]);
    }

    public function test_update_kuantitas_nol_diizinkan_dan_status_menjadi_sold(): void
    {
        $user = $this->merchantUser();
        $batch = $this->makeBatch($this->product($user));

        $this->actingAs($user)
            ->put("/merchant/inventaris/{$batch->id}", $this->updatePayload($batch, ['qty_available' => 0]))
            ->assertRedirect('/merchant/inventaris')
            ->assertSessionHasNoErrors();

        $batch->refresh();
        $this->assertSame(0.0, (float) $batch->qty_available);
        $this->assertSame(Batch::STATUS_SOLD, $batch->status);
        $this->assertNull($batch->clearance_price);
    }

    public function test_update_kuantitas_negatif_ditolak(): void
    {
        $user = $this->merchantUser();
        $batch = $this->makeBatch($this->product($user));

        $this->actingAs($user)
            ->put("/merchant/inventaris/{$batch->id}", $this->updatePayload($batch, ['qty_available' => -1]))
            ->assertSessionHasErrors('qty_available');

        $this->assertSame(10.0, (float) $batch->fresh()->qty_available);
    }

    public function test_batch_expired_bisa_dikoreksi_non_tanggal_dan_tetap_expired(): void
    {
        $user = $this->merchantUser();
        $batch = $this->makeBatch($this->product($user), [
            'expiry_date' => Carbon::today()->subDays(3),
            'status' => Batch::STATUS_EXPIRED,
        ]);

        $this->actingAs($user)
            ->put("/merchant/inventaris/{$batch->id}", $this->updatePayload($batch, [
                'qty_available' => 4,
                'cost_price' => 9000,
            ]))
            ->assertRedirect('/merchant/inventaris')
            ->assertSessionHasNoErrors();

        $batch->refresh();
        $this->assertSame(4.0, (float) $batch->qty_available);
        $this->assertSame(9000.0, (float) $batch->cost_price);
        $this->assertSame(Batch::STATUS_EXPIRED, $batch->status);
    }

    public function test_batch_expired_qty_dari_nol_ke_positif_tidak_aktif_kembali(): void
    {
        $user = $this->merchantUser();
        $batch = $this->makeBatch($this->product($user), [
            'qty_available' => 0,
            'expiry_date' => Carbon::today()->subDay(),
            'status' => Batch::STATUS_EXPIRED,
        ]);

        $this->actingAs($user)
            ->put("/merchant/inventaris/{$batch->id}", $this->updatePayload($batch, ['qty_available' => 10]))
            ->assertSessionHasNoErrors();

        $this->assertSame(Batch::STATUS_EXPIRED, $batch->fresh()->status);
        $this->assertNull($batch->fresh()->clearance_price);
    }

    public function test_batch_expired_tanggal_ke_masa_depan_ditolak(): void
    {
        $user = $this->merchantUser();
        $batch = $this->makeBatch($this->product($user), [
            'expiry_date' => Carbon::today()->subDays(2),
            'status' => Batch::STATUS_EXPIRED,
        ]);

        $this->actingAs($user)
            ->put("/merchant/inventaris/{$batch->id}", $this->updatePayload($batch, [
                'expiry_date' => Carbon::today()->addDays(10)->toDateString(),
            ]))
            ->assertSessionHasErrors('expiry_date');

        $batch->refresh();
        $this->assertSame(Carbon::today()->subDays(2)->toDateString(), $batch->expiry_date->toDateString());
        $this->assertSame(Batch::STATUS_EXPIRED, $batch->status);
    }

    public function test_batch_expired_tanggal_lampau_lain_ditolak(): void
    {
        $user = $this->merchantUser();
        $batch = $this->makeBatch($this->product($user), [
            'expiry_date' => Carbon::today()->subDays(2),
            'status' => Batch::STATUS_EXPIRED,
        ]);

        $this->actingAs($user)
            ->put("/merchant/inventaris/{$batch->id}", $this->updatePayload($batch, [
                'expiry_date' => Carbon::today()->subDays(5)->toDateString(),
            ]))
            ->assertSessionHasErrors('expiry_date');
    }

    public function test_batch_aktif_tanggal_ke_kemarin_ditolak_dan_ke_masa_depan_diterima(): void
    {
        $user = $this->merchantUser();
        $batch = $this->makeBatch($this->product($user));

        $this->actingAs($user)
            ->put("/merchant/inventaris/{$batch->id}", $this->updatePayload($batch, [
                'expiry_date' => Carbon::today()->subDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('expiry_date');

        $future = Carbon::today()->addDays(30)->toDateString();
        $this->actingAs($user)
            ->put("/merchant/inventaris/{$batch->id}", $this->updatePayload($batch, ['expiry_date' => $future]))
            ->assertSessionHasNoErrors();

        $this->assertSame($future, $batch->fresh()->expiry_date->toDateString());
    }

    public function test_batch_wasted_tidak_bisa_diubah(): void
    {
        $user = $this->merchantUser();
        $batch = $this->makeBatch($this->product($user), ['status' => Batch::STATUS_WASTED]);

        $this->actingAs($user)
            ->put("/merchant/inventaris/{$batch->id}", $this->updatePayload($batch, ['qty_available' => 5]))
            ->assertRedirect('/merchant/inventaris')
            ->assertSessionHas('error');

        $batch->refresh();
        $this->assertSame(Batch::STATUS_WASTED, $batch->status);
        $this->assertSame(10.0, (float) $batch->qty_available);
    }

    public function test_halaman_ubah_batch_expired_mengunci_input_tanggal(): void
    {
        $user = $this->merchantUser();
        $batch = $this->makeBatch($this->product($user), [
            'expiry_date' => Carbon::today()->subDay(),
            'status' => Batch::STATUS_EXPIRED,
        ]);

        $this->actingAs($user)
            ->get("/merchant/inventaris/{$batch->id}/ubah")
            ->assertOk()
            ->assertSee('persetujuan Admin')
            ->assertSee('readonly', false);
    }

    public static function statusOrderRiwayat(): array
    {
        return [
            'completed' => [Order::STATUS_COMPLETED],
            'cancelled' => [Order::STATUS_CANCELLED],
            'pending_payment' => [Order::STATUS_PENDING_PAYMENT],
            'paid' => [Order::STATUS_PAID],
            'disputed' => [Order::STATUS_DISPUTED],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('statusOrderRiwayat')]
    public function test_batch_dengan_riwayat_order_apa_pun_tidak_bisa_dihapus(string $status): void
    {
        $user = $this->merchantUser();
        $batch = $this->makeBatch($this->product($user));
        $item = $this->orderFor($user, $batch, $status);

        $this->actingAs($user)
            ->delete("/merchant/inventaris/{$batch->id}")
            ->assertRedirect('/merchant/inventaris')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('batches', ['id' => $batch->id]);
        $this->assertDatabaseHas('order_items', ['id' => $item->id, 'unit_price' => 12000]);
    }

    public function test_fk_restrict_mencegah_penghapusan_batch_langsung_di_database(): void
    {
        $user = $this->merchantUser();
        $batch = $this->makeBatch($this->product($user));
        $this->orderFor($user, $batch, Order::STATUS_COMPLETED);

        $this->expectException(\Illuminate\Database\QueryException::class);

        \Illuminate\Support\Facades\DB::table('batches')->where('id', $batch->id)->delete();
    }

    public function test_batch_merchant_lain_tidak_bisa_diubah_atau_dihapus(): void
    {
        $owner = $this->merchantUser();
        $batch = $this->makeBatch($this->product($owner));
        $intruder = $this->merchantUser();

        $this->actingAs($intruder)
            ->put("/merchant/inventaris/{$batch->id}", $this->updatePayload($batch, ['qty_available' => 1]))
            ->assertNotFound();
        $this->actingAs($intruder)
            ->delete("/merchant/inventaris/{$batch->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('batches', ['id' => $batch->id]);
    }

    public function test_buyer_tidak_bisa_membuka_menu_merchant(): void
    {
        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);

        $this->actingAs($buyer)
            ->get('/merchant/inventaris')
            ->assertForbidden();
    }

    /** Stok berkurang karena checkout setelah form dibuka: simpan ditolak, stok terbaru tidak tertimpa. */
    public function test_ubah_batch_ditolak_bila_stok_berubah_sejak_form_dibuka(): void
    {
        $user = $this->merchantUser();
        $batch = $this->makeBatch($this->product($user), ['qty_available' => 10]);
        $batch->update(['qty_available' => 6]);

        $this->actingAs($user)
            ->from("/merchant/inventaris/{$batch->id}/ubah")
            ->put("/merchant/inventaris/{$batch->id}", $this->updatePayload($batch, ['qty_available' => 10, 'qty_awal' => '10.00', 'normal_price' => 15000]))
            ->assertRedirect("/merchant/inventaris/{$batch->id}/ubah")
            ->assertSessionHasErrors('qty_available');

        $batch->refresh();
        $this->assertEquals(6, $batch->qty_available);
        $this->assertEquals(12000, $batch->normal_price);

        // Form yang dimuat ulang memakai stok terbaru, isian lain tetap.
        $this->get("/merchant/inventaris/{$batch->id}/ubah")
            ->assertSee('name="qty_awal" value="6.00"', false)
            ->assertSee('value="15000"', false);

        // Dengan stok awal yang cocok, perubahan tersimpan.
        $this->put("/merchant/inventaris/{$batch->id}", $this->updatePayload($batch, ['qty_available' => 8, 'qty_awal' => '6.00']))
            ->assertSessionHasNoErrors();
        $this->assertEquals(8, $batch->fresh()->qty_available);
    }

    public function test_batch_yang_stoknya_dinolkan_langsung_hilang_dari_katalog(): void
    {
        $user = $this->merchantUser();
        $batch = $this->makeBatch($this->product($user), [
            'expiry_date' => Carbon::today()->addDays(3),
            'clearance_price' => 6000,
            'status' => Batch::STATUS_CLEARANCE,
        ]);

        $this->get('/katalog-clearance')->assertSee('Roti Tawar');

        $this->actingAs($user)
            ->put("/merchant/inventaris/{$batch->id}", $this->updatePayload($batch, ['qty_available' => 0]))
            ->assertSessionHasNoErrors();

        $this->get('/katalog-clearance')->assertDontSee('Roti Tawar');
    }
}
