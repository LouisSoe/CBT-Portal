<?php

namespace Tests\Feature;

use App\Models\ActivationSession;
use App\Models\ExamUrl;
use App\Models\TeacherSetting;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_guru_memiliki_banyak_url_ujian(): void
    {
        $user = User::factory()->create();

        ExamUrl::factory()->create(['user_id' => $user->id, 'exam_name' => 'UTS Matematika']);
        ExamUrl::factory()->create(['user_id' => $user->id, 'exam_name' => 'UTS Fisika']);

        $this->assertCount(2, $user->examUrls);
    }

    public function test_nama_ujian_unik_per_guru(): void
    {
        $user = User::factory()->create();
        ExamUrl::factory()->create(['user_id' => $user->id, 'exam_name' => 'UTS Matematika']);

        $this->expectException(UniqueConstraintViolationException::class);

        ExamUrl::factory()->create(['user_id' => $user->id, 'exam_name' => 'UTS Matematika']);
    }

    public function test_guru_berbeda_boleh_pakai_nama_ujian_sama(): void
    {
        $guruA = User::factory()->create();
        $guruB = User::factory()->create();

        ExamUrl::factory()->create(['user_id' => $guruA->id, 'exam_name' => 'UTS Matematika']);
        ExamUrl::factory()->create(['user_id' => $guruB->id, 'exam_name' => 'UTS Matematika']);

        $this->assertDatabaseCount('exam_urls', 2);
    }

    public function test_url_ujian_mendukung_aplikasi_pihak_ketiga(): void
    {
        $user = User::factory()->create();

        $urls = [
            'https://docs.google.com/forms/d/e/abc123/viewform',
            'https://kahoot.it/challenge/1234567',
            'https://quizizz.com/join?gc=654321',
        ];

        foreach ($urls as $index => $url) {
            ExamUrl::factory()->create([
                'user_id' => $user->id,
                'exam_name' => 'Ujian '.$index,
                'url' => $url,
            ]);
        }

        $this->assertDatabaseCount('exam_urls', 3);
        $this->assertDatabaseHas('exam_urls', ['url' => 'https://kahoot.it/challenge/1234567']);
    }

    public function test_setting_menyimpan_satu_url_aktif_per_guru(): void
    {
        $user = User::factory()->create();
        $setting = TeacherSetting::create(['user_id' => $user->id]);

        $this->assertNull($setting->active_exam_url_id);

        $url = ExamUrl::factory()->create(['user_id' => $user->id]);
        $setting->update(['active_exam_url_id' => $url->id]);

        $this->assertTrue($setting->fresh()->activeExamUrl->is($url));
    }

    public function test_mengganti_url_aktif_tidak_mengubah_sesi_yang_sudah_berjalan(): void
    {
        $user = User::factory()->create();
        $urlLama = ExamUrl::factory()->create(['user_id' => $user->id, 'exam_name' => 'Ujian Lama']);
        $urlBaru = ExamUrl::factory()->create(['user_id' => $user->id, 'exam_name' => 'Ujian Baru']);

        $setting = TeacherSetting::create([
            'user_id' => $user->id,
            'active_exam_url_id' => $urlLama->id,
        ]);

        $session = ActivationSession::factory()->create([
            'exam_url_id' => $setting->active_exam_url_id,
        ]);

        // Guru mengganti URL di tengah ujian.
        $setting->update(['active_exam_url_id' => $urlBaru->id]);

        // Sesi lama tetap menunjuk URL lama (snapshot).
        $this->assertTrue($session->fresh()->examUrl->is($urlLama));
        $this->assertTrue($setting->fresh()->activeExamUrl->is($urlBaru));
    }

    public function test_setting_terhapus_saat_guru_dihapus(): void
    {
        $user = User::factory()->create();
        TeacherSetting::create(['user_id' => $user->id]);

        $user->delete();

        $this->assertDatabaseCount('teacher_settings', 0);
    }
}
