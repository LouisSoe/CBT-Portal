<?php

namespace Database\Factories;

use App\Models\PlanOption;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $plan = PlanOption::factory();

        return [
            'user_id' => User::factory(),
            'plan_option_id' => $plan,
            'order_id' => 'PORTAL-'.Str::upper(Str::random(12)),
            'token' => null,
            'token_expired_at' => null,
            'status' => 'pending',
            'payment_method' => fake()->randomElement(['bca_va', 'bri_va', 'mandiri_va']),
            'va_number' => fake()->numerify('#############'),
            'amount' => fake()->randomElement([25000, 50000, 100000]),
            'paid_at' => null,
        ];
    }

    /**
     * Langganan yang sudah lunas dan tokennya masih berlaku.
     */
    public function paid(int $durationHours = 3): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'paid',
            'token' => Str::upper(Str::random(32)),
            'token_expired_at' => now()->addHours($durationHours),
            'paid_at' => now(),
        ]);
    }

    /**
     * Langganan yang tokennya sudah kedaluwarsa.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'paid',
            'token' => Str::upper(Str::random(32)),
            'token_expired_at' => now()->subHours(2),
            'paid_at' => now()->subHours(5),
        ]);
    }
}
