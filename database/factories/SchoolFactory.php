<?php

namespace Database\Factories;

use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->company().' School';

        return [
            'name' => $name,
            'npsn' => (string) fake()->unique()->numberBetween(10000000, 99999999),
            'city' => fake()->city(),
            'logo_path' => null,
            'slug' => Str::slug($name).'-'.fake()->unique()->randomNumber(4),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
        ]);
    }

    public function activeSubscription(int $quota = 500): static
    {
        return $this->state(fn () => [
            'student_quota' => $quota,
            'subscription_status' => School::STATUS_ACTIVE,
            'subscription_expires_at' => now()->addYear(),
        ]);
    }
}
