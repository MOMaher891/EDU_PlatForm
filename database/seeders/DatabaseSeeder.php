<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Course;
use App\Models\Category;
use App\Models\Lesson;
use App\Models\CourseSection;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed Super Admin if not exists
        $superAdminRole = \DB::table('roles')->where('slug', 'super_admin')->first();
        if ($superAdminRole) {
            $exists = \App\Models\User::where('email', 'superadmin@example.com')->exists();
            if (!$exists) {
                \App\Models\User::create([
                    'name' => 'Super Admin',
                    'email' => 'superadmin@example.com',
                    'password' => \Hash::make('password'),
                    'role_id' => $superAdminRole->id,
                    'role' => 'admin',
                    'is_active' => true,
                ]);
            }
        }

        // User::factory(10)->create();
        // Course::factory(10)->create();
        // Category::factory(10)->create();
        // Lesson::factory(10)->create();
        // CourseSection::factory(10)->create();
    }
}
