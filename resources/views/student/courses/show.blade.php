@extends('layouts.app')

@section('title', $course->title)
@section('meta_title', $course->meta_title ?: $course->title)
@section('meta_description', $course->meta_description ?: ($course->short_description ?: Str::limit(strip_tags($course->description), 160)))
@section('og_image', $course->thumbnail_url)

@section('content')
<x-course-schema :course="$course" />

<div class="course-details-page">
    <!-- Course Hero Section -->
    <section class="course-hero py-5" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8" data-aos="fade-right">
                    <nav aria-label="breadcrumb" class="mb-3">
                        <ol class="breadcrumb text-white">
                            <li class="breadcrumb-item">
                                <a href="{{ route('student.courses.index') }}" class="text-white text-decoration-none opacity-75">
                                    الكورسات
                                </a>
                            </li>
                            <li class="breadcrumb-item">
                                <a href="{{ route('student.courses.index', ['category' => $course->category->id]) }}" class="text-white text-decoration-none opacity-75">
                                    {{ $course->category->name }}
                                </a>
                            </li>
                            <li class="breadcrumb-item active text-white">{{ Str::limit($course->title, 30) }}</li>
                        </ol>
                    </nav>

                    <div class="course-badges mb-3">
                        <span class="badge bg-light text-dark px-3 py-2 me-2">{{ $course->category->name }}</span>
                        <span class="badge bg-{{ $course->level == 'beginner' ? 'success' : ($course->level == 'intermediate' ? 'warning' : 'danger') }} px-3 py-2 me-2">
                            {{ $course->level == 'beginner' ? 'مبتدئ' : ($course->level == 'intermediate' ? 'متوسط' : 'متقدم') }}
                        </span>
                        @if($course->is_featured)
                        <span class="badge bg-warning text-dark px-3 py-2">
                            <i class="fas fa-star me-1"></i>
                            مميز
                        </span>
                        @endif
                    </div>

                    <h1 class="display-5 fw-bold text-white mb-4">{{ $course->title }}</h1>
                    <p class="lead text-white opacity-90 mb-4">{{ $course->short_description }}</p>

                    <div class="course-meta d-flex flex-wrap gap-4 mb-4">
                        <div class="d-flex align-items-center text-white">
                            <i class="fas fa-star text-warning me-2"></i>
                            <span class="fw-bold me-1">4.8</span>
                            <span class="opacity-75">({{ rand(100, 1000) }} تقييم)</span>
                        </div>
                        <div class="d-flex align-items-center text-white">
                            <i class="fas fa-users me-2"></i>
                            <span>{{ $course->enrollments_count ?? $course->enrollments->count() }} طالب</span>
                        </div>
                        <div class="d-flex align-items-center text-white">
                            <i class="fas fa-clock me-2"></i>
                            <span>{{ $course->getFormattedDurationHours() }} ساعة</span>
                        </div>
                        <div class="d-flex align-items-center text-white">
                            <i class="fas fa-play-circle me-2"></i>
                            <span>{{ $totalLessons }} درس</span>
                        </div>
                        <div class="d-flex align-items-center text-white">
                            <i class="fas fa-globe me-2"></i>
                            <span>العربية</span>
                        </div>
                    </div>

                    <div class="instructor-info d-flex align-items-center">
                        <img src="https://ui-avatars.com/api/?name={{ urlencode($course->instructor->name) }}&background=ffffff&color=6366f1&size=60"
                            class="rounded-circle me-3" alt="{{ $course->instructor->name }}" loading="lazy" decoding="async" width="60" height="60">
                        <div class="text-white">
                            <h6 class="mb-1">{{ $course->instructor->name }}</h6>
                            <small class="opacity-75">مدرب معتمد</small>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4" data-aos="fade-left">
                    <div class="course-preview-card">
                        <!-- Course Preview Video/Image -->
                        <div class="preview-container position-relative mb-3">
                            <img src="{{ $course->thumbnail_url }}"
                                onerror="this.onerror=null; this.src='{{ asset('images/default.png') }}';"
                                class="img-fluid rounded-4 shadow-lg" alt="{{ $course->title }}" fetchpriority="high" decoding="async" width="800" height="450" style="width: 100%; height: 250px; object-fit: cover;">
                            @if($course->preview_video)
                            <div class="position-absolute top-50 start-50 translate-middle">
                                <button class="btn btn-light btn-lg rounded-circle" data-bs-toggle="modal" data-bs-target="#previewModal" aria-label="معاينة كورس {{ $course->title }}">
                                    <i class="fas fa-play text-primary"></i>
                                </button>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="container py-5">
        <div class="row">
            <!-- Main Content -->
            <div class="col-lg-8">
                <!-- Course Navigation Tabs -->
                <div class="course-tabs mb-4" data-aos="fade-up">
                    <ul class="nav nav-pills nav-fill bg-light rounded-pill p-1" id="courseTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link  rounded-pill" id="overview-tab" data-bs-toggle="pill" data-bs-target="#overview" type="button">
                                <i class="fas fa-info-circle me-1"></i>
                                نظرة عامة
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active rounded-pill" id="curriculum-tab" data-bs-toggle="pill" data-bs-target="#curriculum" type="button">
                                <i class="fas fa-list me-1"></i>
                                المقرر
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-pill" id="exams-tab" data-bs-toggle="pill" data-bs-target="#exams" type="button">
                                <i class="fas fa-file-signature me-1"></i>
                                الاختبارات
                                @if(isset($exams) && $exams->count() > 0)
                                    <span class="badge bg-primary bg-opacity-15 text-primary ms-1 px-2 rounded-pill font-monospace" style="font-size: 0.72rem;">{{ $exams->count() }}</span>
                                @endif
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-pill" id="instructor-tab" data-bs-toggle="pill" data-bs-target="#instructor" type="button">
                                <i class="fas fa-user me-1"></i>
                                المدرب
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-pill" id="reviews-tab" data-bs-toggle="pill" data-bs-target="#reviews" type="button">
                                <i class="fas fa-star me-1"></i>
                                التقييمات
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- Tab Content -->
                <div class="tab-content" id="courseTabContent">
                    <!-- Overview Tab -->
                    <div class="tab-pane fade show" id="overview" role="tabpanel" data-aos="fade-up">
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-body p-4">
                                <h2 class="h4 fw-bold mb-3">وصف الكورس</h2>
                                <div class="course-description">
                                    {!! nl2br(e($course->description)) !!}
                                </div>
                            </div>
                        </div>

                        <!-- Announcement Card -->
                        <div class="card border-0 shadow-sm mb-4 announcement-card text-center py-5" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%); border-radius: 16px; border: 1px solid rgba(99, 102, 241, 0.15) !important;">
                            <div class="card-body p-4">
                                <div class="announcement-icon mb-3">
                                    <span class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-circle" style="width: 64px; height: 64px; font-size: 24px; animation: pulse 2s infinite;">
                                        <i class="fas fa-bullhorn"></i>
                                    </span>
                                </div>
                                <h3 class="h5 fw-bold text-dark mb-2">تنبيه هام للطلاب</h3>
                                <p class="fs-5 text-muted mb-0 fw-semibold">سيتم اضافة الدروس تدريجيا خلال اسابيع الدراسة</p>
                            </div>
                        </div>
                    </div>

                    <!-- Curriculum Tab -->
                    <div class="tab-pane fade show active" id="curriculum" role="tabpanel" data-aos="fade-up">
                        <div class="card border-0 shadow-sm curriculum-card">
                            <div class="card-body p-3 p-md-4">
                                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 border-bottom pb-3 gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="curriculum-header-icon rounded-3 d-flex align-items-center justify-content-center">
                                            <i class="fas fa-layer-group fa-lg"></i>
                                        </div>
                                        <div>
                                            <h2 class="h4 fw-bold mb-0">محتوى الكورس</h2>
                                            <small class="text-muted">استكشف المجلدات والدروس والملفات المتاحة</small>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge curriculum-stat-pill">
                                            <i class="fas fa-play-circle text-primary me-1"></i> {{ $totalLessons }} درس
                                        </span>
                                        <span class="badge curriculum-stat-pill">
                                            <i class="fas fa-clock text-info me-1"></i> {{ $course->getFormattedDurationHours() }} ساعة
                                        </span>
                                    </div>
                                </div>

                                <!-- Sort & Filter Bar -->
                                <div class="curriculum-sort-filter-bar mb-3 pb-2 border-bottom">
                                    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                        <div class="d-flex align-items-center gap-2 text-muted small">
                                            <i class="fas fa-arrow-down-short-wide text-primary" style="font-size: 0.85rem;"></i>
                                            <span class="fw-semibold">ترتيب المحتوى:</span>
                                        </div>
                                        <div class="dropdown">
                                            <button class="btn btn-sm border py-1.5 px-3 rounded-pill d-flex align-items-center gap-2 curriculum-sort-btn shadow-xs" 
                                                    type="button" 
                                                    data-bs-toggle="dropdown" 
                                                    aria-expanded="false">
                                                <i class="fas fa-filter text-primary"></i>
                                                <span id="currentShowSortLabel" class="fw-medium">ترتيب المقرر (الافتراضي)</span>
                                                <i class="fas fa-chevron-down text-muted fs-8"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 py-1" style="font-size: 0.82rem; min-width: 220px; z-index: 1050;">
                                                <li>
                                                    <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-1.5 active" onclick="applyShowCurriculumSort('default', this)">
                                                        <i class="fas fa-list-ol text-primary" style="width: 16px;"></i>
                                                        <span>ترتيب المقرر (الافتراضي)</span>
                                                    </button>
                                                </li>
                                                <li><hr class="dropdown-divider my-1"></li>
                                                <li>
                                                    <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-1.5" onclick="applyShowCurriculumSort('type', this)">
                                                        <i class="fas fa-shapes text-info" style="width: 16px;"></i>
                                                        <span>حسب النوع (فيديو، ملفات، اختبارات)</span>
                                                    </button>
                                                </li>
                                                <li>
                                                    <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-1.5" onclick="applyShowCurriculumSort('date_desc', this)">
                                                        <i class="fas fa-calendar-plus text-success" style="width: 16px;"></i>
                                                        <span>تاريخ الرفع (الأحدث أولاً)</span>
                                                    </button>
                                                </li>
                                                <li>
                                                    <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-1.5" onclick="applyShowCurriculumSort('date_asc', this)">
                                                        <i class="fas fa-calendar-alt text-secondary" style="width: 16px;"></i>
                                                        <span>تاريخ الرفع (الأقدم أولاً)</span>
                                                    </button>
                                                </li>
                                                <li>
                                                    <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-1.5" onclick="applyShowCurriculumSort('title', this)">
                                                        <i class="fas fa-sort-alpha-down text-warning" style="width: 16px;"></i>
                                                        <span>أبجدياً (أ - ي)</span>
                                                    </button>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <div class="student-curriculum-tree" id="studentCurriculumTree">
                                    @foreach($treeData as $node)
                                    @if($node['type'] === 'folder')
                                    <x-student-folder-node :folder="$node" :isEnrolled="$isEnrolled" :paidLessonIds="$paidLessonIds" :course="$course" />
                                    @else
                                    <x-student-lesson-node :lesson="$node" :isEnrolled="$isEnrolled" :paidLessonIds="$paidLessonIds" :course="$course" />
                                    @endif
                                    @endforeach

                                    @if(count($treeData) === 0)
                                    <div class="text-center py-5 text-muted">
                                        <i class="fas fa-folder-open fa-3x mb-3 opacity-50 text-secondary"></i>
                                        <h6 class="fw-bold">لا توجد دروس أو ملفات مرفوعة حالياً لهذا الكورس.</h6>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Exams Tab -->
                    <div class="tab-pane fade" id="exams" role="tabpanel" data-aos="fade-up">
                        <div class="card border-0 shadow-sm curriculum-card">
                            <div class="card-body p-3 p-md-4">
                                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 border-bottom pb-3 gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="curriculum-header-icon rounded-3 d-flex align-items-center justify-content-center">
                                            <i class="fas fa-file-signature fa-lg"></i>
                                        </div>
                                        <div>
                                            <h2 class="h4 fw-bold mb-0">اختبارات الكورس</h2>
                                            <small class="text-muted">جميع الاختبارات والتقييمات المتاحة لهذا المقرر</small>
                                        </div>
                                    </div>
                                    @if(isset($exams) && $exams->count() > 0)
                                    <span class="badge curriculum-stat-pill">
                                        <i class="fas fa-check-double text-success me-1"></i> {{ $exams->count() }} اختبار
                                    </span>
                                    @endif
                                </div>

                                @if(!isset($exams) || $exams->isEmpty())
                                    <div class="text-center py-5 text-muted">
                                        <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center p-4 mb-3" style="width: 80px; height: 80px;">
                                            <i class="fas fa-clipboard-list fa-2x opacity-40 text-secondary"></i>
                                        </div>
                                        <h5 class="fw-bold text-dark">لا توجد اختبارات مضافة حالياً</h5>
                                        <p class="small text-muted mb-0">سيتم إضافة الاختبارات والتقييمات من قِبل مدرب الكورس لاحقاً.</p>
                                    </div>
                                @else
                                    <div class="d-flex flex-column gap-3">
                                        @foreach($exams as $examItem)
                                            @php
                                                $isFuture = $examItem->start_time && now()->lessThan($examItem->start_time);
                                                $isExpired = $examItem->end_time && now()->greaterThan($examItem->end_time);
                                                $userAttemptsCount = $examItem->user_attempts_count ?? 0;
                                                $activeAttempt = $examItem->active_attempt ?? null;
                                                $bestAttempt = $examItem->best_attempt ?? null;
                                                $attemptsRemaining = max(0, $examItem->max_attempts - $userAttemptsCount);
                                                $canTake = $canAccessExams && !$isFuture && !$isExpired && ($activeAttempt || $attemptsRemaining > 0);
                                            @endphp

                                            <div class="card border border-light shadow-sm rounded-3 p-3 p-md-4 transition-all">
                                                <div class="row align-items-center g-3">
                                                    
                                                    <!-- Main Exam Info -->
                                                    <div class="col-lg-8">
                                                        <div class="d-flex align-items-start gap-3">
                                                            <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0 mt-1" style="width: 44px; height: 44px;">
                                                                <i class="fas fa-award fa-lg"></i>
                                                            </div>
                                                            <div class="flex-grow-1">
                                                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                                                    <h5 class="fw-bold mb-0 text-dark">{{ $examItem->title }}</h5>
                                                                    @if($examItem->isAlwaysAvailable())
                                                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill fs-8">
                                                                            <i class="fas fa-infinity me-1"></i> متاح طول العمر
                                                                        </span>
                                                                    @elseif($isFuture)
                                                                        <span class="badge bg-warning bg-opacity-15 text-warning border border-warning border-opacity-25 rounded-pill fs-8">
                                                                            <i class="fas fa-clock me-1"></i> يبدأ: {{ $examItem->start_time->format('Y-m-d H:i') }}
                                                                        </span>
                                                                    @elseif($isExpired)
                                                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 rounded-pill fs-8">
                                                                            <i class="fas fa-calendar-times me-1"></i> منتهي
                                                                        </span>
                                                                    @else
                                                                        <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 rounded-pill fs-8">
                                                                            <i class="fas fa-hourglass-half me-1"></i> متاح حتى: {{ $examItem->end_time->format('Y-m-d H:i') }}
                                                                        </span>
                                                                    @endif
                                                                </div>

                                                                @if($examItem->description)
                                                                    <p class="text-muted small mb-2" style="line-height: 1.5;">{{ $examItem->description }}</p>
                                                                @endif

                                                                <!-- Exam Metadata Badges -->
                                                                <div class="d-flex flex-wrap align-items-center gap-2 text-secondary small pt-1">
                                                                    <span class="badge bg-light text-dark border">
                                                                        <i class="fas fa-question-circle text-primary me-1"></i> {{ $examItem->questions_count }} أسئلة
                                                                    </span>
                                                                    <span class="badge bg-light text-dark border font-monospace">
                                                                        <i class="fas fa-stopwatch text-warning me-1"></i> {{ $examItem->duration_minutes }} دقيقة
                                                                    </span>
                                                                    <span class="badge bg-light text-dark border font-monospace">
                                                                        <i class="fas fa-star text-info me-1"></i> {{ (float)$examItem->total_marks }} درجة
                                                                    </span>
                                                                    <span class="badge bg-light text-dark border font-monospace">
                                                                        <i class="fas fa-chart-pie text-success me-1"></i> النجاح {{ $examItem->pass_percentage }}%
                                                                    </span>
                                                                    <span class="badge bg-light text-dark border">
                                                                        <i class="fas fa-redo text-secondary me-1"></i> {{ $examItem->max_attempts }} محاولات كحد أقصى
                                                                    </span>
                                                                </div>

                                                                <!-- Best Result if student attempted -->
                                                                @if($bestAttempt)
                                                                    <div class="mt-2 text-success small fw-semibold d-flex align-items-center gap-2 flex-wrap">
                                                                        <i class="fas fa-trophy text-warning"></i>
                                                                        <span>أفضل نتيجة لك: {{ (float)$bestAttempt->score }} من {{ (float)$examItem->total_marks }} ({{ $bestAttempt->percentage }}%)</span>
                                                                        @if($bestAttempt->percentage >= $examItem->pass_percentage)
                                                                            <span class="badge bg-success bg-opacity-20 text-success rounded-pill px-2">ناجح</span>
                                                                        @else
                                                                            <span class="badge bg-danger bg-opacity-20 text-danger rounded-pill px-2">لم يجتز بعد</span>
                                                                        @endif
                                                                        <span class="text-muted font-monospace">({{ $userAttemptsCount }} / {{ $examItem->max_attempts }} محاولات مستهلكة)</span>
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Action CTA -->
                                                    <div class="col-lg-4 text-lg-end text-center">
                                                        @if(!Auth::check())
                                                            <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm px-3 rounded-pill fw-semibold">
                                                                <i class="fas fa-sign-in-alt me-1"></i> تسجيل الدخول لبدء الاختبار
                                                            </a>
                                                        @elseif(!$canAccessExams)
                                                            <div class="d-inline-flex flex-column align-items-lg-end align-items-center gap-1">
                                                                <button class="btn btn-secondary btn-sm px-3 rounded-pill fw-semibold cursor-not-allowed" disabled>
                                                                    <i class="fas fa-lock me-1"></i> يتطلب الاشتراك في الكورس
                                                                </button>
                                                                <small class="text-danger fs-8">غير متاح إلا للمشتركين بعد الدفع</small>
                                                            </div>
                                                        @elseif($activeAttempt)
                                                            <a href="{{ route('student.exams.take', $examItem) }}" class="btn btn-warning btn-sm px-4 py-2 rounded-pill fw-bold text-dark shadow-sm">
                                                                <i class="fas fa-play-circle me-1"></i> استئناف الاختبار
                                                            </a>
                                                        @elseif($isFuture)
                                                            <button class="btn btn-secondary btn-sm px-3 rounded-pill" disabled>
                                                                <i class="fas fa-clock me-1"></i> لم يحن موعد الاختبار
                                                            </button>
                                                        @elseif($isExpired)
                                                            <button class="btn btn-secondary btn-sm px-3 rounded-pill" disabled>
                                                                <i class="fas fa-ban me-1"></i> انتهت فترة الإتاحة
                                                            </button>
                                                        @elseif($attemptsRemaining <= 0)
                                                            <div class="d-inline-flex flex-column align-items-lg-end align-items-center gap-1">
                                                                <button class="btn btn-secondary btn-sm px-3 rounded-pill" disabled>
                                                                    <i class="fas fa-ban me-1"></i> تم استهلاك جميع المحاولات
                                                                </button>
                                                                @if($bestAttempt && $examItem->canShowAnswers())
                                                                    <a href="{{ route('student.exams.review', $bestAttempt) }}" class="btn btn-outline-info btn-sm px-3 rounded-pill mt-1">
                                                                        <i class="fas fa-eye me-1"></i> عرض الإجابات
                                                                    </a>
                                                                @endif
                                                            </div>
                                                        @else
                                                            <a href="{{ route('student.exams.take', $examItem) }}" class="btn btn-primary btn-sm px-4 py-2 rounded-pill fw-bold shadow-sm">
                                                                <i class="fas fa-pen-alt me-1"></i> بدء الاختبار الآن
                                                            </a>
                                                        @endif
                                                    </div>

                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                            </div>
                        </div>
                    </div>

                    <!-- Instructor Tab -->
                    <div class="tab-pane fade" id="instructor" role="tabpanel" data-aos="fade-up">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-4">
                                <div class="row">
                                    <div class="col-md-3 text-center mb-4">
                                        <img src="https://ui-avatars.com/api/?name={{ urlencode($course->instructor->name) }}&background=6366f1&color=fff&size=150"
                                            class="rounded-circle mb-3" alt="{{ $course->instructor->name }}" loading="lazy" decoding="async" width="150" height="150">
                                        <h3 class="h5 fw-bold">{{ $course->instructor->name }}</h3>
                                        <p class="text-muted">مدرب معتمد</p>
                                    </div>
                                    <div class="col-md-9">
                                        <h2 class="h4 fw-bold mb-3">نبذة عن المدرب</h2>
                                        <p class="text-muted mb-4">
                                            مدرب خبير في مجال {{ $course->category->name }} مع أكثر من 10 سنوات من الخبرة العملية.
                                            حاصل على شهادات متخصصة ومعتمدة دولياً. قام بتدريب آلاف الطلاب وساعدهم في تطوير مهاراتهم المهنية.
                                        </p>

                                        <div class="instructor-stats row g-3 mb-4">
                                            <div class="col-6 col-md-3">
                                                <div class="text-center">
                                                    <h5 class="fw-bold text-primary mb-1">{{ $course->instructor->instructedCourses->count() }}</h5>
                                                    <small class="text-muted">كورس</small>
                                                </div>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <div class="text-center">
                                                    <h5 class="fw-bold text-success mb-1">{{ $instructorStudentsCount ?? \App\Models\CourseEnrollment::whereIn('course_id', $course->instructor->instructedCourses()->pluck('id'))->distinct('user_id')->count('user_id') }}</h5>
                                                    <small class="text-muted">طالب</small>
                                                </div>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <div class="text-center">
                                                    <h5 class="fw-bold text-warning mb-1">4.9</h5>
                                                    <small class="text-muted">تقييم</small>
                                                </div>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <div class="text-center">
                                                    <h5 class="fw-bold text-info mb-1">{{ rand(500, 2000) }}</h5>
                                                    <small class="text-muted">مراجعة</small>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="instructor-social">
                                            <h6 class="fw-bold mb-2">تواصل مع المدرب</h6>
                                            <div class="d-flex gap-2">
                                                <a href="#" class="btn btn-outline-primary btn-sm">
                                                    <i class="fab fa-linkedin"></i>
                                                </a>
                                                <a href="#" class="btn btn-outline-info btn-sm">
                                                    <i class="fab fa-twitter"></i>
                                                </a>
                                                <a href="#" class="btn btn-outline-dark btn-sm">
                                                    <i class="fas fa-globe"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Reviews Tab -->
                    <div class="tab-pane fade" id="reviews" role="tabpanel" data-aos="fade-up">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-4">
                                <!-- Reviews Summary -->
                                <div class="reviews-summary row mb-4">
                                    <div class="col-md-4 text-center">
                                        <h2 class="display-4 fw-bold text-primary mb-2">4.8</h2>
                                        <div class="text-warning mb-2">
                                            @for($i = 1; $i <= 5; $i++)
                                                <i class="fas fa-star"></i>
                                                @endfor
                                        </div>
                                        <p class="text-muted">{{ rand(100, 500) }} تقييم</p>
                                    </div>
                                    <div class="col-md-8">
                                        @for($i = 5; $i >= 1; $i--)
                                        <div class="d-flex align-items-center mb-2">
                                            <span class="me-2">{{ $i }}</span>
                                            <i class="fas fa-star text-warning me-2"></i>
                                            <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                                <div class="progress-bar" style="width: {{ rand(60, 95) }}%"></div>
                                            </div>
                                            <small class="text-muted">{{ rand(10, 100) }}</small>
                                        </div>
                                        @endfor
                                    </div>
                                </div>

                                <!-- Individual Reviews -->
                                <div class="reviews-list">
                                    @for($i = 1; $i <= 5; $i++)
                                        <div class="review-item border-bottom pb-4 mb-4">
                                        <div class="d-flex align-items-start">
                                            <img src="https://ui-avatars.com/api/?name=User{{ $i }}&background=random"
                                                class="rounded-circle me-3" width="50" height="50" alt="User">
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <div>
                                                        <h6 class="fw-bold mb-1">المستخدم {{ $i }}</h6>
                                                        <div class="text-warning">
                                                            @for($j = 1; $j <= 5; $j++)
                                                                <i class="fas fa-star{{ $j <= rand(4, 5) ? '' : ' opacity-25' }} small"></i>
                                                                @endfor
                                                        </div>
                                                    </div>
                                                    <small class="text-muted">{{ rand(1, 30) }} يوم مضى</small>
                                                </div>
                                                <p class="text-muted mb-0">
                                                    كورس ممتاز ومفيد جداً. المدرب يشرح بطريقة واضحة ومبسطة.
                                                    أنصح به بشدة لكل من يريد تعلم هذا المجال.
                                                </p>
                                            </div>
                                        </div>
                                </div>
                                @endfor
                            </div>

                            <div class="text-center">
                                <button class="btn btn-outline-primary">
                                    عرض المزيد من التقييمات
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Purchase Card -->
            <div class="card border-0 shadow-lg sticky-top" style="top: 100px;" data-aos="fade-left">
                <div class="card-body p-3.5">
                    @if($isEnrolled)
                    <div class="alert alert-success border-0 py-2 px-3 mb-2 rounded-3 d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-check-circle text-success fs-5"></i>
                            <span class="fw-bold small">أنت مسجل في هذا الكورس</span>
                        </div>
                        <span class="badge bg-success bg-opacity-15 text-success rounded-pill px-2 py-1" style="font-size: 0.72rem;">مشترك</span>
                    </div>
                    <div class="d-grid mb-2">
                        <a href="{{ route('student.courses.learn', $course) }}" class="btn btn-success fw-bold py-2 shadow-sm">
                            <i class="fas fa-play me-2"></i>
                            متابعة التعلم
                        </a>
                    </div>
                    @if(isset($enrollment))
                    <div class="pt-2 border-top">
                        <div class="d-flex justify-content-between align-items-center small text-muted mb-1" style="font-size: 0.78rem;">
                            <span>نسبة الإنجاز</span>
                            <span class="fw-bold text-success">{{ round($enrollment->progress ?? 0) }}%</span>
                        </div>
                        <div class="progress" style="height: 5px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: {{ round($enrollment->progress ?? 0) }}%"></div>
                        </div>
                    </div>
                    @endif
                    @else
                    @if(isset($paidLessonIds) && count($paidLessonIds) > 0)
                    <div class="alert alert-success border-0 py-2 px-2.5 mb-2 rounded-3 shadow-xs">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-success bg-opacity-20 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;">
                                    <i class="fas fa-unlock-alt text-success fs-8"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold mb-0 text-success" style="font-size: 0.82rem;">لديك دروس مشتراة</h6>
                                    <small class="text-muted" style="font-size: 0.72rem;">تم شراء {{ count($paidLessonIds) }} من الدروس</small>
                                </div>
                            </div>
                            <span class="badge bg-success bg-opacity-15 text-success rounded-pill px-2 py-0.5" style="font-size: 0.65rem;">متاح</span>
                        </div>
                    </div>
                    <div class="d-grid mb-2.5">
                        <a href="{{ route('student.courses.learn', ['course' => $course->id, 'lesson' => $paidLessonIds[0] ?? null]) }}" class="btn btn-sm btn-success fw-bold py-2 shadow-xs">
                            <i class="fas fa-play me-1.5 fs-8"></i>
                            مشاهدة الدروس المشتراة
                        </a>
                    </div>
                    <hr class="my-2.5 opacity-25">
                    @endif

                    <div class="price-section text-center mb-2.5">
                        @if($course->getEffectivePrice() == 0)
                        <h2 class="h3 fw-bold text-success mb-1">مجاني</h2>
                        @else
                        <h2 class="fw-bold text-primary mb-1 font-monospace" style="font-size: 2rem; letter-spacing: -0.5px;">{{ \App\Models\Setting::formatPrice($course->getEffectivePrice()) }}</h2>
                        @if($course->discount_price)
                        <div class="mb-1 d-flex align-items-center justify-content-center gap-2">
                            <span class="text-muted text-decoration-line-through small">{{ \App\Models\Setting::formatPrice($course->price) }}</span>
                            <span class="badge bg-danger rounded-pill px-2 py-0.5" style="font-size: 0.72rem;">
                                خصم {{ round((($course->price - $course->discount_price) / $course->price) * 100) }}%
                            </span>
                        </div>
                        @endif
                        @endif
                        <p class="text-muted small mb-0" style="font-size: 0.75rem;">سعر لمرة واحدة • وصول طوال العام الدراسي</p>
                    </div>

                    @auth
                    @if(isset($pendingCoursePayment) && $pendingCoursePayment)
                    <div class="pending-status-card p-2.5 rounded-3 bg-warning bg-opacity-10 border border-warning border-opacity-25 mb-2.5 shadow-xs text-center">
                        <i class="fas fa-hourglass-half mb-1 text-warning fs-5"></i>
                        <h6 class="fw-bold mb-1 text-dark small">طلب التحاقك قيد المراجعة</h6>
                        <p class="small text-muted mb-2" style="font-size: 0.75rem;">تم استلام إيصال التحويل وهو بانتظار تأكيد المدرس لتفعيل اشتراكك.</p>
                        <a href="{{ $pendingCoursePayment->attachment_url }}" target="_blank" class="btn btn-sm btn-outline-warning text-dark py-1 px-2.5" style="font-size: 0.78rem;">
                            <i class="fas fa-receipt me-1"></i> عرض إيصال التحويل
                        </a>
                    </div>
                    <div class="d-grid gap-2 mb-2.5">
                        <button class="btn btn-secondary py-2 fw-semibold" disabled style="font-size: 0.88rem;">
                            <i class="fas fa-clock me-1.5"></i> بانتظار موافقة المدرس
                        </button>
                        <a href="#" id="proceedLessonsBtn" class="btn btn-outline-success py-1.5" style="font-size: 0.88rem;">
                            <i class="fas fa-list-check me-1.5"></i>
                            شراء دروس محددة
                        </a>
                        <button class="btn btn-outline-secondary py-1.5" style="font-size: 0.88rem;">
                            <i class="fas fa-heart text-danger me-1.5"></i>
                            إضافة للمفضلة
                        </button>
                    </div>
                    @else
                    <div class="d-grid gap-2 mb-2.5">
                        <a href="{{ route('student.courses.pay.create', $course) }}" class="btn btn-primary fw-bold py-2 shadow-sm" style="font-size: 0.95rem;">
                            <i class="fas fa-shopping-cart me-1.5"></i>
                            {{ $course->getEffectivePrice() == 0 ? 'التسجيل المجاني' : 'شراء الكورس الآن' }}
                        </a>
                        <a href="#" id="proceedLessonsBtn" class="btn btn-outline-success fw-semibold py-1.5" style="font-size: 0.88rem;">
                            <i class="fas fa-list-check me-1.5"></i>
                            شراء دروس محددة
                        </a>
                        <button class="btn btn-outline-secondary py-1.5" style="font-size: 0.88rem;">
                            <i class="fas fa-heart text-danger me-1.5"></i>
                            إضافة للمفضلة
                        </button>
                    </div>
                    @endif
                    @else
                    <div class="d-grid gap-2 mb-2.5">
                        <a href="{{ route('login') }}" class="btn btn-primary fw-bold py-2" style="font-size: 0.95rem;">
                            <i class="fas fa-sign-in-alt me-1.5"></i>
                            سجل دخولك للشراء
                        </a>
                        <a href="{{ route('register') }}" class="btn btn-outline-primary py-1.5" style="font-size: 0.88rem;">
                            <i class="fas fa-user-plus me-1.5"></i>
                            إنشاء حساب جديد
                        </a>
                    </div>
                    @endauth

                    <div class="guarantee-section text-center pt-2 border-top">
                        <div class="d-flex align-items-center justify-content-center text-muted small" style="font-size: 0.76rem;">
                            <i class="fas fa-shield-alt text-success me-1.5"></i>
                            <span class="fw-semibold text-dark me-1">ضمان استرداد المال</span>
                            <span>• خلال 30 يوم</span>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Course Features -->
            <div class="card border-0 shadow-sm mt-3" data-aos="fade-left" data-aos-delay="100">
                <div class="card-body p-3">
                    <h6 class="fw-bold mb-3 small text-dark d-flex align-items-center gap-2">
                        <i class="fas fa-book-open text-primary"></i>
                        <span>{{ $isEnrolled ? 'محتويات الكورس' : 'ما ستحصل عليه' }}</span>
                    </h6>
                    <ul class="list-unstyled mb-0 small">
                        <li class="d-flex align-items-center mb-2">
                            <i class="fas fa-play-circle text-primary me-2"></i>
                            <span>{{ $totalLessons }} درس فيديو</span>
                        </li>
                        <li class="d-flex align-items-center {{ (isset($exams) && $exams->count() > 0) ? 'mb-2' : 'mb-0' }}">
                            <i class="fas fa-clock text-success me-2"></i>
                            <span>{{ $course->getFormattedDurationHours() }} ساعة محتوى</span>
                        </li>
                        @if(isset($exams) && $exams->count() > 0)
                        <li class="d-flex align-items-center mb-0">
                            <i class="fas fa-clipboard-list text-warning me-2"></i>
                            <span>{{ $exams->count() }} اختبار وتقييم</span>
                        </li>
                        @endif
                    </ul>
                </div>
            </div>

            <!-- Share Course -->
            <div class="card border-0 shadow-sm mt-3" data-aos="fade-left" data-aos-delay="200">
                <div class="card-body p-3">
                    <h6 class="fw-bold mb-3">
                        <i class="fas fa-share-alt me-2"></i>
                        شارك الكورس
                    </h6>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary flex-fill" onclick="shareOnFacebook()" aria-label="مشاركة عبر فيسبوك">
                            <i class="fab fa-facebook"></i>
                        </button>
                        <button class="btn btn-outline-info flex-fill" onclick="shareOnTwitter()" aria-label="مشاركة عبر تويتر">
                            <i class="fab fa-twitter"></i>
                        </button>
                        <button class="btn btn-outline-success flex-fill" onclick="shareOnWhatsApp()" aria-label="مشاركة عبر واتساب">
                            <i class="fab fa-whatsapp"></i>
                        </button>
                        <button class="btn btn-outline-secondary flex-fill" onclick="copyLink()" aria-label="نسخ رابط الكورس">
                            <i class="fas fa-link"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

