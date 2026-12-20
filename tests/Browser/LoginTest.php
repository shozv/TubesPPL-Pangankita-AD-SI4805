<?php

namespace Tests\Browser;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi pengujian masuk (black-box, lewat form di browser).
 *
 * Partisi: email dan kata sandi benar; kata sandi salah; email tidak terdaftar.
 *
 * Database tidak dikosongkan; test membuat akun pembeli sendiri lalu menghapusnya.
 */
class LoginTest extends DuskTestCase
{
    private const EMAIL = 'dusk.masuk@pangankita.test';

    protected function setUp(): void
    {
        parent::setUp();
        User::where('email', self::EMAIL)->delete();
        User::factory()->create(['email' => self::EMAIL, 'role' => User::ROLE_BUYER]);
    }

    protected function tearDown(): void
    {
        User::where('email', self::EMAIL)->delete();
        parent::tearDown();
    }

    public function test_masuk_berhasil(): void
    {
        $this->browse(function (Browser $browser) {
            $this->isiForm($browser, self::EMAIL, 'password')
                ->waitForLocation('/katalog-clearance');
        });
    }

    public function test_masuk_ditolak_dengan_sandi_salah(): void
    {
        $this->browse(function (Browser $browser) {
            $this->isiForm($browser, self::EMAIL, 'sandi-salah')
                ->assertPathIs('/login')
                ->waitForText('Email atau kata sandi tidak cocok.');
        });
    }

    public function test_masuk_ditolak_dengan_email_tidak_terdaftar(): void
    {
        $this->browse(function (Browser $browser) {
            $this->isiForm($browser, 'tidak.ada@pangankita.test', 'password')
                ->assertPathIs('/login')
                ->waitForText('Email atau kata sandi tidak cocok.');
        });
    }

    private function isiForm(Browser $browser, string $email, string $sandi): Browser
    {
        return $browser->logout()
            ->visit('/login')
            ->type('email', $email)
            ->type('password', $sandi)
            ->press('Masuk');
    }
}
