<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Daftar URL ujian milik guru. Guru dapat menyimpan banyak URL
     * (mis. Google Form, Kahoot, Quizizz) dan memilih SATU yang aktif.
     */
    public function up(): void
    {
        Schema::create('exam_urls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('exam_name');
            $table->text('url');
            $table->boolean('is_active')->default(true);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'exam_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_urls');
    }
};
