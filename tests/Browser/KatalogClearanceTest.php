<?php

namespace Tests\Browser;

use App\Models\Batch;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MembuatMerchantUji;
use Tests\DuskTestCase;

/**
 * PBI-05: batch yang masuk masa clearance tampil di katalog setelah command clearance:process.
 *
 * Partisi: batch H-2 tanpa harga clearance (belum tampil) lalu dievaluasi command (tampil).
 * Batas: sebelum command batch tidak ada di katalog; sesudahnya tampil dengan harga clearance
 * yang dihitung sistem, lebih rendah dari harga normal.
 */
class KatalogClearanceTest extends DuskTestCase
{
    use MembuatMerchantUji;

    private const EMAIL = 'dusk.pbi05@pangankita.test';

    private const PRODUK = 'Roti Dusk PBI05';

    protected function tearDown(): void
    {
        $this->hapusMerchant(self::EMAIL);
        parent::tearDown();
    }

    public function test_batch_masa_clearance_tampil_di_katalog(): void
    {
        $merchant = $this->buatMerchant(self::EMAIL);
        $batch = $this->buatBatch($this->buatProduk($merchant, self::PRODUK), 'DUSK-PBI05-01', 2);
        $url = '/katalog-clearance?search='.urlencode(self::PRODUK);

        $this->browse(fn (Browser $browser) => $browser->visit($url)->assertDontSee(self::PRODUK));

        $this->artisan('clearance:process')->assertSuccessful();

        $batch->refresh();
        $this->assertSame(Batch::STATUS_CLEARANCE, $batch->status);
        $this->assertLessThan((float) $batch->normal_price, (float) $batch->clearance_price);

        $this->browse(fn (Browser $browser) => $browser->visit($url)
            ->assertSee(self::PRODUK)
            ->assertSee('Rp'.number_format((float) $batch->clearance_price, 0, ',', '.')));
    }
}
