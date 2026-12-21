<?php

namespace Tests\Browser;

use App\Models\Batch;
use App\Models\User;
use Illuminate\Support\Carbon;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MembuatMerchantUji;
use Tests\DuskTestCase;

/**
 * PBI-01: merchant mencatat batch lewat form Tambah batch (black-box di browser).
 *
 * Partisi: data valid; kuantitas 0; tanggal kedaluwarsa kemarin.
 * Batas: kuantitas harus > 0 (0 ditolak), tanggal minimal hari ini (kemarin ditolak).
 * Validasi bawaan browser (atribut min/required) dimatikan pada test penolakan supaya
 * yang diuji adalah validasi server.
 */
class InventarisBatchTest extends DuskTestCase
{
    use MembuatMerchantUji;

    private const EMAIL = 'dusk.pbi01@pangankita.test';

    private User $merchant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->merchant = $this->buatMerchant(self::EMAIL);
        $this->buatProduk($this->merchant, 'Roti Dusk PBI01');
    }

    protected function tearDown(): void
    {
        $this->hapusMerchant(self::EMAIL);
        parent::tearDown();
    }

    public function test_batch_baru_tersimpan_dengan_status_masa_simpan(): void
    {
        $this->browse(function (Browser $browser) {
            $this->isiForm($browser, '10', Carbon::today()->addDays(2)->toDateString())
                ->press('Simpan batch')
                ->waitForLocation('/merchant/inventaris')
                ->assertSee('tersimpan')
                ->with('#batch-table', fn (Browser $table) => $table
                    ->assertSee('Roti Dusk PBI01')
                    ->assertSee('Critical'));
        });

        $batch = Batch::whereHas('product', fn ($q) => $q->where('name', 'Roti Dusk PBI01'))->sole();
        $this->assertSame(10.0, (float) $batch->qty_available);
        $this->assertNotEmpty($batch->lot_number);
    }

    public function test_kuantitas_nol_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $this->isiForm($browser, '0', Carbon::today()->addDays(5)->toDateString())
                ->script("document.querySelector('form[action$=\"/merchant/inventaris\"]').noValidate = true;");

            $browser->press('Simpan batch')
                ->waitForText('Kuantitas harus lebih besar dari 0.')
                ->assertPathIs('/merchant/inventaris/buat');
        });

        $this->assertSame(0, $this->merchant->merchant->products()->first()->batches()->count());
    }

    public function test_tanggal_kedaluwarsa_lampau_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $this->isiForm($browser, '10', Carbon::yesterday()->toDateString())
                ->script("document.querySelector('form[action$=\"/merchant/inventaris\"]').noValidate = true;");

            $browser->press('Simpan batch')
                ->waitForText('Tanggal kedaluwarsa tidak boleh tanggal yang sudah lewat.')
                ->assertPathIs('/merchant/inventaris/buat');
        });

        $this->assertSame(0, $this->merchant->merchant->products()->first()->batches()->count());
    }

    private function isiForm(Browser $browser, string $qty, string $tanggal): Browser
    {
        $browser->loginAs($this->merchant)
            ->visit('/merchant/inventaris/buat')
            ->select('product_id', (string) $this->merchant->merchant->products()->first()->id)
            ->type('qty_available', $qty)
            ->type('cost_price', '5000')
            ->type('normal_price', '8000')
            // Input type=date mengikuti format lokal Chrome, jadi nilainya diisi lewat script.
            ->script("document.getElementById('expiry_date').value = '{$tanggal}';");

        return $browser;
    }
}
