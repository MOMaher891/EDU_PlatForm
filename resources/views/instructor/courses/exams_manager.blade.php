@extends('layouts.app')

@section('title', 'إدارة الامتحانات والتحكم بالوصول - ' . $course->title)

@section('content')
<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.courses.show', $course) }}">{{ $course->title }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">إدارة الامتحانات والتحكم بالوصول</li>
        </ol>
    </nav>

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1">إدارة الامتحانات وبوابات العبور</h1>
            <p class="text-muted mb-0">كورس: {{ $course->title }}</p>
        </div>
        <div>
            <a href="{{ route($routePrefix . '.courses.show', $course) }}" class="btn btn-outline-secondary me-2">
                <i class="fas fa-arrow-right me-1"></i> العودة للكورس
            </a>
            <a href="{{ route($routePrefix . '.courses.exams.create', $course) }}" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> إنشاء اختبار جديد
            </a>
        </div>
    </div>

    <!-- Stats Row -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3 rounded-3" style="background: var(--bs-card-bg, #ffffff);">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 text-primary me-3 flex-shrink-0">
                        <i class="fas fa-file-alt fa-2x"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1 fs-7">إجمالي الاختبارات</h6>
                        <h3 class="fw-bold mb-0 text-body">{{ $exams->count() }}</h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3 rounded-3" style="background: var(--bs-card-bg, #ffffff);">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-warning bg-opacity-10 p-3 text-warning me-3 flex-shrink-0">
                        <i class="fas fa-clock fa-2x"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1 fs-7">محاولات بانتظار التقييم اليدوي</h6>
                        <h3 class="fw-bold mb-0 text-body">{{ $pendingAttempts->count() }}</h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3 rounded-3" style="background: var(--bs-card-bg, #ffffff);">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-success bg-opacity-10 p-3 text-success me-3 flex-shrink-0">
                        <i class="fas fa-user-shield fa-2x"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1 fs-7">الاستثناءات الممنوحة</h6>
                        <h3 class="fw-bold mb-0 text-body">
                            {{ $lessons->flatMap(fn($l) => $l->exceptions)->count() }}
                        </h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="card exams-table-card shadow-sm mb-4">
        <div class="card-header border-0 pt-3 pb-0 px-4" style="background: transparent;">
            <ul class="nav nav-tabs exams-nav-tabs" id="examsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold" id="exams-tab" data-bs-toggle="tab" data-bs-target="#exams-content" type="button" role="tab" aria-controls="exams-content" aria-selected="true">
                        <i class="fas fa-graduation-cap me-1.5 text-primary"></i> الاختبارات
                        @if($exams->count() > 0)
                            <span class="badge bg-primary bg-opacity-15 text-primary ms-1 px-2 rounded-pill font-monospace fs-8">{{ $exams->count() }}</span>
                        @endif
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold position-relative" id="grading-tab" data-bs-toggle="tab" data-bs-target="#grading-content" type="button" role="tab" aria-controls="grading-content" aria-selected="false">
                        <i class="fas fa-check-double me-1.5 text-warning"></i> التقييم اليدوي
                        @if($pendingAttempts->count() > 0)
                        <span class="badge rounded-pill bg-danger ms-1 px-2 fs-8">
                            {{ $pendingAttempts->count() }}
                        </span>
                        @endif
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold" id="gatekeeping-tab" data-bs-toggle="tab" data-bs-target="#gatekeeping-content" type="button" role="tab" aria-controls="gatekeeping-content" aria-selected="false">
                        <i class="fas fa-key me-1.5 text-info"></i> شروط العبور والاستثناءات
                    </button>
                </li>
            </ul>
        </div>
        <div class="card-body p-0">
            <div class="tab-content" id="examsTabsContent">

                <!-- Tab 1: Exams List -->
                <div class="tab-pane fade show active" id="exams-content" role="tabpanel" aria-labelledby="exams-tab">
                    @if($exams->isEmpty())
                    <div class="text-center py-5">
                        <i class="fas fa-file-signature fa-3x text-muted opacity-30 mb-3"></i>
                        <h5 class="text-muted fw-bold">لا يوجد اختبارات مضافة حالياً</h5>
                        <p class="text-secondary mb-3 small">أنشئ اختبارات لتقييم أداء الطلاب وقفل أجزاء المقرر بناءً عليها.</p>
                        <a href="{{ route($routePrefix . '.courses.exams.create', $course) }}" class="btn btn-primary btn-sm rounded-pill px-3">
                            <i class="fas fa-plus me-1"></i> إنشاء أول اختبار
                        </a>
                    </div>
                    @else
                    <div class="table-responsive">
                        <table class="table exams-custom-table align-middle">
                            <thead>
                                <tr>
                                    <th style="min-width: 260px;">عنوان الاختبار</th>
                                    <th class="text-center" style="width: 110px;">عدد الأسئلة</th>
                                    <th class="text-center" style="width: 120px;">الدرجة الكلية</th>
                                    <th class="text-center" style="width: 120px;">الحد الأدنى للنجاح</th>
                                    <th class="text-center" style="width: 110px;">حالة النشر</th>
                                    <th style="min-width: 180px;">إظهار الإجابات النموذجية</th>
                                    <th class="text-end" style="min-width: 220px;">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($exams as $exam)
                                @php
                                    $modeLabels = [
                                        'immediately' => 'فوراً بعد الحل',
                                        'after_exam_ends' => 'بعد نهاية موعد الاختبار',
                                        'specific_date' => 'في تاريخ محدد',
                                        'manual' => 'تحكم يدوي',
                                        'never' => 'مخفية دائماً'
                                    ];
                                    $modeLabel = $modeLabels[$exam->show_answers_mode] ?? $exam->show_answers_mode;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-bold fs-6 text-body mb-1">{{ $exam->title }}</div>
                                        <div class="d-flex align-items-center gap-2 text-muted small mb-1.5 flex-wrap fs-8">
                                            <span><i class="fas fa-stopwatch text-warning me-1"></i>مدة الحل: <strong class="text-body font-monospace">{{ $exam->duration_minutes }}</strong> دقيقة</span>
                                            <span class="opacity-30">•</span>
                                            <span><i class="fas fa-redo text-info me-1"></i>محاولات: <strong class="text-body font-monospace">{{ $exam->max_attempts }}</strong></span>
                                        </div>
                                        <div>
                                            @if($exam->isAlwaysAvailable())
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill fs-8">
                                                    <i class="fas fa-infinity me-1"></i> متاح طول العمر
                                                </span>
                                            @else
                                                <span class="exam-date-pill">
                                                    <i class="far fa-calendar-alt text-primary"></i>
                                                    <span>{{ $exam->start_time ? $exam->start_time->format('d/m/Y H:i') : 'من الآن' }}</span>
                                                    <i class="fas fa-arrow-left text-muted fs-8"></i>
                                                    <span>{{ $exam->end_time ? $exam->end_time->format('d/m/Y H:i') : 'مفتوح' }}</span>
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-secondary bg-opacity-10 text-body border px-2.5 py-1 font-monospace fs-8">
                                            <i class="fas fa-list-ol me-1 text-secondary"></i>{{ $exam->questions_count }} أسئلة
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-1 font-monospace fs-8">
                                            <i class="fas fa-star me-1 text-warning"></i>{{ (float)$exam->total_marks }} درجة
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2.5 py-1 font-monospace fs-8">
                                            <i class="fas fa-chart-pie me-1"></i>{{ $exam->pass_percentage }}%
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        @if($exam->is_published)
                                        <span class="badge rounded-pill bg-success bg-opacity-15 text-success border border-success border-opacity-25 px-2.5 py-1 fs-8">
                                            <i class="fas fa-check-circle me-1"></i> منشور
                                        </span>
                                        @else
                                        <span class="badge rounded-pill bg-warning bg-opacity-15 text-warning border border-warning border-opacity-25 px-2.5 py-1 fs-8">
                                            <i class="fas fa-pencil-alt me-1"></i> مسودة
                                        </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                                @if($exam->is_answers_visible)
                                                <span class="badge rounded-pill bg-success bg-opacity-15 text-success border border-success border-opacity-25 px-2 py-1 fs-8">
                                                    <i class="fas fa-eye me-1"></i> مرئية للطلاب
                                                </span>
                                                @else
                                                <span class="badge rounded-pill bg-danger bg-opacity-15 text-danger border border-danger border-opacity-25 px-2 py-1 fs-8">
                                                    <i class="fas fa-eye-slash me-1"></i> مخفية
                                                </span>
                                                @endif

                                                <form action="{{ route($routePrefix . '.exams.toggle-answers', $exam) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-0 fs-8" title="تبديل حالة الإظهار يدوياً">
                                                        <i class="fas fa-sync-alt me-1"></i> تبديل
                                                    </button>
                                                </form>
                                            </div>
                                            <small class="text-muted fs-8">الوضع: <span class="fw-semibold text-body">{{ $modeLabel }}</span></small>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex align-items-center justify-content-end gap-1.5 flex-wrap">
                                            <a href="{{ route($routePrefix . '.exams.attempts', $exam) }}" class="btn btn-sm btn-outline-info rounded-pill px-2.5 py-1 action-btn-pill" title="عرض نتائج ومحاولات الطلاب">
                                                <i class="fas fa-users"></i>
                                                <span>المحاولات</span>
                                            </a>
                                            <a href="{{ route($routePrefix . '.exams.edit', $exam) }}" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 action-btn-pill" title="تعديل الاختبار والأسئلة">
                                                <i class="fas fa-edit"></i>
                                                <span>تعديل</span>
                                            </a>
                                            <form action="{{ route($routePrefix . '.exams.destroy', $exam) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من رغبتك في حذف هذا الاختبار بشكل نهائي؟')" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1 action-btn-pill" title="حذف الاختبار">
                                                    <i class="fas fa-trash-alt"></i>
                                                    <span>حذف</span>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>

                <!-- Tab 2: Manual Grading Queue -->
                <div class="tab-pane fade" id="grading-content" role="tabpanel" aria-labelledby="grading-tab">
                    @if($pendingAttempts->isEmpty())
                    <div class="text-center py-5">
                        <i class="fas fa-clipboard-check fa-3x text-muted opacity-30 mb-3"></i>
                        <h5 class="text-muted">لا يوجد إجابات معلقة بانتظار التقييم</h5>
                        <p class="text-secondary small">عندما يسلم الطالب إجابة تحتوي على أسئلة مقالية، ستظهر هنا لتقييمها يدوياً.</p>
                    </div>
                    @else
                    <div class="table-responsive">
                        <table class="table exams-custom-table align-middle">
                            <thead>
                                <tr>
                                    <th>الطالب</th>
                                    <th>الاختبار</th>
                                    <th>تاريخ التقديم</th>
                                    <th class="text-center">الدرجة الحالية</th>
                                    <th class="text-end">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pendingAttempts as $attempt)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="https://ui-avatars.com/api/?name={{ urlencode($attempt->student->name) }}&background=eef2ff&color=4f46e5&size=32" class="rounded-circle me-2" alt="">
                                            <div>
                                                <div class="fw-bold text-body">{{ $attempt->student->name }}</div>
                                                <small class="text-muted fs-8">{{ $attempt->student->email }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-body mb-0.5">{{ $attempt->exam->title }}</div>
                                        <small class="text-muted fs-8">درجة النجاح: {{ $attempt->exam->pass_percentage }}%</small>
                                    </td>
                                    <td class="font-monospace fs-8 text-muted">
                                        {{ $attempt->submitted_at ? $attempt->submitted_at->format('d/m/Y H:i') : '' }}
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-warning bg-opacity-15 text-warning border border-warning border-opacity-25 font-monospace px-2.5 py-1 fs-8">
                                            {{ (float)$attempt->score }} / {{ (float)$attempt->exam->total_marks }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route($routePrefix . '.exam-attempts.grade', $attempt) }}" class="btn btn-sm btn-primary rounded-pill px-3 py-1 fs-8">
                                            <i class="fas fa-pen-nib me-1"></i> بدء التقييم
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>

                <!-- Tab 3: Prerequisite Gatekeeping & Exceptions -->
                <div class="tab-pane fade" id="gatekeeping-content" role="tabpanel" aria-labelledby="gatekeeping-tab">
                    <p class="text-secondary small mb-4">
                        <i class="fas fa-info-circle me-1"></i>
                        يمكنك هنا ربط دروس معينة باجتياز اختبار مسبق كشرط عبور، كما يمكنك منح استثناءات يدوية (باي باس) لطلاب محددين ليتخطوا الشرط دون اجتياز الاختبار.
                    </p>

                    @php $hasPrereqs = false; @endphp
                    <div class="row g-4">
                        @foreach($lessons as $lesson)
                        @if($lesson->prerequisite_exam_id)
                        @php $hasPrereqs = true; @endphp
                        <div class="col-12 col-lg-6">
                            <div class="card border border-light shadow-sm bg-light bg-opacity-10">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-1"><i class="fas fa-book-open me-2 text-primary"></i>{{ $lesson->title }}</h6>
                                            <span class="badge bg-primary bg-opacity-10 text-primary small">
                                                يتطلب اجتياز: {{ $lesson->prerequisiteExam->title }}
                                            </span>
                                            <span class="badge bg-info bg-opacity-10 text-info small font-monospace">
                                                درجة النجاح: {{ $lesson->required_pass_percentage }}%
                                            </span>
                                            @if($lesson->is_prerequisite_mandatory)
                                            <span class="badge bg-danger bg-opacity-10 text-danger small">إجباري</span>
                                            @else
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary small">اختياري</span>
                                            @endif
                                        </div>
                                        <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#exceptionModal-{{ $lesson->id }}">
                                            <i class="fas fa-user-plus me-1"></i> منح استثناء طوارئ
                                        </button>
                                    </div>

                                    <!-- Exceptions List for this lesson -->
                                    <div class="exception-list mt-3">
                                        <span class="text-secondary fw-semibold d-block small mb-2">الطلاب المستثنون من القيد:</span>
                                        @if($lesson->exceptions->isEmpty())
                                        <div class="text-muted small py-2 border-dashed rounded text-center">لا يوجد استثناءات ممنوحة لهذا الدرس حالياً.</div>
                                        @else
                                        <ul class="list-group list-group-flush rounded border-0">
                                            @foreach($lesson->exceptions as $exception)
                                            <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3 bg-transparent border-light">
                                                <div class="d-flex align-items-center">
                                                    <img src="https://ui-avatars.com/api/?name={{ urlencode($exception->student->name) }}&background=f0fdf4&color=166534&size=24" class="rounded-circle me-2" alt="">
                                                    <div>
                                                        <span class="text-dark fw-semibold small">{{ $exception->student->name }}</span>
                                                        <span class="text-muted small fs-7">(بواسطة: {{ $exception->granter->name }})</span>
                                                    </div>
                                                </div>
                                                <form action="{{ route($routePrefix . '.lessons.exceptions.destroy', ['lesson' => $lesson, 'exception' => $exception]) }}" method="POST" onsubmit="return confirm('هل تريد بالتأكيد إلغاء الاستثناء لهذا الطالب؟')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-link text-danger p-0 text-decoration-none small">
                                                        <i class="fas fa-user-times"></i> إلغاء
                                                    </button>
                                                </form>
                                            </li>
                                            @endforeach
                                        </ul>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>


                        @endif
                        @endforeach
                    </div>

                    @if(!$hasPrereqs)
                    <div class="text-center py-5">
                        <i class="fas fa-key fa-3x text-muted opacity-30 mb-3"></i>
                        <h5 class="text-muted">لا يوجد شروط عبور مفعّلة حالياً</h5>
                        <p class="text-secondary small">لإضافة شرط عبور لدرس، اذهب إلى مستكشف محتوى الكورس وافتح إعدادات تعديل الدرس لربطه باختبار متطلب مسبق.</p>
                    </div>
                    @endif
                </div>

            </div>
        </div>
    </div>

    <!-- Render all modals outside of layout containers to prevent z-index backdrop overlay issues -->
    @foreach($lessons as $lesson)
    @if($lesson->prerequisite_exam_id)
    <div class="modal fade" id="exceptionModal-{{ $lesson->id }}" tabindex="-1" aria-labelledby="exceptionModalLabel-{{ $lesson->id }}" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="exceptionModalLabel-{{ $lesson->id }}">منح استثناء عبور درس</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route($routePrefix . '.lessons.exceptions.store', $lesson) }}" method="POST">
                    @csrf
                    <div class="modal-body py-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold">اسم الدرس المستهدف</label>
                            <input type="text" class="form-control bg-light" value="{{ $lesson->title }}" readonly disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-success">المتطلب المسبق المقفل</label>
                            <input type="text" class="form-control bg-light text-muted" value="{{ $lesson->prerequisiteExam->title }}" readonly disabled>
                        </div>
                        <div class="mb-3">
                            <label for="studentSelect-{{ $lesson->id }}" class="form-label fw-bold">اختر الطالب لمنحه إذن العبور التلقائي</label>
                            <select class="form-select" id="studentSelect-{{ $lesson->id }}" name="student_id" required>
                                <option value="" disabled selected>اختر الطالب...</option>
                                @foreach($students as $student)
                                <!-- Skip students who already have an exception -->
                                @if(!$lesson->exceptions->contains('student_id', $student->id))
                                <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->email }})</option>
                                @endif
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-success">منح الاستثناء بنجاح</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
    @endforeach