@if($course->preview_video)
<!-- Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0">
            <div class="modal-header border-0">
                <h5 class="modal-title">معاينة الكورس</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="ratio ratio-16x9">
                    <video id="previewLocalVideo" controls class="w-100 rounded-bottom">
                        <source src="{{ $course->preview_video_url }}" type="video/mp4">
                        متصفحك لا يدعم تشغيل الفيديو.
                    </video>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

@push('styles')
<style>
    /* Curriculum Sort Filter Bar */
    .curriculum-sort-filter-bar {
        border-color: rgba(0, 0, 0, 0.08) !important;
    }
    .curriculum-sort-btn {
        background: #ffffff !important;
        color: #0f172a !important;
        border: 1px solid #cbd5e1 !important;
        font-weight: 500;
        transition: all 0.2s ease;
    }
    .curriculum-sort-btn span {
        color: #0f172a !important;
    }
    .curriculum-sort-btn i.fa-chevron-down {
        color: #64748b !important;
    }
    .curriculum-sort-btn:hover {
        background: #f8fafc !important;
        border-color: #94a3b8 !important;
        color: #0f172a !important;
    }

    /* Dark Theme Support for Sort Filter Bar */
    [data-bs-theme="dark"] .curriculum-sort-filter-bar,
    .dark .curriculum-sort-filter-bar {
        border-color: rgba(255, 255, 255, 0.08) !important;
    }
    [data-bs-theme="dark"] .curriculum-sort-btn,
    .dark .curriculum-sort-btn {
        background: #1e293b !important;
        color: #f8fafc !important;
        border: 1px solid rgba(255, 255, 255, 0.16) !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25) !important;
    }
    [data-bs-theme="dark"] .curriculum-sort-btn span,
    .dark .curriculum-sort-btn span {
        color: #f8fafc !important;
    }
    [data-bs-theme="dark"] .curriculum-sort-btn i.fa-chevron-down,
    .dark .curriculum-sort-btn i.fa-chevron-down {
        color: #94a3b8 !important;
    }
    [data-bs-theme="dark"] .curriculum-sort-btn:hover,
    .dark .curriculum-sort-btn:hover {
        background: #28334e !important;
        color: #ffffff !important;
        border-color: rgba(99, 102, 241, 0.45) !important;
    }

    /* Dark Theme Dropdown Menu */
    [data-bs-theme="dark"] .curriculum-sort-filter-bar .dropdown-menu,
    .dark .curriculum-sort-filter-bar .dropdown-menu {
        background: #1e293b !important;
        border: 1px solid rgba(255, 255, 255, 0.12) !important;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4) !important;
    }
    [data-bs-theme="dark"] .curriculum-sort-filter-bar .dropdown-item,
    .dark .curriculum-sort-filter-bar .dropdown-item {
        color: #cbd5e1 !important;
    }
    [data-bs-theme="dark"] .curriculum-sort-filter-bar .dropdown-item:hover,
    .dark .curriculum-sort-filter-bar .dropdown-item:hover {
        background: rgba(255, 255, 255, 0.08) !important;
        color: #ffffff !important;
    }
    [data-bs-theme="dark"] .curriculum-sort-filter-bar .dropdown-item.active,
    .dark .curriculum-sort-filter-bar .dropdown-item.active {
        background: #4f46e5 !important;
        color: #ffffff !important;
    }
    [data-bs-theme="dark"] .curriculum-sort-filter-bar .dropdown-divider,
    .dark .curriculum-sort-filter-bar .dropdown-divider {
        border-top-color: rgba(255, 255, 255, 0.1) !important;
    }

    .course-hero {
        position: relative;
        overflow: hidden;
    }

    .course-hero::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
        opacity: 0.3;
    }

    .preview-container::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.3);
        border-radius: 1rem;
        transition: all 0.3s ease;
    }

    .preview-container:hover::before {
        background: rgba(0, 0, 0, 0.5);
    }

    .nav-pills .nav-link {
        color: #6c757d !important;
        font-weight: 500;
        transition: all 0.3s ease;
    }

    .nav-pills .nav-link:hover {
        color: var(--primary-color) !important;
    }

    .course-tabs .nav-pills .nav-link.active,
    .course-tabs .nav-pills .nav-link.active:hover,
    .course-tabs .nav-pills .nav-link.active:focus,
    .nav-pills .nav-link.active,
    .nav-pills .nav-link.active:hover,
    .nav-pills .nav-link.active:focus {
        background: linear-gradient(135deg, var(--primary-color), var(--primary-dark)) !important;
        color: #ffffff !important;
    }

    .course-tabs .nav-pills .nav-link.active i,
    .nav-pills .nav-link.active i {
        color: #ffffff !important;
    }

    .course-tabs .nav-pills .nav-link.active .badge,
    .nav-pills .nav-link.active .badge {
        background-color: rgba(255, 255, 255, 0.25) !important;
        color: #ffffff !important;
    }

    .lesson-item {
        transition: all 0.3s ease;
        border-radius: 8px;
        margin: 0 -1rem;
        padding: 1rem !important;
    }

    .lesson-item:hover {
        background: rgba(99, 102, 241, 0.05);
        transform: translateX(5px);
    }

    .instructor-stats .text-center {
        padding: 1rem;
        border-radius: 8px;
        background: rgba(99, 102, 241, 0.05);
        transition: all 0.3s ease;
    }

    .instructor-stats .text-center:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .review-item {
        transition: all 0.3s ease;
        border-radius: 8px;
        margin: 0 -1rem;
        padding: 1rem !important;
    }

    .review-item:hover {
        background: rgba(0, 0, 0, 0.02);
    }

    .sticky-top {
        transition: all 0.3s ease;
    }

    @media (max-width: 992px) {
        .sticky-top {
            position: relative !important;
            top: auto !important;
        }
    }

    @keyframes pulse {
        0% {
            transform: scale(0.95);
            box-shadow: 0 0 0 0 rgba(99, 102, 241, 0.4);
        }

        70% {
            transform: scale(1);
            box-shadow: 0 0 0 10px rgba(99, 102, 241, 0);
        }

        100% {
            transform: scale(0.95);
            box-shadow: 0 0 0 0 rgba(99, 102, 241, 0);
        }
    }

    /* Curriculum Header & Badges */
    .curriculum-header-icon {
        width: 44px;
        height: 44px;
        background: linear-gradient(135deg, rgba(99, 102, 241, 0.15), rgba(79, 70, 229, 0.25));
        color: #6366f1;
        border: 1px solid rgba(99, 102, 241, 0.2);
    }

    [data-bs-theme="dark"] .curriculum-header-icon {
        background: linear-gradient(135deg, rgba(99, 102, 241, 0.25), rgba(79, 70, 229, 0.35));
        color: #818cf8;
        border-color: rgba(99, 102, 241, 0.4);
        box-shadow: 0 0 15px rgba(99, 102, 241, 0.2);
    }

    .curriculum-stat-pill {
        background: rgba(99, 102, 241, 0.08);
        color: #475569;
        border: 1px solid rgba(99, 102, 241, 0.15);
        padding: 0.45rem 0.85rem;
        font-size: 0.82rem;
        font-weight: 600;
    }

    [data-bs-theme="dark"] .curriculum-stat-pill {
        background: rgba(30, 41, 59, 0.8);
        color: #cbd5e1;
        border-color: rgba(255, 255, 255, 0.08);
    }

    /* Student Folder Node Styling */
    .student-folder-wrapper {
        margin-bottom: 0.85rem;
    }

    .student-folder-header {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.85rem 1.15rem;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
    }

    [data-bs-theme="dark"] .student-folder-header {
        background: rgba(30, 41, 59, 0.65);
        border: 1px solid rgba(255, 255, 255, 0.08);
        backdrop-filter: blur(8px);
    }

    .student-folder-header:hover {
        background: #f1f5f9;
        border-color: rgba(99, 102, 241, 0.4);
        transform: translateY(-1px);
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.04);
    }

    [data-bs-theme="dark"] .student-folder-header:hover {
        background: rgba(51, 65, 85, 0.7);
        border-color: rgba(99, 102, 241, 0.45);
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.25);
    }

    .student-folder-header.is-open {
        border-color: rgba(99, 102, 241, 0.45);
        background: rgba(99, 102, 241, 0.04);
    }

    [data-bs-theme="dark"] .student-folder-header.is-open {
        border-color: rgba(99, 102, 241, 0.55);
        background: rgba(30, 41, 59, 0.85);
    }

    .folder-icon-box {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, rgba(245, 158, 11, 0.15), rgba(251, 191, 36, 0.1));
        color: #f59e0b;
        border: 1px solid rgba(245, 158, 11, 0.25);
        font-size: 1.1rem;
        transition: all 0.25s ease;
        flex-shrink: 0;
    }

    [data-bs-theme="dark"] .folder-icon-box {
        background: linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(217, 119, 6, 0.15));
        border-color: rgba(245, 158, 11, 0.35);
        color: #fbbf24;
        box-shadow: 0 0 12px rgba(245, 158, 11, 0.15);
    }

    .student-folder-header:hover .folder-icon-box {
        transform: scale(1.05);
    }

    .folder-title {
        font-size: 0.98rem;
        font-weight: 700;
        color: #1e293b;
        transition: color 0.2s ease;
    }

    [data-bs-theme="dark"] .folder-title {
        color: #f1f5f9;
    }

    .student-folder-header:hover .folder-title {
        color: #4f46e5;
    }

    [data-bs-theme="dark"] .student-folder-header:hover .folder-title {
        color: #818cf8;
    }

    .folder-badge {
        background: rgba(148, 163, 184, 0.12);
        color: #64748b;
        border: 1px solid rgba(148, 163, 184, 0.2);
        font-size: 0.8rem;
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
    }

    [data-bs-theme="dark"] .folder-badge {
        background: rgba(51, 65, 85, 0.6);
        color: #94a3b8;
        border-color: rgba(255, 255, 255, 0.08);
    }

    .folder-chevron-circle {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: rgba(99, 102, 241, 0.08);
        color: #6366f1;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }

    [data-bs-theme="dark"] .folder-chevron-circle {
        background: rgba(99, 102, 241, 0.18);
        color: #a5b4fc;
    }

    .student-folder-header:hover .folder-chevron-circle {
        background: #6366f1;
        color: #ffffff;
    }

    .folder-children-container {
        padding-right: 1.15rem;
        padding-left: 0.5rem;
        padding-top: 0.4rem;
        position: relative;
    }

    .folder-children-container::before {
        content: '';
        position: absolute;
        top: 0.5rem;
        bottom: 0.5rem;
        right: 0.35rem;
        width: 2px;
        background: linear-gradient(180deg, rgba(99, 102, 241, 0.35), rgba(99, 102, 241, 0.05));
        border-radius: 2px;
    }

    [data-bs-theme="dark"] .folder-children-container::before {
        background: linear-gradient(180deg, rgba(99, 102, 241, 0.5), rgba(99, 102, 241, 0.08));
    }

    /* Student Lesson Node Styling */
    .student-lesson-card {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.85);
        border-radius: 10px;
        transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
    }

    [data-bs-theme="dark"] .student-lesson-card {
        background: rgba(15, 23, 42, 0.55);
        border: 1px solid rgba(255, 255, 255, 0.05);
    }

    .student-lesson-card:hover {
        transform: translateX(-4px);
        border-color: rgba(99, 102, 241, 0.35);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
    }

    [data-bs-theme="dark"] .student-lesson-card:hover {
        background: rgba(30, 41, 59, 0.75);
        border-color: rgba(99, 102, 241, 0.45);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
    }

    .lesson-title-text {
        font-size: 0.94rem;
        font-weight: 600;
        color: #1e293b;
        margin: 0;
    }

    [data-bs-theme="dark"] .lesson-title-text {
        color: #f8fafc;
    }

    .lesson-type-squircle {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        background: rgba(99, 102, 241, 0.08);
        border: 1px solid rgba(99, 102, 241, 0.12);
        flex-shrink: 0;
    }

    [data-bs-theme="dark"] .lesson-type-squircle {
        background: rgba(99, 102, 241, 0.15);
        border-color: rgba(255, 255, 255, 0.08);
    }

    .lesson-action-btn {
        transition: all 0.2s ease;
        font-weight: 600;
    }

    .lesson-action-btn:hover {
        transform: scale(1.04);
    }

    /* Mobile View Refinements */
    @media (max-width: 576px) {
        /* Fix Navigation Tabs Wrapping */
        .course-tabs .nav-pills {
            display: flex;
            flex-wrap: nowrap !important;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            padding: 4px;
            gap: 4px;
        }

        .course-tabs .nav-pills::-webkit-scrollbar {
            display: none;
        }

        .course-tabs .nav-link {
            font-size: 0.82rem !important;
            padding: 0.45rem 0.85rem !important;
            white-space: nowrap !important;
            flex: 0 0 auto !important;
        }

        /* Curriculum Header on Mobile */
        .curriculum-header-icon {
            width: 36px;
            height: 36px;
            font-size: 0.85rem;
        }

        .curriculum-stat-pill {
            padding: 0.3rem 0.65rem;
            font-size: 0.74rem;
        }

        /* Folder Header on Mobile */
        .student-folder-header {
            padding: 0.65rem 0.75rem !important;
            border-radius: 10px;
        }

        .folder-icon-box {
            width: 34px !important;
            height: 34px !important;
            font-size: 0.95rem !important;
            border-radius: 8px !important;
        }

        .folder-title {
            font-size: 0.88rem !important;
        }

        .folder-badge {
            font-size: 0.72rem !important;
            padding: 0.2rem 0.5rem !important;
        }

        .folder-chevron-circle {
            width: 26px !important;
            height: 26px !important;
            font-size: 0.7rem !important;
        }

        .folder-children-container {
            padding-right: 0.65rem !important;
            padding-left: 0 !important;
            padding-top: 0.35rem !important;
        }

        .folder-children-container::before {
            right: 0.15rem !important;
        }

        /* Lesson Card on Mobile */
        .student-lesson-card {
            padding: 0.55rem 0.65rem !important;
            border-radius: 9px;
            margin-bottom: 0.35rem !important;
        }

        .lesson-type-squircle {
            width: 32px !important;
            height: 32px !important;
            font-size: 0.85rem !important;
            border-radius: 8px !important;
        }

        .lesson-title-text {
            font-size: 0.85rem !important;
            line-height: 1.35 !important;
        }

        .lesson-action-btn {
            width: 32px !important;
            height: 32px !important;
            padding: 0 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            border-radius: 50% !important;
            flex-shrink: 0 !important;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    // Share Functions
    function shareOnFacebook() {
        const url = encodeURIComponent(window.location.href);
        const title = encodeURIComponent('{{ $course->title }}');
        window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}`, '_blank', 'width=600,height=400');
    }

    function shareOnTwitter() {
        const url = encodeURIComponent(window.location.href);
        const title = encodeURIComponent('{{ $course->title }}');
        window.open(`https://twitter.com/intent/tweet?url=${url}&text=${title}`, '_blank', 'width=600,height=400');
    }

    function shareOnWhatsApp() {
        const url = encodeURIComponent(window.location.href);
        const title = encodeURIComponent('{{ $course->title }}');
        window.open(`https://wa.me/?text=${title} ${url}`, '_blank');
    }

    function copyLink() {
        navigator.clipboard.writeText(window.location.href).then(() => {
            // Show toast notification
            const toast = document.createElement('div');
            toast.className = 'toast align-items-center text-white bg-success border-0 position-fixed top-0 end-0 m-3';
            toast.style.zIndex = '1060';
            toast.innerHTML = `
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fas fa-check me-2"></i>
                        تم نسخ الرابط بنجاح!
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            `;
            document.body.appendChild(toast);
            const bsToast = new bootstrap.Toast(toast);
            bsToast.show();

            setTimeout(() => {
                document.body.removeChild(toast);
            }, 3000);
        });
    }

    // Smooth scroll to tabs
    document.querySelectorAll('[data-bs-toggle="pill"]').forEach(tab => {
        tab.addEventListener('shown.bs.tab', function() {
            document.getElementById('courseTab').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        });
    });

    // Auto-play preview video when modal opens
    const previewModal = document.getElementById('previewModal');
    if (previewModal) {
        previewModal.addEventListener('shown.bs.modal', function() {
            const video = this.querySelector('video');
            if (video) {
                video.play();
            }
            const iframe = this.querySelector('iframe');
            if (iframe) {
                const src = iframe.src;
                iframe.src = src + '?autoplay=1';
            }
        });

        previewModal.addEventListener('hidden.bs.modal', function() {
            const video = this.querySelector('video');
            if (video) {
                video.pause();
                video.currentTime = 0;
            }
            const iframe = this.querySelector('iframe');
            if (iframe) {
                iframe.src = iframe.src.replace('?autoplay=1', '');
            }
        });
    }

    // Collect selected lessons and go to lessons pay page with query
    document.getElementById('proceedLessonsBtn')?.addEventListener('click', function(e) {
        e.preventDefault();
        const checkboxes = document.querySelectorAll('.lesson-select');
        const selected = Array.from(checkboxes).filter(cb => cb.checked).map(cb => cb.value);
        const url = new URL(`{{ route('student.courses.lessons.pay.create', $course) }}`);
        selected.forEach(id => url.searchParams.append('lessons[]', id));
        window.location.href = url.toString();
    });

    // Course Details Curriculum Sorting (in-place per chapter)
    function applyShowCurriculumSort(sortType, element) {
        if (element) {
            document.querySelectorAll('.curriculum-sort-filter-bar .dropdown-item').forEach(el => el.classList.remove('active'));
            element.classList.add('active');
            const labelText = element.querySelector('span')?.innerText;
            const currentSortLabel = document.getElementById('currentShowSortLabel');
            if (currentSortLabel && labelText) currentSortLabel.innerText = labelText;
        }

        localStorage.setItem('show_curriculum_sort_pref', sortType);

        const treeRoot = document.getElementById('studentCurriculumTree');
        if (!treeRoot) return;

        // Collect all folder children containers and the root tree
        const containers = Array.from(treeRoot.querySelectorAll('.folder-children-container'));
        containers.push(treeRoot);

        const typePriority = { 'video': 1, 'pdf': 2, 'image': 3, 'file': 4, 'quiz': 99 };

        containers.forEach(container => {
            const items = Array.from(container.children).filter(el => el.classList.contains('student-lesson-card'));
            if (items.length <= 1) return;

            const lastItem = items[items.length - 1];
            const nextSibling = lastItem.nextSibling;

            items.sort((a, b) => {
                if (sortType === 'type') {
                    const priorityA = typePriority[a.dataset.type] || 99;
                    const priorityB = typePriority[b.dataset.type] || 99;
                    if (priorityA !== priorityB) return priorityA - priorityB;
                    return (parseInt(a.dataset.order) || 0) - (parseInt(b.dataset.order) || 0);
                } else if (sortType === 'date_desc') {
                    const dateA = parseInt(a.dataset.date) || 0;
                    const dateB = parseInt(b.dataset.date) || 0;
                    if (dateA !== dateB) return dateB - dateA;
                    return (parseInt(a.dataset.order) || 0) - (parseInt(b.dataset.order) || 0);
                } else if (sortType === 'date_asc') {
                    const dateA = parseInt(a.dataset.date) || 0;
                    const dateB = parseInt(b.dataset.date) || 0;
                    if (dateA !== dateB) return dateA - dateB;
                    return (parseInt(a.dataset.order) || 0) - (parseInt(b.dataset.order) || 0);
                } else if (sortType === 'title') {
                    const titleA = a.dataset.title || '';
                    const titleB = b.dataset.title || '';
                    const diff = titleA.localeCompare(titleB, 'ar');
                    if (diff !== 0) return diff;
                    return (parseInt(a.dataset.order) || 0) - (parseInt(b.dataset.order) || 0);
                } else {
                    // 'default' - restores original order
                    return (parseInt(a.dataset.order) || 0) - (parseInt(b.dataset.order) || 0);
                }
            });

            items.forEach(item => {
                container.insertBefore(item, nextSibling);
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        const savedSort = localStorage.getItem('show_curriculum_sort_pref');
        if (savedSort && savedSort !== 'default') {
            const targetBtn = document.querySelector(`.curriculum-sort-filter-bar button[onclick*="'${savedSort}'"]`);
            if (targetBtn) {
                applyShowCurriculumSort(savedSort, targetBtn);
            }
        }
    });
</script>
@endpush
@endsection