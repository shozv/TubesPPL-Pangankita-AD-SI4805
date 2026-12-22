<?php

namespace Tests\Browser;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MembuatMerchantUji;
use Tests\DuskTestCase;

/**
 * PBI-04: merchant menyimpan aturan diskon bertingkat lewat form (black-box di browser).
 *
 * Partisi: aturan valid (rentang 4 sampai 6 hari, diskon 35%, tanpa batas harga bawah).
 * Batas: aturan baru tampil di tabel dan tersimpan untuk merchant yang mengisinya saja.
 */
class AturanDiskonTest extends DuskTestCase
{
    use MembuatMerchantUji;

    private const EMAIL = 'dusk.pbi04@pangankita.test';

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

    public function test_aturan_diskon_tersimpan_dan_tampil_di_daftar(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->merchant)
                ->visit('/merchant/aturan-diskon')
                ->type('#min_days', '4')
                ->type('#max_days', '6')
                ->type('#discount_pct', '35')
                ->press('+ Simpan aturan')
                ->waitForText('berhasil disimpan')
                ->assertSee('Sisa 4 sampai 6 hari')
                ->assertSee('Diskon 35%');
        });

        $rule = $this->merchant->merchant->discountRules()->sole();
        $this->assertSame([4, 6, 35.0], [(int) $rule->min_days, (int) $rule->max_days, (float) $rule->discount_pct]);
    }
}
