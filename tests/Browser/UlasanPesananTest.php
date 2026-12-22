<?php

namespace Tests\Browser;

use App\Models\Order;
use Illuminate\Support\Carbon;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MembuatMerchantUji;
use Tests\Browser\Concerns\MembuatPesananUji;
use Tests\DuskTestCase;

/**
 * PBI-12: pembeli memberi ulasan pada pesanan yang sudah selesai.
 *
 * Partisi: pesanan selesai milik pembeli sendiri, rating 4 dengan komentar.
 * Batas: ulasan tersimpan untuk pesanan dan toko yang benar, lalu tampil di rincian pesanan
 * sebagai 4/5 sehingga form tidak ditawarkan lagi.
 */
class UlasanPesananTest extends DuskTestCase
{
    use MembuatMerchantUji;
    use MembuatPesananUji;

    private const EMAIL_MERCHANT = 'dusk.pbi12.merchant@pangankita.test';

    private const EMAIL_PEMBELI = 'dusk.pbi12.pembeli@pangankita.test';

    protected function tearDown(): void
    {
        $this->hapusPembeli(self::EMAIL_PEMBELI);
        $this->hapusMerchant(self::EMAIL_MERCHANT);
        parent::tearDown();
    }

    public function test_pembeli_memberi_ulasan_pesanan_selesai(): void
    {
        $merchant = $this->buatMerchant(self::EMAIL_MERCHANT);
        $batch = $this->buatBatchClearance($this->buatProduk($merchant, 'Roti Dusk PBI12'), 'DUSK-PBI12-01', 2, 20000, 12000);
        $pembeli = $this->buatPembeli(self::EMAIL_PEMBELI);
        $order = $this->buatPesanan($pembeli, $batch, Order::STATUS_COMPLETED, 1, 12000, 8000, [
            'completed_at' => Carbon::now('Asia/Jakarta')->subHour(),
        ]);

        $this->browse(function (Browser $browser) use ($pembeli, $order) {
            $browser->loginAs($pembeli)
                ->visit('/pesanan/'.$order->id)
                ->click('input[name="rating"][value="4"] + span')
                ->type('#review-comment', 'Roti masih empuk dan pengambilan cepat.')
                ->press('Kirim Ulasan')
                ->waitForText('berhasil disimpan')
                ->assertSee('Roti masih empuk dan pengambilan cepat.')
                ->assertSee('4/5')
                ->assertDontSee('Kirim Ulasan');
        });

        $review = $order->review()->sole();
        $this->assertSame(4, (int) $review->rating);
        $this->assertSame($merchant->merchant->id, (int) $review->merchant_id);
    }
}
