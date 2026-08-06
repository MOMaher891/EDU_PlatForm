<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $role = [
            'name' => 'Super Administrator',
            'slug' => 'super_admin',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $exists = DB::table('roles')->where('slug', 'super_admin')->exists();
        if (!$exists) {
            DB::table('roles')->insert($role);
        }
    }

    public function down(): void
    {
        DB::table('roles')->where('slug', 'super_admin')->delete();
    }
};
