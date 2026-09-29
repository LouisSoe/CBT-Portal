<?php

namespace Database\Factories;

use App\Models\ExamUrl;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamUrl>
 */
class ExamUrlFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'exam_name' => 'Ujian '.fake()->randomElement(['Matematika', 'B. Indonesia', 'Fisika', 'Sejarah', 'Kimia']).' '.fake()->year(),
            'url' => fake()->randomElement([
                'https://docs.google.com/forms/d/e/'.fake()->regexify('[A-Za-z0-9_-]{20}').'/viewform',
                'https://kahoot.it/challenge/'.fake()->numerify('#######'),
                'https://quizizz.com/join?gc='.fake()->numerify('#######'),
            ]),
            'is_active' => true,
            'notes' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
