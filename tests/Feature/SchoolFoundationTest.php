<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SchoolFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_test/school-admin-only', function () {
            return response()->json(['status' => 'ok']);
        })->middleware(['auth', 'school_admin']);
    }

    public function test_user_is_school_admin_helper(): void
    {
        $school = School::factory()->create();

        $schoolAdmin = User::factory()->schoolAdmin($school->id)->create();
        $this->assertTrue($schoolAdmin->isSchoolAdmin());
        $this->assertTrue($schoolAdmin->isSchool());
        $this->assertEquals(User::ROLE_SCHOOL, $schoolAdmin->role);

        $teacher = User::factory()->teacherOfSchool($school->id)->create();
        $this->assertFalse($teacher->isSchoolAdmin());
        $this->assertEquals(User::ROLE_TEACHER, $teacher->role);

        $userWithoutSchool = User::factory()->create(['is_school_admin' => true, 'school_id' => null]);
        $this->assertFalse($userWithoutSchool->isSchoolAdmin());

        $superAdmin = User::factory()->admin()->create();
        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertFalse($superAdmin->isSchoolAdmin());
    }

    public function test_school_relationships(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin($school->id)->create();
        $teacher = User::factory()->teacherOfSchool($school->id)->create();

        $this->assertEquals($school->id, $admin->school->id);
        $this->assertEquals($school->id, $teacher->school->id);

        $this->assertCount(2, $school->users);
        $this->assertCount(1, $school->teachers);
        $this->assertCount(1, $school->admins);
        $this->assertEquals($admin->id, $school->admins->first()->id);
        $this->assertEquals($teacher->id, $school->teachers->first()->id);
    }

    public function test_school_admin_middleware_allows_school_admin(): void
    {
        $school = School::factory()->create();
        $schoolAdmin = User::factory()->schoolAdmin($school->id)->create();

        $response = $this->actingAs($schoolAdmin)->get('/_test/school-admin-only');
        $response->assertOk()->assertJson(['status' => 'ok']);
    }

    public function test_school_admin_middleware_blocks_regular_teacher(): void
    {
        $school = School::factory()->create();
        $teacher = User::factory()->teacherOfSchool($school->id)->create();

        $response = $this->actingAs($teacher)->get('/_test/school-admin-only');
        $response->assertForbidden();
    }

    public function test_school_admin_middleware_blocks_guest(): void
    {
        $response = $this->get('/_test/school-admin-only');
        $response->assertRedirect(route('login'));
    }
}
