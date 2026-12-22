<?php

namespace Tests\Browser;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MembuatMerchantUji;
use Tests\Browser\Concerns\MembuatPesananUji;
use Tests\DuskTestCase;

/**
 * PBI-09: halaman bayar tampil untuk pesanan yang belum dibayar.
 *
 * Partisi: pesanan menunggu pembayaran dengan sisa waktu 10 menit.
 * Batas: halaman memuat nomor pesanan, total tagihan (2 x Rp12.000 + biaya layanan Rp1.000),
 * dan sisa waktu bayar; instruksi pembayaran tercatat berstatus pending.
 */
class HalamanPembayaranTest extends DuskTestCase
{
    use MembuatMerchantUji;
    use MembuatPesananUji;

    private const EMAIL_MERCHANT = 'dusk.pbi09.merchant@pangankita.test';

    private const EMAIL_PEMBELI = 'dusk.pbi09.pembeli@pangankita.test';

    protected function tearDown(): void
    {
        $this->hapusPembeli(self::EMAIL_PEMBELI);
        $this->hapusMerchant(self::EMAIL_MERCHANT);
        parent::tearDown();
    }

    public function test_halaman_bayar_tampil_untuk_pesanan_belum_dibayar(): void
    {
        $merchant = $this->buatMerchant(self::EMAIL_MERCHANT);
        $batch = $this->buatBatchClearance($this->buatProduk($merchant, 'Roti Dusk PBI09'), 'DUSK-PBI09-01', 2, 20000, 12000);
        $pembeli = $this->buatPembeli(self::EMAIL_PEMBELI);
        $order = $this->buatPesanan($pembeli, $batch, Order::STATUS_PENDING_PAYMENT, 2, 12000, 8000, [
            'expires_at' => Carbon::now('Asia/Jakarta')->addMinutes(10),
        ]);

        $this->browse(function (Browser $browser) use ($pembeli, $order) {
            $browser->loginAs($pembeli)
                ->visit('/pesanan/'.$order->id.'/bayar')
                ->assertPathIs('/pesanan/'.$order->id.'/bayar')
                ->assertSee('Pembayaran Pesanan')
                ->assertSee($order->formattedOrderNumber())
                ->assertSee('Rp25.000')
                ->assertPresent('#countdown-timer');
        });

        $this->assertSame(Payment::STATUS_PENDING, $order->payment()->sole()->status);
        $this->assertTrue($order->refresh()->isPendingPayment());
    }
}
