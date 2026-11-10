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
        Schema::table('activation_sessions', function (Blueprint $table) {
            $table->string('device_id')->nullable()->after('user_agent');
            $table->unsignedInteger('violation_count')->default(0)->after('status');
            $table->boolean('is_blocked')->default(false)->after('violation_count');
            $table->dateTime('blocked_at')->nullable()->after('is_blocked');
            $table->string('block_reason')->nullable()->after('blocked_at');
            $table->dateTime('unblocked_at')->nullable()->after('block_reason');
            $table->string('unblock_reason')->nullable()->after('unblocked_at');

            $table->index(['exam_url_id', 'student_name']);
            $table->index(['exam_url_id', 'device_id']);
            $table->index('is_blocked');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activation_sessions', function (Blueprint $table) {
            $table->dropIndex(['exam_url_id', 'student_name']);
            $table->dropIndex(['exam_url_id', 'device_id']);
            $table->dropIndex(['is_blocked']);

            $table->dropColumn([
                'device_id',
                'violation_count',
                'is_blocked',
                'blocked_at',
                'block_reason',
                'unblocked_at',
                'unblock_reason',
            ]);
        });
    }
};
