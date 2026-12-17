<?php

namespace Tests\Feature;

use App\Models\Dispute;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Pengujian Fondasi Struktur Data & Model PBI-12 (Ulasan dan Dispute).
 */
class ReviewAndDisputeSchemaTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private User $merchantUser;

    private User $admin;

    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $this->merchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->merchant = Merchant::create([
            'user_id' => $this->merchantUser->id,
            'store_name' => 'Toko Pangan Segar',
            'address' => 'Jl. Braga No. 12',
            'city' => 'Bandung',
            'district' => 'Sumur Bandung',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);
    }

    public function test_tabel_reviews_dan_disputes_memiliki_kolom_fondasi_pbi_12(): void
    {
        $this->assertTrue(Schema::hasColumns('reviews', [
            'id',
            'order_id',
            'user_id',
            'merchant_id',
            'rating',
            'comment',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('disputes', [
            'id',
            'order_id',
            'user_id',
            'merchant_id',
            'reason',
            'description',
            'evidence_path',
            'status',
            'admin_note',
            'resolved_at',
            'resolved_by',
            'created_at',
            'updated_at',
        ]));
    }

    public function test_relasi_dan_cast_model_review_berfungsi(): void
    {
        $order = Order::create([
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'status' => Order::STATUS_COMPLETED,
            'completed_at' => Carbon::now('Asia/Jakarta'),
        ]);

        $review = Review::create([
            'order_id' => $order->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'rating' => 5,
            'comment' => 'Kondisi pangan masih segar dan kemasan rapi.',
        ]);

        $review->refresh();

        $this->assertSame(5, $review->rating);
        $this->assertSame($order->id, $review->order->id);
        $this->assertSame($this->buyer->id, $review->user->id);
        $this->assertSame($this->merchant->id, $review->merchant->id);

        $this->assertSame($review->id, $order->review->id);
        $this->assertCount(1, $this->buyer->reviews);
        $this->assertCount(1, $this->merchant->reviews);

        $this->assertCount(1, Review::forMerchant($this->merchant->id)->get());
        $this->assertCount(1, Review::withRating(5)->get());
    }

    public function test_satu_pesanan_hanya_boleh_memiliki_satu_review(): void
    {
        $order = Order::create([
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'status' => Order::STATUS_COMPLETED,
        ]);

        Review::create([
            'order_id' => $order->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'rating' => 4,
            'comment' => null,
        ]);

        $this->expectException(QueryException::class);

        Review::create([
            'order_id' => $order->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'rating' => 5,
        ]);
    }

    public function test_relasi_status_dan_null_on_delete_model_dispute_berfungsi(): void
    {
        $order = Order::create([
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'status' => Order::STATUS_DISPUTED,
        ]);

        $dispute = Dispute::create([
            'order_id' => $order->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Produk rusak atau kemasan bocor',
            'description' => 'Kemasan susu UHT penyok dan bocor saat diterima di toko.',
            'evidence_path' => 'disputes/evidence-001.jpg',
        ]);

        $dispute->refresh();

        $this->assertTrue($order->isDisputed());
        $this->assertSame(Dispute::STATUS_OPEN, $dispute->status);
        $this->assertTrue($dispute->isOpen());
        $this->assertFalse($dispute->isFinalized());
        $this->assertSame($order->id, $dispute->order->id);
        $this->assertSame($this->buyer->id, $dispute->user->id);
        $this->assertSame($this->merchant->id, $dispute->merchant->id);
        $this->assertNull($dispute->resolver);

        $this->assertSame($dispute->id, $order->dispute->id);
        $this->assertCount(1, $this->buyer->disputes);
        $this->assertCount(1, $this->merchant->disputes);
        $this->assertCount(1, Dispute::open()->forMerchant($this->merchant->id)->get());

        $resolvedAt = Carbon::parse('2026-12-10 15:00:00', 'Asia/Jakarta');
        $dispute->update([
            'status' => Dispute::STATUS_RESOLVED,
            'admin_note' => 'Bukti foto valid, sengketa disetujui.',
            'resolved_at' => $resolvedAt,
            'resolved_by' => $this->admin->id,
        ]);

        $dispute->refresh();

        $this->assertTrue($dispute->isResolved());
        $this->assertTrue($dispute->isFinalized());
        $this->assertInstanceOf(Carbon::class, $dispute->resolved_at);
        $this->assertSame($this->admin->id, $dispute->resolver->id);
        $this->assertCount(1, $this->admin->resolvedDisputes);
        $this->assertCount(1, Dispute::status(Dispute::STATUS_RESOLVED)->get());

        // Jika akun admin pemutus dihapus, riwayat dispute tetap terjaga (nullOnDelete)
        $this->admin->delete();
        $dispute->refresh();

        $this->assertNull($dispute->resolved_by);
        $this->assertNotNull($dispute->resolved_at);
    }

    public function test_satu_pesanan_hanya_boleh_memiliki_satu_dispute(): void
    {
        $order = Order::create([
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'status' => Order::STATUS_COMPLETED,
        ]);

        Dispute::create([
            'order_id' => $order->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Barang tidak sesuai pesanan',
        ]);

        $this->expectException(QueryException::class);

        Dispute::create([
            'order_id' => $order->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Pengajuan duplikat',
        ]);
    }

    public function test_migration_pbi_12_dapat_di_rollback_dan_dijalankan_ulang(): void
    {
        $migrationPath = 'database/migrations/2026_12_10_000001_add_merchant_and_moderation_fields_to_reviews_and_disputes_tables.php';

        Artisan::call('migrate:rollback', ['--path' => $migrationPath]);

        $this->assertFalse(Schema::hasColumn('reviews', 'merchant_id'));
        $this->assertFalse(Schema::hasColumn('disputes', 'merchant_id'));
        $this->assertFalse(Schema::hasColumn('disputes', 'description'));
        $this->assertFalse(Schema::hasColumn('disputes', 'resolved_by'));

        Artisan::call('migrate', ['--path' => $migrationPath]);

        $this->assertTrue(Schema::hasColumn('reviews', 'merchant_id'));
        $this->assertTrue(Schema::hasColumns('disputes', ['merchant_id', 'description', 'resolved_by']));
    }
}
