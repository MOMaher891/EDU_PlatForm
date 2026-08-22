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
            <div class="card border-0 shadow-sm p-3 bg-white">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 text-primary me-3">
                        <i class="fas fa-file-alt fa-2x"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1">إجمالي الاختبارات</h6>
                        <h4 class="fw-bold mb-0 text-dark">{{ $exams->count() }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3 bg-white">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-warning bg-opacity-10 p-3 text-warning me-3">
                        <i class="fas fa-clock fa-2x"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1">محاولات بانتظار التقييم اليدوي</h6>
                        <h4 class="fw-bold mb-0 text-dark">{{ $pendingAttempts->count() }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3 bg-white">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-success bg-opacity-10 p-3 text-success me-3">
                        <i class="fas fa-user-shield fa-2x"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1">الاستثناءات الممنوحة</h6>
                        <h4 class="fw-bold mb-0 text-dark">
                            {{ $lessons->flatMap(fn($l) => $l->exceptions)->count() }}
                        </h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="card border-0 shadow-sm bg-white mb-4">
        <div class="card-header bg-white border-0 pt-3">
            <ul class="nav nav-tabs card-header-tabs" id="examsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-semibold" id="exams-tab" data-bs-toggle="tab" data-bs-target="#exams-content" type="button" role="tab" aria-controls="exams-content" aria-selected="true">
                        <i class="fas fa-graduation-cap me-1"></i> الاختبارات
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold position-relative" id="grading-tab" data-bs-toggle="tab" data-bs-target="#grading-content" type="button" role="tab" aria-controls="grading-content" aria-selected="false">
                        <i class="fas fa-check-double me-1"></i> التقييم اليدوي
                        @if($pendingAttempts->count() > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                {{ $pendingAttempts->count() }}
                            </span>
                        @endif
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold" id="gatekeeping-tab" data-bs-toggle="tab" data-bs-target="#gatekeeping-content" type="button" role="tab" aria-controls="gatekeeping-content" aria-selected="false">
                        <i class="fas fa-key me-1"></i> شروط العبور والاستثناءات
                    </button>
                </li>
            </ul>
        </div>
        <div class="card-body p-4">
            <div class="tab-content" id="examsTabsContent">
                
                <!-- Tab 1: Exams List -->
                <div class="tab-pane fade show active" id="exams-content" role="tabpanel" aria-labelledby="exams-tab">
                    @if($exams->isEmpty())
                        <div class="text-center py-5">
                            <i class="fas fa-file-signature fa-3x text-muted opacity-30 mb-3"></i>
                            <h5 class="text-muted">لا يوجد اختبارات مضافة حالياً</h5>
                            <p class="text-secondary mb-3 small">أنشئ اختبارات لتقييم أداء الطلاب وقفل أجزاء المنهج بناءً عليها.</p>
                            <a href="{{ route($routePrefix . '.courses.exams.create', $course) }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus me-1"></i> إنشاء أول اختبار
                            </a>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light text-secondary small text-uppercase">
                                    <tr>
                                        <th>عنوان الاختبار</th>
                                        <th>عدد الأسئلة</th>
                                        <th>الدرجة الكلية</th>
                                        <th>الحد الأدنى للنجاح</th>
                                        <th>حالة النشر</th>
                                        <th>إظهار الإجابات النموذجية</th>
                                        <th class="text-end">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($exams as $exam)
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-dark">{{ $exam->title }}</div>
                                                <small class="text-muted font-monospace">مدة الحل: {{ $exam->duration_minutes }} دقيقة | محاولات: {{ $exam->max_attempts }}</small>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary">{{ $exam->questions_count }} سؤال</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary bg-opacity-10 text-primary font-monospace">{{ (float)$exam->total_marks }} درجة</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-info bg-opacity-10 text-info font-monospace">{{ $exam->pass_percentage }}%</span>
                                            </td>
                                            <td>
                                                @if($exam->is_published)
                                                    <span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-check-circle me-1"></i> منشور</span>
                                                @else
                                                    <span class="badge bg-warning bg-opacity-10 text-warning"><i class="fas fa-edit me-1"></i> مسودة</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    @if($exam->is_answers_visible)
                                                        <span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-eye me-1"></i> مرئية</span>
                                                    @else
                                                        <span class="badge bg-danger bg-opacity-10 text-danger"><i class="fas fa-eye-slash me-1"></i> مخفية</span>
                                                    @endif

                                                    <form action="{{ route($routePrefix . '.exams.toggle-answers', $exam) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary p-1 py-0 fs-7" title="تبديل حالة إظهار الإجابات يدوياً">
                                                            <i class="fas fa-sync-alt"></i> تبديل يدوياً
                                                        </button>
                                                    </form>
                                                </div>
                                                <small class="text-muted d-block mt-1">الوضع الحالي: <span class="fw-semibold">{{ $exam->show_answers_mode }}</span></small>
                                            </td>
                                            <td class="text-end">
                                                <div class="d-flex justify-content-end gap-2">
                                                    <a href="{{ route($routePrefix . '.exams.attempts', $exam) }}" class="btn btn-sm btn-outline-info" title="عرض محاولات الطلاب ونتائجهم">
                                                        <i class="fas fa-users"></i> المحاولات
                                                    </a>
                                                    <a href="{{ route($routePrefix . '.exams.edit', $exam) }}" class="btn btn-sm btn-outline-primary" title="تعديل الاختبار والأسئلة">
                                                        <i class="fas fa-edit"></i> تعديل
                                                    </a>
                                                    <form action="{{ route($routePrefix . '.exams.destroy', $exam) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من رغبتك في حذف هذا الاختبار بشكل نهائي؟')" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف">
                                                            <i class="fas fa-trash-alt"></i> حذف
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
                            <table class="table table-hover align-middle">
                                <thead class="table-light text-secondary small text-uppercase">
                                    <tr>
                                        <th>الطالب</th>
                                        <th>الاختبار</th>
                                        <th>تاريخ التقديم</th>
                                        <th>الدرجة الموضوعية الحالية</th>
                                        <th>إجراء</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pendingAttempts as $attempt)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="https://ui-avatars.com/api/?name={{ urlencode($attempt->student->name) }}&background=eef2ff&color=4f46e5&size=32" class="rounded-circle me-2" alt="">
                                                    <div>
                                                        <div class="fw-bold text-dark">{{ $attempt->student->name }}</div>
                                                        <small class="text-muted">{{ $attempt->student->email }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ $attempt->exam->title }}</div>
                                                <small class="text-muted">درجة النجاح المطلوبة: {{ $attempt->exam->pass_percentage }}%</small>
                                            </td>
                                            <td class="font-monospace">
                                                {{ $attempt->submitted_at ? $attempt->submitted_at->format('Y-m-d H:i') : '' }}
                                            </td>
                                            <td>
                                                <span class="badge bg-warning bg-opacity-10 text-warning font-monospace">{{ (float)$attempt->score }} / {{ (float)$attempt->exam->total_marks }}</span>
                                            </td>
                                            <td>
                                                <a href="{{ route($routePrefix . '.exam-attempts.grade', $attempt) }}" class="btn btn-sm btn-primary">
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
@endsection
