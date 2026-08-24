<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Payment;
use App\Models\Order;
use App\Models\LessonPayment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\LessonProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportsTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;
    protected $student;

    protected function setUp(): void
    {
        parent::setUp();

        // Create standard roles / test users
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->student = User::factory()->create(['role' => 'student']);
    }

    /** @test */
    public function guests_are_redirected_to_login()
    {
        $response = $this->get(route('admin.reports.index'));
        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function students_receive_forbidden_status()
    {
        $response = $this->actingAs($this->student)->get(route('admin.reports.index'));
        $response->assertStatus(403);
    }

    /** @test */
    public function admins_can_access_reports_page_successfully()
    {
        // Seed some mock data to verify calculation flow
        $course = Course::factory()->create();
        
        // 1. Payment
        Payment::create([
            'user_id' => $this->student->id,
            'course_id' => $course->id,
            'amount' => 100.00,
            'currency' => 'USD',
            'payment_method' => 'stripe',
            'payment_id' => 'PAY-TEST-123',
            'status' => 'completed'
        ]);

        // 2. Order
        Order::create([
            'user_id' => $this->student->id,
            'order_number' => 'ORD-123',
            'total_amount' => 150.00,
            'currency' => 'USD',
            'status' => 'PAID',
            'payable_type' => Course::class,
            'payable_id' => $course->id
        ]);

        // 3. LessonPayment
        LessonPayment::create([
            'student_id' => $this->student->id,
            'course_id' => $course->id,
            'lessons_ids' => '1,2',
            'folders_ids' => '',
            'total_cost' => 50.00,
            'attachment_path' => 'gateway:online',
            'status' => 1 // approved
        ]);

        // 4. Enrollments
        CourseEnrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $course->id
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reports.index'));
        
        $response->assertStatus(200);
        $response->assertViewIs('admin.reports.index');
        
        // Assert view has all the calculated arrays and variables
        $response->assertViewHas('monthlyRevenueData');
        $response->assertViewHas('monthlyRegistrationsData');
        $response->assertViewHas('topCoursesStats');
        $response->assertViewHas('userStats');
        $response->assertViewHas('stats');
        $response->assertViewHas('categoryStats');
        $response->assertViewHas('paymentMethodsBreakdown');
        $response->assertViewHas('examsStats');
        $response->assertViewHas('studentProgressStats');
        
        // Assert correct stats calculations
        $stats = $response->viewData('stats');
        $this->assertEquals(300.00, $stats['total_revenue']); // 100 payment + 150 order + 50 lesson payment
    }

    /** @test */
    public function admins_can_filter_reports_by_timeframe()
    {
        $responseToday = $this->actingAs($this->admin)->get(route('admin.reports.index', ['period' => 'today']));
        $responseToday->assertStatus(200);

        $responseYear = $this->actingAs($this->admin)->get(route('admin.reports.index', ['period' => 'this_year']));
        $responseYear->assertStatus(200);

        $responseCustom = $this->actingAs($this->admin)->get(route('admin.reports.index', [
            'period' => 'custom',
            'start_date' => now()->subDays(5)->format('Y-m-d'),
            'end_date' => now()->format('Y-m-d')
        ]));
        $responseCustom->assertStatus(200);
    }
}
