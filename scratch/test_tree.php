<?php

// Load Laravel framework bootstrap
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Course;
use App\Models\CourseFolder;
use App\Models\Lesson;
use Illuminate\Support\Facades\DB;

try {
    DB::beginTransaction();

    // 1. Get first course
    $course = Course::first();
    if (!$course) {
        throw new \Exception("No course found in database to run tree test.");
    }

    echo "Running tree test on Course ID: {$course->id} - Title: {$course->title}\n";

    // 2. Create nested folders
    echo "Creating Root Folder...\n";
    $rootFolder = CourseFolder::create([
        'course_id' => $course->id,
        'title' => 'Test Root Folder',
        'order_index' => 1
    ]);

    echo "Creating Subfolder under Root Folder...\n";
    $subFolder = CourseFolder::create([
        'course_id' => $course->id,
        'parent_id' => $rootFolder->id,
        'title' => 'Test Sub Folder',
        'order_index' => 1
    ]);

    // 3. Create lessons under root and subfolder
    echo "Creating Lesson under Root Folder...\n";
    $lesson1 = Lesson::create([
        'course_id' => $course->id,
        'folder_id' => $rootFolder->id,
        'title' => 'Root Lesson Test',
        'file_type' => 'video',
        'is_free' => true,
        'is_active' => true
    ]);

    echo "Creating Lesson under Sub Folder...\n";
    $lesson2 = Lesson::create([
        'course_id' => $course->id,
        'folder_id' => $subFolder->id,
        'title' => 'Sub Lesson Test',
        'file_type' => 'pdf',
        'is_free' => false,
        'is_active' => true
    ]);

    // 4. Test tree hierarchy queries
    echo "\nRetrieving folders and lessons...\n";
    $folderCount = CourseFolder::where('course_id', $course->id)->count();
    $lessonCount = Lesson::where('course_id', $course->id)->count();
    echo "Total Folders: {$folderCount}, Total Lessons: {$lessonCount}\n";

    // 5. Verify Soft Delete Cascading
    echo "\nSoft Deleting Root Folder...\n";
    $rootFolder->delete();

    // Verify root folder is soft deleted
    $rootDeleted = CourseFolder::withTrashed()->find($rootFolder->id)->trashed();
    // Verify sub folder is soft deleted
    $subDeleted = CourseFolder::withTrashed()->find($subFolder->id)->trashed();
    // Verify lessons are soft deleted (Note: Lesson model does not have soft deletes by default in our database, wait! Does it?
    // Let's check: Lesson model does NOT use SoftDeletes trait in the current codebase! It only has section_id.
    // Wait, let's verify if lessons got deleted. Since Lesson boot deleted does delete from storage, but in database it deletes or cascades. If Lesson has no soft deletes, it gets hard deleted when parent folder deletes if cascade is delete!)
    $subLessonExists = Lesson::find($lesson2->id);

    echo "Root Folder Soft Deleted: " . ($rootDeleted ? "YES" : "NO") . "\n";
    echo "Sub Folder Soft Deleted: " . ($subDeleted ? "YES" : "NO") . "\n";
    echo "Sub Lesson Deleted: " . (!$subLessonExists ? "YES" : "NO") . "\n";

    if ($rootDeleted && $subDeleted && !$subLessonExists) {
        echo "\nSUCCESS: Nesting and cascading delete verify successfully!\n";
    } else {
        echo "\nFAILURE: Cascading delete did not function as expected.\n";
    }

    DB::rollBack();
} catch (\Exception $e) {
    DB::rollBack();
    echo "Test failed with error: " . $e->getMessage() . "\n";
}
