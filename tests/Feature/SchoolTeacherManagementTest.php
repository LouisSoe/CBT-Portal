<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolTeacherManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_admin_dapat_melihat_daftar_guru_di_sekolahnya(): void
    {
        $schoolA = School::factory()->create(['name' => 'SMA Edupongo 1']);
        $schoolB = School::factory()->create(['name' => 'SMA Edupongo 2']);

        $adminA = User::factory()->schoolAdmin($schoolA->id)->create();
        $teacherA = User::factory()->teacherOfSchool($schoolA->id)->create(['full_name' => 'Guru Sekolah A']);
        $teacherB = User::factory()->teacherOfSchool($schoolB->id)->create(['full_name' => 'Guru Sekolah B']);

        $response = $this->actingAs($adminA)->get(route('school.teachers.index'));

        $response->assertOk()
            ->assertSee('Guru Sekolah A')
            ->assertDontSee('Guru Sekolah B');
    }

    public function test_school_admin_dapat_mendaftarkan_guru_baru(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin($school->id)->create();

        $payload = [
            'username' => 'budi.santoso',
            'full_name' => 'Budi Santoso, M.Pd',
            'email' => 'budi@sekolah.sch.id',
            'phone' => '081234567891',
            'password' => 'password123',
            'status' => 'active',
        ];

        $response = $this->actingAs($admin)->post(route('school.teachers.store'), $payload);

        $response->assertRedirect(route('school.teachers.index'));

        $this->assertDatabaseHas('users', [
            'username' => 'budi.santoso',
            'email' => 'budi@sekolah.sch.id',
            'school_id' => $school->id,
            'is_school_admin' => false,
            'role' => 'teacher',
            'status' => 'active',
        ]);
    }

    public function test_school_admin_dapat_mengubah_data_guru(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin($school->id)->create();
        $teacher = User::factory()->teacherOfSchool($school->id)->create([
            'full_name' => 'Nama Lama',
            'username' => 'guru.lama',
        ]);

        $payload = [
            'username' => 'guru.baru',
            'full_name' => 'Nama Baru',
            'email' => $teacher->email,
            'status' => 'active',
        ];

        $response = $this->actingAs($admin)->put(route('school.teachers.update', $teacher), $payload);

        $response->assertRedirect(route('school.teachers.index'));

        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'username' => 'guru.baru',
            'full_name' => 'Nama Baru',
        ]);
    }

    public function test_school_admin_tidak_bisa_mengubah_guru_sekolah_lain(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();

        $adminA = User::factory()->schoolAdmin($schoolA->id)->create();
        $teacherB = User::factory()->teacherOfSchool($schoolB->id)->create();

        $payload = [
            'username' => 'hacked.username',
            'full_name' => 'Hacked Name',
            'email' => 'hacked@sekolah.sch.id',
            'status' => 'active',
        ];

        $response = $this->actingAs($adminA)->put(route('school.teachers.update', $teacherB), $payload);
        $response->assertForbidden();
    }

    public function test_school_admin_dapat_toggle_status_guru(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin($school->id)->create();
        $teacher = User::factory()->teacherOfSchool($school->id)->create(['status' => 'active']);

        $response = $this->actingAs($admin)->patch(route('school.teachers.toggle', $teacher));
        $response->assertRedirect();

        $this->assertEquals('inactive', $teacher->fresh()->status);

        $this->actingAs($admin)->patch(route('school.teachers.toggle', $teacher));
        $this->assertEquals('active', $teacher->fresh()->status);
    }

    public function test_guru_biasa_tidak_bisa_mengakses_manajemen_guru(): void
    {
        $school = School::factory()->create();
        $teacher = User::factory()->teacherOfSchool($school->id)->create();

        $response = $this->actingAs($teacher)->get(route('school.teachers.index'));
        $response->assertForbidden();
    }
}
