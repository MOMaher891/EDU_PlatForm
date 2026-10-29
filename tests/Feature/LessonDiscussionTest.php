<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseSection;
use App\Models\CourseFolder;
use App\Models\Lesson;
use App\Models\LessonDiscussion;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LessonDiscussionTest extends TestCase
{
    use RefreshDatabase;

    protected $student;
    protected $instructor;
    protected $course;
    protected $section;
    protected $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['id' => 2], ['name' => 'instructor', 'slug' => 'instructor']);
        Role::firstOrCreate(['id' => 3], ['name' => 'student', 'slug' => 'student']);

        $this->student = User::factory()->create(['role' => 'student', 'role_id' => 3]);
        $this->instructor = User::factory()->create(['role' => 'instructor', 'role_id' => 2]);

        $this->course = Course::factory()->create([
            'instructor_id' => $this->instructor->id,
            'is_published' => true,
        ]);

        $this->section = CourseSection::create([
            'course_id' => $this->course->id,
            'title' => 'المقدمة',
            'order_index' => 1,
        ]);

        $this->lesson = Lesson::create([
            'course_id' => $this->course->id,
            'course_section_id' => $this->section->id,
            'title' => 'شرح الدرس الأول',
            'order_index' => 1,
            'is_published' => true,
        ]);
    }

    public function test_student_can_send_question_from_lesson()
    {
        $response = $this->actingAs($this->student)
            ->postJson(route('student.lessons.discussions.send', $this->lesson), [
                'message' => 'عندي استفسار يا دكتور بخصوص الدقيقة 3',
            ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('lesson_discussions', [
            'course_id' => $this->course->id,
            'lesson_id' => $this->lesson->id,
            'student_id' => $this->student->id,
            'instructor_id' => $this->instructor->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('lesson_discussion_messages', [
            'user_id' => $this->student->id,
            'message' => 'عندي استفسار يا دكتور بخصوص الدقيقة 3',
        ]);
    }

    public function test_instructor_can_see_discussions_and_reply()
    {
        // Student sends question
        $this->actingAs($this->student)
            ->postJson(route('student.lessons.discussions.send', $this->lesson), [
                'message' => 'هل هذا الملف مطلوب للحفظ؟',
            ]);

        $discussion = LessonDiscussion::first();
        $this->assertNotNull($discussion);

        // Instructor views index
        $indexResponse = $this->actingAs($this->instructor)
            ->get(route('instructor.discussions.index'));

        $indexResponse->assertOk()
            ->assertSee($this->student->name)
            ->assertSee($this->lesson->title);

        // Instructor views show page
        $showResponse = $this->actingAs($this->instructor)
            ->get(route('instructor.discussions.show', $discussion));

        $showResponse->assertOk()
            ->assertSee('هل هذا الملف مطلوب للحفظ؟');

        // Instructor replies
        $replyResponse = $this->actingAs($this->instructor)
            ->post(route('instructor.discussions.reply', $discussion), [
                'message' => 'أهلاً بك، لا ليس للحفظ بل للفهم والتطبيق العملي.',
            ]);

        $replyResponse->assertRedirect();

        $discussion->refresh();
        $this->assertEquals('answered', $discussion->status);
        $this->assertCount(2, $discussion->messages);
    }

    public function test_student_can_view_instructor_reply_and_reply_back()
    {
        // Create discussion with instructor reply
        $discussion = LessonDiscussion::create([
            'course_id' => $this->course->id,
            'lesson_id' => $this->lesson->id,
            'student_id' => $this->student->id,
            'instructor_id' => $this->instructor->id,
            'status' => 'answered',
            'last_reply_at' => now(),
        ]);

        $discussion->messages()->create([
            'user_id' => $this->student->id,
            'message' => 'سؤال أولي',
        ]);

        $discussion->messages()->create([
            'user_id' => $this->instructor->id,
            'message' => 'رد المدرس التوضيحي',
        ]);

        // Student visits discussions index
        $indexResponse = $this->actingAs($this->student)
            ->get(route('student.discussions.index'));

        $indexResponse->assertOk()
            ->assertSee($this->lesson->title)
            ->assertSee('تم الرد من المدرس');

        // Student views show page
        $showResponse = $this->actingAs($this->student)
            ->get(route('student.discussions.show', $discussion));

        $showResponse->assertOk()
            ->assertSee('رد المدرس التوضيحي');

        // Student replies back
        $replyResponse = $this->actingAs($this->student)
            ->post(route('student.discussions.reply', $discussion), [
                'message' => 'شكراً جزيلاً يا دكتور اتضحت الفكرة.',
            ]);

        $replyResponse->assertRedirect();

        $discussion->refresh();
        $this->assertEquals('pending', $discussion->status);
        $this->assertCount(3, $discussion->messages);
    }

    public function test_realtime_messages_polling_and_ajax_replies()
    {
        $discussion = LessonDiscussion::create([
            'course_id' => $this->course->id,
            'lesson_id' => $this->lesson->id,
            'student_id' => $this->student->id,
            'instructor_id' => $this->instructor->id,
            'status' => 'pending',
            'last_reply_at' => now(),
        ]);

        $discussion->messages()->create([
            'user_id' => $this->student->id,
            'message' => 'سؤال فوري للتجربة',
        ]);

        // Student can poll messages
        $studentPoll = $this->actingAs($this->student)
            ->getJson(route('student.discussions.messages', $discussion));

        $studentPoll->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'pending',
            ])
            ->assertJsonPath('messages.0.message', 'سؤال فوري للتجربة');

        // Instructor replies via AJAX
        $instructorReply = $this->actingAs($this->instructor)
            ->postJson(route('instructor.discussions.reply', $discussion), [
                'message' => 'رد المدرس الفوري',
            ]);

        $instructorReply->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'message' => 'رد المدرس الفوري',
                ],
            ]);

        // Instructor polls messages
        $instructorPoll = $this->actingAs($this->instructor)
            ->getJson(route('instructor.discussions.messages', $discussion));

        $instructorPoll->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'answered',
            ])
            ->assertJsonCount(2, 'messages');

        // Test unread count endpoint for navbar
        $unreadCountStudent = $this->actingAs($this->student)
            ->getJson(route('discussions.unread-count'));

        $unreadCountStudent->assertOk()
            ->assertJson([
                'success' => true,
                'role' => 'student',
                'count' => 1,
            ]);

        $unreadCountInstructor = $this->actingAs($this->instructor)
            ->getJson(route('discussions.unread-count'));

        $unreadCountInstructor->assertOk()
            ->assertJson([
                'success' => true,
                'role' => 'instructor',
                'count' => 0,
            ]);
    }

    public function test_user_can_send_attachments_image_audio_and_file()
    {
        Storage::fake('public');

        $this->actingAs($this->student)
            ->postJson(route('student.lessons.discussions.send', $this->lesson), [
                'message' => 'سؤال مبدئي',
            ]);

        $discussion = LessonDiscussion::first();

        // 1. Send image
        $imageFile = UploadedFile::fake()->image('diagram.png');
        $imgRes = $this->actingAs($this->instructor)
            ->postJson(route('instructor.discussions.reply', $discussion), [
                'message' => 'انظر إلى هذه الصورة التوضيحية',
                'attachment' => $imageFile,
            ]);

        $imgRes->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'has_attachment' => true,
                    'attachment_type' => 'image',
                    'attachment_name' => 'diagram.png',
                ],
            ]);

        $imgMessage = $discussion->messages()->latest('id')->first();
        Storage::disk('public')->assertExists($imgMessage->attachment_path);

        // 2. Send audio note / voice
        $audioFile = UploadedFile::fake()->create('voice_note.webm', 150, 'audio/webm');
        $audioRes = $this->actingAs($this->student)
            ->postJson(route('student.discussions.reply', $discussion), [
                'message' => '',
                'attachment' => $audioFile,
            ]);

        $audioRes->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'has_attachment' => true,
                    'attachment_type' => 'audio',
                ],
            ]);

        // 3. Send PDF document
        $pdfFile = UploadedFile::fake()->create('summary.pdf', 300, 'application/pdf');
        $pdfRes = $this->actingAs($this->instructor)
            ->postJson(route('instructor.discussions.reply', $discussion), [
                'message' => 'ملخص الدرس',
                'attachment' => $pdfFile,
            ]);

        $pdfRes->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'has_attachment' => true,
                    'attachment_type' => 'file',
                ],
            ]);
    }

    public function test_user_can_edit_own_message_only()
    {
        $this->actingAs($this->student)
            ->postJson(route('student.lessons.discussions.send', $this->lesson), [
                'message' => 'الرسالة الأصلية قبل التعديل',
            ]);

        $discussion = LessonDiscussion::first();
        $message = $discussion->messages()->first();

        // Student edits their own message
        $editRes = $this->actingAs($this->student)
            ->putJson(route('student.discussions.messages.update', [$discussion, $message]), [
                'message' => 'الرسالة بعد التعديل والتصحيح',
            ]);

        $editRes->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $message->id,
                    'message' => 'الرسالة بعد التعديل والتصحيح',
                    'is_edited' => true,
                ],
            ]);

        $this->assertDatabaseHas('lesson_discussion_messages', [
            'id' => $message->id,
            'message' => 'الرسالة بعد التعديل والتصحيح',
        ]);

        // Instructor cannot edit student's message
        $forbiddenEdit = $this->actingAs($this->instructor)
            ->putJson(route('instructor.discussions.messages.update', [$discussion, $message]), [
                'message' => 'محاولة تعديل غير مسموحة',
            ]);

        $forbiddenEdit->assertStatus(403);
    }

    public function test_user_can_delete_message()
    {
        Storage::fake('public');

        $this->actingAs($this->student)
            ->postJson(route('student.lessons.discussions.send', $this->lesson), [
                'message' => 'رسالة للحذف',
            ]);

        $discussion = LessonDiscussion::first();
        $message = $discussion->messages()->first();

        // Another student cannot delete it
        $otherStudent = User::factory()->create(['role' => 'student', 'role_id' => 3]);
        $unauthDelete = $this->actingAs($otherStudent)
            ->deleteJson(route('student.discussions.messages.destroy', [$discussion, $message]));
        $unauthDelete->assertStatus(403);

        // Owner deletes message
        $deleteRes = $this->actingAs($this->student)
            ->deleteJson(route('student.discussions.messages.destroy', [$discussion, $message]));

        $deleteRes->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('lesson_discussion_messages', [
            'id' => $message->id,
        ]);
    }

    public function test_student_and_instructor_can_delete_entire_discussion()
    {
        Storage::fake('public');

        // Student creates discussion
        $this->actingAs($this->student)
            ->postJson(route('student.lessons.discussions.send', $this->lesson), [
                'message' => 'سؤال سيتم حذفه بالكامل',
                'attachment' => UploadedFile::fake()->create('note.pdf', 100),
            ]);

        $discussion = LessonDiscussion::first();
        $this->assertNotNull($discussion);
        $this->assertDatabaseHas('lesson_discussions', ['id' => $discussion->id]);
        $this->assertDatabaseCount('lesson_discussion_messages', 1);

        // Unauthorized user cannot delete
        $stranger = User::factory()->create(['role' => 'student', 'role_id' => 3]);
        $unauth = $this->actingAs($stranger)
            ->deleteJson(route('student.discussions.destroy', $discussion));
        $unauth->assertStatus(403);

        // Student deletes entire discussion
        $res = $this->actingAs($this->student)
            ->deleteJson(route('student.discussions.destroy', $discussion));

        $res->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseMissing('lesson_discussions', ['id' => $discussion->id]);
        $this->assertDatabaseCount('lesson_discussion_messages', 0);

        // Test Instructor can also delete a discussion
        $this->actingAs($this->student)
            ->postJson(route('student.lessons.discussions.send', $this->lesson), [
                'message' => 'سؤال آخر سيحذفه المدرس',
            ]);

        $discussion2 = LessonDiscussion::first();
        $this->assertNotNull($discussion2);

        $instructorDelete = $this->actingAs($this->instructor)
            ->deleteJson(route('instructor.discussions.destroy', $discussion2));

        $instructorDelete->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseMissing('lesson_discussions', ['id' => $discussion2->id]);
    }
}
