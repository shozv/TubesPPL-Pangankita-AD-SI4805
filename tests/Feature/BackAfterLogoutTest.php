<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Setelah Keluar, tombol Back tidak boleh menampilkan salinan halaman lama dari cache browser. */
class BackAfterLogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_web_tidak_boleh_disimpan_browser(): void
    {
        $this->assertStringContainsString('no-store', $this->get('/login')->headers->get('Cache-Control'));

        $this->actingAs(User::factory()->create(['role' => User::ROLE_MERCHANT]));
        $this->assertStringContainsString('no-store', $this->get('/dashboard')->assertOk()->headers->get('Cache-Control'));
    }
}
