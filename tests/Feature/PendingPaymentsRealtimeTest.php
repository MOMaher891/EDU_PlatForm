<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\LessonPayment;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PendingPaymentsRealtimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_poll_pending_payments_count_json()
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $student = User::factory()->create([
            'role' => 'student',
        ]);

        $course = Course::factory()->create();

        // Create 2 pending lesson payments
        LessonPayment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'is_full_course' => true,
            'total_cost' => 150.00,
            'attachment_path' => 'receipts/receipt1.jpg',
            'status' => 0, // Pending
        ]);

        LessonPayment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'is_full_course' => true,
            'total_cost' => 200.00,
            'attachment_path' => 'receipts/receipt2.jpg',
            'status' => 0, // Pending
        ]);

        // Create 1 completed lesson payment (should not count)
        LessonPayment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'is_full_course' => true,
            'total_cost' => 100.00,
            'attachment_path' => 'receipts/receipt3.jpg',
            'status' => 1, // Completed
        ]);

        $response = $this->actingAs($admin)
            ->getJson(route('payments.pending-count'));

        $response->assertOk()
            ->assertJson([
                'count' => 2,
                'formatted' => '2',
            ]);

        // Also test admin prefix route
        $adminRouteResponse = $this->actingAs($admin)
            ->getJson(route('admin.lesson-payments.pending-count'));

        $adminRouteResponse->assertOk()
            ->assertJson([
                'count' => 2,
                'formatted' => '2',
            ]);
    }

    public function test_admin_dashboard_displays_pending_payments_badge()
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $student = User::factory()->create([
            'role' => 'student',
        ]);

        $course = Course::factory()->create();

        LessonPayment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'is_full_course' => true,
            'total_cost' => 300.00,
            'attachment_path' => 'receipts/test.jpg',
            'status' => 0, // Pending
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('quickActionPaymentsBadge')
            ->assertSee('pending-payments-pill');
    }
}
