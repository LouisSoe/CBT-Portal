<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_dapat_melihat_halaman_registrasi(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Buat Akun Guru')
            ->assertSee('Nama Lengkap')
            ->assertSee('Username')
            ->assertSee('Email')
            ->assertSee('Nomor HP')
            ->assertSee('Password');
    }

    public function test_guru_yang_sudah_login_dialihkan_dari_halaman_registrasi(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('register'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_guru_dapat_mendaftar_mandiri_dengan_data_valid(): void
    {
        $payload = [
            'username' => 'guru.siti',
            'full_name' => 'Siti Nurhaliza, M.Pd.',
            'email' => 'siti@sekolah.sch.id',
            'phone' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->post(route('register.attempt'), $payload);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'username' => 'guru.siti',
            'full_name' => 'Siti Nurhaliza, M.Pd.',
            'email' => 'siti@sekolah.sch.id',
            'phone' => '081234567890',
            'role' => 'teacher',
            'status' => 'active',
        ]);

        $user = User::where('username', 'guru.siti')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action_type' => 'teacher_registered',
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);
    }

    public function test_username_dan_email_diubah_ke_huruf_kecil_dan_di_trim(): void
    {
        $payload = [
            'username' => '  GURU.Ahmad  ',
            'full_name' => '  Ahmad Fauzi  ',
            'email' => '  AHMAD@Sekolah.sch.id  ',
            'phone' => '081298765432',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $this->post(route('register.attempt'), $payload)
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'username' => 'guru.ahmad',
            'full_name' => 'Ahmad Fauzi',
            'email' => 'ahmad@sekolah.sch.id',
        ]);
    }

    public function test_validasi_semua_field_wajib(): void
    {
        $this->post(route('register.attempt'), [])
            ->assertSessionHasErrors(['username', 'full_name', 'email', 'phone', 'password']);

        $this->assertGuest();
    }

    public function test_validasi_username_duplikat(): void
    {
        User::factory()->create(['username' => 'guru.kembar']);

        $payload = [
            'username' => 'guru.kembar',
            'full_name' => 'Guru Lain',
            'email' => 'lain@sekolah.sch.id',
            'phone' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $this->post(route('register.attempt'), $payload)
            ->assertSessionHasErrors(['username']);

        $this->assertGuest();
    }

    public function test_validasi_email_duplikat(): void
    {
        User::factory()->create(['email' => 'guru.sama@sekolah.sch.id']);

        $payload = [
            'username' => 'guru.baru',
            'full_name' => 'Guru Baru',
            'email' => 'guru.sama@sekolah.sch.id',
            'phone' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $this->post(route('register.attempt'), $payload)
            ->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_validasi_password_kurang_dari_8_karakter(): void
    {
        $payload = [
            'username' => 'guru.pendek',
            'full_name' => 'Guru Pendek',
            'email' => 'pendek@sekolah.sch.id',
            'phone' => '081234567890',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ];

        $this->post(route('register.attempt'), $payload)
            ->assertSessionHasErrors(['password']);

        $this->assertGuest();
    }

    public function test_validasi_konfirmasi_password_tidak_cocok(): void
    {
        $payload = [
            'username' => 'guru.beda',
            'full_name' => 'Guru Beda',
            'email' => 'beda@sekolah.sch.id',
            'phone' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'beda12345',
        ];

        $this->post(route('register.attempt'), $payload)
            ->assertSessionHasErrors(['password']);

        $this->assertGuest();
    }

    public function test_validasi_format_nomor_hp(): void
    {
        $payload = [
            'username' => 'guru.hp',
            'full_name' => 'Guru HP',
            'email' => 'hp@sekolah.sch.id',
            'phone' => 'bukan-nomor-telepon-abc',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $this->post(route('register.attempt'), $payload)
            ->assertSessionHasErrors(['phone']);

        $this->assertGuest();
    }
}
