<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use App\Services\BatchNumberService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * PBI-01 / TD-09: nomor batch internal KODEKATEGORI-YYYYMMDD-NNNNNN dibuat sistem.
 */
class BatchNumberingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-19 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function merchantUser(string $store = 'Toko Uji'): User
    {
        $user = User::factory()->create(['role' => User::ROLE_MERCHANT]);

        Merchant::create([
            'user_id' => $user->id,
            'store_name' => $store,
            'address' => 'Jl. Uji 1',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => Merchant::STATUS_VERIFIED,
            'verified_at' => Carbon::now(),
        ]);

        return $user->fresh();
    }

    private function product(User $user, string $category = 'Bakery', string $name = 'Roti Tawar'): Product
    {
        return Product::create([
            'merchant_id' => $user->merchant->id,
            'category_id' => Category::firstOrCreate(['name' => $category])->id,
            'name' => $name,
            'unit' => 'pcs',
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
            'expiry_date' => Carbon::today()->addDays(20)->toDateString(),
        ], $override);
    }

    private function storeBatch(User $user, Product $product, array $override = []): Batch
    {
        $this->actingAs($user)
            ->post('/merchant/inventaris', $this->payload($product, $override))
            ->assertRedirect('/merchant/inventaris')
            ->assertSessionHasNoErrors();

        return Batch::where('product_id', $product->id)->latest('id')->firstOrFail();
    }

    public static function categoryCodes(): array
    {
        return [
            'Bakery' => ['Bakery', 'BKY'],
            'Dairy' => ['Dairy', 'DAI'],
            'Minuman' => ['Minuman', 'MIN'],
            'Bahan Kering' => ['Bahan Kering', 'BKR'],
            'Sayur & Segar' => ['Sayur & Segar', 'SSG'],
        ];
    }

    #[DataProvider('categoryCodes')]
    public function test_kategori_menghasilkan_awalan_yang_benar(string $category, string $code): void
    {
        $user = $this->merchantUser();
        $batch = $this->storeBatch($user, $this->product($user, $category));

        $this->assertSame("{$code}-20261119-000001", $batch->lot_number);
    }

    public function test_kode_kategori_diambil_dari_relasi_bukan_nama_produk(): void
    {
        $user = $this->merchantUser();
        // Nama produk menyebut "Susu", tetapi kategorinya Minuman.
        $batch = $this->storeBatch($user, $this->product($user, 'Minuman', 'Susu Kedelai Dairy'));

        $this->assertStringStartsWith('MIN-', $batch->lot_number);
    }

    public function test_kategori_di_luar_daftar_memakai_kode_cadangan(): void
    {
        $this->assertSame('UMM', BatchNumberService::categoryCode(new Category(['name' => 'Frozen'])));
        $this->assertSame('UMM', BatchNumberService::categoryCode(null));
    }

    public function test_nomor_urut_berlaku_satu_toko_lintas_produk_dan_kategori(): void
    {
        $user = $this->merchantUser();
        $roti = $this->product($user, 'Bakery', 'Roti');
        $susu = $this->product($user, 'Dairy', 'Susu');

        $numbers = [
            $this->storeBatch($user, $roti)->lot_number,
            $this->storeBatch($user, $roti)->lot_number,
            $this->storeBatch($user, $susu)->lot_number,
        ];

        $this->assertSame(['BKY-20261119-000001', 'BKY-20261119-000002', 'DAI-20261119-000003'], $numbers);
    }

    public function test_dua_merchant_punya_urutan_sendiri(): void
    {
        $a = $this->merchantUser('Toko A');
        $b = $this->merchantUser('Toko B');

        $this->storeBatch($a, $this->product($a));
        $this->storeBatch($a, $this->product($a, 'Bakery', 'Roti Manis'));
        $first = $this->storeBatch($b, $this->product($b));

        // Toko B tidak terpengaruh dua batch Toko A.
        $this->assertSame('BKY-20261119-000001', $first->lot_number);
        $this->assertSame(2, (int) DB::table('batch_numbers')->where('merchant_id', $a->merchant->id)->max('sequence'));
        $this->assertSame(1, (int) DB::table('batch_numbers')->where('merchant_id', $b->merchant->id)->max('sequence'));
    }

    public function test_nomor_dari_request_diabaikan(): void
    {
        $user = $this->merchantUser();
        $batch = $this->storeBatch($user, $this->product($user), ['lot_number' => 'PALSU-001']);

        $this->assertSame('BKY-20261119-000001', $batch->lot_number);
        $this->assertDatabaseMissing('batches', ['lot_number' => 'PALSU-001']);
    }

    public function test_nomor_tetap_setelah_edit_dan_request_tidak_bisa_mengubahnya(): void
    {
        $user = $this->merchantUser();
        $batch = $this->storeBatch($user, $this->product($user));

        $this->actingAs($user)
            ->put("/merchant/inventaris/{$batch->id}", [
                'lot_number' => 'PALSU-002',
                'qty_available' => 4,
                'cost_price' => 9000,
                'normal_price' => 15000,
                'expiry_date' => Carbon::today()->addDays(30)->toDateString(),
            ])
            ->assertRedirect('/merchant/inventaris')
            ->assertSessionHasNoErrors();

        $batch->refresh();
        $this->assertSame('BKY-20261119-000001', $batch->lot_number);
        $this->assertEqualsWithDelta(4, (float) $batch->qty_available, 0.001);
        $this->assertEqualsWithDelta(15000, (float) $batch->normal_price, 0.001);
    }

    public function test_nomor_batch_terhapus_tidak_dipakai_ulang(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);
        $deleted = $this->storeBatch($user, $product);

        $this->actingAs($user)
            ->delete("/merchant/inventaris/{$deleted->id}")
            ->assertRedirect('/merchant/inventaris');
        $this->assertDatabaseMissing('batches', ['id' => $deleted->id]);

        // Baris registri tetap ada (batch_id NULL), jadi penghitung tidak turun.
        $this->assertDatabaseHas('batch_numbers', ['lot_number' => 'BKY-20261119-000001', 'sequence' => 1, 'batch_id' => null]);

        $next = $this->storeBatch($user, $product);

        $this->assertSame('BKY-20261119-000002', $next->lot_number);
    }

    public function test_hapus_semua_batch_tidak_mereset_penghitung(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);
        foreach ([1, 2, 3] as $i) {
            $this->storeBatch($user, $product);
        }

        foreach (Batch::pluck('id') as $id) {
            $this->actingAs($user)->delete("/merchant/inventaris/{$id}");
        }
        $this->assertSame(0, Batch::count());

        $this->assertSame('BKY-20261119-000004', $this->storeBatch($user, $product)->lot_number);
    }

    public function test_constraint_database_menolak_nomor_ganda_dalam_satu_toko(): void
    {
        $user = $this->merchantUser();
        $batch = $this->storeBatch($user, $this->product($user));

        $row = fn (array $override) => array_merge([
            'merchant_id' => $user->merchant->id,
            'sequence' => 99,
            'lot_number' => 'DAI-20261119-000099',
            'batch_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $override);

        // Nomor sama, urutan beda: ditolak unique(merchant_id, lot_number).
        try {
            DB::table('batch_numbers')->insert($row(['lot_number' => $batch->lot_number]));
            $this->fail('Nomor batch ganda dalam satu toko seharusnya ditolak database.');
        } catch (UniqueConstraintViolationException) {
        }

        // Urutan sama, nomor beda: ditolak unique(merchant_id, sequence).
        try {
            DB::table('batch_numbers')->insert($row(['sequence' => 1]));
            $this->fail('Nomor urut ganda dalam satu toko seharusnya ditolak database.');
        } catch (UniqueConstraintViolationException) {
        }

        // Toko lain boleh memakai nomor yang sama.
        $other = $this->merchantUser('Toko Lain');
        DB::table('batch_numbers')->insert($row(['merchant_id' => $other->merchant->id, 'sequence' => 1, 'lot_number' => $batch->lot_number]));
        $this->assertSame(2, DB::table('batch_numbers')->where('lot_number', $batch->lot_number)->count());
    }

    public function test_registri_bentrok_membatalkan_seluruh_penyimpanan(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);
        // Registri sengaja dibuat tidak konsisten: urutan 1 memegang nomor ...-000002, jadi nomor berikutnya bentrok.
        DB::table('batch_numbers')->insert([
            'merchant_id' => $user->merchant->id,
            'sequence' => 1,
            'lot_number' => 'BKY-20261119-000002',
            'batch_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(UniqueConstraintViolationException::class);
        try {
            $this->withoutExceptionHandling()->actingAs($user)->post('/merchant/inventaris', $this->payload($product));
        } finally {
            // Insert registri gagal, jadi batch yang sempat dibuat ikut di-rollback.
            $this->assertSame(0, Batch::count());
            $this->assertSame(1, DB::table('batch_numbers')->count());
        }
    }

    public function test_nomor_mengikuti_penghitung_di_database(): void
    {
        $user = $this->merchantUser();
        DB::table('batch_numbers')->insert([
            'merchant_id' => $user->merchant->id,
            'sequence' => 41,
            'lot_number' => 'BKY-20261118-000041',
            'batch_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $batch = $this->storeBatch($user, $this->product($user));

        $this->assertSame('BKY-20261119-000042', $batch->lot_number);
    }

    public function test_nomor_manual_lama_yang_bentrok_dilewati(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);
        Batch::create([
            'product_id' => $this->product($user, 'Bakery', 'Roti Lama')->id,
            'lot_number' => 'BKY-20261119-000001',
            'qty_available' => 1,
            'cost_price' => 1000,
            'normal_price' => 2000,
            'expiry_date' => Carbon::today()->addDays(20),
            'status' => Batch::STATUS_NORMAL,
        ]);

        $this->assertSame('BKY-20261119-000002', $this->storeBatch($user, $product)->lot_number);
    }

    public function test_model_menolak_perubahan_nomor_batch(): void
    {
        $user = $this->merchantUser();
        $batch = $this->storeBatch($user, $this->product($user));

        $this->expectException(\LogicException::class);
        $batch->update(['lot_number' => 'UBAH-001']);
    }

    public function test_batch_lama_bernomor_manual_tetap_bisa_diedit_dan_dihapus(): void
    {
        $user = $this->merchantUser();
        $legacy = Batch::create([
            'product_id' => $this->product($user)->id,
            'lot_number' => 'L-231',
            'qty_available' => 40,
            'cost_price' => 8000,
            'normal_price' => 15000,
            'expiry_date' => Carbon::today()->addDays(20),
            'status' => Batch::STATUS_NORMAL,
        ]);

        $this->actingAs($user)
            ->get("/merchant/inventaris/{$legacy->id}/ubah")
            ->assertOk()
            ->assertSee('L-231')
            ->assertSee('Dicatat manual sebelum penomoran otomatis');

        $this->actingAs($user)
            ->put("/merchant/inventaris/{$legacy->id}", [
                'manufacturer_lot' => 'PRD-9',
                'qty_available' => 30,
                'cost_price' => 8000,
                'normal_price' => 15000,
                'expiry_date' => $legacy->expiry_date->toDateString(),
            ])
            ->assertSessionHasNoErrors();

        $legacy->refresh();
        $this->assertSame('L-231', $legacy->lot_number);
        $this->assertSame('PRD-9', $legacy->manufacturer_lot);

        $this->actingAs($user)->delete("/merchant/inventaris/{$legacy->id}");
        $this->assertDatabaseMissing('batches', ['id' => $legacy->id]);
    }

    public function test_lot_produsen_opsional_dan_dibatasi_50_karakter(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);

        $this->assertNull($this->storeBatch($user, $product)->manufacturer_lot);
        $this->assertSame('L-231', $this->storeBatch($user, $product, ['manufacturer_lot' => 'L-231'])->manufacturer_lot);

        $this->actingAs($user)
            ->post('/merchant/inventaris', $this->payload($product, ['manufacturer_lot' => str_repeat('X', 51)]))
            ->assertSessionHasErrors('manufacturer_lot');
    }

    public function test_validasi_gagal_tidak_memakai_nomor_urut(): void
    {
        $user = $this->merchantUser();
        $product = $this->product($user);

        $this->actingAs($user)
            ->post('/merchant/inventaris', $this->payload($product, ['qty_available' => 0]))
            ->assertSessionHasErrors('qty_available');

        $this->assertSame('BKY-20261119-000001', $this->storeBatch($user, $product)->lot_number);
    }

    public function test_form_tambah_menampilkan_pratinjau_tanpa_input_nomor(): void
    {
        $user = $this->merchantUser();
        $this->product($user, 'Dairy', 'Yogurt');

        $this->actingAs($user)
            ->get('/merchant/inventaris/buat')
            ->assertOk()
            ->assertSee('data-batch-prefix="DAI-20261119"', false)
            ->assertSee('Nomor batch akan dibuat otomatis oleh sistem saat data disimpan.')
            ->assertDontSee('name="lot_number"', false);
    }

    public function test_form_ubah_menampilkan_nomor_tanpa_input(): void
    {
        $user = $this->merchantUser();
        $batch = $this->storeBatch($user, $this->product($user));

        $this->actingAs($user)
            ->get("/merchant/inventaris/{$batch->id}/ubah")
            ->assertOk()
            ->assertSee('BKY-20261119-000001')
            ->assertSee('Dibuat sistem dan tidak dapat diubah.')
            ->assertDontSee('name="lot_number"', false);
    }

    public function test_inventaris_fefo_menampilkan_nomor_batch(): void
    {
        $user = $this->merchantUser();
        $this->storeBatch($user, $this->product($user), ['manufacturer_lot' => 'L-777']);

        $this->actingAs($user)
            ->get('/merchant/inventaris')
            ->assertOk()
            ->assertSee('No. batch')
            ->assertSee('BKY-20261119-000001')
            ->assertSee('LOT produsen L-777');
    }
}
