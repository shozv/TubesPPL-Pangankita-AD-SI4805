<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Uji asap Dusk: memastikan browser otomatis bisa membuka aplikasi.
 *
 * Satu partisi saja (tamu membuka halaman masuk); skenario lengkap ada di LoginTest dan RegisterTest.
 */
class ExampleTest extends DuskTestCase
{
    public function test_halaman_masuk_tampil(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/login')
                ->assertSee('Masuk ke PanganKita');
        });
    }
}
