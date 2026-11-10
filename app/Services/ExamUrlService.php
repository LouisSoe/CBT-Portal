<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\ExamUrl;
use App\Models\TeacherSetting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika modul URL ujian.
 *
 * URL dibuat di halaman terpisah, TIDAK terikat saat pembelian token.
 * Setiap guru punya tepat satu URL aktif (teacher_settings.active_exam_url_id)
 * yang menjadi tujuan redirect ketika siswa memverifikasi token.
 */
class ExamUrlService
{
    /**
     * Daftar URL ujian milik guru, URL aktif ditandai.
     */
    public function listFor(User $user): Collection
    {
        $activeId = $this->settingFor($user)->active_exam_url_id;

        return ExamUrl::query()
            ->where('user_id', $user->id)
            ->with(['subscriptions' => fn ($query) => $query->where('status', 'paid')->where('token_expired_at', '>', now())])
            ->withCount('activationSessions')
            ->orderByDesc('is_active')
            ->orderBy('exam_name')
            ->get()
            ->each(fn (ExamUrl $examUrl) => $examUrl->is_current = $examUrl->id === $activeId);
    }

    public function create(User $user, array $data): ExamUrl
    {
        return DB::transaction(function () use ($user, $data) {
            $examUrl = ExamUrl::create([
                'user_id' => $user->id,
                'exam_name' => $data['exam_name'],
                'url' => $data['url'],
                'is_active' => $data['is_active'] ?? true,
                'max_violations' => $data['max_violations'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            // URL pertama otomatis menjadi URL aktif guru.
            $setting = $this->settingFor($user);
            if ($setting->active_exam_url_id === null) {
                $setting->update(['active_exam_url_id' => $examUrl->id]);
            }

            $this->log($user, 'create_exam_url', "Menambahkan URL ujian: {$examUrl->exam_name}.", $examUrl);

            return $examUrl;
        });
    }

    public function update(User $user, ExamUrl $examUrl, array $data): ExamUrl
    {
        $this->assertOwned($user, $examUrl);

        return DB::transaction(function () use ($user, $examUrl, $data) {
            $examUrl->update([
                'exam_name' => $data['exam_name'],
                'url' => $data['url'],
                'is_active' => $data['is_active'] ?? false,
                'max_violations' => $data['max_violations'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->log($user, 'update_exam_url', "Memperbarui URL ujian: {$examUrl->exam_name}.", $examUrl);

            return $examUrl->refresh();
        });
    }

    public function delete(User $user, ExamUrl $examUrl): void
    {
        $this->assertOwned($user, $examUrl);

        DB::transaction(function () use ($user, $examUrl) {
            $nama = $examUrl->exam_name;
            $examUrlId = $examUrl->id;

            $examUrl->delete();

            // Jika URL yang dihapus sedang aktif, kosongkan pilihan aktif.
            $setting = $this->settingFor($user);
            if ($setting->active_exam_url_id === $examUrlId) {
                $setting->update(['active_exam_url_id' => null]);
            }

            $this->log($user, 'delete_exam_url', "Menghapus URL ujian: {$nama}.");
        });
    }

    /**
     * Tetapkan URL aktif guru.
     *
     * PENTING: siswa yang sedang ujian TIDAK ikut ter-redirect. Mereka harus
     * memasukkan token ulang untuk mendapatkan URL terbaru. Sesi yang sudah
     * berjalan tetap menyimpan snapshot URL saat mereka masuk.
     */
    public function activate(User $user, ExamUrl $examUrl): void
    {
        $this->assertOwned($user, $examUrl);

        if (! $examUrl->is_active) {
            throw ValidationException::withMessages([
                'exam_url' => 'URL ujian ini sedang dinonaktifkan, aktifkan terlebih dahulu.',
            ]);
        }

        DB::transaction(function () use ($user, $examUrl) {
            $this->settingFor($user)->update(['active_exam_url_id' => $examUrl->id]);

            $this->log($user, 'activate_exam_url', "Mengaktifkan URL ujian: {$examUrl->exam_name}.", $examUrl);
        });
    }

    /**
     * Lepas URL aktif tanpa menghapus datanya.
     */
    public function deactivate(User $user): void
    {
        DB::transaction(function () use ($user) {
            $this->settingFor($user)->update(['active_exam_url_id' => null]);

            $this->log($user, 'deactivate_exam_url', 'Menonaktifkan URL ujian aktif.');
        });
    }

    /**
     * URL tujuan redirect saat ini, atau null bila belum diatur.
     */
    public function activeFor(User $user): ?ExamUrl
    {
        return $this->settingFor($user)->activeExamUrl;
    }

    private function settingFor(User $user): TeacherSetting
    {
        return TeacherSetting::query()->firstOrCreate(['user_id' => $user->id]);
    }

    private function assertOwned(User $user, ExamUrl $examUrl): void
    {
        abort_unless($examUrl->user_id === $user->id, 403, 'Anda tidak berhak mengakses URL ujian ini.');
    }

    private function log(User $user, string $action, string $description, ?ExamUrl $examUrl = null): void
    {
        ActivityLog::create([
            'user_id' => $user->id,
            'action_type' => $action,
            'description' => $description,
            'subject_type' => $examUrl ? ExamUrl::class : null,
            'subject_id' => $examUrl?->id,
        ]);
    }
}
