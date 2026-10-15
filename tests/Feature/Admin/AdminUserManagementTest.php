<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_melihat_daftar_pengguna_dengan_filter(): void
    {
        $admin = User::factory()->admin()->create();
        $activeTeacher = User::factory()->create(['full_name' => 'Bambang Sudirman', 'status' => 'active']);
        $inactiveTeacher = User::factory()->inactive()->create(['full_name' => 'Joko Widodo']);

        $response = $this->actingAs($admin)->get(route('admin.users.index'));
        $response->assertOk()
            ->assertSee('Bambang Sudirman')
            ->assertSee('Joko Widodo');

        $responseSearch = $this->actingAs($admin)->get(route('admin.users.index', ['search' => 'Bambang']));
        $responseSearch->assertOk()
            ->assertSee('Bambang Sudirman')
            ->assertDontSee('Joko Widodo');

        $responseStatus = $this->actingAs($admin)->get(route('admin.users.index', ['status' => 'inactive']));
        $responseStatus->assertOk()
            ->assertSee('Joko Widodo')
            ->assertDontSee('Bambang Sudirman');
    }

    public function test_admin_dapat_menambah_guru_baru(): void
    {
        $admin = User::factory()->admin()->create();

        $payload = [
            'username' => 'guru.hartono',
            'full_name' => 'Hartono, M.Kom',
            'email' => 'hartono@sekolah.sch.id',
            'phone' => '081234567899',
            'password' => 'password123',
            'role' => 'teacher',
            'status' => 'active',
        ];

        $response = $this->actingAs($admin)->post(route('admin.users.store'), $payload);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'username' => 'guru.hartono',
            'full_name' => 'Hartono, M.Kom',
            'email' => 'hartono@sekolah.sch.id',
            'role' => 'teacher',
            'status' => 'active',
        ]);

        $createdUser = User::where('username', 'guru.hartono')->first();
        $this->assertTrue(Hash::check('password123', $createdUser->password));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action_type' => 'admin_create_teacher',
            'subject_type' => User::class,
            'subject_id' => $createdUser->id,
        ]);
    }

    public function test_admin_dapat_mengedit_data_guru(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->create([
            'username' => 'guru.lama',
            'full_name' => 'Nama Lama',
            'email' => 'lama@sekolah.sch.id',
            'phone' => '081211111111',
            'role' => 'teacher',
            'status' => 'active',
        ]);

        $payload = [
            'username' => 'guru.baru',
            'full_name' => 'Nama Baru, S.Si',
            'email' => 'baru@sekolah.sch.id',
            'phone' => '081222222222',
            'role' => 'teacher',
            'status' => 'active',
            'password' => 'passwordbaru123',
        ];

        $response = $this->actingAs($admin)->put(route('admin.users.update', $teacher), $payload);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $teacher->refresh();
        $this->assertSame('guru.baru', $teacher->username);
        $this->assertSame('Nama Baru, S.Si', $teacher->full_name);
        $this->assertSame('baru@sekolah.sch.id', $teacher->email);
        $this->assertTrue(Hash::check('passwordbaru123', $teacher->password));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action_type' => 'admin_update_teacher',
            'subject_type' => User::class,
            'subject_id' => $teacher->id,
        ]);
    }

    public function test_admin_dapat_mengaktifkan_dan_menonaktifkan_guru(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->create(['status' => 'active']);

        // Nonaktifkan
        $this->actingAs($admin)
            ->post(route('admin.users.deactivate', $teacher))
            ->assertRedirect();

        $this->assertSame('inactive', $teacher->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action_type' => 'admin_deactivate_teacher',
            'subject_id' => $teacher->id,
        ]);

        // Aktifkan kembali
        $this->actingAs($admin)
            ->post(route('admin.users.activate', $teacher))
            ->assertRedirect();

        $this->assertSame('active', $teacher->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action_type' => 'admin_activate_teacher',
            'subject_id' => $teacher->id,
        ]);
    }

    public function test_admin_tidak_bisa_menonaktifkan_akun_sendiri(): void
    {
        $admin = User::factory()->admin()->create(['status' => 'active']);

        $this->actingAs($admin)
            ->post(route('admin.users.deactivate', $admin))
            ->assertForbidden();

        $this->assertSame('active', $admin->fresh()->status);
    }

    public function test_admin_tidak_bisa_menurunkan_role_dirinya_sendiri(): void
    {
        $admin = User::factory()->admin()->create(['status' => 'active']);

        $payload = [
            'username' => $admin->username,
            'full_name' => $admin->full_name,
            'email' => $admin->email,
            'phone' => $admin->phone,
            'role' => 'teacher',
            'status' => 'active',
        ];

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), $payload)
            ->assertForbidden();

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_admin_tidak_bisa_menonaktifkan_dirinya_sendiri_lewat_edit(): void
    {
        $admin = User::factory()->admin()->create(['status' => 'active']);

        $payload = [
            'username' => $admin->username,
            'full_name' => $admin->full_name,
            'email' => $admin->email,
            'phone' => $admin->phone,
            'role' => 'admin',
            'status' => 'inactive',
        ];

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), $payload)
            ->assertForbidden();

        $this->assertSame('active', $admin->fresh()->status);
    }
}
