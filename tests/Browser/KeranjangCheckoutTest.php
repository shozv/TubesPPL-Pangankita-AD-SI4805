<?php

namespace Tests\Browser;

use App\Models\Order;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MembuatMerchantUji;
use Tests\Browser\Concerns\MembuatPesananUji;
use Tests\DuskTestCase;

/**
 * PBI-08: pembeli menambah produk clearance ke keranjang lalu checkout.
 *
 * Partisi: satu item dari satu toko, jumlah 2, dikonfirmasi lewat dialog.
 * Batas: pesanan baru berstatus menunggu pembayaran dengan harga clearance saat checkout,
 * stok batch berkurang sejumlah yang dibeli, dan keranjang kosong kembali.
 */
class KeranjangCheckoutTest extends DuskTestCase
{
    use MembuatMerchantUji;
    use MembuatPesananUji;

    private const EMAIL_MERCHANT = 'dusk.pbi08.merchant@pangankita.test';

    private const EMAIL_PEMBELI = 'dusk.pbi08.pembeli@pangankita.test';

    protected function tearDown(): void
    {
        $this->hapusPembeli(self::EMAIL_PEMBELI);
        $this->hapusMerchant(self::EMAIL_MERCHANT);
        parent::tearDown();
    }

    public function test_tambah_ke_keranjang_lalu_checkout_membuat_pesanan(): void
    {
        $merchant = $this->buatMerchant(self::EMAIL_MERCHANT);
        $batch = $this->buatBatchClearance($this->buatProduk($merchant, 'Keju Dusk PBI08'), 'DUSK-PBI08-01', 2, 20000, 12000);
        $pembeli = $this->buatPembeli(self::EMAIL_PEMBELI);

        $this->browse(function (Browser $browser) use ($pembeli, $batch) {
            $browser->loginAs($pembeli)
                ->visit('/katalog-clearance/'.$batch->id)
                ->type('#qty', '2')
                ->press('Tambah ke Keranjang Belanja')
                ->waitForText('berhasil ditambahkan ke keranjang')
                ->visit('/keranjang')
                ->assertSee('Keju Dusk PBI08')
                ->clickLink('Lanjut ke checkout')
                ->waitForLocation('/checkout')
                ->press('Buat pesanan & bayar')
                ->waitFor('[data-answer="yes"]')
                ->click('[data-answer="yes"]')
                ->waitForText('Pesanan berhasil dibuat');
        });

        $order = Order::where('user_id', $pembeli->id)->with('items')->sole();
        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->status);
        $this->assertSame(2.0, (float) $order->items->sole()->qty);
        $this->assertSame(12000.0, (float) $order->items->sole()->unit_price);
        $this->assertSame(8.0, (float) $batch->refresh()->qty_available);
        $this->assertSame(0, $pembeli->cart?->items()->count() ?? 0);
    }
}
