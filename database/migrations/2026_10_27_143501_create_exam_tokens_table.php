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
        Schema::create('exam_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('exam_url_id')->nullable()->constrained('exam_urls')->nullOnDelete();
            $table->string('token', 10)->unique();
            $table->enum('type', ['violation', 'exit']);
            $table->boolean('is_active')->default(true);
            $table->timestamp('used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('rotated_to_id')->nullable()->constrained('exam_tokens')->nullOnDelete();
            $table->unsignedInteger('usage_count')->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'type', 'is_active']);
            $table->index('token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_tokens');
    }
};
