<?php

namespace Tests\Feature;

use App\Models\Dispute;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Services\DisputeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pengujian Commit 5 PBI-12 — Tampilan UI Blade Ulasan & Dispute Sisi Pembeli.
 */
class OrderReviewAndDisputeViewTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private User $merchantUser;

    private User $admin;

    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(DisputeService::EVIDENCE_DISK);

        $this->buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $this->merchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $this->admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'name' => 'Admin Moderasi PanganKita',
        ]);

        $this->merchant = Merchant::create([
            'user_id' => $this->merchantUser->id,
            'store_name' => 'Toko Pangan Nusantara',
            'address' => 'Jl. Cihampelas No. 15',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);
    }

    private function createOrder(string $status = Order::STATUS_COMPLETED): Order
    {
        return Order::create([
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'status' => $status,
            'completed_at' => $status === Order::STATUS_COMPLETED ? Carbon::now('Asia/Jakarta') : null,
            'expires_at' => $status === Order::STATUS_PENDING_PAYMENT ? Carbon::now('Asia/Jakarta')->addMinutes(15) : null,
        ]);
    }

    public function test_halaman_pesanan_completed_menampilkan_form_ulasan_dan_dispute_untuk_pembeli(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        $this->actingAs($this->buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Beri Ulasan')
            ->assertSee(route('orders.review.store', $order), false)
            ->assertSee('Kirim Ulasan')
            ->assertSee('Ajukan Dispute / Komplain')
            ->assertSee(route('orders.dispute.store', $order), false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('Ajukan Dispute');

        $this->actingAs($this->buyer)
            ->get(route('orders.index', ['tab' => 'selesai']))
            ->assertOk()
            ->assertSee('Beri Ulasan')
            ->assertSee(route('orders.show', $order).'#ulasan-pesanan', false)
            ->assertSee('Ajukan Dispute')
            ->assertSee(route('orders.show', $order).'#dispute-pesanan', false);
    }

    public function test_order_belum_completed_tidak_menampilkan_form_ulasan_maupun_dispute(): void
    {
        foreach ([Order::STATUS_PENDING_PAYMENT, Order::STATUS_PAID, Order::STATUS_CANCELLED] as $status) {
            $order = $this->createOrder($status);

            $this->actingAs($this->buyer)
                ->get(route('orders.show', $order))
                ->assertOk()
                ->assertDontSee(route('orders.review.store', $order), false)
                ->assertDontSee(route('orders.dispute.store', $order), false)
                ->assertDontSee('Kirim Ulasan')
                ->assertDontSee('Ajukan Dispute / Komplain');
        }

        $this->actingAs($this->buyer)
            ->get(route('orders.index', ['tab' => 'semua']))
            ->assertOk()
            ->assertDontSee('#ulasan-pesanan', false)
            ->assertDontSee('#dispute-pesanan', false);
    }

    public function test_ulasan_yang_sudah_ada_menggantikan_form_ulasan_di_rincian_dan_daftar_pesanan(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        Review::create([
            'order_id' => $order->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'rating' => 5,
            'comment' => 'Roti masih empuk dan layak konsumsi, sangat memuaskan.',
        ]);

        $this->actingAs($this->buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Sudah Diulas')
            ->assertSee('5/5')
            ->assertSee('Roti masih empuk dan layak konsumsi, sangat memuaskan.')
            ->assertDontSee(route('orders.review.store', $order), false)
            // Form dispute tetap tersedia karena dispute belum diajukan
            ->assertSee(route('orders.dispute.store', $order), false);

        $this->actingAs($this->buyer)
            ->get(route('orders.index', ['tab' => 'selesai']))
            ->assertOk()
            ->assertSee('5/5 · Diulas')
            ->assertDontSee('#ulasan-pesanan', false)
            ->assertSee('#dispute-pesanan', false);
    }

    public function test_status_dispute_open_resolved_dan_rejected_tampil_dengan_catatan_admin(): void
    {
        // 1. Status Open dengan file bukti nyata di storage
        $openOrder = $this->createOrder(Order::STATUS_COMPLETED);
        $evidencePath = UploadedFile::fake()
            ->create('bukti-open.jpg', 180, 'image/jpeg')
            ->store(DisputeService::EVIDENCE_DIRECTORY, DisputeService::EVIDENCE_DISK);

        Dispute::create([
            'order_id' => $openOrder->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Kemasan penyok dan bocor',
            'description' => 'Susu kotak bocor di sudut bawah saat diterima.',
            'evidence_path' => $evidencePath,
            'status' => Dispute::STATUS_OPEN,
        ]);

        $this->actingAs($this->buyer)
            ->get(route('orders.show', $openOrder))
            ->assertOk()
            ->assertSee('Menunggu Peninjauan · Open')
            ->assertSee('Kemasan penyok dan bocor')
            ->assertSee('Susu kotak bocor di sudut bawah saat diterima.')
            ->assertSee('<img', false)
            ->assertSee(route('orders.dispute.evidence', $openOrder), false)
            ->assertSee('buyer-dispute-evidence-dialog', false)
            ->assertSee('Perbesar pratinjau')
            ->assertDontSee('action="'.route('orders.dispute.store', $openOrder).'"', false);

        $this->actingAs($this->buyer)
            ->get(route('orders.index', ['tab' => 'selesai']))
            ->assertOk()
            ->assertSee('Dispute: Open')
            ->assertSee('Dispute Sedang Ditinjau Admin:')
            ->assertSee('Lihat Status Dispute');

        // 2. Status Resolved dengan catatan & resolver Admin
        $resolvedOrder = $this->createOrder(Order::STATUS_COMPLETED);
        Dispute::create([
            'order_id' => $resolvedOrder->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Barang rusak sebagian',
            'status' => Dispute::STATUS_RESOLVED,
            'admin_note' => 'Dispute disetujui setelah verifikasi foto bukti kemasan.',
            'resolved_at' => Carbon::parse('2026-12-12 09:30:00', 'Asia/Jakarta'),
            'resolved_by' => $this->admin->id,
        ]);

        $this->actingAs($this->buyer)
            ->get(route('orders.show', $resolvedOrder))
            ->assertOk()
            ->assertSee('Disetujui · Resolved')
            ->assertSee('Catatan Keputusan Admin')
            ->assertSee('Dispute disetujui setelah verifikasi foto bukti kemasan.')
            ->assertSee('Admin Moderasi PanganKita');

        // 3. Status Rejected dengan catatan Admin
        $rejectedOrder = $this->createOrder(Order::STATUS_COMPLETED);
        Dispute::create([
            'order_id' => $rejectedOrder->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Rasa kurang cocok',
            'status' => Dispute::STATUS_REJECTED,
            'admin_note' => 'Kondisi produk sesuai deskripsi dan masih layak konsumsi.',
            'resolved_at' => Carbon::parse('2026-12-12 10:00:00', 'Asia/Jakarta'),
            'resolved_by' => $this->admin->id,
        ]);

        $this->actingAs($this->buyer)
            ->get(route('orders.show', $rejectedOrder))
            ->assertOk()
            ->assertSee('Ditolak · Rejected')
            ->assertSee('Kondisi produk sesuai deskripsi dan masih layak konsumsi.')
            ->assertSee('Tidak dilampirkan (opsional).');

        // Strip tindak lanjut pada daftar pesanan menampilkan ringkasan keputusan Admin
        $this->actingAs($this->buyer)
            ->get(route('orders.index', ['tab' => 'selesai']))
            ->assertOk()
            ->assertSee('Keputusan Admin (Resolved):')
            ->assertSee('Dispute disetujui setelah verifikasi foto bukti kemasan.');
    }

    public function test_pratinjau_bukti_dispute_pembeli_aman_dan_menangani_file_hilang_dengan_fallback(): void
    {
        $otherBuyer = User::factory()->create(['role' => User::ROLE_BUYER]);

        // 1. Bukti ada di storage: pembeli pemilik, merchant terkait, dan admin boleh akses; pembeli lain 403
        $orderWithFile = $this->createOrder(Order::STATUS_COMPLETED);
        $storedPath = UploadedFile::fake()
            ->create('bukti-valid.jpg', 200, 'image/jpeg')
            ->store(DisputeService::EVIDENCE_DIRECTORY, DisputeService::EVIDENCE_DISK);

        Dispute::create([
            'order_id' => $orderWithFile->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Produk rusak',
            'evidence_path' => $storedPath,
            'status' => Dispute::STATUS_OPEN,
        ]);

        $this->get(route('orders.dispute.evidence', $orderWithFile))
            ->assertRedirect(route('login'));

        $this->actingAs($otherBuyer)
            ->get(route('orders.dispute.evidence', $orderWithFile))
            ->assertForbidden();

        foreach ([$this->buyer, $this->merchantUser, $this->admin] as $authorizedUser) {
            $this->actingAs($authorizedUser)
                ->get(route('orders.dispute.evidence', $orderWithFile))
                ->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff');
        }

        // 2. Bukti tercatat di DB namun file fisik tidak ditemukan -> fallback rapi tanpa <img> rusak dan endpoint 404
        $orderMissingFile = $this->createOrder(Order::STATUS_COMPLETED);
        Dispute::create([
            'order_id' => $orderMissingFile->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'File bukti lama hilang',
            'evidence_path' => 'dispute-evidences/tidak-ditemukan.jpg',
            'status' => Dispute::STATUS_OPEN,
        ]);

        $this->actingAs($this->buyer)
            ->get(route('orders.dispute.evidence', $orderMissingFile))
            ->assertNotFound();

        $this->actingAs($this->buyer)
            ->get(route('orders.show', $orderMissingFile))
            ->assertOk()
            ->assertSee('Berkas bukti tercatat, namun file tidak ditemukan di penyimpanan.')
            ->assertDontSee('<img', false);
    }

    public function test_merchant_melihat_rincian_pesanan_tidak_melihat_form_submit_pembeli(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        $this->actingAs($this->merchantUser)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee(route('orders.review.store', $order), false)
            ->assertDontSee(route('orders.dispute.store', $order), false);
    }

    public function test_error_validasi_dan_flash_message_tampil_dengan_input_old_terjaga(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        // Submit review tanpa rating -> kembali ke orders.show, ringkasan error, pesan error & old('comment') tampil
        $this->actingAs($this->buyer)
            ->from(route('orders.show', $order))
            ->followingRedirects()
            ->post(route('orders.review.store', $order), [
                'comment' => 'Komentar lama yang harus tetap terisi.',
            ])
            ->assertOk()
            ->assertSee('Ulasan belum dapat disimpan.')
            ->assertSee('Rating wajib diisi.')
            ->assertSee('Komentar lama yang harus tetap terisi.');

        // Submit dispute tanpa reason -> ringkasan error, pesan error & old('description') tampil
        $this->actingAs($this->buyer)
            ->from(route('orders.show', $order))
            ->followingRedirects()
            ->post(route('orders.dispute.store', $order), [
                'reason' => '   ',
                'description' => 'Deskripsi lama yang tetap terjaga.',
            ])
            ->assertOk()
            ->assertSee('Pengajuan dispute belum dapat dikirim.')
            ->assertSee('Alasan pengajuan dispute wajib diisi.')
            ->assertSee('Deskripsi lama yang tetap terjaga.');

        // Submit review valid -> flash sukses tampil dan ringkasan ulasan menggantikan form
        $this->actingAs($this->buyer)
            ->followingRedirects()
            ->post(route('orders.review.store', $order), [
                'rating' => 4,
                'comment' => 'Kualitas baik dan harga terjangkau.',
            ])
            ->assertOk()
            ->assertSee('Berhasil.')
            ->assertSee('Sudah Diulas')
            ->assertSee('Kualitas baik dan harga terjangkau.');

        // Submit dispute valid dengan bukti -> flash sukses tampil dan kartu status dispute muncul
        $this->actingAs($this->buyer)
            ->followingRedirects()
            ->post(route('orders.dispute.store', $order), [
                'reason' => 'Satu kemasan bocor',
                'description' => 'Kemasan rusak saat dibuka.',
                'evidence' => UploadedFile::fake()->create('bukti.jpg', 150, 'image/jpeg'),
            ])
            ->assertOk()
            ->assertSee('Berhasil.')
            ->assertSee('Menunggu Peninjauan · Open')
            ->assertSee('Satu kemasan bocor');
    }

    public function test_daftar_pesanan_memuat_relasi_review_dan_dispute_tanpa_n_plus_1(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $order = $this->createOrder(Order::STATUS_COMPLETED);
            if ($i % 2 === 0) {
                Review::create([
                    'order_id' => $order->id,
                    'user_id' => $this->buyer->id,
                    'merchant_id' => $this->merchant->id,
                    'rating' => 5,
                ]);
            }
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($this->buyer)
            ->get(route('orders.index', ['tab' => 'selesai']))
            ->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $reviewQueries = array_filter($queries, fn (array $q) => str_contains(strtolower($q['query']), 'from "reviews"'));
        $disputeQueries = array_filter($queries, fn (array $q) => str_contains(strtolower($q['query']), 'from "disputes"'));

        $this->assertCount(1, $reviewQueries, 'Relasi reviews seharusnya dimuat sekali lewat eager loading (bukan N+1).');
        $this->assertCount(1, $disputeQueries, 'Relasi disputes seharusnya dimuat sekali lewat eager loading (bukan N+1).');
    }
}
