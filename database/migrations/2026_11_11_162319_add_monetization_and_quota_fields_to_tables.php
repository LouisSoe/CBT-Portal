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
        Schema::table('plan_options', function (Blueprint $table) {
            $table->unsignedInteger('max_students')->nullable()->after('duration_hours');
            $table->string('billing_type', 32)->default('one_time')->after('max_students');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->unsignedInteger('max_students')->nullable()->after('plan_option_id');
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->unsignedInteger('student_quota')->nullable()->after('is_active');
            $table->string('subscription_status', 32)->default('trial')->after('student_quota');
            $table->timestamp('subscription_expires_at')->nullable()->after('subscription_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn(['student_quota', 'subscription_status', 'subscription_expires_at']);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn(['max_students']);
        });

        Schema::table('plan_options', function (Blueprint $table) {
            $table->dropColumn(['max_students', 'billing_type']);
        });
    }
};
