<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fullName = fake()->name();

        return [
            'username' => Str::slug($fullName, '.').'.'.fake()->unique()->numberBetween(1, 99999),
            'full_name' => $fullName,
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('08##########'),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'teacher',
            'status' => 'active',
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Akun dengan hak akses admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
        ]);
    }

    /**
     * Akun guru yang tidak aktif.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function schoolAdmin(?int $schoolId = null): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'school',
            'is_school_admin' => true,
            'school_id' => $schoolId ?? School::factory(),
        ]);
    }

    public function teacherOfSchool(?int $schoolId = null): static
    {
        return $this->state(fn (array $attributes) => [
            'is_school_admin' => false,
            'school_id' => $schoolId ?? School::factory(),
        ]);
    }
}
