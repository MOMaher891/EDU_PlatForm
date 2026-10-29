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
}
