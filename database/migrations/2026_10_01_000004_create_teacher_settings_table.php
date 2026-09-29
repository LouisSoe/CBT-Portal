<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Satu baris per guru. Menyimpan URL ujian yang sedang aktif.
     * Tabel ini adalah SATU-SATUNYA sumber kebenaran untuk URL tujuan
     * saat siswa memverifikasi token.
     *
     * Mengubah URL di sini TIDAK me-redirect siswa yang sedang ujian;
     * mereka harus memasukkan token ulang untuk mendapatkan URL terbaru.
     */
    public function up(): void
    {
        Schema::create('teacher_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('active_exam_url_id')->nullable()->constrained('exam_urls')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teacher_settings');
    }
};
