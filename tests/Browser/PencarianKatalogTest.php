<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MembuatMerchantUji;
use Tests\Browser\Concerns\MembuatPesananUji;
use Tests\DuskTestCase;

/**
 * PBI-07: pembeli mencari nama produk di katalog clearance lewat kotak pencarian.
 *
 * Partisi: kata kunci yang cocok dengan satu dari dua produk clearance milik toko yang sama.
 * Batas: produk yang cocok tampil, produk lain dari toko yang sama tidak ikut tampil.
 */
class PencarianKatalogTest extends DuskTestCase
{
    use MembuatMerchantUji;
    use MembuatPesananUji;

    private const EMAIL = 'dusk.pbi07@pangankita.test';

    protected function tearDown(): void
    {
        $this->hapusMerchant(self::EMAIL);
        parent::tearDown();
    }

    public function test_pencarian_nama_produk_menyaring_katalog(): void
    {
        $merchant = $this->buatMerchant(self::EMAIL);
        $this->buatBatchClearance($this->buatProduk($merchant, 'Roti Gandum Dusk PBI07'), 'DUSK-PBI07-01', 2, 15000, 7500);
        $this->buatBatchClearance($this->buatProduk($merchant, 'Yogurt Stroberi Dusk PBI07'), 'DUSK-PBI07-02', 2, 9000, 4500);

        $this->browse(function (Browser $browser) {
            $browser->visit('/katalog-clearance')
                ->type('#cari-pangan', 'Roti Gandum Dusk')
                ->waitForReload(fn (Browser $b) => $b->press('Cari'))
                ->assertQueryStringHas('search', 'Roti Gandum Dusk')
                ->assertSee('Roti Gandum Dusk PBI07')
                ->assertDontSee('Yogurt Stroberi Dusk PBI07');
        });
    }
}
