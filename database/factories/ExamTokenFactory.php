<?php

namespace Database\Factories;

use App\Models\ExamToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ExamToken>
 */
class ExamTokenFactory extends Factory
{
    protected $model = ExamToken::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'exam_url_id' => null,
            'token' => strtoupper(Str::random(6)),
            'type' => ExamToken::TYPE_VIOLATION,
            'is_active' => true,
            'used_at' => null,
            'expires_at' => null,
            'rotated_to_id' => null,
            'usage_count' => 0,
            'notes' => null,
        ];
    }

    public function violation(): static
    {
        return $this->state(fn () => [
            'type' => ExamToken::TYPE_VIOLATION,
        ]);
    }

    public function exitToken(): static
    {
        return $this->state(fn () => [
            'type' => ExamToken::TYPE_EXIT,
        ]);
    }

    public function used(): static
    {
        return $this->state(fn () => [
            'used_at' => now(),
            'usage_count' => 1,
            'expires_at' => now()->addMinutes(ExamToken::VIOLATION_ROTATION_INTERVAL_MINUTES),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
            'used_at' => now()->subMinutes(10),
            'expires_at' => now()->subMinutes(5),
            'usage_count' => 1,
        ]);
    }
}
