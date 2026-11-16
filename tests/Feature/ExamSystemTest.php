<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Lesson;
use App\Models\Exam;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ExamAttempt;
use App\Models\StudentAnswer;
use App\Models\LessonStudentException;
use App\Services\SectionAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamSystemTest extends TestCase
{
    use RefreshDatabase;

    protected $sectionAccessService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sectionAccessService = app(SectionAccessService::class);
    }

    /**
     * Test that a lesson is locked if a mandatory prerequisite exam is not passed.
     */
    public function test_lesson_prerequisite_lock()
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::factory()->create();
        
        // Enroll student in course
        $student->enrollments()->create([
            'course_id' => $course->id,
            'enrolled_at' => now(),
            'progress' => 0
        ]);

        $section = CourseSection::factory()->create(['course_id' => $course->id]);

        // Create exam A
        $exam = Exam::create([
            'course_id' => $course->id,
            'title' => 'اختبار قبلي',
            'duration_minutes' => 30,
            'pass_percentage' => 60,
            'total_marks' => 10,
            'max_attempts' => 2,
            'is_published' => true,
        ]);

        // Create lesson that requires passing exam A with 60%
        $lesson = Lesson::create([
            'section_id' => $section->id,
            'course_id' => $course->id,
            'title' => 'الدرس المشروط',
            'file_type' => 'video',
            'prerequisite_exam_id' => $exam->id,
            'required_pass_percentage' => 60,
            'is_prerequisite_mandatory' => true,
            'is_active' => true,
        ]);

        // Verify that lesson is locked for student (fails prerequisite checks)
        $this->assertFalse($lesson->isAccessibleBy($student));
        
        // Verify that hasLessonAccess also returns false
        $this->assertFalse($this->sectionAccessService->hasLessonAccess($student, $lesson->id));
    }

    /**
     * Test that a lesson unlocks when the student passes the prerequisite exam.
     */
    public function test_lesson_prerequisite_unlock()
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::factory()->create();
        
        // Enroll student in course
        $student->enrollments()->create([
            'course_id' => $course->id,
            'enrolled_at' => now(),
            'progress' => 0
        ]);

        $section = CourseSection::factory()->create(['course_id' => $course->id]);

        $exam = Exam::create([
            'course_id' => $course->id,
            'title' => 'اختبار قبلي',
            'duration_minutes' => 30,
            'pass_percentage' => 60,
            'total_marks' => 10,
            'max_attempts' => 2,
            'is_published' => true,
        ]);

        $lesson = Lesson::create([
            'section_id' => $section->id,
            'course_id' => $course->id,
            'title' => 'الدرس المشروط',
            'file_type' => 'video',
            'prerequisite_exam_id' => $exam->id,
            'required_pass_percentage' => 60,
            'is_prerequisite_mandatory' => true,
            'is_active' => true,
        ]);

        // Verify locked
        $this->assertFalse($lesson->isAccessibleBy($student));

        // Create a passing exam attempt (70%)
        ExamAttempt::create([
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'started_at' => now()->subMinutes(10),
            'submitted_at' => now(),
            'status' => 'completed',
            'grading_status' => 'auto_graded',
            'score' => 7.00,
            'percentage' => 70.00
        ]);

        // Verify unlocked!
        $this->assertTrue($lesson->isAccessibleBy($student));
        $this->assertTrue($this->sectionAccessService->hasLessonAccess($student, $lesson->id));
    }

    /**
     * Test that a lesson unlocks if a manual exception is granted by the instructor.
     */
    public function test_lesson_prerequisite_exception()
    {
        $student = User::factory()->create(['role' => 'student']);
        $instructor = User::factory()->create(['role' => 'instructor']);
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        
        $student->enrollments()->create([
            'course_id' => $course->id,
            'enrolled_at' => now(),
            'progress' => 0
        ]);

        $section = CourseSection::factory()->create(['course_id' => $course->id]);

        $exam = Exam::create([
            'course_id' => $course->id,
            'title' => 'اختبار قبلي',
            'duration_minutes' => 30,
            'pass_percentage' => 60,
            'total_marks' => 10,
            'max_attempts' => 2,
            'is_published' => true,
        ]);

        $lesson = Lesson::create([
            'section_id' => $section->id,
            'course_id' => $course->id,
            'title' => 'الدرس المشروط',
            'file_type' => 'video',
            'prerequisite_exam_id' => $exam->id,
            'required_pass_percentage' => 60,
            'is_prerequisite_mandatory' => true,
            'is_active' => true,
        ]);

        $this->assertFalse($lesson->isAccessibleBy($student));

        // Grant exception
        LessonStudentException::create([
            'lesson_id' => $lesson->id,
            'student_id' => $student->id,
            'granted_by' => $instructor->id
        ]);

        // Verify unlocked due to manual bypass
        $this->assertTrue($lesson->isAccessibleBy($student));
    }

    /**
     * Test MCQ auto-grading and score computations.
     */
    public function test_exam_auto_grading()
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::factory()->create();
        
        $student->enrollments()->create([
            'course_id' => $course->id,
            'enrolled_at' => now(),
            'progress' => 0
        ]);

        $exam = Exam::create([
            'course_id' => $course->id,
            'title' => 'امتحان برمجة',
            'duration_minutes' => 20,
            'pass_percentage' => 50,
            'total_marks' => 10.00,
            'max_attempts' => 1,
            'is_published' => true,
        ]);

        // Create Question 1 (MCQ - 5 marks)
        $q1 = Question::create([
            'exam_id' => $exam->id,
            'question_text' => 'ما هو لون السماء؟',
            'question_type' => 'mcq',
            'marks' => 5.00,
        ]);

        $opt1 = QuestionOption::create(['question_id' => $q1->id, 'option_text' => 'أزرق', 'is_correct' => true]);
        $opt2 = QuestionOption::create(['question_id' => $q1->id, 'option_text' => 'أحمر', 'is_correct' => false]);

        // Create Question 2 (T/F - 5 marks)
        $q2 = Question::create([
            'exam_id' => $exam->id,
            'question_text' => 'الأرض مسطحة',
            'question_type' => 'true_false',
            'marks' => 5.00,
        ]);

        $opt3 = QuestionOption::create(['question_id' => $q2->id, 'option_text' => 'صح', 'is_correct' => false]);
        $opt4 = QuestionOption::create(['question_id' => $q2->id, 'option_text' => 'خطأ', 'is_correct' => true]);

        // Create Attempt
        $attempt = ExamAttempt::create([
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'started_at' => now(),
            'status' => 'in_progress',
        ]);

        // Save student answers: Q1 correct, Q2 incorrect
        StudentAnswer::create([
            'attempt_id' => $attempt->id,
            'question_id' => $q1->id,
            'selected_option_id' => $opt1->id,
        ]);

        StudentAnswer::create([
            'attempt_id' => $attempt->id,
            'question_id' => $q2->id,
            'selected_option_id' => $opt3->id, // incorrect
        ]);

        // Submit via controller action (we can call the public submitAttempt method of StudentExamController indirectly or mock submit request)
        $this->actingAs($student);
        $response = $this->post(route('student.attempts.submit', $attempt));

        // Refresh attempt from DB
        $attempt->refresh();

        // Verify status and score: score should be 5.00 (only Q1 correct), percentage = 50.00%
        $this->assertEquals('completed', $attempt->status);
        $this->assertEquals('auto_graded', $attempt->grading_status);
        $this->assertEquals(5.00, $attempt->score);
        $this->assertEquals(50.00, $attempt->percentage);
    }

    /**
     * Test fullscreen lockdown and strike counter force submit.
     */
    public function test_exam_lockdown_violation_force_submit()
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::factory()->create();
        
        $exam = Exam::create([
            'course_id' => $course->id,
            'title' => 'امتحان مؤمن',
            'duration_minutes' => 30,
            'pass_percentage' => 50,
            'total_marks' => 10.00,
            'max_attempts' => 1,
            'is_published' => true,
        ]);

        $attempt = ExamAttempt::create([
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'started_at' => now(),
            'status' => 'in_progress',
            'violation_count' => 3, // Already has 3 violations
        ]);

        $this->actingAs($student);
        
        // Send a 4th violation request via AJAX
        $response = $this->postJson(route('student.attempts.violation', $attempt), [
            'type' => 'focus_lost'
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'force_submitted' => true
        ]);

        $attempt->refresh();
        $this->assertEquals('completed', $attempt->status);
        $this->assertEquals(4, $attempt->violation_count);
    }

    /**
     * Test automatic lesson creation, prerequisite linking, updates, and deletion cascade.
     */
    public function test_exam_auto_lesson_creation_and_prerequisite_linking()
    {
        $instructor = User::factory()->create(['role' => 'instructor']);
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $section = CourseSection::factory()->create(['course_id' => $course->id]);

        // Create some lessons
        $lesson1 = Lesson::create([
            'section_id' => $section->id,
            'course_id' => $course->id,
            'title' => 'الدرس الاول',
            'file_type' => 'video',
            'order_index' => 1,
            'is_active' => true,
        ]);

        $lesson2 = Lesson::create([
            'section_id' => $section->id,
            'course_id' => $course->id,
            'title' => 'الدرس الثاني',
            'file_type' => 'video',
            'order_index' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($instructor);

        // 1. Create Exam with dependent_lesson_id = $lesson2->id
        $response = $this->postJson(route('instructor.courses.exams.store', $course), [
            'title' => 'اختبار الدرس الاول',
            'description' => 'وصف الاختبار',
            'duration_minutes' => 20,
            'pass_percentage' => 70,
            'max_attempts' => 1,
            'is_published' => 1,
            'show_answers_mode' => 'immediately',
            'dependent_lesson_id' => $lesson2->id,
            'questions' => [
                [
                    'question_text' => 'السؤال الأول',
                    'question_type' => 'true_false',
                    'tf_correct' => 'true',
                    'marks' => 5,
                ]
            ]
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // Verify that exam was created
        $exam = Exam::where('title', 'اختبار الدرس الاول')->first();
        $this->assertNotNull($exam);

        // Verify that quiz lesson was created
        $quizLesson = Lesson::where('exam_id', $exam->id)->first();
        $this->assertNotNull($quizLesson);
        $this->assertEquals('quiz', $quizLesson->file_type);
        $this->assertEquals('اختبار الدرس الاول', $quizLesson->title);
        
        // Verify order index (quiz lesson should be placed before lesson2, shifting lesson2)
        $lesson2->refresh();
        $this->assertEquals(3, $lesson2->order_index); // lesson2 shifted from 2 to 3
        $this->assertEquals(2, $quizLesson->order_index); // quiz lesson occupies 2

        // Verify prerequisite link
        $this->assertEquals($exam->id, $lesson2->prerequisite_exam_id);
        $this->assertEquals(70, $lesson2->required_pass_percentage);
        $this->assertTrue($lesson2->is_prerequisite_mandatory);

        // 2. Update Exam - Change title and shift dependent lesson to lesson1
        $response = $this->putJson(route('instructor.exams.update', $exam), [
            'title' => 'اختبار الدرس الاول المحدث',
            'description' => 'وصف الاختبار',
            'duration_minutes' => 20,
            'pass_percentage' => 80,
            'max_attempts' => 1,
            'is_published' => 1,
            'show_answers_mode' => 'immediately',
            'dependent_lesson_id' => $lesson1->id,
            'questions' => [
                [
                    'question_text' => 'السؤال الأول المحدث',
                    'question_type' => 'true_false',
                    'tf_correct' => 'true',
                    'marks' => 5,
                ]
            ]
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // Verify old prerequisite link was cleared
        $lesson2->refresh();
        $this->assertNull($lesson2->prerequisite_exam_id);

        // Verify new prerequisite link was set
        $lesson1->refresh();
        $this->assertEquals($exam->id, $lesson1->prerequisite_exam_id);
        $this->assertEquals(80, $lesson1->required_pass_percentage);

        // Verify quiz lesson title updated and moved
        $quizLesson->refresh();
        $this->assertEquals('اختبار الدرس الاول المحدث', $quizLesson->title);

        // 3. Delete Exam
        $response = $this->delete(route('instructor.exams.destroy', $exam));
        $response->assertRedirect(route('instructor.courses.exams.index', $course));

        // Verify quiz lesson deleted
        $this->assertNull(Lesson::find($quizLesson->id));

        // Verify prerequisite cleared
        $lesson1->refresh();
        $this->assertNull($lesson1->prerequisite_exam_id);
    }

    /**
     * Test exam availability without start and end dates (available forever).
     */
    public function test_exam_without_dates_is_always_available()
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::factory()->create();

        $student->enrollments()->create([
            'course_id' => $course->id,
            'enrolled_at' => now(),
            'progress' => 0
        ]);

        $exam = Exam::create([
            'course_id' => $course->id,
            'title' => 'اختبار متاح طول العمر',
            'duration_minutes' => 30,
            'pass_percentage' => 50,
            'total_marks' => 10,
            'max_attempts' => 2,
            'is_published' => true,
            'start_time' => null,
            'end_time' => null,
        ]);

        $this->assertTrue($exam->isAlwaysAvailable());
        $this->assertTrue($exam->isAvailable());

        // Student can access take page
        $this->actingAs($student);
        $response = $this->get(route('student.exams.take', $exam));
        $response->assertStatus(200);

        // Student can start exam
        $response = $this->post(route('student.exams.start', $exam));
        $response->assertRedirect();
        $this->assertDatabaseHas('exam_attempts', [
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'status' => 'in_progress',
        ]);
    }

    /**
     * Test that student cannot access or take exam without paying/enrolling in the course.
     */
    public function test_unpaid_student_cannot_access_exam()
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::factory()->create(['price' => 500]);

        $exam = Exam::create([
            'course_id' => $course->id,
            'title' => 'اختبار نهائي للمشتركين فقط',
            'duration_minutes' => 30,
            'pass_percentage' => 50,
            'total_marks' => 10,
            'max_attempts' => 2,
            'is_published' => true,
        ]);

        $this->actingAs($student);

        // Cannot access take page without paying/enrolling
        $response = $this->get(route('student.exams.take', $exam));
        $response->assertRedirect(route('student.courses.show', $course));
        $response->assertSessionHas('error');

        // Cannot start attempt without paying/enrolling
        $startResponse = $this->post(route('student.exams.start', $exam));
        $startResponse->assertRedirect(route('student.courses.show', $course));
        $startResponse->assertSessionHas('error');

        $this->assertDatabaseMissing('exam_attempts', [
            'exam_id' => $exam->id,
            'student_id' => $student->id
        ]);
    }

    /**
     * Test course show page renders exams tab and lists exams.
     */
    public function test_course_show_page_renders_exams_tab()
    {
        $course = Course::factory()->create();

        $exam = Exam::create([
            'course_id' => $course->id,
            'title' => 'اختبار شامل معلن',
            'duration_minutes' => 45,
            'pass_percentage' => 70,
            'total_marks' => 20,
            'max_attempts' => 3,
            'is_published' => true,
        ]);

        $response = $this->get(route('student.courses.show', $course));
        $response->assertStatus(200);
        $response->assertSee('الاختبارات');
        $response->assertSee('اختبار شامل معلن');
    }
}
