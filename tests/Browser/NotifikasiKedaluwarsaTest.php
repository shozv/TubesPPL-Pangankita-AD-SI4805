<?php

namespace Tests\Browser;

use App\Models\Notification;
use App\Models\User;
use App\Services\ExpiryNotificationService;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MembuatMerchantUji;
use Tests\DuskTestCase;

/**
 * PBI-03: peringatan H-3 tampil di menu Notifikasi merchant dan bisa ditandai ditangani.
 *
 * Notifikasi dibuat dengan memanggil ExpiryNotificationService langsung (sama seperti
 * job harian), lalu alur membaca dan menandainya diuji di browser.
 */
class NotifikasiKedaluwarsaTest extends DuskTestCase
{
    use MembuatMerchantUji;

    private const EMAIL = 'dusk.pbi03@pangankita.test';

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

    public function test_peringatan_h3_tampil_dan_bisa_ditandai_ditangani(): void
    {
        $produk = $this->buatProduk($this->merchant, 'Roti Dusk PBI03');
        $batch = $this->buatBatch($produk, 'DUSK-NOTIF-03', 3);
        $notifikasi = app(ExpiryNotificationService::class)->notifyFor($batch);
        $this->assertInstanceOf(Notification::class, $notifikasi);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->merchant)
                ->visit('/notifikasi')
                ->assertSee('Roti Dusk PBI03 tersisa H-3')
                ->assertSee('Masa kritis (1)')
                ->press('Tandai ditangani')
                ->waitForText('Masa kritis (0)')
                ->assertDontSee('Roti Dusk PBI03 tersisa H-3');
        });

        $this->assertTrue($notifikasi->fresh()->is_read);
    }
}
