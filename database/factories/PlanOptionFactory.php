<?php

namespace Database\Factories;

use App\Models\PlanOption;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanOption>
 */
class PlanOptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $duration = fake()->randomElement([1, 2, 3, 6, 12]);

        return [
            'name' => 'Paket '.$duration.' Jam',
            'duration_hours' => $duration,
            'max_students' => fake()->randomElement([40, 120, 300, null]),
            'billing_type' => PlanOption::BILLING_ONE_TIME,
            'price' => fake()->randomElement([25000, 50000, 75000, 100000, 150000]),
            'is_active' => true,
            'description' => 'Token untuk 1 kelas, berlaku '.$duration.' jam.',
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
