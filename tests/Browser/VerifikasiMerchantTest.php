<?php

namespace Tests\Browser;

use App\Models\Merchant;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MembuatMerchantUji;
use Tests\DuskTestCase;

/**
 * PBI-13: admin memutuskan pengajuan merchant yang menunggu verifikasi (black-box di browser).
 *
 * Partisi: admin menyetujui lewat dialog konfirmasi; admin membatalkan di dialog konfirmasi.
 * Batas: status hanya berubah setelah tombol "Ya, setujui toko" ditekan, bukan saat
 * tombol "Setujui & verifikasi" pertama kali ditekan.
 */
class VerifikasiMerchantTest extends DuskTestCase
{
    use MembuatMerchantUji;

    private const EMAIL_MERCHANT = 'dusk.pbi13.merchant@pangankita.test';

    private const EMAIL_ADMIN = 'dusk.pbi13.admin@pangankita.test';

    private User $admin;

    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchant = $this->buatMerchant(self::EMAIL_MERCHANT)->merchant;
        $this->merchant->update(['verification_status' => Merchant::STATUS_PENDING, 'verified_at' => null]);

        User::where('email', self::EMAIL_ADMIN)->delete();
        $this->admin = User::factory()->create(['email' => self::EMAIL_ADMIN, 'role' => User::ROLE_ADMIN]);
    }

    protected function tearDown(): void
    {
        $this->hapusMerchant(self::EMAIL_MERCHANT);
        User::where('email', self::EMAIL_ADMIN)->delete();
        parent::tearDown();
    }

    public function test_admin_menyetujui_merchant_yang_menunggu(): void
    {
        $this->browse(function (Browser $browser) {
            $this->bukaPengajuan($browser)
                ->click('[data-answer="yes"]')
                ->waitForText('diverifikasi.')
                ->assertSee('Toko Uji Dusk');
        });

        $this->merchant->refresh();
        $this->assertSame(Merchant::STATUS_VERIFIED, $this->merchant->verification_status);
        $this->assertSame($this->admin->id, $this->merchant->verified_by);
    }

    public function test_batal_di_dialog_konfirmasi_tidak_mengubah_status(): void
    {
        $this->browse(function (Browser $browser) {
            $this->bukaPengajuan($browser)
                ->click('[data-answer="no"]')
                ->waitUntilMissing('#app-confirm-title')
                ->assertPathIs('/admin/verifikasi-merchant');
        });

        $this->assertTrue($this->merchant->refresh()->isPending());
    }

    private function bukaPengajuan(Browser $browser): Browser
    {
        return $browser->loginAs($this->admin)
            ->visit('/admin/verifikasi-merchant?merchant='.$this->merchant->id)
            ->assertSee('Toko Uji Dusk')
            ->press('Setujui & verifikasi')
            ->waitForText('Setujui Toko Uji Dusk?');
    }
}
