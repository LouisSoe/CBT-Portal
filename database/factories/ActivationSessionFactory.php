<?php

namespace Database\Factories;

use App\Models\ActivationSession;
use App\Models\ExamUrl;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivationSession>
 */
class ActivationSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subscription_id' => Subscription::factory()->paid(),
            'exam_url_id' => ExamUrl::factory(),
            'student_name' => fake()->name(),
            'token_used' => strtoupper(fake()->bothify('??##??##??##??##')),
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'activated_at' => now(),
            'completed_at' => null,
            'status' => 'masuk',
        ];
    }

    /**
     * Sesi yang sudah ditutup oleh siswa.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'activated_at' => now()->subMinutes(45),
            'completed_at' => now(),
            'status' => 'selesai',
        ]);
    }
}
