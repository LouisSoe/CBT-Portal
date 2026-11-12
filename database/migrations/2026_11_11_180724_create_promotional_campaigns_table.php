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
        Schema::create('promotional_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('type', 32)->default('registration_trial');
            $table->text('description')->nullable();
            $table->string('banner_message', 500)->nullable();
            $table->unsignedInteger('duration_hours')->default(2);
            $table->unsignedInteger('max_students')->default(40);
            $table->foreignId('plan_option_id')->nullable()->constrained('plan_options')->nullOnDelete();
            $table->unsignedInteger('max_claims')->nullable();
            $table->unsignedInteger('claimed_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['type', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promotional_campaigns');
    }
};
