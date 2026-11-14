@extends('layouts.app')

@section('title', 'لوحة تحكم الطالب')

@section('content')
<div class="student-dashboard">
    <!-- Header Section -->
    <div class="dashboard-header py-5" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8" data-aos="fade-right">
                    <div class="text-white">
                        <h1 class="display-5 fw-bold mb-2">
                            مرحباً، {{ auth()->user()->name }}! 👋
                        </h1>
                        <p class="lead mb-0">استمر في رحلة التعلم وحقق أهدافك التعليمية</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-left">
                    <div class="text-center text-white">
                        <div class="learning-streak rounded-4 p-3 border border-white border-opacity-15 shadow-sm" style="background: rgba(255, 255, 255, 0.15) !important; backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);">
                            @php
                                $daysCount = (int) auth()->user()->created_at->diffInDays(now());
                                $durationText = auth()->user()->created_at->diffForHumans(null, true);
                                $joinDate = auth()->user()->created_at->format('Y/m/d');
                            @endphp
                            <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                                <span style="font-size: 1.5rem;">🗓️</span>
                                <h3 class="fw-bold mb-0 text-white" style="font-size: 1.5rem;">
                                    عضو منذ {{ $daysCount > 0 ? $daysCount . ' يوم' : 'اليوم' }}
                                </h3>
                            </div>
                            <small style="color: rgba(255, 255, 255, 0.9); font-size: 0.8rem; font-weight: 500; display: block;">
                                <i class="far fa-calendar-alt me-1 opacity-75"></i>
                                انضم بتاريخ: <span dir="ltr">{{ $joinDate }}</span> ({{ $durationText }})
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-4">
        @php
            $enrolledCourses = $enrolledCourses ?? auth()->user()->enrollments()->with('course')->get();
            $completedCourses = $completedCourses ?? $enrolledCourses->where('progress', 100);
            $inProgressCourses = $inProgressCourses ?? $enrolledCourses->where('progress', '>', 0)->where('progress', '<', 100);
            $totalHours = $totalHours ?? $enrolledCourses->sum(function($enrollment) {
                return $enrollment->course->duration_hours ?? 0;
            });
        @endphp

        <!-- Recommended Courses Section at the top -->
        @if($recommendedCourses && $recommendedCourses->count() > 0)
            <div class="mb-5" data-aos="fade-up">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill mb-2">
                            <i class="fas fa-graduation-cap me-1"></i>
                            ترشيحات مخصصة لك
                        </span>
                        <h3 class="fw-bold mb-1 text-dark">استكشف كورسات جديدة</h3>
                        <p class="text-muted mb-0 small">طوّر مهاراتك مع أحدث وأقوى الكورسات المتاحة على المنصة</p>
                    </div>
                    <a href="{{ route('student.courses.index') }}" class="btn btn-outline-primary btn-sm px-4">
                        عرض جميع الكورسات
                        <i class="fas fa-arrow-left ms-1"></i>
                    </a>
                </div>

                <div class="row g-4">
                    @foreach($recommendedCourses->take(3) as $course)
                        <div class="col-lg-4 col-md-6">
                            <div class="card course-card h-100 border-0 shadow-sm" style="border-radius: 16px; overflow: hidden; transition: all 0.3s ease;">
                                <div class="position-relative overflow-hidden">
                                    <img src="{{ $course->thumbnail_url }}"
                                         class="card-img-top" alt="{{ $course->title }}" style="height: 200px; object-fit: cover;">
                                    
                                    <!-- Course Level Badge -->
                                    <span class="badge position-absolute top-0 start-0 m-3
                                        {{ $course->level == 'beginner' ? 'bg-success' : ($course->level == 'intermediate' ? 'bg-warning' : 'bg-danger') }}">
                                        {{ $course->level == 'beginner' ? 'مبتدئ' : ($course->level == 'intermediate' ? 'متوسط' : 'متقدم') }}
                                    </span>

                                    <!-- Discount Badge -->
                                    @if($course->discount_price)
                                        <span class="badge bg-danger position-absolute top-0 end-0 m-3">
                                            خصم {{ $course->getDiscountPercentage() }}%
                                        </span>
                                    @endif
                                </div>

                                <div class="card-body p-4">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="badge bg-primary bg-opacity-10 text-primary">{{ $course->category->name ?? 'عام' }}</span>
                                        <div class="text-warning small">
                                            <i class="fas fa-star"></i>
                                            <span class="fw-bold text-dark ms-1">4.{{ rand(7, 9) }}</span>
                                        </div>
                                    </div>

                                    <h5 class="card-title fw-bold mb-2 text-dark" style="font-size: 1.1rem; line-height: 1.5;">
                                        <a href="{{ route('student.courses.show', $course) }}" class="text-decoration-none text-dark hover-text-primary">
                                            {{ Str::limit($course->title, 50) }}
                                        </a>
                                    </h5>
                                    
                                    <p class="card-text text-muted mb-3 small line-clamp-2">
                                        {{ Str::limit($course->short_description, 100) }}
                                    </p>

                                    <hr class="my-3 opacity-25">

                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div class="d-flex align-items-center">
                                            <img src="https://ui-avatars.com/api/?name={{ urlencode($course->instructor->name) }}&background=6366f1&color=fff"
                                                 class="rounded-circle me-2" width="28" height="28" alt="{{ $course->instructor->name }}">
                                            <small class="text-muted">{{ $course->instructor->name }}</small>
                                        </div>
                                        <div class="text-muted small">
                                            <i class="fas fa-clock me-1"></i>
                                            {{ $course->duration_hours ?? $course->getFormattedDurationHours() }} ساعة
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="price">
                                            @if($course->getEffectivePrice() == 0)
                                                <span class="text-success fw-bold fs-5">مجاني</span>
                                            @else
                                                <span class="text-primary fw-bold fs-5">{{ \App\Models\Setting::formatPrice($course->getEffectivePrice()) }}</span>
                                                @if($course->discount_price)
                                                    <span class="text-muted text-decoration-line-through ms-2 small" style="font-size: 0.8rem;">{{ \App\Models\Setting::formatPrice($course->price) }}</span>
                                                @endif
                                            @endif
                                        </div>
                                        <a href="{{ route('student.courses.show', $course) }}" class="btn btn-primary btn-sm px-3">
                                            عرض التفاصيل
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="row">
            <!-- Main Content -->
            <div class="col-lg-8">
                <!-- My Enrolled Courses -->
                <div class="card border-0 shadow-sm mb-4" data-aos="fade-up" data-aos-delay="100" id="enrolled-courses">
                    <div class="card-header bg-transparent border-0 p-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="fw-bold mb-0">
                                <i class="fas fa-graduation-cap me-2"></i>
                                كورساتي
                            </h5>
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge bg-primary fs-6">{{ $enrolledCourses->count() }} كورس</span>
                                @if($enrolledCourses->count() > 0)
                                    <a href="{{ route('student.enrolled-courses.index') }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-external-link-alt me-1"></i>
                                        عرض الكل
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        @if($enrolledCourses->count() > 0)
                            <div class="enrolled-courses-grid">
                                @foreach($enrolledCourses as $enrollment)
                                    <div class="enrolled-course-card p-3 p-md-4 rounded-4 mb-3 border">
                                        <div class="d-flex flex-column flex-md-row align-items-md-center gap-3 gap-md-4">
                                            
                                            <!-- Thumbnail -->
                                            <div class="course-thumb-wrapper flex-shrink-0 position-relative">
                                                <img src="{{ $enrollment->course->thumbnail_url }}"
                                                     class="rounded-3 course-thumb-img shadow-sm"
                                                     alt="{{ $enrollment->course->title }}">
                                                <span class="badge position-absolute top-0 start-0 m-2 px-2 py-1 fs-7 rounded-pill shadow-sm {{ $enrollment->progress >= 100 ? 'bg-success' : ($enrollment->progress > 0 ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                                    {{ $enrollment->progress >= 100 ? 'مكتمل' : ($enrollment->progress > 0 ? 'قيد التقدم' : 'لم يبدأ') }}
                                                </span>
                                            </div>

                                            <!-- Main Details -->
                                            <div class="course-body flex-grow-1 min-w-0">
                                                <div class="d-flex align-items-center gap-2 mb-1 flex-wrap text-muted small">
                                                    @if($enrollment->course->category)
                                                    <span class="badge bg-primary bg-opacity-10 text-primary px-2 py-1 rounded-pill fw-semibold fs-7">
                                                        {{ $enrollment->course->category->name }}
                                                    </span>
                                                    @endif
                                                    <span class="text-secondary"><i class="fas fa-chalkboard-teacher me-1"></i> {{ $enrollment->course->instructor->name }}</span>
                                                </div>

                                                <!-- Title with bdi to prevent mixed language wrapping issues -->
                                                <h5 class="fw-bold mb-2 course-card-title">
                                                    <a href="{{ route('student.courses.show', $enrollment->course) }}" class="text-decoration-none">
                                                        <bdi>{{ $enrollment->course->title }}</bdi>
                                                    </a>
                                                </h5>

                                                <!-- Progress Section -->
                                                <div class="progress-section mb-2" style="max-width: 480px;">
                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                        <small class="text-muted fs-7">التقدم في الدورة</small>
                                                        <small class="fw-bold text-primary font-monospace fs-7">{{ $enrollment->progress }}%</small>
                                                    </div>
                                                    <div class="progress rounded-pill bg-light" style="height: 6px;">
                                                        <div class="progress-bar rounded-pill" role="progressbar" style="width: {{ $enrollment->progress }}%; background: linear-gradient(90deg, #6366f1, #06b6d4);"></div>
                                                    </div>
                                                </div>

                                                <!-- Meta stats -->
                                                <div class="d-flex align-items-center gap-3 text-muted small fs-7 flex-wrap">
                                                    <span><i class="far fa-clock me-1 text-primary"></i> {{ $enrollment->course->duration_hours ?? 0 }} ساعة</span>
                                                    <span><i class="far fa-play-circle me-1 text-info"></i> {{ $enrollment->course->getTotalLessons() ?? 0 }} درس</span>
                                                    @if($enrollment->progress > 0)
                                                    <span class="text-secondary"><i class="far fa-calendar-alt me-1"></i> آخر نشاط: {{ $enrollment->updated_at->diffForHumans() }}</span>
                                                    @endif
                                                </div>
                                            </div>

                                            <!-- Actions -->
                                            <div class="course-actions-wrapper flex-shrink-0 d-flex flex-row flex-md-column gap-2 justify-content-center">
                                                @if($enrollment->progress >= 100)
                                                    <a href="{{ route('student.courses.learn', $enrollment->course) }}" class="btn btn-outline-success btn-sm px-4 py-2 rounded-pill fw-bold">
                                                        <i class="fas fa-redo me-1"></i> مراجعة
                                                    </a>
                                                @else
                                                    <a href="{{ route('student.courses.learn', $enrollment->course) }}" class="btn btn-primary btn-sm px-4 py-2 rounded-pill fw-bold shadow-sm text-white">
                                                        <i class="fas fa-play me-1"></i> {{ $enrollment->progress > 0 ? 'متابعة' : 'ابدأ التعلم' }}
                                                    </a>
                                                @endif

                                                <a href="{{ route('student.courses.show', $enrollment->course) }}" class="btn btn-outline-secondary btn-sm px-3 py-2 rounded-pill fw-medium">
                                                    <i class="fas fa-eye me-1"></i> عرض التفاصيل
                                                </a>
                                            </div>

                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-5">
                                <i class="fas fa-graduation-cap fa-3x text-muted mb-3"></i>
                                <h6 class="fw-bold mb-2">لم تسجل في أي كورس بعد</h6>
                                <p class="text-muted mb-3">ابدأ رحلة التعلم واكتشف الكورسات المتاحة</p>
                                <a href="{{ route('student.courses.index') }}" class="btn btn-primary">
                                    <i class="fas fa-search me-2"></i>
                                    تصفح الكورسات
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Recent Achievements -->
                <div class="card border-0 shadow-sm mb-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-header bg-transparent border-0 p-4">
                        <h5 class="fw-bold mb-0">
                            <i class="fas fa-trophy me-2"></i>
                            الإنجازات الأخيرة
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="achievements-grid row g-3">
                            <div class="col-md-6">
                                <div class="achievement-item d-flex align-items-center p-3 rounded-3" style="background: linear-gradient(135deg, rgba(255, 193, 7, 0.1), rgba(255, 193, 7, 0.05));">
                                    <div class="achievement-icon bg-warning bg-opacity-20 rounded-circle p-2 me-3">
                                        <i class="fas fa-medal text-warning fa-lg"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-1">أول كورس مكتمل</h6>
                                        <small class="text-muted">أكملت أول كورس بنجاح</small>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="achievement-item d-flex align-items-center p-3 rounded-3" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(16, 185, 129, 0.05));">
                                    <div class="achievement-icon bg-success bg-opacity-20 rounded-circle p-2 me-3">
                                        <i class="fas fa-calendar-check text-success fa-lg"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-1">عضو في المنصة</h6>
                                        <small class="text-muted">{{ (int) auth()->user()->created_at->diffInDays(now()) }} يوم • انضم {{ auth()->user()->created_at->format('Y/m/d') }}</small>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="achievement-item d-flex align-items-center p-3 rounded-3" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(99, 102, 241, 0.05));">
                                    <div class="achievement-icon bg-primary bg-opacity-20 rounded-circle p-2 me-3">
                                        <i class="fas fa-star text-primary fa-lg"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-1">مقيم ممتاز</h6>
                                        <small class="text-muted">قيمت 5 كورسات</small>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="achievement-item d-flex align-items-center p-3 rounded-3" style="background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(239, 68, 68, 0.05));">
                                    <div class="achievement-icon bg-danger bg-opacity-20 rounded-circle p-2 me-3">
                                        <i class="fas fa-heart text-danger fa-lg"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-1">محب للتعلم</h6>
                                        <small class="text-muted">أضفت 10 كورسات للمفضلة</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Learning Progress Chart -->
                <div class="card border-0 shadow-sm" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-header bg-transparent border-0 p-4">
                        <h5 class="fw-bold mb-0">
                            <i class="fas fa-chart-line me-2"></i>
                            تقدم التعلم الأسبوعي
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="learningChart" height="300"></canvas>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Learning Goals -->
                <div class="card border-0 shadow-sm mb-4" data-aos="fade-up">
                    <div class="card-header bg-transparent border-0 p-4">
                        <h5 class="fw-bold mb-0">
                            <i class="fas fa-target me-2"></i>
                            أهداف التعلم
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="goal-item mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold">إكمال 3 كورسات هذا الشهر</span>
                                <span class="text-primary fw-bold">2/3</span>
                            </div>
                            <div class="progress mb-2" style="height: 8px;">
                                <div class="progress-bar bg-primary" style="width: 66%"></div>
                            </div>
                            <small class="text-muted">باقي كورس واحد لتحقيق الهدف</small>
                        </div>

                        <div class="goal-item mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold">20 ساعة تعلم أسبوعياً</span>
                                <span class="text-success fw-bold">15/20</span>
                            </div>
                            <div class="progress mb-2" style="height: 8px;">
                                <div class="progress-bar bg-success" style="width: 75%"></div>
                            </div>
                            <small class="text-muted">5 ساعات متبقية هذا الأسبوع</small>
                        </div>

                        <div class="goal-item">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold">الحصول على 5 شهادات</span>
                                <span class="text-warning fw-bold">{{ $completedCourses->count() }}/5</span>
                            </div>
                            <div class="progress mb-2" style="height: 8px;">
                                <div class="progress-bar bg-warning" style="width: {{ ($completedCourses->count() / 5) * 100 }}%"></div>
                            </div>
                            <small class="text-muted">{{ 5 - $completedCourses->count() }} شهادات متبقية</small>
                        </div>
                    </div>
                </div>

                <!-- Recommended Courses -->
                <div class="card border-0 shadow-sm mb-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-header bg-transparent border-0 p-4">
                        <h5 class="fw-bold mb-0">
                            <i class="fas fa-lightbulb me-2"></i>
                            كورسات مقترحة لك
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        @php
                            $recommendedCourses = \App\Models\Course::where('is_published', true)
                                ->whereNotIn('id', $enrolledCourses->pluck('course_id'))
                                ->inRandomOrder()
                                ->take(3)
                                ->get();
                        @endphp

                        @foreach($recommendedCourses as $course)
                            <div class="recommended-course mb-3 p-3 rounded-3" style="background: rgba(0, 0, 0, 0.02);">
                                <div class="d-flex align-items-center">
                                    <img src="{{ $course->thumbnail_url }}"
                                         class="rounded me-3" style="width: 50px; height: 40px; object-fit: cover;"
                                         alt="{{ $course->title }}">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1 small">{{ Str::limit($course->title, 40) }}</h6>
                                        <small class="text-muted">{{ $course->instructor->name }}</small>
                                        <div class="d-flex justify-content-between align-items-center mt-1">
                                            <small class="text-primary fw-bold">{{ \App\Models\Setting::formatPrice($course->getEffectivePrice()) }}</small>
                                            <a href="{{ route('student.courses.show', $course) }}" class="btn btn-sm btn-outline-primary">
                                                عرض
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card border-0 shadow-sm" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-header bg-transparent border-0 p-4">
                        <h5 class="fw-bold mb-0">
                            <i class="fas fa-bolt me-2"></i>
                            إجراءات سريعة
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-grid gap-2">
                            <a href="{{ route('student.courses.index') }}" class="btn btn-outline-primary">
                                <i class="fas fa-search me-2"></i>
                                تصفح الكورسات
                            </a>
                            <a href="{{ route('student.enrolled-courses.index') }}" class="btn btn-outline-success">
                                <i class="fas fa-graduation-cap me-2"></i>
                                كورساتي المسجلة
                            </a>
                            <button class="btn btn-outline-secondary">
                                <i class="fas fa-heart me-2"></i>
                                المفضلة
                            </button>
                            <button class="btn btn-outline-info">
                                <i class="fas fa-certificate me-2"></i>
                                شهاداتي
                            </button>
                            <a href="{{ route('profile.edit') }}" class="btn btn-outline-success">
                                <i class="fas fa-user-edit me-2"></i>
                                تحديث الملف الشخصي
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    .dashboard-header {
        position: relative;
        overflow: hidden;
    }

    .dashboard-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
        opacity: 0.3;
    }

    .stat-card {
        transition: all 0.3s ease;
        border-radius: 16px;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1) !important;
    }

    .course-progress-item {
        transition: all 0.3s ease;
        border: 1px solid rgba(99, 102, 241, 0.1);
    }

    .course-progress-item:hover {
        transform: translateX(5px);
        box-shadow: 0 5px 15px rgba(99, 102, 241, 0.1);
    }

    .achievement-item {
        transition: all 0.3s ease;
        border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .achievement-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .goal-item {
        padding: 1rem;
        border-radius: 12px;
        background: rgba(0, 0, 0, 0.02);
        border: 1px solid rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
    }

    .goal-item:hover {
        background: rgba(99, 102, 241, 0.05);
        border-color: rgba(99, 102, 241, 0.1);
    }

    .recommended-course {
        transition: all 0.3s ease;
        border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .recommended-course:hover {
        background: rgba(99, 102, 241, 0.05) !important;
        border-color: rgba(99, 102, 241, 0.1);
    }

    .learning-streak {
        backdrop-filter: blur(10px);
    }

    .counter {
        transition: all 0.3s ease;
    }

    /* Enrolled Courses Modern Styling */
    .course-thumb-img {
        width: 140px;
        height: 95px;
        object-fit: cover;
    }
    @media (max-width: 768px) {
        .course-thumb-img {
            width: 100%;
            height: 160px;
        }
    }
    .enrolled-course-card {
        background: #ffffff;
        border: 1px solid rgba(0, 0, 0, 0.08) !important;
        transition: all 0.25s ease;
    }
    .enrolled-course-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.06);
        border-color: rgba(99, 102, 241, 0.3) !important;
    }
    [data-bs-theme="dark"] .enrolled-course-card {
        background: #1e293b !important;
        border-color: rgba(255, 255, 255, 0.08) !important;
    }
    [data-bs-theme="dark"] .enrolled-course-card:hover {
        border-color: rgba(129, 140, 248, 0.35) !important;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
    }
    .course-card-title {
        font-size: 1.05rem;
        line-height: 1.5;
    }
    .course-card-title a {
        color: #1e293b;
        transition: color 0.2s ease;
    }
    .course-card-title a:hover {
        color: #6366f1;
    }
    [data-bs-theme="dark"] .course-card-title a {
        color: #f8fafc !important;
    }
    [data-bs-theme="dark"] .course-card-title a:hover {
        color: #818cf8 !important;
    }
    .enrolled-courses-grid {
        max-height: none;
        overflow: visible;
        padding-right: 0;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

    // Learning Progress Chart
    const ctx = document.getElementById('learningChart').getContext('2d');
    const learningChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['السبت', 'الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة'],
            datasets: [{
                label: 'ساعات التعلم',
                data: [2, 3, 1, 4, 2, 5, 3],
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#6366f1',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 6,
                    ticks: {
                        stepSize: 1
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            elements: {
                point: {
                    hoverRadius: 8
                }
            }
        }
    });

    // Smooth scrolling to enrolled courses section
    function scrollToEnrolledCourses() {
        const enrolledCoursesSection = document.getElementById('enrolled-courses');
        if (enrolledCoursesSection) {
            enrolledCoursesSection.scrollIntoView({ behavior: 'smooth' });
        }
    }
</script>
@endpush
@endsection
