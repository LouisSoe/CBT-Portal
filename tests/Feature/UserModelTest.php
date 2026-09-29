<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guru_dibuat_dengan_role_teacher(): void
    {
        $user = User::factory()->create();

        $this->assertSame('teacher', $user->role);
        $this->assertSame('active', $user->status);
        $this->assertFalse($user->isAdmin());
    }

    public function test_admin_dikenali(): void
    {
        $this->assertTrue(User::factory()->admin()->create()->isAdmin());
    }

    public function test_password_di_hash(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);

        $this->assertNotSame('rahasia123', $user->password);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_password_dan_remember_token_tersembunyi(): void
    {
        $user = User::factory()->create();

        $array = $user->toArray();

        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);
    }

    public function test_username_harus_unik(): void
    {
        User::factory()->create(['username' => 'guru.satu']);

        $this->expectException(UniqueConstraintViolationException::class);

        User::factory()->create(['username' => 'guru.satu']);
    }

    public function test_seeder_membuat_akun_guru_dan_admin(): void
    {
        $this->seed(UserSeeder::class);

        $this->assertDatabaseHas('users', ['username' => 'guru', 'role' => 'teacher']);
        $this->assertDatabaseHas('users', ['username' => 'admin', 'role' => 'admin']);
    }

    public function test_seeder_user_idempoten(): void
    {
        $this->seed(UserSeeder::class);
        $this->seed(UserSeeder::class);

        $this->assertSame(2, User::count());
    }
}
