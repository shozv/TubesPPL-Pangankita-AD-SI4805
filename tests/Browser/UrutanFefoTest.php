<?php

namespace Tests\Browser;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MembuatMerchantUji;
use Tests\DuskTestCase;

/**
 * PBI-02: daftar Inventaris FEFO menampilkan batch dari kedaluwarsa terdekat.
 *
 * Partisi: batch dibuat tidak berurutan (20, 5, 12 hari); batch baru yang lebih dekat
 * (2 hari) ditambahkan belakangan dan harus naik ke baris teratas.
 */
class UrutanFefoTest extends DuskTestCase
{
    use MembuatMerchantUji;

    private const EMAIL = 'dusk.pbi02@pangankita.test';

    private User $merchant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->merchant = $this->buatMerchant(self::EMAIL);
    }

    protected function tearDown(): void
    {
        $this->hapusMerchant(self::EMAIL);
        parent::tearDown();
    }

    public function test_batch_terdekat_kedaluwarsa_tampil_paling_atas(): void
    {
        $produk = $this->buatProduk($this->merchant, 'Roti Dusk PBI02');
        $this->buatBatch($produk, 'DUSK-FEFO-20', 20);
        $this->buatBatch($produk, 'DUSK-FEFO-05', 5);
        $this->buatBatch($produk, 'DUSK-FEFO-12', 12);

        $this->browse(function (Browser $browser) use ($produk) {
            $browser->loginAs($this->merchant)->visit('/merchant/inventaris');
            $this->assertSame(['DUSK-FEFO-05', 'DUSK-FEFO-12', 'DUSK-FEFO-20'], $this->urutanLot($browser));

            $this->buatBatch($produk, 'DUSK-FEFO-02', 2);
            $browser->refresh();
            $this->assertSame(['DUSK-FEFO-02', 'DUSK-FEFO-05', 'DUSK-FEFO-12', 'DUSK-FEFO-20'], $this->urutanLot($browser));
        });
    }

    /** Nomor batch tiap baris tabel, dari atas ke bawah. */
    private function urutanLot(Browser $browser): array
    {
        return $browser->script(
            "return [...document.querySelectorAll('#batch-table tbody tr[data-level]')]"
            ." .map(tr => tr.cells[1].innerText.trim().split('\\n')[0].trim());"
        )[0];
    }
}
