<?php

use App\Models\User;
use App\Models\Role;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ExamAttempt;
use App\Models\StudentAnswer;
use App\Models\CourseEnrollment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');

    // Create roles
    Role::firstOrCreate(['id' => 1], ['name' => 'admin', 'slug' => 'admin']);
    Role::firstOrCreate(['id' => 2], ['name' => 'instructor', 'slug' => 'instructor']);
    Role::firstOrCreate(['id' => 3], ['name' => 'student', 'slug' => 'student']);

    $this->instructor = User::factory()->create([
        'role' => 'instructor',
        'role_id' => 2
    ]);

    $this->student = User::factory()->create([
        'role' => 'student',
        'role_id' => 3
    ]);

    $this->course = Course::factory()->create([
        'instructor_id' => $this->instructor->id
    ]);

    CourseEnrollment::create([
        'user_id' => $this->student->id,
        'course_id' => $this->course->id,
        'status' => 'active'
    ]);
});

test('teacher can upload question image successfully', function () {
    $file = UploadedFile::fake()->image('question_diagram.png', 600, 400);

    $response = $this->actingAs($this->instructor)
        ->postJson(route('instructor.exams.upload-question-image'), [
            'image' => $file
        ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true
        ]);

    $data = $response->json();
    expect($data['image_path'])->not->toBeEmpty();
    expect($data['image_url'])->toContain('/storage/question_images/');

    Storage::disk('public')->assertExists($data['image_path']);
});

test('guest or student cannot upload question image', function () {
    $file = UploadedFile::fake()->image('diagram.png');

    // Guest
    $this->postJson(route('instructor.exams.upload-question-image'), ['image' => $file])
        ->assertStatus(401);

    // Student
    $this->actingAs($this->student)
        ->postJson(route('instructor.exams.upload-question-image'), ['image' => $file])
        ->assertStatus(403);
});

test('can save exam with image on MCQ, True/False, and Essay questions', function () {
    $mcqImage = UploadedFile::fake()->image('mcq.png');
    $tfImage = UploadedFile::fake()->image('tf.png');
    $essayImage = UploadedFile::fake()->image('essay.png');

    $mcqPath = $mcqImage->store('question_images', 'public');
    $tfPath = $tfImage->store('question_images', 'public');
    $essayPath = $essayImage->store('question_images', 'public');

    $payload = [
        'title' => 'اختبار به صور توضيحية',
        'description' => 'وصف الاختبار',
        'duration_minutes' => 30,
        'pass_percentage' => 50,
        'max_attempts' => 1,
        'is_published' => 1,
        'show_answers_mode' => 'immediately',
        'questions' => [
            [
                'question_text' => 'ما هو الشكل الموضح في الصورة أدناه؟',
                'image_path' => $mcqPath,
                'question_type' => 'mcq',
                'marks' => 2,
                'options' => [
                    ['option_text' => 'دائرة', 'is_correct' => 1],
                    ['option_text' => 'مربع', 'is_correct' => 0]
                ]
            ],
            [
                'question_text' => 'الصورة المرفقة تمثل خلية نباتية؟',
                'image_path' => $tfPath,
                'question_type' => 'true_false',
                'tf_correct' => 'true',
                'marks' => 1
            ],
            [
                'question_text' => 'اشرح الدائرة الكهربائية الموضحة في الصورة بالتفصيل',
                'image_path' => $essayPath,
                'question_type' => 'essay',
                'essay_submission_type' => 'both',
                'marks' => 5
            ]
        ]
    ];

    $response = $this->actingAs($this->instructor)
        ->postJson(route('instructor.courses.exams.store', $this->course), $payload);

    $response->assertStatus(200)
        ->assertJson(['success' => true]);

    $exam = Exam::where('title', 'اختبار به صور توضيحية')->first();
    expect($exam)->not->toBeNull();

    $questions = $exam->questions()->orderBy('sort_order')->get();
    expect($questions)->toHaveCount(3);

    expect($questions[0]->image_path)->toBe($mcqPath);
    expect($questions[0]->image_url)->toContain($mcqPath);

    expect($questions[1]->image_path)->toBe($tfPath);
    expect($questions[1]->image_url)->toContain($tfPath);

    expect($questions[2]->image_path)->toBe($essayPath);
    expect($questions[2]->image_url)->toContain($essayPath);
});

