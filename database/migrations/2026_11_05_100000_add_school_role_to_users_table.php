<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Ubah enum kolom role di MySQL agar menyertakan 'school' dan 'school_admin'
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('teacher', 'admin', 'school', 'school_admin') NOT NULL DEFAULT 'teacher'");
        }

        // Migrasikan user admin sekolah yang sudah ada agar memiliki role 'school'
        DB::table('users')
            ->where('is_school_admin', true)
            ->update(['role' => 'school']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')
            ->whereIn('role', ['school', 'school_admin'])
            ->update(['role' => 'teacher']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('teacher', 'admin') NOT NULL DEFAULT 'teacher'");
        }
    }
};
