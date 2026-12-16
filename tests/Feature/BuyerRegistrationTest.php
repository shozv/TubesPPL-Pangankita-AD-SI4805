<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Autentikasi multi-peran (UC-01, PRD bagian Autentikasi) — pendaftaran pembeli.
 */
class BuyerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Sinta Pembeli',
            'email' => 'sinta@contoh.com',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $override);
    }

    public function test_form_daftar_pembeli_bisa_dibuka_tamu_dan_ditautkan_dari_login(): void
    {
        $this->get('/daftar')
            ->assertOk()
            ->assertSee('Daftar sebagai pembeli');

        $this->get('/login')
            ->assertOk()
            ->assertSee(route('buyer.register'), false);
    }

    public function test_pendaftaran_membuat_akun_buyer_dan_langsung_masuk(): void
    {
        $this->post('/daftar', $this->payload())
            ->assertRedirect(route('catalog.clearance'))
            ->assertSessionHas('status');

        $user = User::where('email', 'sinta@contoh.com')->firstOrFail();
        $this->assertSame(User::ROLE_BUYER, $user->role);
        $this->assertSame('081234567890', $user->phone);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertNotSame('rahasia123', $user->password);
        $this->assertAuthenticatedAs($user);
    }

    public function test_peran_dari_request_diabaikan(): void
    {
        $this->post('/daftar', $this->payload(['role' => User::ROLE_ADMIN]))
            ->assertRedirect(route('catalog.clearance'));

        $this->assertSame(
            User::ROLE_BUYER,
            User::where('email', 'sinta@contoh.com')->value('role')
        );
    }

    public function test_email_yang_sudah_terdaftar_ditolak(): void
    {
        User::factory()->create(['email' => 'sinta@contoh.com']);

        $this->from('/daftar')
            ->post('/daftar', $this->payload())
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(1, User::where('email', 'sinta@contoh.com')->count());
    }

    public function test_isian_wajib_dan_konfirmasi_kata_sandi_divalidasi(): void
    {
        $this->post('/daftar', $this->payload(['password_confirmation' => 'beda12345']))
            ->assertSessionHasErrors('password');

        $this->post('/daftar', $this->payload(['name' => '', 'phone' => '', 'email' => 'bukan-email']))
            ->assertSessionHasErrors(['name', 'phone', 'email']);

        $this->post('/daftar', $this->payload(['password' => 'pendek', 'password_confirmation' => 'pendek']))
            ->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_pengguna_yang_sudah_masuk_tidak_bisa_membuka_form_daftar(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_BUYER]);

        $this->actingAs($user)->get('/daftar')->assertRedirect();
        $this->actingAs($user)->post('/daftar', $this->payload(['email' => 'lain@contoh.com']))->assertRedirect();

        $this->assertDatabaseMissing('users', ['email' => 'lain@contoh.com']);
    }

    public function test_pembeli_baru_bisa_masuk_ulang_dan_tidak_bisa_membuka_menu_merchant(): void
    {
        $this->post('/daftar', $this->payload());
        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', ['email' => 'sinta@contoh.com', 'password' => 'rahasia123'])
            ->assertRedirect(route('catalog.clearance'));
        $this->assertAuthenticated();

        $this->get('/merchant/inventaris')->assertForbidden();
        $this->get('/dashboard')->assertRedirect(route('catalog.clearance'));
    }
}
