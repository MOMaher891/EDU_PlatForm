<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Course;
use App\Models\CourseFolder;
use App\Models\Lesson;
use App\Models\LessonPayment;
use App\Services\SectionAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FolderAccessTest extends TestCase
{
    use RefreshDatabase;

    protected $sectionAccessService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sectionAccessService = app(SectionAccessService::class);
    }

    public function test_student_can_access_lessons_inside_purchased_folder()
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::factory()->create();

        // Create parent folder and lesson
        $folder = CourseFolder::create([
            'course_id' => $course->id,
            'title' => 'Parent Folder',
            'price' => 50.00,
            'order_index' => 1
        ]);

        $lesson = Lesson::factory()->create([
            'course_id' => $course->id,
            'folder_id' => $folder->id,
            'price' => 15.00,
            'is_free' => false,
            'is_active' => true
        ]);

        // Prior to purchase, access is false
        $this->assertFalse($this->sectionAccessService->hasLessonAccess($student, $lesson->id));

        // Create approved lesson payment for folder
        LessonPayment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'lessons_ids' => '',
            'folders_ids' => (string) $folder->id,
            'total_cost' => 50.00,
            'attachment_path' => 'gateway:test',
            'status' => 1 // approved
        ]);

        // Student now has access to lesson
        $this->assertTrue($this->sectionAccessService->hasLessonAccess($student, $lesson->id));
        $this->assertTrue($this->sectionAccessService->canAccessLesson($student, $lesson->id));

        // Accessible lesson IDs includes this lesson
        $accessibleIds = $this->sectionAccessService->getAccessibleLessonIds($student, $course);
        $this->assertContains($lesson->id, $accessibleIds);
    }

    public function test_student_can_access_lessons_inside_nested_folder_when_parent_folder_is_purchased()
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::factory()->create();

        // Parent folder
        $parentFolder = CourseFolder::create([
            'course_id' => $course->id,
            'title' => 'Parent Folder',
            'price' => 100.00,
            'order_index' => 1
        ]);

        // Child folder
        $childFolder = CourseFolder::create([
            'course_id' => $course->id,
            'parent_id' => $parentFolder->id,
            'title' => 'Child Folder',
            'order_index' => 1
        ]);

        // Lesson inside child folder
        $lesson = Lesson::factory()->create([
            'course_id' => $course->id,
            'folder_id' => $childFolder->id,
            'is_free' => false,
            'is_active' => true
        ]);

        // Create approved lesson payment for Parent folder
        LessonPayment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'lessons_ids' => '',
            'folders_ids' => (string) $parentFolder->id,
            'total_cost' => 100.00,
            'attachment_path' => 'gateway:test',
            'status' => 1
        ]);

        // Student should have access to lesson in nested folder
        $this->assertTrue($this->sectionAccessService->hasLessonAccess($student, $lesson->id));

        $accessibleIds = $this->sectionAccessService->getAccessibleLessonIds($student, $course);
        $this->assertContains($lesson->id, $accessibleIds);
    }

    public function test_newly_added_lessons_automatically_inherit_access()
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::factory()->create();

        $folder = CourseFolder::create([
            'course_id' => $course->id,
            'title' => 'Folder',
            'price' => 30.00
        ]);

        // Create approved lesson payment for folder
        LessonPayment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'lessons_ids' => '',
            'folders_ids' => (string) $folder->id,
            'total_cost' => 30.00,
            'attachment_path' => 'gateway:test',
            'status' => 1
        ]);

        // Instructor adds a new lesson to this folder
        $newLesson = Lesson::factory()->create([
            'course_id' => $course->id,
            'folder_id' => $folder->id,
            'is_free' => false,
            'is_active' => true
        ]);

        // Student should immediately have access without any new purchase
        $this->assertTrue($this->sectionAccessService->hasLessonAccess($student, $newLesson->id));

        $accessibleIds = $this->sectionAccessService->getAccessibleLessonIds($student, $course);
        $this->assertContains($newLesson->id, $accessibleIds);
    }

    public function test_student_purchasing_sibling_folder_does_not_get_access()
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::factory()->create();

        $folder1 = CourseFolder::create([
            'course_id' => $course->id,
            'title' => 'Folder 1',
            'price' => 30.00
        ]);

        $folder2 = CourseFolder::create([
            'course_id' => $course->id,
            'title' => 'Folder 2',
            'price' => 40.00
        ]);

        $lessonInFolder2 = Lesson::factory()->create([
            'course_id' => $course->id,
            'folder_id' => $folder2->id,
            'is_free' => false,
            'is_active' => true
        ]);

        // Purchase Folder 1
        LessonPayment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'lessons_ids' => '',
            'folders_ids' => (string) $folder1->id,
            'total_cost' => 30.00,
            'attachment_path' => 'gateway:test',
            'status' => 1
        ]);

        // Student should not have access to lesson in Folder 2
        $this->assertFalse($this->sectionAccessService->hasLessonAccess($student, $lessonInFolder2->id));
        
        $accessibleIds = $this->sectionAccessService->getAccessibleLessonIds($student, $course);
        $this->assertNotContains($lessonInFolder2->id, $accessibleIds);
    }

    public function test_instructor_can_set_folder_price_via_api()
    {
        $instructor = User::factory()->create(['role' => 'instructor']);
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);

        $response = $this->actingAs($instructor)->postJson("/api/courses/{$course->id}/folders", [
            'title' => 'Priced Folder',
            'price' => 75.50
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('course_folders', [
            'course_id' => $course->id,
            'title' => 'Priced Folder',
            'price' => 75.50
        ]);

        $folderId = $response->json('folder.id');

        $responseUpdate = $this->actingAs($instructor)->putJson("/api/folders/{$folderId}", [
            'title' => 'Updated Priced Folder',
            'price' => 99.99
        ]);

        $responseUpdate->assertStatus(200);
        $this->assertDatabaseHas('course_folders', [
            'id' => $folderId,
            'title' => 'Updated Priced Folder',
            'price' => 99.99
        ]);
    }

    public function test_student_cannot_set_folder_price_via_api()
    {
        $student = User::factory()->create(['role' => 'student']);
        $instructor = User::factory()->create(['role' => 'instructor']);
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $folder = CourseFolder::create([
            'course_id' => $course->id,
            'title' => 'Test Folder'
        ]);

        $responseStore = $this->actingAs($student)->postJson("/api/courses/{$course->id}/folders", [
            'title' => 'Unauthorized Folder',
            'price' => 50.00
        ]);
        $responseStore->assertStatus(403);

        $responseUpdate = $this->actingAs($student)->putJson("/api/folders/{$folder->id}", [
            'title' => 'Unauthorized Rename',
            'price' => 60.00
        ]);
        $responseUpdate->assertStatus(403);
    }
}
