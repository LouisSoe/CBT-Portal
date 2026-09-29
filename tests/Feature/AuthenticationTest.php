<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    // --- Halaman login ------------------------------------------------------

    public function test_tamu_dapat_melihat_halaman_login(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Selamat datang kembali')
            ->assertSee('Username')
            ->assertSee('Password');
    }

    public function test_guru_yang_sudah_login_dialihkan_dari_halaman_login(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect(route('dashboard'));
    }

    // --- Login berhasil -----------------------------------------------------

    public function test_guru_dapat_login_dengan_kredensial_benar(): void
    {
        $user = User::factory()->create([
            'username' => 'guru.budi',
            'password' => 'rahasia123',
        ]);

        $this->post(route('login.attempt'), [
            'username' => 'guru.budi',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_mengisi_session_dan_menampilkan_pesan_sukses(): void
    {
        User::factory()->create(['username' => 'guru.budi', 'password' => 'rahasia123']);

        $this->post(route('login.attempt'), [
            'username' => 'guru.budi',
            'password' => 'rahasia123',
        ])->assertSessionHas('success');
    }

    // --- Login gagal --------------------------------------------------------

    public function test_login_gagal_dengan_password_salah(): void
    {
        User::factory()->create(['username' => 'guru.budi', 'password' => 'rahasia123']);

        $this->post(route('login.attempt'), [
            'username' => 'guru.budi',
            'password' => 'password-salah',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_login_gagal_dengan_username_tidak_dikenal(): void
    {
        $this->post(route('login.attempt'), [
            'username' => 'tidak.ada',
            'password' => 'apapun',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_pesan_error_tidak_membocorkan_keberadaan_akun(): void
    {
        User::factory()->create(['username' => 'guru.budi', 'password' => 'rahasia123']);

        // Password salah vs username tidak ada harus memberi pesan identik.
        $this->post(route('login.attempt'), [
            'username' => 'guru.budi',
            'password' => 'salah',
        ])->assertSessionHasErrors([
            'username' => 'Username atau password salah.',
        ]);

        $this->post(route('login.attempt'), [
            'username' => 'tidak.ada',
            'password' => 'salah',
        ])->assertSessionHasErrors([
            'username' => 'Username atau password salah.',
        ]);
    }

    public function test_akun_tidak_aktif_tidak_bisa_login(): void
    {
        User::factory()->inactive()->create([
            'username' => 'guru.nonaktif',
            'password' => 'rahasia123',
        ]);

        $this->post(route('login.attempt'), [
            'username' => 'guru.nonaktif',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_validasi_username_dan_password_wajib_diisi(): void
    {
        $this->post(route('login.attempt'), [])
            ->assertSessionHasErrors(['username', 'password']);
    }

    // --- Proteksi halaman ---------------------------------------------------

    public function test_dashboard_dilindungi_autentikasi(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_guru_dapat_membuka_dashboard(): void
    {
        $user = User::factory()->create(['full_name' => 'Budi Santoso']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Budi Santoso');
    }

    // --- Logout -------------------------------------------------------------

    public function test_guru_dapat_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_logout_membatalkan_autentikasi(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('logout'));

        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_session_di_regenerasi_setelah_login(): void
    {
        User::factory()->create(['username' => 'guru.budi', 'password' => 'rahasia123']);

        $this->get(route('login'));

        $sessionSebelum = session()->getId();

        $this->post(route('login.attempt'), [
            'username' => 'guru.budi',
            'password' => 'rahasia123',
        ]);

        $this->assertNotSame($sessionSebelum, session()->getId());
    }
}
