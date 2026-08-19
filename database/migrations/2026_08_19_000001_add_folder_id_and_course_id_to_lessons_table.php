<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add columns and modify section_id to be nullable
        Schema::table('lessons', function (Blueprint $table) {
            $table->foreignId('folder_id')->nullable()->constrained('course_folders')->onDelete('cascade');
            $table->foreignId('course_id')->nullable()->constrained('courses')->onDelete('cascade');
            
            // Make section_id nullable for backward compatibility during transition
            $table->unsignedBigInteger('section_id')->nullable()->change();

            $table->index(['course_id', 'folder_id']);
        });

        // 2. Data Migration: Backfill existing CourseSections as CourseFolders
        try {
            $sections = DB::table('course_sections')->orderBy('id')->get();
            foreach ($sections as $section) {
                // Create a folder corresponding to the section
                $folderId = DB::table('course_folders')->insertGetId([
                    'course_id' => $section->course_id,
                    'parent_id' => null,
                    'title' => $section->title,
                    'order_index' => $section->order_index,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                // Map all lessons under this section to the new folder and course directly
                DB::table('lessons')
                    ->where('section_id', $section->id)
                    ->update([
                        'folder_id' => $folderId,
                        'course_id' => $section->course_id,
                    ]);
            }
        } catch (\Exception $e) {
            Log::error('Error backfilling lessons to folders: ' . $e->getMessage());
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropForeign(['folder_id']);
            $table->dropForeign(['course_id']);
            $table->dropColumn(['folder_id', 'course_id']);
            
            // Revert section_id to non-nullable (force it back if schema rolled back)
            $table->unsignedBigInteger('section_id')->nullable(false)->change();
        });
    }
};