</div>

<style>
    .exams-table-card {
        border-radius: 16px;
        overflow: hidden;
        border: 1px solid rgba(226, 232, 240, 0.8) !important;
        background: var(--bs-card-bg, #ffffff);
    }
    [data-bs-theme="dark"] .exams-table-card {
        border-color: rgba(255, 255, 255, 0.08) !important;
        background: #1e293b;
    }
    
    .exams-nav-tabs {
        border-bottom: 1px solid rgba(226, 232, 240, 0.8) !important;
    }
    [data-bs-theme="dark"] .exams-nav-tabs {
        border-bottom-color: rgba(255, 255, 255, 0.08) !important;
    }
    .exams-nav-tabs .nav-link {
        color: var(--bs-secondary-color, #64748b);
        border: none !important;
        border-bottom: 2px solid transparent !important;
        padding: 10px 18px;
        transition: all 0.2s ease;
    }
    .exams-nav-tabs .nav-link:hover {
        color: var(--bs-primary, #6366f1);
    }
    .exams-nav-tabs .nav-link.active {
        color: var(--bs-primary, #6366f1) !important;
        background: transparent !important;
        border-bottom: 2px solid var(--bs-primary, #6366f1) !important;
    }

    .exams-custom-table {
        margin-bottom: 0;
        min-width: 1000px;
    }
    .exams-custom-table thead th {
        background: rgba(99, 102, 241, 0.04) !important;
        color: var(--bs-body-color, #475569) !important;
        font-size: 0.82rem;
        font-weight: 700;
        letter-spacing: 0.3px;
        border-bottom: 1px solid rgba(226, 232, 240, 0.9) !important;
        padding: 14px 16px;
        white-space: nowrap;
    }
    [data-bs-theme="dark"] .exams-custom-table thead th {
        background: rgba(255, 255, 255, 0.03) !important;
        border-bottom-color: rgba(255, 255, 255, 0.08) !important;
        color: #94a3b8 !important;
    }
    .exams-custom-table tbody tr {
        border-bottom: 1px solid rgba(226, 232, 240, 0.6);
        transition: background-color 0.15s ease;
    }
    [data-bs-theme="dark"] .exams-custom-table tbody tr {
        border-bottom-color: rgba(255, 255, 255, 0.05);
    }
    .exams-custom-table tbody tr:hover {
        background-color: rgba(99, 102, 241, 0.03) !important;
    }
    [data-bs-theme="dark"] .exams-custom-table tbody tr:hover {
        background-color: rgba(255, 255, 255, 0.03) !important;
    }
    .exams-custom-table td {
        padding: 14px 16px;
        vertical-align: middle;
    }
    .exam-date-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-family: monospace;
        white-space: nowrap;
        background: rgba(99, 102, 241, 0.06);
        border: 1px solid rgba(99, 102, 241, 0.15);
        color: var(--bs-body-color, #475569);
    }
    [data-bs-theme="dark"] .exam-date-pill {
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(255, 255, 255, 0.1);
        color: #cbd5e1;
    }
    .action-btn-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 11px;
        border-radius: 20px;
        font-size: 0.78rem;
        font-weight: 600;
        white-space: nowrap;
        transition: all 0.2s ease;
    }
</style>
@endsection