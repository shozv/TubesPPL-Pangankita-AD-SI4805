<?php

namespace Tests\Feature;

use App\Models\Merchant;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * PBI-13 — Verifikasi legalitas mitra toko oleh Admin.
 * Setiap test merujuk satu kriteria penerimaan di docs/backlog/PBI-13-verifikasi-merchant.md.
 */
class MerchantVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function merchantWithStatus(string $status = Merchant::STATUS_PENDING, array $override = []): Merchant
    {
        $user = User::factory()->create(['role' => User::ROLE_MERCHANT]);

        return Merchant::create(array_merge([
            'user_id' => $user->id,
            'store_name' => 'Toko Uji '.$user->id,
            'address' => 'Jl. Uji 1',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'latitude' => -6.8915,
            'longitude' => 107.6107,
            'legal_doc_path' => 'legal-docs/nib.pdf',
            'verification_status' => $status,
        ], $override));
    }

    private function registrationPayload(array $override = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'email' => 'budi@toko.test',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'store_name' => 'Toko Budi',
            'business_category' => 'Toko kelontong',
            'address' => 'Jl. Merdeka 10',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'operating_hours' => '08.00 – 21.00',
            'latitude' => '-6.8915',
            'longitude' => '107.6107',
            'legal_doc' => UploadedFile::fake()->create('nib.pdf', 400, 'application/pdf'),
        ], $override);
    }

    // ---- Kriteria 1: merchant baru berstatus pending dan menu jual terkunci ----

    public function test_pendaftaran_membuat_merchant_pending_dan_menyimpan_dokumen_di_disk_privat(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->post('/daftar-merchant', $this->registrationPayload(['store_photo' => UploadedFile::fake()->create('depan.jpg', 200, 'image/jpeg')]))
            ->assertRedirect(route('login'));

        $user = User::where('email', 'budi@toko.test')->firstOrFail();
        $merchant = $user->merchant;

        $this->assertSame(User::ROLE_MERCHANT, $user->role);
        $this->assertSame(Merchant::STATUS_PENDING, $merchant->verification_status);
        Storage::disk('local')->assertExists($merchant->legal_doc_path);
        Storage::disk('local')->assertExists($merchant->store_photo_path);
        Storage::disk('public')->assertDirectoryEmpty('/');
    }

    public function test_form_pendaftaran_bisa_dibuka_tamu_dan_login_menautkannya(): void
    {
        $this->get('/daftar-merchant')
            ->assertOk()
            ->assertSee('Daftar sebagai merchant')
            ->assertSee('enctype="multipart/form-data"', false);

        $this->get('/login')->assertSee(route('merchant.register'), false);
    }

    public function test_menu_verifikasi_tampil_di_sidebar_admin_dengan_jumlah_pending(): void
    {
        $this->merchantWithStatus();
        $this->merchantWithStatus();

        $this->actingAs($this->admin())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Verifikasi Merchant')
            ->assertSee('2 menunggu');
    }

    public function test_pendaftaran_menolak_berkas_bukan_pdf_jpg_atau_lebih_dari_5mb(): void
    {
        Storage::fake('local');

        $this->post('/daftar-merchant', $this->registrationPayload([
            'legal_doc' => UploadedFile::fake()->create('nib.exe', 100, 'application/octet-stream'),
        ]))->assertSessionHasErrors('legal_doc');

        $this->post('/daftar-merchant', $this->registrationPayload([
            'legal_doc' => UploadedFile::fake()->create('besar.pdf', 5121, 'application/pdf'),
        ]))->assertSessionHasErrors('legal_doc');

        $this->assertDatabaseCount('merchants', 0);
        $this->assertDatabaseMissing('users', ['email' => 'budi@toko.test']);
    }

    public function test_pendaftaran_wajib_menyertakan_dokumen_legalitas(): void
    {
        $payload = $this->registrationPayload();
        unset($payload['legal_doc']);

        $this->post('/daftar-merchant', $payload)->assertSessionHasErrors('legal_doc');
        $this->assertDatabaseCount('merchants', 0);
    }

    public function test_merchant_pending_tidak_bisa_membuka_menu_jual(): void
    {
        $merchant = $this->merchantWithStatus(Merchant::STATUS_PENDING);

        $this->actingAs($merchant->user)->get('/merchant/inventaris')->assertForbidden();
        $this->actingAs($merchant->user)->get('/merchant/produk')->assertForbidden();
    }

    // ---- Kriteria 2: admin melihat dokumen dan lokasi pada daftar verifikasi ----

    public function test_admin_melihat_daftar_pending_beserta_lokasi_dan_tautan_dokumen(): void
    {
        $merchant = $this->merchantWithStatus(Merchant::STATUS_PENDING, ['store_name' => 'Toko Berkah Jaya']);
        $this->merchantWithStatus(Merchant::STATUS_VERIFIED, ['store_name' => 'Toko Sudah Verified']);

        $this->actingAs($this->admin())
            ->get('/admin/verifikasi-merchant')
            ->assertOk()
            ->assertSee('Toko Berkah Jaya')
            ->assertDontSee('Toko Sudah Verified')
            ->assertSee('-6.8915')
            ->assertSee('107.6107')
            ->assertSee(route('admin.merchants.document', [$merchant, 'legal']), false);
    }

    public function test_pencarian_menyaring_daftar_berdasarkan_nama_toko(): void
    {
        $this->merchantWithStatus(Merchant::STATUS_PENDING, ['store_name' => 'Bakery Aneka']);
        $this->merchantWithStatus(Merchant::STATUS_PENDING, ['store_name' => 'Frozen Makmur']);

        $this->actingAs($this->admin())
            ->get('/admin/verifikasi-merchant?q=Bakery')
            ->assertSee('Bakery Aneka')
            ->assertDontSee('Frozen Makmur');
    }

    public function test_admin_bisa_membuka_dokumen_legalitas(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('legal-docs/nib.pdf', '%PDF-1.4 isi');
        $merchant = $this->merchantWithStatus();

        $this->actingAs($this->admin())
            ->get(route('admin.merchants.document', [$merchant, 'legal']))
            ->assertOk();
    }

    public function test_dokumen_yang_tidak_ada_memberi_404(): void
    {
        Storage::fake('local');
        $merchant = $this->merchantWithStatus(Merchant::STATUS_PENDING, ['legal_doc_path' => null]);

        $this->actingAs($this->admin())
            ->get(route('admin.merchants.document', [$merchant, 'legal']))
            ->assertNotFound();
    }

    public function test_dokumen_legalitas_tidak_bisa_dibuka_non_admin_dan_tamu(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('legal-docs/nib.pdf', '%PDF-1.4 isi');
        $merchant = $this->merchantWithStatus();
        $url = route('admin.merchants.document', [$merchant, 'legal']);

        $this->actingAs($merchant->user)->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_BUYER]))->get($url)->assertForbidden();

        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_halaman_verifikasi_hanya_untuk_admin(): void
    {
        $merchant = $this->merchantWithStatus();

        $this->actingAs($merchant->user)->get('/admin/verifikasi-merchant')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_BUYER]))->get('/admin/verifikasi-merchant')->assertForbidden();
    }

    // ---- Kriteria 3: setujui -> verified + verified_at ----

    public function test_menyetujui_mengubah_status_dan_mencatat_verified_at_serta_admin(): void
    {
        $admin = $this->admin();
        $merchant = $this->merchantWithStatus();

        $this->actingAs($admin)
            ->post(route('admin.merchants.approve', $merchant))
            ->assertRedirect()
            ->assertSessionHas('status');

        $merchant->refresh();
        $this->assertSame(Merchant::STATUS_VERIFIED, $merchant->verification_status);
        $this->assertNotNull($merchant->verified_at);
        $this->assertSame($admin->id, $merchant->verified_by);
        $this->assertNull($merchant->rejection_reason);
    }

    public function test_setelah_disetujui_merchant_bisa_membuka_inventaris(): void
    {
        $merchant = $this->merchantWithStatus();

        $this->actingAs($this->admin())->post(route('admin.merchants.approve', $merchant));

        $this->actingAs($merchant->user->fresh())->get('/merchant/inventaris')->assertOk();
    }

    public function test_menyetujui_mengirim_notifikasi_ke_merchant(): void
    {
        $merchant = $this->merchantWithStatus();

        $this->actingAs($this->admin())->post(route('admin.merchants.approve', $merchant));

        $this->assertDatabaseHas('notifications', [
            'user_id' => $merchant->user_id,
            'type' => 'merchant_verified',
            'is_read' => false,
        ]);
    }

    // ---- Kriteria 4: tolak -> rejected, alasan wajib, notifikasi ----

    public function test_menolak_tanpa_alasan_ditolak_validasi_dan_status_tidak_berubah(): void
    {
        $merchant = $this->merchantWithStatus();

        $this->actingAs($this->admin())
            ->post(route('admin.merchants.reject', $merchant), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($this->admin())
            ->post(route('admin.merchants.reject', $merchant), ['rejection_reason' => 'pendek'])
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame(Merchant::STATUS_PENDING, $merchant->fresh()->verification_status);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_menolak_dengan_alasan_mengubah_status_dan_mengirim_notifikasi(): void
    {
        $admin = $this->admin();
        $merchant = $this->merchantWithStatus();
        $alasan = 'Dokumen NIB tidak terbaca jelas.';

        $this->actingAs($admin)
            ->post(route('admin.merchants.reject', $merchant), ['rejection_reason' => $alasan])
            ->assertRedirect();

        $merchant->refresh();
        $this->assertSame(Merchant::STATUS_REJECTED, $merchant->verification_status);
        $this->assertSame($alasan, $merchant->rejection_reason);
        $this->assertSame($admin->id, $merchant->verified_by);
        $this->assertNull($merchant->verified_at);

        $notif = Notification::where('user_id', $merchant->user_id)->firstOrFail();
        $this->assertSame('merchant_rejected', $notif->type);
        $this->assertStringContainsString($alasan, $notif->body);
    }

    public function test_alasan_penolakan_tampil_di_dashboard_merchant(): void
    {
        $merchant = $this->merchantWithStatus(Merchant::STATUS_REJECTED, [
            'rejection_reason' => 'Foto NIB buram, unggah ulang.',
        ]);

        $this->actingAs($merchant->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Foto NIB buram, unggah ulang.');
    }

    // ---- Kriteria 5: pending/rejected tetap tidak bisa menjual ----

    public function test_merchant_rejected_tetap_tidak_bisa_membuka_menu_jual(): void
    {
        $merchant = $this->merchantWithStatus(Merchant::STATUS_REJECTED, ['rejection_reason' => 'Dokumen tidak valid.']);

        $this->actingAs($merchant->user)->get('/merchant/inventaris')->assertForbidden();
    }

    public function test_merchant_pending_dan_rejected_tidak_bisa_mengakses_aturan_diskon(): void
    {
        foreach ([Merchant::STATUS_PENDING, Merchant::STATUS_REJECTED] as $status) {
            $merchant = $this->merchantWithStatus($status);
            $payload = ['min_days' => 1, 'max_days' => 3, 'discount_pct' => 30];

            $this->actingAs($merchant->user)->get('/merchant/aturan-diskon')->assertForbidden();
            $this->actingAs($merchant->user)->post('/merchant/aturan-diskon', $payload)->assertForbidden();

            $this->assertSame(0, $merchant->discountRules()->count());
        }
    }

    public function test_merchant_verified_tetap_bisa_membuka_aturan_diskon(): void
    {
        $merchant = $this->merchantWithStatus(Merchant::STATUS_VERIFIED);

        $this->actingAs($merchant->user)->get('/merchant/aturan-diskon')->assertOk();
    }

    public function test_merchant_pending_dan_rejected_tetap_bisa_membuka_notifikasi_dan_dashboard(): void
    {
        foreach ([Merchant::STATUS_PENDING, Merchant::STATUS_REJECTED] as $status) {
            $merchant = $this->merchantWithStatus($status);

            $this->actingAs($merchant->user)->get('/notifikasi')->assertOk();
            $this->actingAs($merchant->user)->get('/dashboard')->assertOk();
        }
    }

    // ---- Keamanan keputusan ----

    public function test_pengajuan_yang_sudah_diputuskan_tidak_bisa_diputuskan_lagi(): void
    {
        $admin = $this->admin();
        $merchant = $this->merchantWithStatus();

        $this->actingAs($admin)->post(route('admin.merchants.approve', $merchant));
        $verifiedAt = $merchant->fresh()->verified_at;

        $this->actingAs($admin)
            ->post(route('admin.merchants.reject', $merchant), ['rejection_reason' => 'Mencoba menolak setelah disetujui.'])
            ->assertSessionHas('error');

        $this->assertSame(Merchant::STATUS_VERIFIED, $merchant->fresh()->verification_status);
        $this->assertEquals($verifiedAt, $merchant->fresh()->verified_at);
        $this->assertSame(1, Notification::where('user_id', $merchant->user_id)->count());
    }

    public function test_non_admin_tidak_bisa_menyetujui_atau_menolak(): void
    {
        $merchant = $this->merchantWithStatus();
        $other = $this->merchantWithStatus();

        $this->actingAs($other->user)->post(route('admin.merchants.approve', $merchant))->assertForbidden();
        $this->actingAs($merchant->user)->post(route('admin.merchants.approve', $merchant))->assertForbidden();
        $this->actingAs($merchant->user)
            ->post(route('admin.merchants.reject', $merchant), ['rejection_reason' => 'Menolak diri sendiri.'])
            ->assertForbidden();

        $this->assertSame(Merchant::STATUS_PENDING, $merchant->fresh()->verification_status);
    }
}
