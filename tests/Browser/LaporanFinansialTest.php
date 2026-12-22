<?php

namespace Tests\Browser;

use App\Models\Order;
use Illuminate\Support\Carbon;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MembuatMerchantUji;
use Tests\Browser\Concerns\MembuatPesananUji;
use Tests\DuskTestCase;

/**
 * PBI-14: laporan finansial merchant menampilkan angka bulan berjalan dengan benar.
 *
 * Partisi: dua pesanan selesai bulan ini (dihitung) dan satu pesanan menunggu pembayaran
 * (tidak dihitung).
 * Nilai harapan: modal terselamatkan = 2 x 8.000 + 3 x 6.000 = Rp34.000; total penjualan =
 * 2 x 14.000 + 3 x 10.000 = Rp58.000; 5 unit; 2 pesanan selesai.
 */
class LaporanFinansialTest extends DuskTestCase
{
    use MembuatMerchantUji;
    use MembuatPesananUji;

    private const EMAIL_MERCHANT = 'dusk.pbi14.merchant@pangankita.test';

    private const EMAIL_PEMBELI = 'dusk.pbi14.pembeli@pangankita.test';

    protected function tearDown(): void
    {
        $this->hapusPembeli(self::EMAIL_PEMBELI);
        $this->hapusMerchant(self::EMAIL_MERCHANT);
        parent::tearDown();
    }

    public function test_laporan_finansial_menampilkan_angka_yang_benar(): void
    {
        $merchant = $this->buatMerchant(self::EMAIL_MERCHANT);
        $roti = $this->buatBatchClearance($this->buatProduk($merchant, 'Roti Dusk PBI14'), 'DUSK-PBI14-01', 2, 20000, 14000);
        $susu = $this->buatBatchClearance($this->buatProduk($merchant, 'Susu Dusk PBI14'), 'DUSK-PBI14-02', 2, 15000, 10000);
        $pembeli = $this->buatPembeli(self::EMAIL_PEMBELI);
        $selesai = ['completed_at' => Carbon::now('Asia/Jakarta')];

        $this->buatPesanan($pembeli, $roti, Order::STATUS_COMPLETED, 2, 14000, 8000, $selesai);
        $this->buatPesanan($pembeli, $susu, Order::STATUS_COMPLETED, 3, 10000, 6000, $selesai);
        $this->buatPesanan($pembeli, $roti, Order::STATUS_PENDING_PAYMENT, 1, 14000, 8000, [
            'expires_at' => Carbon::now('Asia/Jakarta')->addMinutes(10),
        ]);

        $this->browse(function (Browser $browser) use ($merchant) {
            $browser->loginAs($merchant)
                ->visit('/merchant/laporan')
                ->assertSeeIn('[data-testid="recovered-revenue"]', 'Rp34.000')
                ->assertSeeIn('[data-testid="sales-total"]', 'Rp58.000');

            $this->assertSame('5', trim($browser->text('[data-testid="units-sold"]')));
            $this->assertSame('2', trim($browser->text('[data-testid="orders-count"]')));
        });
    }
}
