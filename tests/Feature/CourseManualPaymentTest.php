<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\LessonPayment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseManualPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Seed roles if necessary
        Role::firstOrCreate(['id' => 1], ['name' => 'admin', 'slug' => 'admin']);
        Role::firstOrCreate(['id' => 2], ['name' => 'instructor', 'slug' => 'instructor']);
        Role::firstOrCreate(['id' => 3], ['name' => 'student', 'slug' => 'student']);
    }

    public function test_student_can_view_course_manual_payment_page()
    {
        $instructor = User::factory()->create(['role' => 'instructor', 'role_id' => 2]);
        $student = User::factory()->create(['role_id' => 3]);
        $course = Course::factory()->create([
            'instructor_id' => $instructor->id,
            'price' => 100,
            'discount_price' => 60,
        ]);

        $response = $this->actingAs($student)->get(route('student.courses.pay.create', $course));
        $response->assertStatus(200);
        $response->assertSee('شراء الكورس كاملاً');
        $response->assertSee($course->title);
    }

    public function test_student_can_submit_course_manual_payment_with_receipt()
    {
        Storage::fake('permanent');

        $instructor = User::factory()->create(['role' => 'instructor', 'role_id' => 2]);
        $student = User::factory()->create(['role_id' => 3]);
        $course = Course::factory()->create([
            'instructor_id' => $instructor->id,
            'price' => 100,
            'discount_price' => 60,
        ]);

        $file = UploadedFile::fake()->image('receipt.jpg');

        $response = $this->actingAs($student)->post(route('student.courses.pay.store', $course), [
            'payment_option' => 'manual',
            'attachment' => $file,
            'notes' => 'تحويل عبر فودافون كاش من رقم 01012345678',
        ]);

        $response->assertRedirect(route('student.courses.show', $course));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('lesson_payments', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'is_full_course' => true,
            'total_cost' => 60,
            'notes' => 'تحويل عبر فودافون كاش من رقم 01012345678',
            'status' => 0,
        ]);

        // Student visits course page and sees pending state
        $pageResponse = $this->actingAs($student)->get(route('student.courses.show', $course));
        $pageResponse->assertSee('طلب التحاقك قيد المراجعة');
    }

    public function test_instructor_can_approve_course_manual_payment_and_enroll_student()
    {
        Storage::fake('permanent');

        $instructor = User::factory()->create(['role' => 'instructor', 'role_id' => 2]);
        $student = User::factory()->create(['role_id' => 3]);
        $course = Course::factory()->create([
            'instructor_id' => $instructor->id,
            'price' => 100,
            'discount_price' => 60,
        ]);

        $payment = LessonPayment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'is_full_course' => true,
            'total_cost' => 60,
            'attachment_path' => 'lesson-payments/receipt.jpg',
            'status' => 0,
        ]);

        // Instructor views the payment
        $showResponse = $this->actingAs($instructor)->get(route('instructor.lesson-payments.show', $payment));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('شراء الكورس كاملاً');

        // Instructor approves the payment
        $approveResponse = $this->actingAs($instructor)->post(route('instructor.lesson-payments.status', $payment), [
            'status' => 1,
        ]);

        $approveResponse->assertSessionHas('success');

        $payment->refresh();
        $this->assertEquals(1, $payment->status);

        // CourseEnrollment is created
        $this->assertDatabaseHas('course_enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);

        // Student now has access
        $pageResponse = $this->actingAs($student)->get(route('student.courses.show', $course));
        $pageResponse->assertSee('أنت مسجل في هذا الكورس');

        // Test rejecting removes enrollment
        $rejectResponse = $this->actingAs($instructor)->post(route('instructor.lesson-payments.status', $payment), [
            'status' => 2,
        ]);
        $rejectResponse->assertSessionHas('success');
        $this->assertDatabaseMissing('course_enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_enrolled_student_is_redirected_away_from_payment_page()
    {
        $instructor = User::factory()->create(['role' => 'instructor', 'role_id' => 2]);
        $student = User::factory()->create(['role' => 'student', 'role_id' => 3]);
        $course = Course::factory()->create([
            'instructor_id' => $instructor->id,
            'price' => 100,
        ]);

        CourseEnrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'enrolled_at' => now(),
            'progress' => 0,
        ]);

        $response = $this->actingAs($student)->get(route('student.courses.pay.create', $course));
        $response->assertRedirect(route('student.courses.show', $course));
        $response->assertSessionHas('info');
    }

    public function test_admin_can_approve_course_manual_payment()
    {
        $admin = User::factory()->create(['role' => 'admin', 'role_id' => 1]);
        $instructor = User::factory()->create(['role' => 'instructor', 'role_id' => 2]);
        $student = User::factory()->create(['role' => 'student', 'role_id' => 3]);
        $course = Course::factory()->create([
            'instructor_id' => $instructor->id,
            'price' => 100,
        ]);

        $payment = LessonPayment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'is_full_course' => true,
            'total_cost' => 100,
            'attachment_path' => 'lesson-payments/receipt.jpg',
            'status' => 0,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.lesson-payments.status', $payment), [
            'status' => 1,
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('course_enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }
}
