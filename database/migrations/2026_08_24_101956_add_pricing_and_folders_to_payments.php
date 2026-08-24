<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('course_folders', function (Blueprint $table) {
            if (!Schema::hasColumn('course_folders', 'price')) {
                $table->decimal('price', 10, 2)->nullable()->after('order_index');
            }
        });

        Schema::table('lesson_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('lesson_payments', 'folders_ids')) {
                $table->text('folders_ids')->nullable()->after('lessons_ids');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('course_folders', function (Blueprint $table) {
            if (Schema::hasColumn('course_folders', 'price')) {
                $table->dropColumn('price');
            }
        });

        Schema::table('lesson_payments', function (Blueprint $table) {
            if (Schema::hasColumn('lesson_payments', 'folders_ids')) {
                $table->dropColumn('folders_ids');
            }
        });
    }
};
