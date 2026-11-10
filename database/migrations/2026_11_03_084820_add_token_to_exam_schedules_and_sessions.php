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
        Schema::table('exam_schedules', function (Blueprint $table) {
            $table->string('token', 10)->nullable()->unique()->after('school_id');
        });

        Schema::table('activation_sessions', function (Blueprint $table) {
            $table->foreignId('subscription_id')->nullable()->change();
            $table->foreignId('exam_schedule_id')->nullable()->after('subscription_id')->constrained('exam_schedules')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activation_sessions', function (Blueprint $table) {
            $table->dropForeign(['exam_schedule_id']);
            $table->dropColumn('exam_schedule_id');
            $table->foreignId('subscription_id')->nullable(false)->change();
        });

        Schema::table('exam_schedules', function (Blueprint $table) {
            $table->dropColumn('token');
        });
    }
};
