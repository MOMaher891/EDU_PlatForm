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
        Schema::table('lesson_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('lesson_payments', 'is_full_course')) {
                $table->boolean('is_full_course')->default(false)->after('course_id');
            }
            if (Schema::hasColumn('lesson_payments', 'lessons_ids')) {
                $table->text('lessons_ids')->nullable()->change();
            }
            if (!Schema::hasColumn('lesson_payments', 'notes')) {
                $table->text('notes')->nullable()->after('attachment_path');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lesson_payments', function (Blueprint $table) {
            if (Schema::hasColumn('lesson_payments', 'is_full_course')) {
                $table->dropColumn('is_full_course');
            }
            if (Schema::hasColumn('lesson_payments', 'notes')) {
                $table->dropColumn('notes');
            }
        });
    }
};
