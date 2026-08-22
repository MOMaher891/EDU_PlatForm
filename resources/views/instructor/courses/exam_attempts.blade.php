@extends('layouts.app')

@section('title', 'محاولات الطلاب - ' . $exam->title)

@section('content')
<div class="container py-5">
    <!-- Breadcrumbs & Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.courses.show', $exam->course) }}">{{ $exam->course->title }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.courses.exams.index', $exam->course) }}">إدارة الامتحانات</a></li>
                    <li class="breadcrumb-item active" aria-current="page">محاولات الطلاب</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold text-dark mb-0">محاولات الطلاب: {{ $exam->title }}</h1>
        </div>
        <div>
            <a href="{{ route($routePrefix . '.courses.exams.index', $exam->course) }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-right me-1"></i> العودة لإدارة الامتحانات
            </a>
        </div>
    </div>

    <!-- PHP Stats Calculator -->
    @php
        $totalAttempts = $attempts->count();
        $completedAttempts = $attempts->where('status', 'completed');
        $passedAttempts = $completedAttempts->filter(fn($a) => $a->percentage >= $exam->pass_percentage)->count();
        $failedAttempts = $completedAttempts->filter(fn($a) => $a->percentage < $exam->pass_percentage)->count();
        $inProgressAttempts = $attempts->where('status', 'in_progress')->count();
        $avgPercentage = $completedAttempts->count() > 0 ? round($completedAttempts->avg('percentage'), 2) : 0;
    @endphp

    <!-- Stats summary grid -->
    <div class="row g-4 mb-5">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white d-flex flex-row align-items-center gap-3">
                <div class="rounded bg-primary bg-opacity-10 text-primary p-3 fs-3">
                    <i class="fas fa-user-edit"></i>
                </div>
                <div>
                    <span class="text-secondary small d-block">إجمالي المحاولات</span>
                    <strong class="text-dark fs-4 font-monospace">{{ $totalAttempts }}</strong>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white d-flex flex-row align-items-center gap-3">
                <div class="rounded bg-success bg-opacity-10 text-success p-3 fs-3">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div>
                    <span class="text-secondary small d-block">المحاولات الناجحة</span>
                    <strong class="text-success fs-4 font-monospace">{{ $passedAttempts }}</strong>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white d-flex flex-row align-items-center gap-3">
                <div class="rounded bg-danger bg-opacity-10 text-danger p-3 fs-3">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div>
                    <span class="text-secondary small d-block">المحاولات الراسبة</span>
                    <strong class="text-danger fs-4 font-monospace">{{ $failedAttempts }}</strong>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white d-flex flex-row align-items-center gap-3">
                <div class="rounded bg-warning bg-opacity-10 text-warning p-3 fs-3">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div>
                    <span class="text-secondary small d-block">متوسط النسبة المئوية</span>
                    <strong class="text-warning fs-4 font-monospace">{{ $avgPercentage }}%</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Attempts Table -->
    <div class="card border-0 shadow-sm rounded-3 bg-white">
        <div class="card-body p-0">
            <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">سجل المحاولات التفصيلي</h5>
                @if($inProgressAttempts > 0)
                    <span class="badge bg-warning bg-opacity-10 text-warning"><i class="fas fa-spinner fa-spin"></i> يوجد {{ $inProgressAttempts }} محاولات جارية حالياً</span>
                @endif
            </div>

            @if($attempts->isEmpty())
                <div class="text-center py-5">
                    <i class="fas fa-users-slash fa-3x text-muted opacity-30 mb-3"></i>
                    <h5 class="text-muted">لا يوجد محاولات مسجلة لهذا الاختبار بعد</h5>
                    <p class="text-secondary small mb-0">بمجرد أن يبدأ الطلاب في حل الاختبار، ستظهر نتائجهم ومحاولاتهم هنا.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-secondary small text-uppercase">
                            <tr>
                                <th>اسم الطالب</th>
                                <th>تاريخ البدء</th>
                                <th>مدة الحل</th>
                                <th>المخالفات الأمنية</th>
                                <th>حالة المحاولة</th>
                                <th>الدرجة</th>
                                <th class="text-end">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($attempts as $attempt)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $attempt->student->name }}</div>
                                        <small class="text-muted">{{ $attempt->student->email }}</small>
                                    </td>
                                    <td class="font-monospace">
                                        {{ $attempt->started_at->format('Y-m-d H:i') }}
                                    </td>
                                    <td class="font-monospace">
                                        @if($attempt->submitted_at)
                                            @php
                                                $totalSeconds = $attempt->started_at->diffInSeconds($attempt->submitted_at);
                                                $minutes = floor($totalSeconds / 60);
                                                $seconds = $totalSeconds % 60;
                                            @endphp
                                            @if($minutes > 0)
                                                {{ $minutes }} دقيقة @if($seconds > 0) و {{ $seconds }} ثانية @endif
                                            @else
                                                {{ $seconds }} ثانية
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        @if($attempt->violation_count > 0)
                                            <span class="badge bg-danger bg-opacity-10 text-danger font-monospace">
                                                <i class="fas fa-exclamation-triangle"></i> {{ $attempt->violation_count }} مخالفات
                                            </span>
                                        @else
                                            <span class="badge bg-success bg-opacity-10 text-success">
                                                <i class="fas fa-shield-alt"></i> لا يوجد
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($attempt->status === 'completed')
                                            <span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-check-circle"></i> مكتملة</span>
                                        @elseif($attempt->status === 'in_progress')
                                            <span class="badge bg-warning bg-opacity-10 text-warning"><i class="fas fa-spinner fa-spin"></i> جارية</span>
                                        @else
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary">{{ $attempt->status }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($attempt->status === 'completed')
                                            @php
                                                $isPassed = $attempt->percentage >= $exam->pass_percentage;
                                            @endphp
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge bg-primary bg-opacity-10 text-primary font-monospace fw-bold">{{ (float)$attempt->score }} / {{ (float)$exam->total_marks }} ({{ $attempt->percentage }}%)</span>
                                                <span class="badge {{ $isPassed ? 'bg-success' : 'bg-danger' }} bg-opacity-10 {{ $isPassed ? 'text-success' : 'text-danger' }}">
                                                    {{ $isPassed ? 'ناجح' : 'راسب' }}
                                                </span>
                                            </div>
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-2">
                                            @if($attempt->status === 'completed')
                                                <a href="{{ route($routePrefix . '.exam-attempts.review', $attempt) }}" class="btn btn-sm btn-outline-primary" title="مراجعة الإجابات التفصيلية">
                                                    <i class="fas fa-eye"></i> تفاصيل الإجابات
                                                </a>
                                                @if($attempt->grading_status === 'pending_teacher_grade')
                                                    <a href="{{ route($routePrefix . '.exam-attempts.grade', $attempt) }}" class="btn btn-sm btn-warning text-white" title="تقييم الأسئلة المقالية يدوياً">
                                                        <i class="fas fa-pen-nib"></i> تقييم يدوي
                                                    </a>
                                                @endif
                                            @else
                                                <button class="btn btn-sm btn-outline-secondary cursor-not-allowed" disabled>لا توجد إجراءات</button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
