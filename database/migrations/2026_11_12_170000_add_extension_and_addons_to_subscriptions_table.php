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
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->unsignedInteger('emergency_extensions_used')->default(0)->after('max_students');
            $table->unsignedInteger('extra_duration_minutes')->default(0)->after('emergency_extensions_used');
            $table->unsignedInteger('extra_students_added')->default(0)->after('extra_duration_minutes');
        });

        Schema::create('subscription_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('order_id', 64)->unique();
            $table->string('type', 32); // emergency_extension, extra_duration, extra_students, upgrade_unlimited
            $table->unsignedInteger('extra_minutes')->default(0);
            $table->unsignedInteger('extra_students')->default(0);
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status', 32)->default('pending'); // pending, paid, cancelled
            $table->string('payment_method', 64)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_addons');

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn([
                'emergency_extensions_used',
                'extra_duration_minutes',
                'extra_students_added',
            ]);
        });
    }
};
