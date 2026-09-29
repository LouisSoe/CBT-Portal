<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $action = fake()->randomElement(['set_exam_url', 'end_session', 'purchase_token', 'login']);

        return [
            'user_id' => User::factory(),
            'action_type' => $action,
            'description' => match ($action) {
                'set_exam_url' => 'Mengaktifkan URL ujian.',
                'end_session' => 'Mengakhiri sesi siswa.',
                'purchase_token' => 'Membeli token kelas.',
                default => 'Login ke portal.',
            },
            'subject_type' => null,
            'subject_id' => null,
        ];
    }
}
