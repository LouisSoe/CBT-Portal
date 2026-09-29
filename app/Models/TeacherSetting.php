<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Preferensi per guru. active_exam_url_id menentukan URL tujuan
 * ketika siswa memverifikasi token.
 *
 * Mengganti URL tidak me-redirect siswa yang sedang ujian; mereka harus
 * memasukkan token ulang untuk mengambil URL terbaru.
 */
#[Fillable(['user_id', 'active_exam_url_id'])]
class TeacherSetting extends Model
{
    protected $table = 'teacher_settings';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activeExamUrl(): BelongsTo
    {
        return $this->belongsTo(ExamUrl::class, 'active_exam_url_id');
    }
}
