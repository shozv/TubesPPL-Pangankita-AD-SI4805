<?php

namespace Tests\Feature;

use App\Exceptions\ReviewDisputeException;
use App\Models\Dispute;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Services\DisputeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pengujian Commit 6 PBI-12 — Alur Moderasi Dispute oleh Admin & Tindak Lanjut Sisi Pembeli.
 */
class AdminDisputeModerationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $otherAdmin;

    private User $buyer;

    private User $merchantUser;

    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(DisputeService::EVIDENCE_DISK);

        $this->admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'name' => 'Admin PanganKita Utama',
        ]);
        $this->otherAdmin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'name' => 'Admin PanganKita Kedua',
        ]);
        $this->buyer = User::factory()->create([
            'role' => User::ROLE_BUYER,
            'name' => 'Pembeli Uji',
        ]);
        $this->merchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);

        $this->merchant = Merchant::create([
            'user_id' => $this->merchantUser->id,
            'store_name' => 'Toko Pangan Makmur',
            'address' => 'Jl. Sudirman No. 45',
            'city' => 'Bandung',
            'district' => 'Andir',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);
    }

    private function createOpenDispute(bool $withEvidence = false): Dispute
    {
        $order = Order::create([
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'status' => Order::STATUS_COMPLETED,
            'completed_at' => Carbon::now('Asia/Jakarta'),
        ]);

        $evidencePath = null;
        if ($withEvidence) {
            $evidencePath = UploadedFile::fake()
                ->create('bukti-dispute.jpg', 200, 'image/jpeg')
                ->store(DisputeService::EVIDENCE_DIRECTORY, DisputeService::EVIDENCE_DISK);
        }

        return Dispute::create([
            'order_id' => $order->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Kemasan susu bocor saat diterima',
            'description' => 'Dua kotak susu kemasan penyok dan bocor di bagian atas.',
            'evidence_path' => $evidencePath,
            'status' => Dispute::STATUS_OPEN,
        ]);
    }

    public function test_admin_dapat_melihat_antrean_moderasi_dispute_dan_membuka_bukti_foto(): void
    {
        $dispute = $this->createOpenDispute(withEvidence: true);

        $this->actingAs($this->admin)
            ->get(route('admin.disputes.index'))
            ->assertOk()
            ->assertSee('Moderasi Dispute')
            ->assertSee('Kemasan susu bocor saat diterima')
            ->assertSee($this->buyer->name)
            ->assertSee($this->merchant->store_name)
            ->assertSee(route('admin.disputes.evidence', $dispute), false)
            ->assertSee('Setujui (Resolved)')
            ->assertSee('Tolak (Rejected)');

        // Pencarian berdasarkan alasan / nama toko berfungsi
        $this->actingAs($this->admin)
            ->get(route('admin.disputes.index', ['status' => Dispute::STATUS_OPEN, 'q' => 'Makmur']))
            ->assertOk()
            ->assertSee('Kemasan susu bocor saat diterima');

        // Akses bukti foto privat mengembalikan header keamanan
        $this->actingAs($this->admin)
            ->get(route('admin.disputes.evidence', $dispute))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Dispute tanpa bukti mengembalikan 404
        $disputeWithoutEvidence = $this->createOpenDispute(withEvidence: false);
        $this->actingAs($this->admin)
            ->get(route('admin.disputes.evidence', $disputeWithoutEvidence))
            ->assertNotFound();
    }

    public function test_admin_berhasil_memutuskan_dispute_menjadi_resolved_dan_tampil_di_pembeli(): void
    {
        $dispute = $this->createOpenDispute(withEvidence: true);

        $response = $this->actingAs($this->admin)
            ->patch(route('admin.disputes.update', $dispute), [
                'status' => Dispute::STATUS_RESOLVED,
                'admin_note' => '  Bukti foto kemasan bocor terverifikasi valid. Pengembalian dana diproses manual.  ',
            ]);

        $response->assertRedirect(route('admin.disputes.index', [
            'status' => Dispute::STATUS_RESOLVED,
            'dispute' => $dispute->id,
        ]))->assertSessionHas('status');

        $dispute->refresh();
        $order = $dispute->order->fresh();

        $this->assertSame(Dispute::STATUS_RESOLVED, $dispute->status);
        $this->assertSame('Bukti foto kemasan bocor terverifikasi valid. Pengembalian dana diproses manual.', $dispute->admin_note);
        $this->assertSame($this->admin->id, $dispute->resolved_by);
        $this->assertNotNull($dispute->resolved_at);
        $this->assertSame(Order::STATUS_DISPUTED, $order->status);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->buyer->id,
            'type' => 'dispute_resolved_'.$dispute->id,
            'title' => 'Dispute Pesanan Disetujui Admin',
        ]);

        // Halaman admin menampilkan keputusan final tanpa form moderasi lagi
        $this->actingAs($this->admin)
            ->get(route('admin.disputes.index', ['status' => Dispute::STATUS_RESOLVED, 'dispute' => $dispute->id]))
            ->assertOk()
            ->assertSee('Disetujui · Resolved')
            ->assertSee('Bukti foto kemasan bocor terverifikasi valid. Pengembalian dana diproses manual.')
            ->assertSee($this->admin->name)
            ->assertDontSee('Setujui (Resolved)');

        // Pembeli melihat status & catatan keputusan pada halaman rincian pesanan
        $this->actingAs($this->buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Disetujui · Resolved')
            ->assertSee('Dispute Disetujui · Tindak Lanjut Selesai')
            ->assertSee('Bukti foto kemasan bocor terverifikasi valid. Pengembalian dana diproses manual.')
            ->assertSee($this->admin->name);
    }

    public function test_admin_berhasil_memutuskan_dispute_menjadi_rejected_via_json_dan_order_tetap_completed(): void
    {
        $dispute = $this->createOpenDispute();

        $this->actingAs($this->admin)
            ->patchJson(route('admin.disputes.update', $dispute), [
                'status' => Dispute::STATUS_REJECTED,
                'admin_note' => 'Barang yang diterima sesuai dengan deskripsi clearance dan tidak rusak.',
            ])
            ->assertOk()
            ->assertJsonPath('dispute.id', $dispute->id)
            ->assertJsonPath('dispute.status', Dispute::STATUS_REJECTED)
            ->assertJsonPath('dispute.order_status', Order::STATUS_COMPLETED)
            ->assertJsonPath('dispute.admin_note', 'Barang yang diterima sesuai dengan deskripsi clearance dan tidak rusak.')
            ->assertJsonPath('dispute.resolved_by', $this->admin->id);

        $dispute->refresh();

        $this->assertSame(Dispute::STATUS_REJECTED, $dispute->status);
        $this->assertSame(Order::STATUS_COMPLETED, $dispute->order->fresh()->status);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->buyer->id,
            'type' => 'dispute_rejected_'.$dispute->id,
            'title' => 'Dispute Pesanan Ditolak Admin',
        ]);

        // Pembeli melihat hasil penolakan dan catatan keputusan admin
        $this->actingAs($this->buyer)
            ->get(route('orders.show', $dispute->order))
            ->assertOk()
            ->assertSee('Ditolak · Rejected')
            ->assertSee('Dispute Ditolak oleh Admin')
            ->assertSee('Barang yang diterima sesuai dengan deskripsi clearance dan tidak rusak.');
    }

    public function test_non_admin_dan_tamu_ditolak_mengakses_moderasi_dan_bukti_dispute(): void
    {
        $dispute = $this->createOpenDispute(withEvidence: true);

        // Tamu
        $this->get(route('admin.disputes.index'))->assertRedirect(route('login'));
        $this->patchJson(route('admin.disputes.update', $dispute), [
            'status' => Dispute::STATUS_RESOLVED,
            'admin_note' => 'Coba akses tanpa login.',
        ])->assertUnauthorized();
        $this->get(route('admin.disputes.evidence', $dispute))->assertRedirect(route('login'));

        // Pembeli & Merchant -> 403
        foreach ([$this->buyer, $this->merchantUser] as $nonAdmin) {
            $this->actingAs($nonAdmin)
                ->get(route('admin.disputes.index'))
                ->assertForbidden();

            $this->actingAs($nonAdmin)
                ->patchJson(route('admin.disputes.update', $dispute), [
                    'status' => Dispute::STATUS_RESOLVED,
                    'admin_note' => 'Coba putuskan tanpa hak admin.',
                ])
                ->assertForbidden();

            $this->actingAs($nonAdmin)
                ->get(route('admin.disputes.evidence', $dispute))
                ->assertForbidden();
        }

        $this->assertSame(Dispute::STATUS_OPEN, $dispute->fresh()->status);
    }

    public function test_input_status_atau_catatan_keputusan_tidak_valid_ditolak_422(): void
    {
        $dispute = $this->createOpenDispute();

        // Status tidak valid (mis. open atau acak)
        foreach ([Dispute::STATUS_OPEN, 'pending', 'approved', ''] as $invalidStatus) {
            $this->actingAs($this->admin)
                ->patchJson(route('admin.disputes.update', $dispute), [
                    'status' => $invalidStatus,
                    'admin_note' => 'Catatan keputusan yang cukup panjang.',
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['status']);
        }

        // Catatan kosong, hanya spasi, atau terlalu pendek (< 5 karakter)
        foreach (['', '     ', 'oke'] as $invalidNote) {
            $this->actingAs($this->admin)
                ->patchJson(route('admin.disputes.update', $dispute), [
                    'status' => Dispute::STATUS_RESOLVED,
                    'admin_note' => $invalidNote,
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['admin_note']);
        }

        $this->assertSame(Dispute::STATUS_OPEN, $dispute->fresh()->status);
    }

    public function test_dispute_yang_sudah_diputuskan_tidak_dapat_diubah_ulang(): void
    {
        $dispute = $this->createOpenDispute();

        $this->actingAs($this->admin)
            ->patchJson(route('admin.disputes.update', $dispute), [
                'status' => Dispute::STATUS_RESOLVED,
                'admin_note' => 'Keputusan awal disetujui berdasarkan bukti.',
            ])
            ->assertOk();

        // Percobaan mengubah ulang dari resolved ke rejected ditolak 422
        $this->actingAs($this->otherAdmin)
            ->patchJson(route('admin.disputes.update', $dispute), [
                'status' => Dispute::STATUS_REJECTED,
                'admin_note' => 'Percobaan menimpa keputusan sebelumnya.',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('error_code', ReviewDisputeException::DISPUTE_ALREADY_FINALIZED);

        // Via web redirect juga menolak dengan flash error
        $this->actingAs($this->otherAdmin)
            ->patch(route('admin.disputes.update', $dispute), [
                'status' => Dispute::STATUS_REJECTED,
                'admin_note' => 'Percobaan menimpa lewat form web.',
            ])
            ->assertRedirect(route('admin.disputes.index', [
                'status' => Dispute::STATUS_RESOLVED,
                'dispute' => $dispute->id,
            ]))
            ->assertSessionHas('error');

        $fresh = $dispute->fresh();
        $this->assertSame(Dispute::STATUS_RESOLVED, $fresh->status);
        $this->assertSame('Keputusan awal disetujui berdasarkan bukti.', $fresh->admin_note);
        $this->assertSame($this->admin->id, $fresh->resolved_by);
    }

    public function test_dispute_service_resolve_menegakkan_peran_admin_dan_transisi_status_secara_langsung(): void
    {
        $service = app(DisputeService::class);
        $dispute = $this->createOpenDispute();

        // Non-admin -> 403
        try {
            $service->resolveDispute($dispute, $this->buyer, Dispute::STATUS_RESOLVED, 'Bukan admin.');
            $this->fail('Seharusnya menolak non-admin.');
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::ADMIN_ROLE_REQUIRED, $e->errorCode());
            $this->assertSame(403, $e->statusCode());
        }

        // Status tidak valid -> 422
        try {
            $service->resolveDispute($dispute, $this->admin, Dispute::STATUS_OPEN, 'Status tidak sah.');
            $this->fail('Seharusnya menolak transisi ke open.');
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::INVALID_DISPUTE_STATUS, $e->errorCode());
            $this->assertSame(422, $e->statusCode());
        }

        // Putuskan valid
        $resolved = $service->resolveDispute(
            $dispute,
            $this->admin,
            Dispute::STATUS_RESOLVED,
            'Disetujui lewat service.'
        );
        $this->assertSame(Dispute::STATUS_RESOLVED, $resolved->status);

        // Putuskan ulang -> 422
        try {
            $service->resolveDispute($resolved, $this->otherAdmin, Dispute::STATUS_REJECTED, 'Ubah lagi.');
            $this->fail('Seharusnya menolak perubahan ulang dispute final.');
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::DISPUTE_ALREADY_FINALIZED, $e->errorCode());
            $this->assertSame(422, $e->statusCode());
        }
    }

    public function test_navigasi_admin_menampilkan_menu_moderasi_dispute(): void
    {
        $this->createOpenDispute();

        $this->actingAs($this->admin)
            ->get(route('admin.merchants.index'))
            ->assertOk()
            ->assertSee('Moderasi Dispute')
            ->assertSee(route('admin.disputes.index'), false);
    }

    public function test_dashboard_admin_menampilkan_ringkasan_dan_tautan_moderasi_dispute(): void
    {
        $this->createOpenDispute();

        $resolved = $this->createOpenDispute();
        $resolved->update([
            'status' => Dispute::STATUS_RESOLVED,
            'admin_note' => 'Sudah diselesaikan.',
            'resolved_at' => Carbon::now('Asia/Jakarta'),
            'resolved_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dispute terbuka (Open)')
            ->assertSee('Dispute disetujui (Resolved)')
            ->assertSee('Dispute ditolak (Rejected)')
            ->assertSee('1 dispute')
            ->assertSee('Buka moderasi dispute')
            ->assertSee(route('admin.disputes.index'), false);
    }

    public function test_halaman_moderasi_admin_menampilkan_pratinjau_bukti_tab_semua_ulasan_dan_validasi_form(): void
    {
        $openDispute = $this->createOpenDispute(withEvidence: true);

        Review::create([
            'order_id' => $openDispute->order_id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'rating' => 2,
            'comment' => 'Kemasan kurang baik saat diterima.',
        ]);

        $rejectedDispute = $this->createOpenDispute(withEvidence: false);
        $rejectedDispute->update([
            'reason' => 'Keluhan tidak valid',
            'status' => Dispute::STATUS_REJECTED,
            'admin_note' => 'Bukti tidak cukup.',
            'resolved_at' => Carbon::now('Asia/Jakarta'),
            'resolved_by' => $this->admin->id,
        ]);

        $evidenceUrl = route('admin.disputes.evidence', $openDispute);

        // Menampilkan pratinjau gambar inline, modal perbesar, tautan rincian order, dan konteks ulasan pembeli
        $this->actingAs($this->admin)
            ->get(route('admin.disputes.index', ['status' => Dispute::STATUS_OPEN, 'dispute' => $openDispute->id]))
            ->assertOk()
            ->assertSee('<img', false)
            ->assertSee($evidenceUrl, false)
            ->assertSee('Perbesar pratinjau')
            ->assertSee('dispute-evidence-dialog', false)
            ->assertSee(route('orders.show', $openDispute->order), false)
            ->assertSee('Ulasan Pembeli pada Pesanan Ini')
            ->assertSee('Kemasan kurang baik saat diterima.');

        // Tab "Semua" menampilkan dispute open maupun rejected sekaligus
        $this->actingAs($this->admin)
            ->get(route('admin.disputes.index', ['status' => 'all']))
            ->assertOk()
            ->assertSee('Kemasan susu bocor saat diterima')
            ->assertSee('Keluhan tidak valid');

        // Pencarian berdasarkan nomor pesanan terformat (#PK-...)
        $this->actingAs($this->admin)
            ->get(route('admin.disputes.index', ['status' => 'all', 'q' => $openDispute->order->formattedOrderNumber()]))
            ->assertOk()
            ->assertSee('Kemasan susu bocor saat diterima')
            ->assertDontSee('Keluhan tidak valid');

        // Validasi error form UI menampilkan ringkasan error dan mempertahankan old('admin_note')
        $this->actingAs($this->admin)
            ->from(route('admin.disputes.index', ['status' => Dispute::STATUS_OPEN, 'dispute' => $openDispute->id]))
            ->followingRedirects()
            ->patch(route('admin.disputes.update', $openDispute), [
                'status' => Dispute::STATUS_RESOLVED,
                'admin_note' => 'ok',
            ])
            ->assertOk()
            ->assertSee('Keputusan belum dapat disimpan.')
            ->assertSee('Catatan keputusan admin minimal 5 karakter.')
            ->assertSee('ok');
    }

    public function test_alur_end_to_end_pbi_12_ulasan_pengajuan_dispute_dan_moderasi_admin(): void
    {
        $order = Order::create([
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'status' => Order::STATUS_COMPLETED,
            'completed_at' => Carbon::now('Asia/Jakarta'),
        ]);

        // 1. Pembeli mengirim ulasan untuk pesanan selesai
        $this->actingAs($this->buyer)
            ->followingRedirects()
            ->post(route('orders.review.store', $order), [
                'rating' => 3,
                'comment' => 'Pengambilan cepat namun ada satu kemasan bocor.',
            ])
            ->assertOk()
            ->assertSee('Berhasil.')
            ->assertSee('Sudah Diulas')
            ->assertSee('Pengambilan cepat namun ada satu kemasan bocor.');

        // 2. Pembeli mengajukan dispute beserta bukti foto
        $this->actingAs($this->buyer)
            ->followingRedirects()
            ->post(route('orders.dispute.store', $order), [
                'reason' => 'Satu kotak susu bocor',
                'description' => 'Bagian tutup kemasan sobek saat diterima.',
                'evidence' => UploadedFile::fake()->create('bukti-e2e.jpg', 240, 'image/jpeg'),
            ])
            ->assertOk()
            ->assertSee('Berhasil.')
            ->assertSee('Menunggu Peninjauan · Open')
            ->assertSee('Satu kotak susu bocor');

        $dispute = Dispute::where('order_id', $order->id)->firstOrFail();
        $this->assertNotNull($dispute->evidence_path);
        Storage::disk(DisputeService::EVIDENCE_DISK)->assertExists($dispute->evidence_path);

        // 3. Admin memeriksa antrean dispute, melihat bukti foto, lalu memutuskan resolved dengan catatan
        $this->actingAs($this->admin)
            ->get(route('admin.disputes.index', ['status' => Dispute::STATUS_OPEN]))
            ->assertOk()
            ->assertSee('Satu kotak susu bocor')
            ->assertSee(route('admin.disputes.evidence', $dispute), false);

        $this->actingAs($this->admin)
            ->followingRedirects()
            ->patch(route('admin.disputes.update', $dispute), [
                'status' => Dispute::STATUS_RESOLVED,
                'admin_note' => 'Bukti kebocoran valid. Pengembalian dana sebagian disetujui.',
            ])
            ->assertOk()
            ->assertSee('Berhasil.')
            ->assertSee('Disetujui · Resolved')
            ->assertSee('Bukti kebocoran valid. Pengembalian dana sebagian disetujui.');

        // 4. Pembeli melihat status & catatan keputusan akhir pada halaman rincian pesanan
        $this->actingAs($this->buyer)
            ->get(route('orders.show', $order->fresh()))
            ->assertOk()
            ->assertSee('Sudah Diulas')
            ->assertSee('Disetujui · Resolved')
            ->assertSee('Dispute Disetujui · Tindak Lanjut Selesai')
            ->assertSee('Bukti kebocoran valid. Pengembalian dana sebagian disetujui.')
            ->assertSee($this->admin->name);
    }

    public function test_halaman_moderasi_admin_menampilkan_fallback_rapi_bila_file_bukti_hilang(): void
    {
        $order = Order::create([
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'status' => Order::STATUS_COMPLETED,
            'completed_at' => Carbon::now('Asia/Jakarta'),
        ]);

        $dispute = Dispute::create([
            'order_id' => $order->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Lampiran foto lama sudah terhapus',
            'evidence_path' => 'dispute-evidences/file-hilang.jpg',
            'status' => Dispute::STATUS_OPEN,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.disputes.index', ['status' => Dispute::STATUS_OPEN, 'dispute' => $dispute->id]))
            ->assertOk()
            ->assertSee('Berkas bukti tercatat, namun file tidak ditemukan di penyimpanan.')
            ->assertDontSee('<img', false)
            ->assertSee('Setujui (Resolved)');

        $this->actingAs($this->admin)
            ->get(route('admin.disputes.evidence', $dispute))
            ->assertNotFound();
    }
}