test('student sees question image in exam runner and review screens', function () {
    $file = UploadedFile::fake()->image('diagram.png');
    $path = $file->store('question_images', 'public');

    $exam = Exam::create([
        'course_id' => $this->course->id,
        'title' => 'اختبار تجريبي',
        'duration_minutes' => 45,
        'pass_percentage' => 50,
        'total_marks' => 5,
        'max_attempts' => 1,
        'is_published' => true,
        'show_answers_mode' => 'immediately'
    ]);

    $question = Question::create([
        'exam_id' => $exam->id,
        'question_text' => 'انظر إلى الصورة وأجب',
        'image_path' => $path,
        'question_type' => 'mcq',
        'marks' => 5,
        'sort_order' => 0
    ]);

    $opt1 = QuestionOption::create([
        'question_id' => $question->id,
        'option_text' => 'الخيار أ',
        'is_correct' => true
    ]);

    // Start attempt
    $attempt = ExamAttempt::create([
        'exam_id' => $exam->id,
        'student_id' => $this->student->id,
        'started_at' => now(),
        'status' => 'in_progress'
    ]);

    // Check runner screen
    $runnerResponse = $this->actingAs($this->student)
        ->get(route('student.exams.runner', $attempt));

    $runnerResponse->assertStatus(200);
    // Path might be slash-escaped in JSON script tag
    expect($runnerResponse->getContent())->toContain(basename($path));

    // Complete attempt
    $attempt->update([
        'status' => 'completed',
        'submitted_at' => now(),
        'score' => 5,
        'percentage' => 100
    ]);

    StudentAnswer::create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'selected_option_id' => $opt1->id,
        'is_graded' => true,
        'score_obtained' => 5
    ]);

    // Check review screen
    $reviewResponse = $this->actingAs($this->student)
        ->get(route('student.exams.review', $attempt));

    $reviewResponse->assertStatus(200)
        ->assertSee($path);
});

test('teacher can see question image in essay grading view and review attempt view', function () {
    $file = UploadedFile::fake()->image('essay_diagram.png');
    $path = $file->store('question_images', 'public');

    $exam = Exam::create([
        'course_id' => $this->course->id,
        'title' => 'اختبار مقالي مصور',
        'duration_minutes' => 60,
        'pass_percentage' => 50,
        'total_marks' => 10,
        'max_attempts' => 1,
        'is_published' => true,
        'show_answers_mode' => 'immediately'
    ]);

    $question = Question::create([
        'exam_id' => $exam->id,
        'question_text' => 'حلل المنحنى البياني الموضح بالصورة',
        'image_path' => $path,
        'question_type' => 'essay',
        'essay_submission_type' => 'text_only',
        'marks' => 10,
        'sort_order' => 0
    ]);

    $attempt = ExamAttempt::create([
        'exam_id' => $exam->id,
        'student_id' => $this->student->id,
        'started_at' => now(),
        'submitted_at' => now(),
        'status' => 'completed',
        'grading_status' => 'pending_teacher_grade'
    ]);

    StudentAnswer::create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'student_text' => 'هذا المنحنى يمثل دالة تربيعية...',
        'is_graded' => false
    ]);

    // Check grade attempt view
    $gradeResponse = $this->actingAs($this->instructor)
        ->get(route('instructor.exam-attempts.grade', $attempt));

    $gradeResponse->assertStatus(200)
        ->assertSee($path);

    // Check review attempt view
    $reviewResponse = $this->actingAs($this->instructor)
        ->get(route('instructor.exam-attempts.review', $attempt));

    $reviewResponse->assertStatus(200)
        ->assertSee($path);
});

