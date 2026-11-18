@extends('layouts.app')

@section('title', 'تقييم محاولة طالب - ' . $attempt->exam->title)

@section('content')
<div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.courses.show', $attempt->exam->course) }}">{{ $attempt->exam->course->title }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.courses.exams.index', $attempt->exam->course) }}">إدارة الامتحانات</a></li>
            <li class="breadcrumb-item active" aria-current="page">تقييم محاولة: {{ $attempt->student->name }}</li>
        </ol>
    </nav>

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1">تقييم ورقة إجابة الطالب</h1>
            <p class="text-muted mb-0">للاختبار: {{ $attempt->exam->title }} | الطالب: {{ $attempt->student->name }}</p>
        </div>
        <a href="{{ route($routePrefix . '.courses.exams.index', $attempt->exam->course) }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-right me-1"></i> العودة للقائمة
        </a>
    </div>

    <!-- Attempt Details Card -->
    <div class="card border-0 shadow-sm bg-white mb-4">
        <div class="card-body">
            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-info-circle text-primary me-2"></i> بيانات المحاولة</h5>
            <div class="row g-3">
                <div class="col-md-3">
                    <span class="text-secondary small d-block">وقت البدء</span>
                    <strong class="text-dark font-monospace">{{ $attempt->started_at->format('Y-m-d H:i') }}</strong>
                </div>
                <div class="col-md-3">
                    <span class="text-secondary small d-block">وقت التسليم</span>
                    <strong class="text-dark font-monospace">{{ $attempt->submitted_at ? $attempt->submitted_at->format('Y-m-d H:i') : 'غير متوفر' }}</strong>
                </div>
                <div class="col-md-3">
                    <span class="text-secondary small d-block">الزمن المستغرق</span>
                    <strong class="text-dark font-monospace">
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
                    </strong>
                </div>
                <div class="col-md-3">
                    <span class="text-secondary small d-block">المخالفات الأمنية المسجلة</span>
                    <strong class="text-danger"><i class="fas fa-exclamation-triangle me-1"></i> {{ $attempt->violation_count }} مخالفة / خروج</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Grading Form -->
    <form action="{{ route($routePrefix . '.exam-attempts.save-grade', $attempt) }}" method="POST">
        @csrf
        
        <h4 class="fw-bold text-dark mb-3"><i class="fas fa-pen-fancy text-primary me-2"></i> الأسئلة المقالية المكتملة</h4>

        @foreach($essayAnswers as $index => $answer)
            <div class="card border-0 shadow-sm bg-white mb-4">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0">سؤال مقالي #{{ $index + 1 }}</h5>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary font-monospace">درجة السؤال الكلية: {{ (float)$answer->question->marks }} درجات</span>
                </div>
                <div class="card-body">
                    <!-- Question text -->
                    <div class="mb-4 bg-light bg-opacity-25 p-3 rounded border">
                        <h6 class="fw-bold text-secondary mb-1">نص السؤال:</h6>
                        <p class="text-dark mb-0 fs-5">{{ $answer->question->question_text }}</p>
                        @if(!empty($answer->question->image_urls))
                            <div class="mt-3">
                                <div class="row g-2 justify-content-center">
                                    @foreach($answer->question->image_urls as $imgIdx => $imgUrl)
                                    <div class="{{ count($answer->question->image_urls) === 1 ? 'col-12 text-center' : 'col-sm-6 text-center' }}">
                                        <div class="border rounded p-1 bg-white shadow-sm position-relative">
                                            @if(count($answer->question->image_urls) > 1)
                                            <span class="badge bg-secondary fs-7 position-absolute top-0 start-0 m-1">صورة {{ $imgIdx + 1 }}</span>
                                            @endif
                                            <a href="{{ $imgUrl }}" target="_blank" title="عرض صورة السؤال بالحجم الكامل">
                                                <img src="{{ $imgUrl }}" 
                                                     class="img-fluid rounded" 
                                                     style="max-height: 280px; max-width: 100%; object-fit: contain; background: #fff;" 
                                                     alt="صورة السؤال">
                                            </a>
                                            <div class="small text-muted mt-1"><i class="fas fa-external-link-alt me-1"></i> صورة السؤال (انقر للتكبير)</div>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- Student response text -->
                    @if($answer->question->essay_submission_type !== 'file_only')
                        <div class="mb-4">
                            <h6 class="fw-bold text-secondary mb-1"><i class="fas fa-align-left me-1"></i> إجابة الطالب النصية:</h6>
                            <div class="p-3 bg-light rounded text-dark fs-6" style="white-space: pre-line; min-height: 100px; border-left: 4px solid #6366f1;">
                                {{ $answer->student_text ?: 'لم يكتب الطالب إجابة نصية.' }}
                            </div>
                        </div>
                    @endif

                    <!-- Student response files -->
                    @if($answer->question->essay_submission_type !== 'text_only' && $answer->student_file_path)
                        <div class="mb-4">
                            <h6 class="fw-bold text-secondary mb-2"><i class="fas fa-paperclip me-1"></i> الملف المرفق من الطالب:</h6>
                            @php
                                $fileExtension = strtolower(pathinfo($answer->student_file_path, PATHINFO_EXTENSION));
                                $isImage = in_array($fileExtension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                                $fileUrl = asset('storage/' . $answer->student_file_path);
                            @endphp

                            @if($isImage)
                                <div class="mb-2">
                                    <a href="{{ $fileUrl }}" target="_blank" title="افتح الصورة في نافذة جديدة">
                                        <img src="{{ $fileUrl }}" class="img-fluid rounded border shadow-sm max-height-300" style="max-height: 350px; object-fit: contain;" alt="إجابة الطالب">
                                    </a>
                                </div>
                            @endif
                            <div class="mt-2">
                                <a href="{{ $fileUrl }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-download me-1"></i> تحميل / عرض الملف المرفق ({{ strtoupper($fileExtension) }})
                                </a>
                            </div>
                        </div>
                    @endif

                    <hr class="my-4 text-muted">

                    <!-- Score assignment -->
                    <div class="row g-3">
                        <input type="hidden" name="grades[{{ $index }}][answer_id]" value="{{ $answer->id }}">
                        
                        <div class="col-md-4">
                            <label class="form-label fw-bold" for="score-{{ $answer->id }}">الدرجة المستحقة</label>
                            <div class="input-group">
                                <input type="number" class="form-control font-monospace" id="score-{{ $answer->id }}" name="grades[{{ $index }}][score_obtained]" step="0.1" min="0" max="{{ (float)$answer->question->marks }}" value="{{ (float)$answer->score_obtained }}" required>
                                <span class="input-group-text font-monospace">/ {{ (float)$answer->question->marks }}</span>
                            </div>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label fw-bold" for="feedback-{{ $answer->id }}">ملاحظات وتغذية راجعة للطالب</label>
                            <input type="text" class="form-control" id="feedback-{{ $answer->id }}" name="grades[{{ $index }}][teacher_feedback]" value="{{ $answer->teacher_feedback }}" placeholder="مثال: إجابة ممتازة، ينقصها توضيح النقطة الأخيرة...">
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        <!-- Submit Grading Panel -->
        <div class="card border-0 shadow-sm bg-white p-3 d-flex flex-row justify-content-between align-items-center mb-5">
            <span class="text-secondary small">تأكد من مراجعة كافة الدرجات والتعليقات قبل الاعتماد النهائي لورقة الإجابة.</span>
            <div class="d-flex gap-2">
                <a href="{{ route($routePrefix . '.courses.exams.index', $attempt->exam->course) }}" class="btn btn-outline-secondary">إلغاء</a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check-circle me-1"></i> اعتماد الدرجات وحفظ التقييم
                </button>
            </div>
        </div>

    </form>
</div>
@endsection
