<?php

namespace Tests\Browser;

use App\Models\Order;
use Illuminate\Support\Carbon;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MembuatMerchantUji;
use Tests\Browser\Concerns\MembuatPesananUji;
use Tests\DuskTestCase;

/**
 * PBI-15: halaman dampak merchant menampilkan berat pangan terselamatkan dan estimasi CO2e.
 *
 * Partisi: dua pesanan selesai (dihitung) dan satu pesanan dibatalkan (tidak dihitung).
 * Nilai harapan: 3 x 0,4 kg + 2 x 1,5 kg = 4,2 kg; CO2e = 4,2 x 2,5 = 10,5 kg; 2 pesanan selesai.
 */
class DampakPenjualTest extends DuskTestCase
{
    use MembuatMerchantUji;
    use MembuatPesananUji;

    private const EMAIL_MERCHANT = 'dusk.pbi15.merchant@pangankita.test';

    private const EMAIL_PEMBELI = 'dusk.pbi15.pembeli@pangankita.test';

    protected function tearDown(): void
    {
        $this->hapusPembeli(self::EMAIL_PEMBELI);
        $this->hapusMerchant(self::EMAIL_MERCHANT);
        parent::tearDown();
    }

    public function test_halaman_dampak_menampilkan_angka_yang_benar(): void
    {
        $merchant = $this->buatMerchant(self::EMAIL_MERCHANT);
        $roti = $this->buatBatchClearance($this->buatProduk($merchant, 'Roti Dusk PBI15'), 'DUSK-PBI15-01', 2, 20000, 14000);
        $keju = $this->buatProduk($merchant, 'Keju Dusk PBI15');
        $keju->update(['weight_kg_per_unit' => 1.5]);
        $kejuBatch = $this->buatBatchClearance($keju, 'DUSK-PBI15-02', 2, 30000, 18000);
        $pembeli = $this->buatPembeli(self::EMAIL_PEMBELI);
        $selesai = ['completed_at' => Carbon::now('Asia/Jakarta')];

        $this->buatPesanan($pembeli, $roti, Order::STATUS_COMPLETED, 3, 14000, 8000, $selesai);
        $this->buatPesanan($pembeli, $kejuBatch, Order::STATUS_COMPLETED, 2, 18000, 12000, $selesai);
        $this->buatPesanan($pembeli, $roti, Order::STATUS_CANCELLED, 4, 14000, 8000);

        $this->browse(function (Browser $browser) use ($merchant) {
            $browser->loginAs($merchant)
                ->visit('/merchant/dampak')
                ->assertSeeIn('[data-testid="food-kg"]', '4,2 kg')
                ->assertSeeIn('[data-testid="food-co2e"]', '10,5 kg CO₂e')
                ->assertSeeIn('[data-testid="food-kg-month"]', '4,2 kg');

            $this->assertSame('2', trim($browser->text('[data-testid="food-orders"]')));
        });
    }
}