test('teacher can upload multiple question images at once', function () {
    $files = [
        UploadedFile::fake()->image('diagram1.png', 400, 300),
        UploadedFile::fake()->image('diagram2.png', 400, 300),
    ];

    $response = $this->actingAs($this->instructor)
        ->postJson(route('instructor.exams.upload-question-image'), [
            'images' => $files
        ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true
        ]);

    $data = $response->json();
    expect($data['images'])->toHaveCount(2);
    expect($data['images'][0]['path'])->not->toBeEmpty();
    expect($data['images'][1]['path'])->not->toBeEmpty();

    Storage::disk('public')->assertExists($data['images'][0]['path']);
    Storage::disk('public')->assertExists($data['images'][1]['path']);
});

test('can store and display multiple images on a single question', function () {
    $file1 = UploadedFile::fake()->image('part_a.png');
    $file2 = UploadedFile::fake()->image('part_b.png');
    $path1 = $file1->store('question_images', 'public');
    $path2 = $file2->store('question_images', 'public');

    $payload = [
        'title' => 'اختبار سؤال متعدد الصور',
        'duration_minutes' => 30,
        'pass_percentage' => 50,
        'max_attempts' => 1,
        'is_published' => 1,
        'show_answers_mode' => 'immediately',
        'questions' => [
            [
                'question_text' => 'انظر إلى الصورتين أدناه',
                'images' => [$path1, $path2],
                'question_type' => 'mcq',
                'marks' => 2,
                'options' => [
                    ['option_text' => 'خيار 1', 'is_correct' => 1],
                    ['option_text' => 'خيار 2', 'is_correct' => 0]
                ]
            ]
        ]
    ];

    $this->actingAs($this->instructor)
        ->postJson(route('instructor.courses.exams.store', $this->course), $payload)
        ->assertStatus(200);

    $exam = Exam::where('title', 'اختبار سؤال متعدد الصور')->first();
    $q = $exam->questions->first();

    expect($q->image_paths)->toHaveCount(2);
    expect($q->image_paths)->toContain($path1);
    expect($q->image_paths)->toContain($path2);
    expect($q->image_urls)->toHaveCount(2);

    // Edit view contains both images
    $editResponse = $this->actingAs($this->instructor)
        ->get(route('instructor.exams.edit', $exam));
    $editResponse->assertStatus(200)
        ->assertSee($path1)
        ->assertSee($path2);
});

test('deleting an exam deletes all associated question images from storage', function () {
    $file1 = UploadedFile::fake()->image('q1.png');
    $file2 = UploadedFile::fake()->image('q2.png');
    $path1 = $file1->store('question_images', 'public');
    $path2 = $file2->store('question_images', 'public');

    Storage::disk('public')->assertExists($path1);
    Storage::disk('public')->assertExists($path2);

    $exam = Exam::create([
        'course_id' => $this->course->id,
        'title' => 'اختبار للحذف',
        'duration_minutes' => 30,
        'pass_percentage' => 50,
        'total_marks' => 10,
        'max_attempts' => 1,
        'is_published' => true,
        'show_answers_mode' => 'immediately'
    ]);

    Question::create([
        'exam_id' => $exam->id,
        'question_text' => 'سؤال متعدد الصور',
        'image_path' => json_encode([$path1, $path2]),
        'question_type' => 'mcq',
        'marks' => 10,
        'sort_order' => 0
    ]);

    // Delete exam via controller destroy route
    $this->actingAs($this->instructor)
        ->delete(route('instructor.exams.destroy', $exam))
        ->assertRedirect();

    // Verify images were removed from storage
    Storage::disk('public')->assertMissing($path1);
    Storage::disk('public')->assertMissing($path2);
});
