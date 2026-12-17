<?php

namespace Tests\Feature;

use App\Exceptions\ReviewDisputeException;
use App\Http\Requests\ModerateDisputeRequest;
use App\Http\Requests\StoreDisputeRequest;
use App\Http\Requests\StoreReviewRequest;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Dispute;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\DisputeService;
use App\Services\ImpactCalculator;
use App\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pengujian Commit 9 PBI-12 (PANGANKITA-14) — Edge Case, Boundary Validation,
 * Keamanan Akses, Integritas Transisi Status, dan Verifikasi End-to-End.
 */
class ReviewAndDisputeEdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private User $otherBuyer;

    private User $merchantUser;

    private User $otherMerchantUser;

    private User $admin;

    private User $secondAdmin;

    private Merchant $merchant;

    private Merchant $otherMerchant;

    private Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(DisputeService::EVIDENCE_DISK);

        $this->buyer = User::factory()->create(['role' => User::ROLE_BUYER, 'name' => 'Pembeli Utama']);
        $this->otherBuyer = User::factory()->create(['role' => User::ROLE_BUYER, 'name' => 'Pembeli Lain']);
        $this->merchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $this->otherMerchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Admin Moderasi Utama']);
        $this->secondAdmin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Admin Moderasi Kedua']);

        $this->merchant = Merchant::create([
            'user_id' => $this->merchantUser->id,
            'store_name' => 'Toko Pangan Terpercaya',
            'address' => 'Jl. Merdeka No. 101',
            'city' => 'Bandung',
            'district' => 'Sumur Bandung',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);

        $this->otherMerchant = Merchant::create([
            'user_id' => $this->otherMerchantUser->id,
            'store_name' => 'Toko Mitra Sebelah',
            'address' => 'Jl. Dago No. 202',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);

        $category = Category::create(['name' => 'Dairy']);
        $product = Product::create([
            'merchant_id' => $this->merchant->id,
            'category_id' => $category->id,
            'name' => 'Susu UHT 1 Liter',
            'unit' => 'kotak',
            'weight_kg_per_unit' => 1.0,
        ]);

        $this->batch = Batch::create([
            'product_id' => $product->id,
            'lot_number' => 'DAI-20261213-000001',
            'qty_available' => 10,
            'cost_price' => 12000,
            'normal_price' => 20000,
            'clearance_price' => 15000,
            'expiry_date' => Carbon::now('Asia/Jakarta')->addDays(3)->toDateString(),
            'status' => Batch::STATUS_CLEARANCE,
        ]);
    }

    private function createCompletedOrder(?User $owner = null, bool $withItem = false): Order
    {
        $order = Order::create([
            'user_id' => ($owner ?? $this->buyer)->id,
            'merchant_id' => $this->merchant->id,
            'status' => Order::STATUS_COMPLETED,
            'completed_at' => Carbon::now('Asia/Jakarta'),
        ]);

        if ($withItem) {
            OrderItem::create([
                'order_id' => $order->id,
                'batch_id' => $this->batch->id,
                'qty' => 2,
                'unit_price' => 15000,
                'unit_cost' => 12000,
            ]);
        }

        return $order;
    }

    public function test_boundary_validasi_rating_dan_komentar_ulasan(): void
    {
        $order = $this->createCompletedOrder();

        // Rating di luar batas 1-5 atau bukan bilangan bulat valid ditolak 422
        foreach ([0, -1, 6, 4.5, 'lima', '', null, [5]] as $invalidRating) {
            $this->actingAs($this->buyer)
                ->postJson(route('orders.review.store', $order), [
                    'rating' => $invalidRating,
                    'comment' => 'Komentar uji.',
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['rating']);
        }

        // Komentar 1001 karakter (melebihi batas MAX_COMMENT_LENGTH = 1000) ditolak 422
        $this->actingAs($this->buyer)
            ->postJson(route('orders.review.store', $order), [
                'rating' => 5,
                'comment' => str_repeat('k', StoreReviewRequest::MAX_COMMENT_LENGTH + 1),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['comment']);

        $this->assertDatabaseCount('reviews', 0);

        // Batas tepat maksimum komentar (1000 karakter) & rating minimum (1) diterima
        $exactMaxComment = str_repeat('a', StoreReviewRequest::MAX_COMMENT_LENGTH);
        $this->actingAs($this->buyer)
            ->postJson(route('orders.review.store', $order), [
                'rating' => Review::MIN_RATING,
                'comment' => $exactMaxComment,
            ])
            ->assertCreated()
            ->assertJsonPath('review.rating', 1)
            ->assertJsonPath('review.comment', $exactMaxComment);

        // Submit ulang pada order yang sama ditolak 422
        $this->actingAs($this->buyer)
            ->postJson(route('orders.review.store', $order), [
                'rating' => Review::MAX_RATING,
                'comment' => 'Percobaan ulasan kedua.',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);

        $this->assertDatabaseCount('reviews', 1);

        // Komentar null / tidak dikirim tetap diterima (opsional)
        $secondOrder = $this->createCompletedOrder();
        $this->actingAs($this->buyer)
            ->postJson(route('orders.review.store', $secondOrder), [
                'rating' => Review::MAX_RATING,
            ])
            ->assertCreated()
            ->assertJsonPath('review.rating', 5)
            ->assertJsonPath('review.comment', null);
    }

    public function test_boundary_validasi_dan_upload_dispute(): void
    {
        $order = $this->createCompletedOrder();

        // Alasan kosong / spasi saja / > 255 karakter ditolak
        foreach (['', '    ', str_repeat('r', StoreDisputeRequest::MAX_REASON_LENGTH + 1)] as $invalidReason) {
            $this->actingAs($this->buyer)
                ->postJson(route('orders.dispute.store', $order), [
                    'reason' => $invalidReason,
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['reason']);
        }

        // Deskripsi > 2000 karakter ditolak
        $this->actingAs($this->buyer)
            ->postJson(route('orders.dispute.store', $order), [
                'reason' => 'Kemasan rusak',
                'description' => str_repeat('d', StoreDisputeRequest::MAX_DESCRIPTION_LENGTH + 1),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['description']);

        // Bukti bukan file (string biasa) ditolak
        $this->actingAs($this->buyer)
            ->postJson(route('orders.dispute.store', $order), [
                'reason' => 'Kemasan rusak',
                'evidence' => 'bukan-berkas-gambar.jpg',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['evidence']);

        // Format bukti bukan gambar yang diizinkan (pdf, txt, svg, php) ditolak
        $disallowedFiles = [
            UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            UploadedFile::fake()->create('catatan.txt', 10, 'text/plain'),
            UploadedFile::fake()->create('vektor.svg', 20, 'image/svg+xml'),
            UploadedFile::fake()->create('script.php', 5, 'application/x-httpd-php'),
        ];

        foreach ($disallowedFiles as $badFile) {
            $this->actingAs($this->buyer)
                ->post(route('orders.dispute.store', $order), [
                    'reason' => 'Kemasan rusak',
                    'evidence' => $badFile,
                ], ['Accept' => 'application/json'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['evidence']);
        }

        // Ukuran bukti melebihi 5120 KB (5 MB) ditolak
        $this->actingAs($this->buyer)
            ->post(route('orders.dispute.store', $order), [
                'reason' => 'Kemasan rusak',
                'evidence' => UploadedFile::fake()->create('terlalu-besar.jpg', StoreDisputeRequest::MAX_EVIDENCE_KB + 1, 'image/jpeg'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['evidence']);

        $this->assertDatabaseCount('disputes', 0);
        $this->assertSame([], Storage::disk(DisputeService::EVIDENCE_DISK)->allFiles());

        // Batas tepat maksimum (reason 255, description 2000, evidence 5120 KB PNG) diterima
        $exactReason = str_repeat('a', StoreDisputeRequest::MAX_REASON_LENGTH);
        $exactDescription = str_repeat('b', StoreDisputeRequest::MAX_DESCRIPTION_LENGTH);

        $this->actingAs($this->buyer)
            ->post(route('orders.dispute.store', $order), [
                'reason' => $exactReason,
                'description' => $exactDescription,
                'evidence' => UploadedFile::fake()->create('batas-maks.png', StoreDisputeRequest::MAX_EVIDENCE_KB, 'image/png'),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('dispute.reason', $exactReason)
            ->assertJsonPath('dispute.description', $exactDescription)
            ->assertJsonPath('dispute.status', Dispute::STATUS_OPEN);

        $this->assertCount(1, Storage::disk(DisputeService::EVIDENCE_DISK)->allFiles());

        // Pengajuan kedua pada order yang sama ditolak 422 tanpa menyimpan file tambahan
        $this->actingAs($this->buyer)
            ->post(route('orders.dispute.store', $order), [
                'reason' => 'Komplain kedua',
                'evidence' => UploadedFile::fake()->create('kedua.webp', 100, 'image/webp'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);

        $this->assertDatabaseCount('disputes', 1);
        $this->assertCount(1, Storage::disk(DisputeService::EVIDENCE_DISK)->allFiles());
    }

    public function test_boundary_validasi_dan_integritas_transisi_moderasi_admin(): void
    {
        $orderA = $this->createCompletedOrder();
        $disputeA = Dispute::create([
            'order_id' => $orderA->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Produk rusak A',
            'status' => Dispute::STATUS_OPEN,
        ]);

        // Batas catatan di bawah minimum (4 karakter) dan di atas maksimum (1001 karakter) ditolak 422
        foreach ([
            str_repeat('x', ModerateDisputeRequest::MIN_ADMIN_NOTE_LENGTH - 1),
            '   '.str_repeat('x', ModerateDisputeRequest::MIN_ADMIN_NOTE_LENGTH - 1).'   ',
            str_repeat('z', ModerateDisputeRequest::MAX_ADMIN_NOTE_LENGTH + 1),
        ] as $invalidNote) {
            $this->actingAs($this->admin)
                ->patchJson(route('admin.disputes.update', $disputeA), [
                    'status' => Dispute::STATUS_RESOLVED,
                    'admin_note' => $invalidNote,
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['admin_note']);
        }

        // Batas tepat minimum (5 karakter setelah trim) & status kapital dengan spasi diterima
        $this->actingAs($this->admin)
            ->patchJson(route('admin.disputes.update', $disputeA), [
                'status' => '  RESOLVED  ',
                'admin_note' => '  Valid  ',
            ])
            ->assertOk()
            ->assertJsonPath('dispute.status', Dispute::STATUS_RESOLVED)
            ->assertJsonPath('dispute.admin_note', 'Valid');

        // Dispute resolved tidak boleh dimoderasi ulang ke resolved maupun rejected
        foreach ([Dispute::STATUS_RESOLVED, Dispute::STATUS_REJECTED] as $attemptedStatus) {
            $this->actingAs($this->secondAdmin)
                ->patchJson(route('admin.disputes.update', $disputeA), [
                    'status' => $attemptedStatus,
                    'admin_note' => 'Percobaan ubah ulang dispute resolved.',
                ])
                ->assertUnprocessable()
                ->assertJsonPath('error_code', ReviewDisputeException::DISPUTE_ALREADY_FINALIZED);
        }

        $this->assertSame($this->admin->id, $disputeA->fresh()->resolved_by);
        $this->assertSame('Valid', $disputeA->fresh()->admin_note);

        // Dispute B: batas tepat maksimum catatan (1000 karakter) dengan keputusan rejected
        $orderB = $this->createCompletedOrder();
        $disputeB = Dispute::create([
            'order_id' => $orderB->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Produk rusak B',
            'status' => Dispute::STATUS_OPEN,
        ]);

        $exactMaxNote = str_repeat('n', ModerateDisputeRequest::MAX_ADMIN_NOTE_LENGTH);
        $this->actingAs($this->admin)
            ->patchJson(route('admin.disputes.update', $disputeB), [
                'status' => '  REJECTED  ',
                'admin_note' => $exactMaxNote,
            ])
            ->assertOk()
            ->assertJsonPath('dispute.status', Dispute::STATUS_REJECTED)
            ->assertJsonPath('dispute.admin_note', $exactMaxNote);

        // Dispute rejected juga tidak boleh dimoderasi ulang ke resolved maupun rejected
        foreach ([Dispute::STATUS_RESOLVED, Dispute::STATUS_REJECTED] as $attemptedStatus) {
            $this->actingAs($this->secondAdmin)
                ->patchJson(route('admin.disputes.update', $disputeB), [
                    'status' => $attemptedStatus,
                    'admin_note' => 'Percobaan ubah ulang dispute rejected.',
                ])
                ->assertUnprocessable()
                ->assertJsonPath('error_code', ReviewDisputeException::DISPUTE_ALREADY_FINALIZED);
        }

        $this->assertSame(Dispute::STATUS_REJECTED, $disputeB->fresh()->status);
        $this->assertSame($this->admin->id, $disputeB->fresh()->resolved_by);
    }

    public function test_keamanan_akses_lintas_peran_dan_penanganan_resource_tidak_ditemukan(): void
    {
        $order = $this->createCompletedOrder();
        $storedPath = UploadedFile::fake()
            ->create('bukti-privat.jpg', 150, 'image/jpeg')
            ->store(DisputeService::EVIDENCE_DIRECTORY, DisputeService::EVIDENCE_DISK);

        $dispute = Dispute::create([
            'order_id' => $order->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Barang penyok',
            'evidence_path' => $storedPath,
            'status' => Dispute::STATUS_OPEN,
        ]);

        // Merchant lain (bukan pemilik toko order) ditolak 403 saat membuka bukti foto dispute
        $this->actingAs($this->otherMerchantUser)
            ->get(route('orders.dispute.evidence', $order))
            ->assertForbidden();

        // Pembeli & merchant ditolak 403 di seluruh endpoint moderasi Admin (web maupun JSON)
        foreach ([$this->buyer, $this->merchantUser] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('admin.disputes.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->getJson(route('admin.disputes.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->patch(route('admin.disputes.update', $dispute), [
                'status' => Dispute::STATUS_RESOLVED,
                'admin_note' => 'Akses tidak sah.',
            ])->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.disputes.evidence', $dispute))->assertForbidden();
        }

        // Resource yang tidak ada mengembalikan 404
        $this->actingAs($this->buyer)
            ->postJson('/pesanan/999999/ulasan', ['rating' => 5])
            ->assertNotFound();
        $this->actingAs($this->buyer)
            ->postJson('/pesanan/999999/dispute', ['reason' => 'Tidak ada'])
            ->assertNotFound();
        $this->actingAs($this->buyer)
            ->get('/pesanan/999999/dispute/bukti')
            ->assertNotFound();
        $this->actingAs($this->admin)
            ->patchJson('/admin/dispute/999999', [
                'status' => Dispute::STATUS_RESOLVED,
                'admin_note' => 'Tidak ditemukan.',
            ])
            ->assertNotFound();
        $this->actingAs($this->admin)
            ->get('/admin/dispute/999999/bukti')
            ->assertNotFound();

        // Query param tidak valid pada halaman moderasi admin tetap aman (fallback ke open)
        $this->actingAs($this->admin)
            ->get(route('admin.disputes.index', ['status' => 'tidak_valid', 'dispute' => 999999]))
            ->assertOk()
            ->assertSee('Barang penyok');
    }

    public function test_guard_defensif_service_menolak_input_tidak_valid_saat_dipanggil_langsung(): void
    {
        $reviewService = app(ReviewService::class);
        $disputeService = app(DisputeService::class);
        $order = $this->createCompletedOrder();

        // ReviewService menolak rating < 1 atau > 5
        foreach ([0, 6] as $invalidRating) {
            try {
                $reviewService->submitReview($order, $this->buyer, $invalidRating);
                $this->fail("Seharusnya menolak rating {$invalidRating}.");
            } catch (ReviewDisputeException $e) {
                $this->assertSame(ReviewDisputeException::INVALID_RATING, $e->errorCode());
                $this->assertSame(422, $e->statusCode());
            }
        }

        // DisputeService menolak alasan kosong tanpa menyimpan berkas bukti
        try {
            $disputeService->submitDispute(
                $order,
                $this->buyer,
                '   ',
                'Deskripsi',
                UploadedFile::fake()->create('tidak-tersimpan.jpg', 100, 'image/jpeg')
            );
            $this->fail('Seharusnya menolak alasan dispute kosong.');
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::EMPTY_DISPUTE_REASON, $e->errorCode());
            $this->assertSame(422, $e->statusCode());
        }

        $this->assertSame([], Storage::disk(DisputeService::EVIDENCE_DISK)->allFiles());

        $dispute = $disputeService->submitDispute($order, $this->buyer, 'Kemasan bocor');

        // DisputeService::resolveDispute menolak catatan admin kosong
        try {
            $disputeService->resolveDispute($dispute, $this->admin, Dispute::STATUS_RESOLVED, '    ');
            $this->fail('Seharusnya menolak catatan admin kosong.');
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::EMPTY_ADMIN_NOTE, $e->errorCode());
            $this->assertSame(422, $e->statusCode());
        }

        $this->assertSame(Dispute::STATUS_OPEN, $dispute->fresh()->status);
    }

    public function test_interaksi_keputusan_dispute_terhadap_ulasan_lanjutan_dan_laporan_pbi_14(): void
    {
        $orderResolved = $this->createCompletedOrder(withItem: true);
        $orderRejected = $this->createCompletedOrder(withItem: true);

        $disputeResolved = Dispute::create([
            'order_id' => $orderResolved->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Produk rusak berat',
            'status' => Dispute::STATUS_OPEN,
        ]);

        $disputeRejected = Dispute::create([
            'order_id' => $orderRejected->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Keluhan tidak sesuai',
            'status' => Dispute::STATUS_OPEN,
        ]);

        // Admin menyetujui dispute pertama -> order menjadi disputed
        $this->actingAs($this->admin)
            ->patchJson(route('admin.disputes.update', $disputeResolved), [
                'status' => Dispute::STATUS_RESOLVED,
                'admin_note' => 'Kerusakan terverifikasi valid.',
            ])
            ->assertOk();

        // Admin menolak dispute kedua -> order tetap completed
        $this->actingAs($this->admin)
            ->patchJson(route('admin.disputes.update', $disputeRejected), [
                'status' => Dispute::STATUS_REJECTED,
                'admin_note' => 'Produk masih sesuai spesifikasi.',
            ])
            ->assertOk();

        // Order yang sudah menjadi disputed tidak dapat diulas lagi (status bukan completed)
        $this->actingAs($this->buyer)
            ->postJson(route('orders.review.store', $orderResolved->fresh()), [
                'rating' => 2,
                'comment' => 'Mencoba mengulas setelah dispute disetujui.',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);

        // Order yang disputenya ditolak tetap berstatus completed dan masih dapat diulas pembeli
        $this->actingAs($this->buyer)
            ->postJson(route('orders.review.store', $orderRejected->fresh()), [
                'rating' => 4,
                'comment' => 'Setelah dicek ulang ternyata produk baik.',
            ])
            ->assertCreated();

        // Integrasi PBI-14 (ImpactCalculator): hanya order completed (orderRejected) yang masuk recovered revenue
        $calculator = app(ImpactCalculator::class);
        $now = Carbon::now('Asia/Jakarta');
        $summary = $calculator->summary(
            $this->merchant,
            $now->copy()->startOfMonth(),
            $now->copy()->endOfMonth()
        );

        $this->assertSame(1, $summary['orders_count']);
        $this->assertSame(2.0, $summary['units_sold']);
        $this->assertSame(30000.0, $summary['sales_total']);
        $this->assertSame(24000.0, $summary['recovered_revenue']);
    }

    public function test_verifikasi_end_to_end_lengkap_pembeli_dan_admin_pbi_12(): void
    {
        $order = $this->createCompletedOrder(withItem: true);

        // 1. Pembeli membuka rincian order completed: form ulasan & dispute tersedia
        $this->actingAs($this->buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Beri Ulasan')
            ->assertSee('Ajukan Dispute / Komplain');

        // 2. Pembeli mengirim ulasan
        $this->actingAs($this->buyer)
            ->followingRedirects()
            ->post(route('orders.review.store', $order), [
                'rating' => 4,
                'comment' => 'Harga hemat dan pengambilan cepat, tetapi satu kotak sedikit penyok.',
            ])
            ->assertOk()
            ->assertSee('Berhasil.')
            ->assertSee('Sudah Diulas')
            ->assertSee('4/5');

        // 3. Pembeli mengajukan dispute beserta foto bukti
        $this->actingAs($this->buyer)
            ->followingRedirects()
            ->post(route('orders.dispute.store', $order), [
                'reason' => 'Satu kotak kemasan penyok dan rembes',
                'description' => 'Kotak kedua mengalami rembesan di bagian segel atas.',
                'evidence' => UploadedFile::fake()->create('bukti-rembes.jpg', 300, 'image/jpeg'),
            ])
            ->assertOk()
            ->assertSee('Berhasil.')
            ->assertSee('Menunggu Peninjauan · Open')
            ->assertSee(route('orders.dispute.evidence', $order), false);

        $dispute = Dispute::where('order_id', $order->id)->firstOrFail();

        // 4. Admin melihat ringkasan di dashboard, memeriksa bukti, dan memoderasi menjadi resolved
        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('1 dispute');

        $this->actingAs($this->admin)
            ->get(route('admin.disputes.evidence', $dispute))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($this->admin)
            ->followingRedirects()
            ->patch(route('admin.disputes.update', $dispute), [
                'status' => Dispute::STATUS_RESOLVED,
                'admin_note' => 'Foto bukti rembesan jelas. Pengajuan dispute disetujui.',
            ])
            ->assertOk()
            ->assertSee('Berhasil.')
            ->assertSee('Disetujui · Resolved')
            ->assertSee('Foto bukti rembesan jelas. Pengajuan dispute disetujui.');

        // 5. Pembeli memeriksa ulang rincian pesanan: melihat ulasan, bukti foto, status akhir, & catatan Admin
        $this->actingAs($this->buyer)
            ->get(route('orders.show', $order->fresh()))
            ->assertOk()
            ->assertSee('Sudah Diulas')
            ->assertSee('Harga hemat dan pengambilan cepat, tetapi satu kotak sedikit penyok.')
            ->assertSee('Disetujui · Resolved')
            ->assertSee('Dispute Disetujui · Tindak Lanjut Selesai')
            ->assertSee('Foto bukti rembesan jelas. Pengajuan dispute disetujui.')
            ->assertSee($this->admin->name)
            ->assertSee(route('orders.dispute.evidence', $order), false);

        // 6. Notifikasi hasil moderasi tercatat untuk pembeli
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->buyer->id,
            'type' => 'dispute_resolved_'.$dispute->id,
        ]);
    }

    public function test_pesanan_dispute_disetujui_tetap_tampil_di_tab_selesai_dan_riwayat_serah_terima_tanpa_dihitung_penjualan(): void
    {
        $order = $this->createCompletedOrder(withItem: true);
        $disputeService = app(DisputeService::class);

        $dispute = $disputeService->submitDispute(
            $order,
            $this->buyer,
            'Kemasan susu bocor saat diterima',
            'Segel atas bocor dan produk tidak layak konsumsi.'
        );

        $disputeService->resolveDispute(
            $dispute,
            $this->admin,
            Dispute::STATUS_RESOLVED,
            'Bukti kebocoran valid. Komplain disetujui.'
        );

        $order->refresh();
        $this->assertSame(Order::STATUS_DISPUTED, $order->status);

        // 1. Pembeli tetap melihat pesanan di tab "Selesai" (HTML & JSON beserta hitungannya)
        $this->actingAs($this->buyer)
            ->get(route('orders.index', ['tab' => 'selesai']))
            ->assertOk()
            ->assertSee($order->formattedOrderNumber())
            ->assertSee('Dispute: Resolved')
            ->assertSee('Bukti kebocoran valid. Komplain disetujui.');

        $this->actingAs($this->buyer)
            ->getJson(route('orders.index', ['tab' => 'selesai']))
            ->assertOk()
            ->assertJsonPath('counts.selesai', 1)
            ->assertJsonPath('orders.data.0.id', $order->id);

        // 2. Penjual tetap melihat pesanan di riwayat serah terima (HTML & JSON beserta hitungannya)
        $this->actingAs($this->merchantUser)
            ->get(route('merchant.handover.index'))
            ->assertOk()
            ->assertSee($order->formattedOrderNumber());

        $this->actingAs($this->merchantUser)
            ->getJson(route('merchant.handover.index'))
            ->assertOk()
            ->assertJsonPath('completed_today_count', 1)
            ->assertJsonPath('total_completed_count', 1)
            ->assertJsonPath('completed_orders.0.id', $order->id);

        // 3. Pesanan disputed tidak ikut dihitung sebagai penjualan di laporan finansial maupun dampak pangan
        $calculator = app(ImpactCalculator::class);
        $from = Carbon::now('Asia/Jakarta')->startOfMonth();
        $to = Carbon::now('Asia/Jakarta')->endOfMonth();

        $summary = $calculator->summary($this->merchant, $from, $to);
        $this->assertSame(0, $summary['orders_count']);
        $this->assertSame(0.0, $summary['units_sold']);
        $this->assertSame(0.0, $summary['sales_total']);
        $this->assertSame(0.0, $summary['recovered_revenue']);

        $foodSaved = $calculator->foodSaved($this->merchant, $from, $to);
        $this->assertSame(0, $foodSaved['orders_count']);
        $this->assertSame(0.0, $foodSaved['kg']);
    }
}
