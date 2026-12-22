<?php

namespace Tests\Browser;

use App\Models\Batch;
use Illuminate\Support\Carbon;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MembuatMerchantUji;
use Tests\Browser\Concerns\MembuatPesananUji;
use Tests\DuskTestCase;

/**
 * PBI-06: batch yang kedaluwarsa ditarik dari katalog oleh command batches:delist-expired.
 *
 * Partisi: batch clearance yang masih berlaku (tampil) lalu lewat tanggal kedaluwarsa.
 * Batas: kedaluwarsa kemarin; setelah command, status menjadi expired, harga clearance
 * dikosongkan, batch hilang dari katalog dan halaman detailnya tidak bisa dibuka.
 */
class DelistingKedaluwarsaTest extends DuskTestCase
{
    use MembuatMerchantUji;
    use MembuatPesananUji;

    private const EMAIL = 'dusk.pbi06@pangankita.test';

    private const PRODUK = 'Susu Dusk PBI06';

    protected function tearDown(): void
    {
        $this->hapusMerchant(self::EMAIL);
        parent::tearDown();
    }

    public function test_batch_kedaluwarsa_hilang_dari_katalog_setelah_delisting(): void
    {
        $merchant = $this->buatMerchant(self::EMAIL);
        $batch = $this->buatBatchClearance($this->buatProduk($merchant, self::PRODUK), 'DUSK-PBI06-01', 0, 12000, 6000);
        $url = '/katalog-clearance?search='.urlencode(self::PRODUK);

        $this->browse(fn (Browser $browser) => $browser->visit($url)->assertSee(self::PRODUK));

        // Hari berganti: tanggal kedaluwarsa batch kini kemarin.
        $batch->update(['expiry_date' => Carbon::yesterday('Asia/Jakarta')]);
        $this->artisan('batches:delist-expired')->assertSuccessful();

        $batch->refresh();
        $this->assertSame(Batch::STATUS_EXPIRED, $batch->status);
        $this->assertNull($batch->clearance_price);

        $this->browse(fn (Browser $browser) => $browser->visit($url)
            ->assertDontSee(self::PRODUK)
            ->visit('/katalog-clearance/'.$batch->id)
            ->assertDontSee(self::PRODUK));
    }
}
