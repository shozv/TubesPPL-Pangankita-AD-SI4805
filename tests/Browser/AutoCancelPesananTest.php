<?php

namespace Tests\Browser;

use App\Models\Order;
use Illuminate\Support\Carbon;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MembuatMerchantUji;
use Tests\Browser\Concerns\MembuatPesananUji;
use Tests\DuskTestCase;

/**
 * PBI-11: pesanan yang lewat batas bayar dibatalkan oleh command orders:cancel-expired.
 *
 * Partisi: pesanan menunggu pembayaran dengan batas bayar 1 menit yang lalu.
 * Batas: setelah command, status menjadi dibatalkan, stok yang direservasi kembali ke batch,
 * dan rincian pesanan pembeli menampilkan keterangan batal otomatis.
 */
class AutoCancelPesananTest extends DuskTestCase
{
    use MembuatMerchantUji;
    use MembuatPesananUji;

    private const EMAIL_MERCHANT = 'dusk.pbi11.merchant@pangankita.test';

    private const EMAIL_PEMBELI = 'dusk.pbi11.pembeli@pangankita.test';

    protected function tearDown(): void
    {
        $this->hapusPembeli(self::EMAIL_PEMBELI);
        $this->hapusMerchant(self::EMAIL_MERCHANT);
        parent::tearDown();
    }

    public function test_pesanan_lewat_batas_bayar_tampil_dibatalkan(): void
    {
        $merchant = $this->buatMerchant(self::EMAIL_MERCHANT);
        $batch = $this->buatBatchClearance($this->buatProduk($merchant, 'Yogurt Dusk PBI11'), 'DUSK-PBI11-01', 2, 10000, 6000);
        $pembeli = $this->buatPembeli(self::EMAIL_PEMBELI);
        $order = $this->buatPesanan($pembeli, $batch, Order::STATUS_PENDING_PAYMENT, 3, 6000, 4000, [
            'expires_at' => Carbon::now('Asia/Jakarta')->subMinute(),
        ]);

        $this->artisan('orders:cancel-expired')->assertSuccessful();

        $this->assertSame(Order::STATUS_CANCELLED, $order->refresh()->status);
        // Data uji tidak mengurangi stok saat pesanan dibuat: 10 di batch + 3 yang dikembalikan.
        $this->assertSame(13.0, (float) $batch->refresh()->qty_available);

        $this->browse(function (Browser $browser) use ($pembeli, $order) {
            $browser->loginAs($pembeli)
                ->visit('/pesanan/'.$order->id)
                ->assertSee('Pesanan dibatalkan')
                ->assertSee('Dibatalkan otomatis karena batas waktu bayar habis');
        });
    }
}
