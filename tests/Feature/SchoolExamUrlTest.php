<?php

namespace Tests\Feature;

use App\Models\ExamUrl;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolExamUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_admin_dapat_melihat_bank_url_sekolahnya(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();

        $adminA = User::factory()->schoolAdmin($schoolA->id)->create();

        $urlA = ExamUrl::factory()->create([
            'school_id' => $schoolA->id,
            'exam_name' => 'Ujian Matematika Sekolah A',
        ]);

        $urlB = ExamUrl::factory()->create([
            'school_id' => $schoolB->id,
            'exam_name' => 'Ujian Biologi Sekolah B',
        ]);

        $response = $this->actingAs($adminA)->get(route('school.exam-urls.index'));

        $response->assertOk()
            ->assertSee('Ujian Matematika Sekolah A')
            ->assertDontSee('Ujian Biologi Sekolah B');
    }

    public function test_school_admin_dapat_menambahkan_url_ujian_sekolah(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin($school->id)->create();

        $payload = [
            'exam_name' => 'Penilaian Tengah Semester IPA',
            'url' => 'https://forms.google.com/test-ipa-123',
            'notes' => 'Harap dikerjakan dalam 90 menit',
            'has_violation_limit' => '1',
            'max_violations' => 2,
        ];

        $response = $this->actingAs($admin)->post(route('school.exam-urls.store'), $payload);

        $response->assertRedirect(route('school.exam-urls.index'));

        $this->assertDatabaseHas('exam_urls', [
            'school_id' => $school->id,
            'exam_name' => 'Penilaian Tengah Semester IPA',
            'url' => 'https://forms.google.com/test-ipa-123',
            'max_violations' => 2,
        ]);
    }

    public function test_school_admin_dapat_mengubah_url_ujian(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin($school->id)->create();

        $url = ExamUrl::factory()->create([
            'school_id' => $school->id,
            'exam_name' => 'Nama Ujian Lama',
        ]);

        $payload = [
            'exam_name' => 'Nama Ujian Diperbarui',
            'url' => 'https://forms.google.com/updated',
            'notes' => 'Catatan baru',
        ];

        $response = $this->actingAs($admin)->put(route('school.exam-urls.update', $url), $payload);

        $response->assertRedirect(route('school.exam-urls.index'));

        $this->assertDatabaseHas('exam_urls', [
            'id' => $url->id,
            'exam_name' => 'Nama Ujian Diperbarui',
        ]);
    }

    public function test_school_admin_tidak_bisa_mengubah_url_sekolah_lain(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();

        $adminA = User::factory()->schoolAdmin($schoolA->id)->create();
        $urlB = ExamUrl::factory()->create([
            'school_id' => $schoolB->id,
            'exam_name' => 'Ujian Milik Sekolah B',
        ]);

        $payload = [
            'exam_name' => 'Percobaan Hack',
            'url' => 'https://hacked.com',
        ];

        $response = $this->actingAs($adminA)->put(route('school.exam-urls.update', $urlB), $payload);
        $response->assertForbidden();
    }
}
