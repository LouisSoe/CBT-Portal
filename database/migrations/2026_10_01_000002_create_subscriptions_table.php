<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Satu baris = satu pembelian token oleh guru.
     * Satu subscription menghasilkan SATU token yang dipakai bersama
     * oleh seluruh siswa dalam satu kelas (tanpa kuota aktivasi).
     *
     * Tidak ada kolom device_id: token tidak diikat ke perangkat.
     */
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('plan_option_id')->constrained('plan_options')->restrictOnDelete();
            $table->string('order_id')->unique();
            $table->string('token')->nullable()->unique();
            $table->timestamp('token_expired_at')->nullable();
            $table->enum('status', ['pending', 'paid', 'expired', 'failed', 'cancelled'])->default('pending');
            $table->string('payment_method')->nullable();
            $table->string('va_number')->nullable();
            $table->decimal('amount', 12, 2)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
