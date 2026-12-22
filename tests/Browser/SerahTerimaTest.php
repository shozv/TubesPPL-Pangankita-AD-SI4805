<?php

namespace Tests\Browser;

use App\Models\Order;
use App\Services\HandoverService;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MembuatMerchantUji;
use Tests\Browser\Concerns\MembuatPesananUji;
use Tests\DuskTestCase;

/**
 * PBI-10: penjual memasukkan kode OTP serah terima dari pembeli.
 *
 * Partisi: pesanan lunas dengan kode OTP aktif, dimasukkan dengan spasi di tengah.
 * Batas: setelah dialog konfirmasi disetujui, pesanan menjadi Selesai, waktu serah terima
 * dan penjual yang memvalidasi tercatat.
 */
class SerahTerimaTest extends DuskTestCase
{
    use MembuatMerchantUji;
    use MembuatPesananUji;

    private const EMAIL_MERCHANT = 'dusk.pbi10.merchant@pangankita.test';

    private const EMAIL_PEMBELI = 'dusk.pbi10.pembeli@pangankita.test';

    protected function tearDown(): void
    {
        $this->hapusPembeli(self::EMAIL_PEMBELI);
        $this->hapusMerchant(self::EMAIL_MERCHANT);
        parent::tearDown();
    }

    public function test_kode_serah_terima_menyelesaikan_pesanan(): void
    {
        $merchant = $this->buatMerchant(self::EMAIL_MERCHANT);
        $batch = $this->buatBatchClearance($this->buatProduk($merchant, 'Susu Dusk PBI10'), 'DUSK-PBI10-01', 2, 20000, 12000);
        $pembeli = $this->buatPembeli(self::EMAIL_PEMBELI);
        $order = $this->buatPesanan($pembeli, $batch, Order::STATUS_PAID, 1, 12000, 8000);
        $kode = app(HandoverService::class)->issuePickupCode($order, Order::CODE_TYPE_OTP)->pickup_code;

        $this->browse(function (Browser $browser) use ($merchant, $kode, $order) {
            $browser->loginAs($merchant)
                ->visit('/merchant/serah-terima')
                ->type('#pickup_code', substr($kode, 0, 3).' '.substr($kode, 3))
                ->press('Validasi serah terima')
                ->waitFor('[data-answer="yes"]')
                ->click('[data-answer="yes"]')
                ->waitForText('berhasil divalidasi dan diselesaikan')
                ->assertSee($order->formattedOrderNumber());
        });

        $order->refresh();
        $this->assertSame(Order::STATUS_COMPLETED, $order->status);
        $this->assertNotNull($order->completed_at);
        $this->assertSame($merchant->id, (int) $order->pickup_verified_by);
    }
}
