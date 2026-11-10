<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('activation_sessions', 'exam_schedule_id')) {
            Schema::table('activation_sessions', function (Blueprint $table) {
                $table->dropForeign(['exam_schedule_id']);
                $table->dropColumn('exam_schedule_id');
            });
        }

        Schema::dropIfExists('exam_schedules');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('exam_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('token', 10)->nullable()->unique();
            $table->foreignId('exam_url_id')->nullable()->constrained('exam_urls')->nullOnDelete();
            $table->string('subject');
            $table->text('description')->nullable();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->unsignedTinyInteger('max_violations_override')->nullable();
            $table->json('assigned_teacher_ids')->nullable();
            $table->timestamps();
        });

        Schema::table('activation_sessions', function (Blueprint $table) {
            $table->foreignId('exam_schedule_id')->nullable()->constrained('exam_schedules')->nullOnDelete();
        });
    }
};
