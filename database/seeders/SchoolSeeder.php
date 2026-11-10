<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SchoolSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $school = School::firstOrCreate(
            ['slug' => 'smk-edupongo'],
            [
                'name' => 'SMK Edupongo',
                'npsn' => '12345678',
                'city' => 'Jakarta Selatan',
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['username' => 'adminschool'],
            [
                'full_name' => 'Admin Sekolah Edupongo',
                'email' => 'adminschool@edupongo.sch.id',
                'phone' => '081234567890',
                'password' => Hash::make('password'),
                'role' => 'school',
                'status' => 'active',
                'is_school_admin' => true,
                'school_id' => $school->id,
            ]
        );
    }
}
