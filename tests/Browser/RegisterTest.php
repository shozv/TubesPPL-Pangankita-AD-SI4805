<?php

namespace Tests\Browser;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi pengujian pendaftaran pembeli (black-box, lewat form di browser).
 *
 * Partisi: data valid; kata sandi terlalu pendek; konfirmasi kata sandi berbeda.
 * Batas: kata sandi minimal 8 karakter, diuji dengan 8 (diterima) dan 7 (ditolak).
 *
 * Database tidak dikosongkan; tiap test hanya menghapus akun yang dibuatnya sendiri.
 */
class RegisterTest extends DuskTestCase
{
    private const EMAIL = 'dusk.daftar@pangankita.test';

    protected function setUp(): void
    {
        parent::setUp();
        User::where('email', self::EMAIL)->delete();
    }

    protected function tearDown(): void
    {
        User::where('email', self::EMAIL)->delete();
        parent::tearDown();
    }

    public function test_daftar_berhasil_dengan_sandi_8_karakter(): void
    {
        $this->browse(function (Browser $browser) {
            $this->isiForm($browser, 'rahasia8', 'rahasia8')
                ->waitForLocation('/katalog-clearance')
                ->assertSee('Akun pembeli dibuat.');
        });

        $this->assertTrue(User::where('email', self::EMAIL)->exists());
    }

    public function test_daftar_ditolak_dengan_sandi_7_karakter(): void
    {
        $this->browse(function (Browser $browser) {
            $this->isiForm($browser, 'rahasi7', 'rahasi7')
                ->assertPathIs('/daftar');
        });

        $this->assertFalse(User::where('email', self::EMAIL)->exists());
    }

    public function test_daftar_ditolak_saat_konfirmasi_sandi_berbeda(): void
    {
        $this->browse(function (Browser $browser) {
            $this->isiForm($browser, 'rahasia8', 'rahasia9')
                ->assertPathIs('/daftar')
                ->waitForText('Ulangi kata sandi belum sama.');
        });

        $this->assertFalse(User::where('email', self::EMAIL)->exists());
    }

    private function isiForm(Browser $browser, string $sandi, string $ulangi): Browser
    {
        return $browser->logout()
            ->visit('/daftar')
            ->type('name', 'Pembeli Dusk')
            ->type('email', self::EMAIL)
            ->type('phone', '081234567890')
            ->type('password', $sandi)
            ->type('password_confirmation', $ulangi)
            ->press('Daftar dan masuk');
    }
}
