<?php

namespace Tests\Feature;

use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Token CSRF basi tidak menampilkan halaman 419. */
class ExpiredCsrfTokenTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Middleware CSRF dilewati saat test, jadi exception-nya dilempar langsung.
        Route::post('/_uji-token-basi', fn () => throw new TokenMismatchException);
    }

    public function test_token_basi_diarahkan_ke_login_dengan_pesan(): void
    {
        $this->post('/_uji-token-basi')
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');
    }

    public function test_request_json_tetap_menerima_419(): void
    {
        $this->postJson('/_uji-token-basi')->assertStatus(419);
    }
}
