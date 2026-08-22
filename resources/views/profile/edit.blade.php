@extends('layouts.app')

@section('title', 'الملف الشخصي')

@section('content')
<div class="profile-page-wrapper">
    <!-- Header Banner -->
    <div class="dashboard-header py-5 text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); mb-4">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8" data-aos="fade-right">
                    <h1 class="display-5 fw-bold mb-2">الملف الشخصي</h1>
                    <p class="lead mb-0">إدارة معلومات حسابك الشخصي وإعدادات الأمان</p>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-5">
        @php
            $user = auth()->user();
        @endphp

        <!-- Student Statistics (Only for Students) -->
        @if($user->isStudent())
            @php
                $enrolledCourses = $user->enrollments()->with('course')->get();
                $enrolledCourseIds = $enrolledCourses->pluck('course_id')->toArray();

                $paidCourseIds = \App\Models\LessonPayment::where('student_id', $user->id)
                    ->where('status', 1)
                    ->pluck('course_id')
                    ->unique()
                    ->toArray();

                $sectionCourseIds = \App\Models\StudentSectionAccess::where('user_id', $user->id)
                    ->where('is_active', true)
                    ->pluck('course_id')
                    ->unique()
                    ->toArray();

                $partialCourseIds = array_unique(array_merge($paidCourseIds, $sectionCourseIds));
                $partialCourseIds = array_diff($partialCourseIds, $enrolledCourseIds);

                if (!empty($partialCourseIds)) {
                    $partialCourses = \App\Models\Course::whereIn('id', $partialCourseIds)->get();

                    foreach ($partialCourses as $course) {
                        $totalLessons = \App\Models\Lesson::where('course_id', $course->id)->count();
                        if ($totalLessons > 0) {
                            $completedLessons = $user->lessonProgress()
                                ->where('course_id', $course->id)
                                ->where('is_completed', true)
                                ->count();
                            $progress = round(($completedLessons / $totalLessons) * 100, 2);
                        } else {
                            $progress = 0;
                        }

                        $virtualEnrollment = new \Illuminate\Support\Fluent([
                            'course_id' => $course->id,
                            'course' => $course,
                            'progress' => $progress,
                        ]);

                        $enrolledCourses->push($virtualEnrollment);
                    }
                }

                $completedCourses = $enrolledCourses->where('progress', '>=', 100);
                $totalHours = $enrolledCourses->sum(function($enrollment) {
                    return $enrollment->course->duration_hours ?? 0;
                });
            @endphp
            
            <div class="row g-4 mb-5">
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="stat-card card border-0 shadow-sm h-100">
                        <div class="card-body p-4 text-center">
                            <div class="stat-icon bg-primary bg-opacity-10 rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                                <i class="fas fa-book fa-2x text-primary"></i>
                            </div>
                            <h3 class="fw-bold mb-1 counter" data-target="{{ $enrolledCourses->count() }}">0</h3>
                            <p class="text-muted mb-0">الكورسات المسجلة</p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="stat-card card border-0 shadow-sm h-100">
                        <div class="card-body p-4 text-center">
                            <div class="stat-icon bg-success bg-opacity-10 rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                                <i class="fas fa-check-circle fa-2x text-success"></i>
                            </div>
                            <h3 class="fw-bold mb-1 counter" data-target="{{ $completedCourses->count() }}">0</h3>
                            <p class="text-muted mb-0">كورسات مكتملة</p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="300">
                    <div class="stat-card card border-0 shadow-sm h-100">
                        <div class="card-body p-4 text-center">
                            <div class="stat-icon bg-warning bg-opacity-10 rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                                <i class="fas fa-clock fa-2x text-warning"></i>
                            </div>
                            <h3 class="fw-bold mb-1 counter" data-target="{{ $totalHours }}">0</h3>
                            <p class="text-muted mb-0">ساعات التعلم</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Profile Details and Settings Grid -->
        <div class="row">
            <!-- Edit Forms (Left Column) -->
            <div class="col-lg-8 mb-4">
                <!-- Update Profile Info Card -->
                <div class="card border-0 shadow-sm mb-4" data-aos="fade-up">
                    <div class="card-header bg-transparent border-0 p-4 pb-0">
                        <h5 class="fw-bold mb-0">
                            <i class="fas fa-user-edit text-primary me-2"></i>
                            البيانات الشخصية
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </div>

                <!-- Update Password Card -->
                <div class="card border-0 shadow-sm mb-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-header bg-transparent border-0 p-4 pb-0">
                        <h5 class="fw-bold mb-0">
                            <i class="fas fa-key text-warning me-2"></i>
                            تغيير كلمة المرور
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>
            </div>

            <!-- Profile Overview & Actions Sidebar (Right Column) -->
            <div class="col-lg-4 mb-4">
                <!-- User Profile Overview Card -->
                <div class="card border-0 shadow-sm text-center p-4 mb-4" data-aos="fade-up">
                    <div class="position-relative d-inline-block mx-auto mb-3" style="width: 120px; height: 120px;">
                        <img src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=6366f1&color=fff&size=128"
                             class="rounded-circle border border-primary border-4" style="width: 120px; height: 120px;" alt="{{ $user->name }}">
                    </div>
                    <h4 class="fw-bold mb-1">{{ $user->name }}</h4>
                    <p class="text-muted mb-3">{{ $user->email }}</p>
                    <div class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill">
                        @if($user->isAdmin())
                            مسؤول النظام
                        @elseif($user->isInstructor())
                            مدرس / مدرب
                        @else
                            طالب مسجل
                        @endif
                    </div>
                </div>

                <!-- Delete Account Card -->
                <div class="card border-0 shadow-sm border-danger border-opacity-10" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-header bg-transparent border-0 p-4 pb-0">
                        <h5 class="fw-bold text-danger mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            منطقة الخطر
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .stat-card {
        transition: all 0.3s ease;
        border-radius: 16px;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1) !important;
    }

    .counter {
        transition: all 0.3s ease;
    }
</style>
@endpush

@push('scripts')
<script>
    // Counter Animation
    function animateCounters() {
        const counters = document.querySelectorAll('.counter');

        counters.forEach(counter => {
            const target = parseInt(counter.getAttribute('data-target'));
            const increment = target / 50;
            let current = 0;

            const updateCounter = () => {
                if (current < target) {
                    current += increment;
                    counter.textContent = Math.ceil(current);
                    setTimeout(updateCounter, 30);
                } else {
                    counter.textContent = target;
                }
            };

            updateCounter();
        });
    }

    // Trigger counter animation when page loads
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(animateCounters, 500);
    });
</script>
@endpush
