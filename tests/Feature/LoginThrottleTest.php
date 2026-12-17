<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pembatasan percobaan login per email dan alamat IP.
 *
 * Kondisi batas: percobaan salah ke-5 masih diproses, ke-6 diblokir walau sandinya benar.
 * Partisi: email lain tidak ikut diblokir, login berhasil menghapus hitungan, blokir berakhir setelah 1 menit.
 */
class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    private function gagalLogin(string $email, int $kali): void
    {
        for ($i = 0; $i < $kali; $i++) {
            $this->post('/login', ['email' => $email, 'password' => 'salah-sekali'])
                ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak cocok.']);
        }
    }

    public function test_login_diblokir_setelah_lima_kali_salah_lalu_terbuka_lagi(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);
        $lain = User::factory()->create(['password' => 'rahasia123']);

        $this->gagalLogin($user->email, 5);

        $this->post('/login', ['email' => strtoupper($user->email), 'password' => 'rahasia123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('email'));

        $this->post('/login', ['email' => $lain->email, 'password' => 'rahasia123']);
        $this->assertAuthenticatedAs($lain);
        $this->post('/logout');

        $this->travel(61)->seconds();
        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_berhasil_menghapus_hitungan_gagal(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);

        $this->gagalLogin($user->email, 4);
        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123']);
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        $this->gagalLogin($user->email, 5);
    }
}
