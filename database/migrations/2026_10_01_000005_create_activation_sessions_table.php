<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Satu baris per siswa yang memverifikasi token. Siswa yang sama boleh
     * membuat banyak baris (selalu buat sesi baru). exam_url_id disimpan
     * sebagai snapshot URL aktif saat verifikasi, sehingga riwayat monitoring
     * tetap akurat meski guru mengganti URL di tengah ujian.
     *
     * Tidak ada kolom heartbeat: URL tujuan bisa berupa aplikasi pihak ketiga
     * (Google Form / Kahoot / Quizizz) yang tidak dapat memanggil API portal.
     */
    public function up(): void
    {
        Schema::create('activation_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->foreignId('exam_url_id')->nullable()->constrained('exam_urls')->nullOnDelete();
            $table->string('student_name');
            $table->string('token_used');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('activated_at');
            $table->timestamp('completed_at')->nullable();
            $table->enum('status', ['masuk', 'selesai', 'kedaluwarsa'])->default('masuk');
            $table->timestamps();

            $table->index(['subscription_id', 'status']);
            $table->index('activated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activation_sessions');
    }
};
