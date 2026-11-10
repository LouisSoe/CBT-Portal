<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\ExamUrl;
use App\Models\TeacherSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamUrlManagementTest extends TestCase
{
    use RefreshDatabase;

    private function guru(): User
    {
        return User::factory()->create();
    }

    // --- Akses --------------------------------------------------------------

    public function test_halaman_url_ujian_dilindungi_autentikasi(): void
    {
        $this->get(route('exam-urls.index'))->assertRedirect(route('login'));
    }

    public function test_guru_dapat_membuka_halaman_url_ujian(): void
    {
        $this->actingAs($this->guru())
            ->get(route('exam-urls.index'))
            ->assertOk()
            ->assertSee('Daftar URL Ujian');
    }

    public function test_halaman_menjelaskan_fungsi_url_ujian(): void
    {
        $this->actingAs($this->guru())
            ->get(route('exam-urls.index'))
            ->assertSee('hubungkan ke token kelas yang aktif');
    }

    // --- Tambah -------------------------------------------------------------

    public function test_guru_dapat_menambah_url_ujian(): void
    {
        $guru = $this->guru();

        $this->actingAs($guru)
            ->post(route('exam-urls.store'), [
                'exam_name' => 'UTS Matematika',
                'url' => 'https://docs.google.com/forms/d/e/abc123/viewform',
                'is_active' => '1',
            ])
            ->assertRedirect(route('exam-urls.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('exam_urls', [
            'user_id' => $guru->id,
            'exam_name' => 'UTS Matematika',
        ]);
    }

    public function test_guru_dapat_mengatur_batas_pelanggaran_pada_url_ujian(): void
    {
        $guru = $this->guru();

        $this->actingAs($guru)
            ->post(route('exam-urls.store'), [
                'exam_name' => 'UTS Kimia',
                'url' => 'https://docs.google.com/forms/d/e/chem123/viewform',
                'has_violation_limit' => '1',
                'max_violations' => 2,
            ])
            ->assertRedirect(route('exam-urls.index'));

        $this->assertDatabaseHas('exam_urls', [
            'user_id' => $guru->id,
            'exam_name' => 'UTS Kimia',
            'max_violations' => 2,
        ]);
    }

    public function test_toggle_nonaktif_menyimpan_batas_pelanggaran_sebagai_null(): void
    {
        $guru = $this->guru();

        $this->actingAs($guru)
            ->post(route('exam-urls.store'), [
                'exam_name' => 'UTS Biologi',
                'url' => 'https://docs.google.com/forms/d/e/bio123/viewform',
                'has_violation_limit' => '0',
                'max_violations' => 2,
            ])
            ->assertRedirect(route('exam-urls.index'));

        $this->assertDatabaseHas('exam_urls', [
            'user_id' => $guru->id,
            'exam_name' => 'UTS Biologi',
            'max_violations' => null,
        ]);
    }

    public function test_batas_pelanggaran_harus_antara_1_dan_3(): void
    {
        $guru = $this->guru();

        $this->actingAs($guru)
            ->post(route('exam-urls.store'), [
                'exam_name' => 'UTS Fisika',
                'url' => 'https://docs.google.com/forms/d/e/phys123/viewform',
                'has_violation_limit' => '1',
                'max_violations' => 4, // Melebihi batas max 3
            ])
            ->assertSessionHasErrors(['max_violations']);
    }

    public function test_url_ujian_pertama_otomatis_menjadi_url_aktif(): void
    {
        $guru = $this->guru();

        $this->actingAs($guru)->post(route('exam-urls.store'), [
            'exam_name' => 'UTS Matematika',
            'url' => 'https://kahoot.it/challenge/123',
        ]);

        $examUrl = ExamUrl::where('exam_name', 'UTS Matematika')->firstOrFail();
        $this->assertSame($examUrl->id, TeacherSetting::where('user_id', $guru->id)->first()->active_exam_url_id);
    }

    public function test_url_ujian_kedua_tidak_menggeser_url_aktif(): void
    {
        $guru = $this->guru();

        $this->actingAs($guru)->post(route('exam-urls.store'), [
            'exam_name' => 'Ujian Pertama', 'url' => 'https://kahoot.it/challenge/1',
        ]);
        $this->actingAs($guru)->post(route('exam-urls.store'), [
            'exam_name' => 'Ujian Kedua', 'url' => 'https://kahoot.it/challenge/2',
        ]);

        $pertama = ExamUrl::where('exam_name', 'Ujian Pertama')->firstOrFail();
        $this->assertSame($pertama->id, TeacherSetting::where('user_id', $guru->id)->first()->active_exam_url_id);
    }

    public function test_menerima_url_google_form_kahoot_dan_quizizz(): void
    {
        $guru = $this->guru();

        $urls = [
            'Google Form' => 'https://docs.google.com/forms/d/e/abc/viewform',
            'Kahoot' => 'https://kahoot.it/challenge/1234567',
            'Quizizz' => 'https://quizizz.com/join?gc=654321',
        ];

        foreach ($urls as $nama => $url) {
            $this->actingAs($guru)
                ->post(route('exam-urls.store'), ['exam_name' => $nama, 'url' => $url])
                ->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('exam_urls', 3);
    }

    // --- Validasi -----------------------------------------------------------

    public function test_nama_ujian_wajib_diisi(): void
    {
        $this->actingAs($this->guru())
            ->post(route('exam-urls.store'), ['url' => 'https://kahoot.it/challenge/1'])
            ->assertSessionHasErrors('exam_name');
    }

    public function test_url_wajib_diisi(): void
    {
        $this->actingAs($this->guru())
            ->post(route('exam-urls.store'), ['exam_name' => 'Ujian'])
            ->assertSessionHasErrors('url');
    }

    public function test_url_harus_format_valid(): void
    {
        $this->actingAs($this->guru())
            ->post(route('exam-urls.store'), ['exam_name' => 'Ujian', 'url' => 'bukan-url'])
            ->assertSessionHasErrors('url');
    }

    public function test_url_harus_diawali_http_atau_https(): void
    {
        $this->actingAs($this->guru())
            ->post(route('exam-urls.store'), ['exam_name' => 'Ujian', 'url' => 'ftp://contoh.com/ujian'])
            ->assertSessionHasErrors('url');
    }

    public function test_nama_ujian_tidak_boleh_duplikat_untuk_guru_yang_sama(): void
    {
        $guru = $this->guru();
        ExamUrl::factory()->create(['user_id' => $guru->id, 'exam_name' => 'UTS Matematika']);

        $this->actingAs($guru)
            ->post(route('exam-urls.store'), [
                'exam_name' => 'UTS Matematika',
                'url' => 'https://kahoot.it/challenge/9',
            ])
            ->assertSessionHasErrors('exam_name');
    }

    public function test_guru_berbeda_boleh_pakai_nama_ujian_sama(): void
    {
        $guruA = $this->guru();
        $guruB = $this->guru();
        ExamUrl::factory()->create(['user_id' => $guruA->id, 'exam_name' => 'UTS Matematika']);

        $this->actingAs($guruB)
            ->post(route('exam-urls.store'), [
                'exam_name' => 'UTS Matematika',
                'url' => 'https://kahoot.it/challenge/9',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('exam_urls', 2);
    }

    // --- Edit ---------------------------------------------------------------

    public function test_guru_dapat_memperbarui_url_ujian(): void
    {
        $guru = $this->guru();
        $examUrl = ExamUrl::factory()->create(['user_id' => $guru->id, 'exam_name' => 'Nama Lama']);

        $this->actingAs($guru)
            ->put(route('exam-urls.update', $examUrl), [
                'exam_name' => 'Nama Baru',
                'url' => 'https://quizizz.com/join?gc=111',
            ])
            ->assertRedirect(route('exam-urls.index'));

        $this->assertDatabaseHas('exam_urls', ['id' => $examUrl->id, 'exam_name' => 'Nama Baru']);
    }

    public function test_guru_tidak_dapat_mengubah_url_ujian_guru_lain(): void
    {
        $guru = $this->guru();
        $lain = User::factory()->create();
        $examUrl = ExamUrl::factory()->create(['user_id' => $lain->id]);

        $this->actingAs($guru)
            ->put(route('exam-urls.update', $examUrl), [
                'exam_name' => 'Diretas',
                'url' => 'https://jahat.example.com',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('exam_urls', ['id' => $examUrl->id, 'exam_name' => 'Diretas']);
    }

    public function test_guru_tidak_dapat_mengaktifkan_url_ujian_guru_lain(): void
    {
        $guru = $this->guru();
        $lain = User::factory()->create();
        $examUrl = ExamUrl::factory()->create(['user_id' => $lain->id]);

        $this->actingAs($guru)
            ->post(route('exam-urls.activate', $examUrl))
            ->assertForbidden();
    }

    public function test_guru_tidak_dapat_menghapus_url_ujian_guru_lain(): void
    {
        $guru = $this->guru();
        $lain = User::factory()->create();
        $examUrl = ExamUrl::factory()->create(['user_id' => $lain->id]);

        $this->actingAs($guru)
            ->delete(route('exam-urls.destroy', $examUrl))
            ->assertForbidden();

        $this->assertDatabaseHas('exam_urls', ['id' => $examUrl->id]);
    }

    // --- Aktif / nonaktif ---------------------------------------------------

    public function test_guru_dapat_mengaktifkan_url_ujian(): void
    {
        $guru = $this->guru();
        $pertama = ExamUrl::factory()->create(['user_id' => $guru->id, 'exam_name' => 'Pertama']);
        $kedua = ExamUrl::factory()->create(['user_id' => $guru->id, 'exam_name' => 'Kedua']);
        TeacherSetting::create(['user_id' => $guru->id, 'active_exam_url_id' => $pertama->id]);

        $this->actingAs($guru)
            ->post(route('exam-urls.activate', $kedua))
            ->assertRedirect(route('exam-urls.index'));

        $this->assertSame($kedua->id, TeacherSetting::where('user_id', $guru->id)->first()->active_exam_url_id);
    }

    public function test_aktivasi_menampilkan_peringatan_siswa_harus_masukkan_token_ulang(): void
    {
        $guru = $this->guru();
        $examUrl = ExamUrl::factory()->create(['user_id' => $guru->id]);

        $this->actingAs($guru)
            ->post(route('exam-urls.activate', $examUrl))
            ->assertSessionHas('info');

        $this->assertStringContainsString('token ulang', session('info'));
    }

    public function test_tidak_dapat_mengaktifkan_url_yang_dinonaktifkan(): void
    {
        $guru = $this->guru();
        $examUrl = ExamUrl::factory()->inactive()->create(['user_id' => $guru->id]);

        $this->actingAs($guru)
            ->post(route('exam-urls.activate', $examUrl))
            ->assertSessionHasErrors('exam_url');
    }

    public function test_guru_dapat_melepas_url_aktif(): void
    {
        $guru = $this->guru();
        $examUrl = ExamUrl::factory()->create(['user_id' => $guru->id]);
        TeacherSetting::create(['user_id' => $guru->id, 'active_exam_url_id' => $examUrl->id]);

        $this->actingAs($guru)
            ->post(route('exam-urls.deactivate'))
            ->assertRedirect(route('exam-urls.index'));

        $this->assertNull(TeacherSetting::where('user_id', $guru->id)->first()->active_exam_url_id);
    }

    public function test_melepas_url_aktif_tidak_menghapus_datanya(): void
    {
        $guru = $this->guru();
        $examUrl = ExamUrl::factory()->create(['user_id' => $guru->id]);
        TeacherSetting::create(['user_id' => $guru->id, 'active_exam_url_id' => $examUrl->id]);

        $this->actingAs($guru)->post(route('exam-urls.deactivate'));

        $this->assertDatabaseHas('exam_urls', ['id' => $examUrl->id]);
    }

    public function test_halaman_mengingatkan_bila_belum_ada_url_ujian(): void
    {
        $this->actingAs($this->guru())
            ->get(route('exam-urls.index'))
            ->assertSee('Belum ada URL ujian');
    }

    // --- Hapus --------------------------------------------------------------

    public function test_guru_dapat_menghapus_url_ujian(): void
    {
        $guru = $this->guru();
        $examUrl = ExamUrl::factory()->create(['user_id' => $guru->id]);

        $this->actingAs($guru)
            ->delete(route('exam-urls.destroy', $examUrl))
            ->assertRedirect(route('exam-urls.index'));

        $this->assertDatabaseMissing('exam_urls', ['id' => $examUrl->id]);
    }

    public function test_menghapus_url_aktif_mengosongkan_pilihan_aktif(): void
    {
        $guru = $this->guru();
        $examUrl = ExamUrl::factory()->create(['user_id' => $guru->id]);
        TeacherSetting::create(['user_id' => $guru->id, 'active_exam_url_id' => $examUrl->id]);

        $this->actingAs($guru)->delete(route('exam-urls.destroy', $examUrl));

        $this->assertNull(TeacherSetting::where('user_id', $guru->id)->first()->active_exam_url_id);
    }

    // --- Log aktivitas ------------------------------------------------------

    public function test_aksi_url_ujian_tercatat_di_log_aktivitas(): void
    {
        $guru = $this->guru();

        $this->actingAs($guru)->post(route('exam-urls.store'), [
            'exam_name' => 'UTS Matematika', 'url' => 'https://kahoot.it/challenge/1',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $guru->id,
            'action_type' => 'create_exam_url',
        ]);
    }

    public function test_aktivasi_url_tercatat_di_log(): void
    {
        $guru = $this->guru();
        $examUrl = ExamUrl::factory()->create(['user_id' => $guru->id]);

        $this->actingAs($guru)->post(route('exam-urls.activate', $examUrl));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $guru->id,
            'action_type' => 'activate_exam_url',
        ]);
    }

    public function test_menghapus_url_tercatat_di_log(): void
    {
        $guru = $this->guru();
        $examUrl = ExamUrl::factory()->create(['user_id' => $guru->id]);

        $this->actingAs($guru)->delete(route('exam-urls.destroy', $examUrl));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $guru->id,
            'action_type' => 'delete_exam_url',
        ]);
    }

    public function test_log_aktivitas_terpisah_per_guru(): void
    {
        $guruA = $this->guru();
        $guruB = $this->guru();

        $this->actingAs($guruA)->post(route('exam-urls.store'), [
            'exam_name' => 'Ujian A', 'url' => 'https://kahoot.it/challenge/1',
        ]);

        // Aksi guru A tidak boleh tercatat atas nama guru B.
        $this->assertSame(0, ActivityLog::where('user_id', $guruB->id)->count());
        $this->assertSame(1, ActivityLog::where('user_id', $guruA->id)->count());
    }

    // --- Isolasi data -------------------------------------------------------

    public function test_guru_hanya_melihat_url_ujian_miliknya(): void
    {
        $guru = $this->guru();
        $lain = User::factory()->create();

        ExamUrl::factory()->create(['user_id' => $guru->id, 'exam_name' => 'Ujian Saya']);
        ExamUrl::factory()->create(['user_id' => $lain->id, 'exam_name' => 'Ujian Orang Lain']);

        $this->actingAs($guru)
            ->get(route('exam-urls.index'))
            ->assertSee('Ujian Saya')
            ->assertDontSee('Ujian Orang Lain');
    }
}
