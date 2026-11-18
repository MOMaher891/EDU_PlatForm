@extends('layouts.app')

@section('title', 'تفاصيل إجابة الطالب - ' . $attempt->student->name)

@section('content')
<div class="container py-5">
    <!-- Breadcrumbs & Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.courses.show', $course) }}">{{ $course->title }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.courses.exams.index', $course) }}">إدارة الامتحانات</a></li>
                    <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.exams.attempts', $exam) }}">محاولات الطلاب</a></li>
                    <li class="breadcrumb-item active" aria-current="page">تفاصيل إجابة الطالب</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold text-dark mb-0">تفاصيل إجابة: {{ $attempt->student->name }}</h1>
        </div>
        <div>
            <a href="{{ route($routePrefix . '.exams.attempts', $exam) }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-right me-1"></i> العودة لسجل المحاولات
            </a>
        </div>
    </div>

    <!-- Attempt Summary Banner Card -->
    @php
        $isPassed = $attempt->percentage >= $exam->pass_percentage;
    @endphp
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4 bg-white">
        <div class="p-4 text-white text-center" style="background: {{ $isPassed ? 'linear-gradient(135deg, #10b981 0%, #047857 100%)' : 'linear-gradient(135deg, #ef4444 0%, #b91c1c 100%)' }};">
            <div class="rounded-circle bg-white bg-opacity-20 p-3 d-inline-block mb-3">
                <i class="fas {{ $isPassed ? 'fa-award' : 'fa-times-circle' }} fa-3x"></i>
            </div>
            <h2 class="fw-bold mb-1">{{ $isPassed ? 'اجتاز الطالب الاختبار بنجاح' : 'لم يجتز الطالب الاختبار' }}</h2>
            <p class="mb-0 opacity-90">درجة النجاح المطلوبة: {{ $exam->pass_percentage }}% | النتيجة المحققة: {{ $attempt->percentage }}%</p>
        </div>
        <div class="card-body p-4 text-center">
            <div class="row g-3">
                <div class="col-6 col-md-3">
                    <div class="p-2 border rounded bg-light">
                        <span class="text-secondary small d-block">درجة المحاولة</span>
                        <strong class="text-dark fs-4 font-monospace">{{ (float)$attempt->score }} / {{ (float)$exam->total_marks }}</strong>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-2 border rounded bg-light">
                        <span class="text-secondary small d-block">تاريخ التقديم</span>
                        <strong class="text-dark fs-5 font-monospace">{{ $attempt->submitted_at ? $attempt->submitted_at->format('Y-m-d H:i') : '-' }}</strong>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-2 border rounded bg-light">
                        <span class="text-secondary small d-block">المدة الزمنية المستغرقة</span>
                        <strong class="text-dark fs-5 font-monospace">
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
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-2 border rounded bg-light">
                        <span class="text-secondary small d-block">المخالفات الأمنية</span>
                        <strong class="fs-5 {{ $attempt->violation_count > 0 ? 'text-danger' : 'text-success' }}">
                            <i class="fas {{ $attempt->violation_count > 0 ? 'fa-exclamation-triangle' : 'fa-shield-alt' }} me-1"></i>
                            {{ $attempt->violation_count }} مخالفات
                        </strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Questions Details -->
    <h4 class="fw-bold text-dark mb-3"><i class="fas fa-tasks text-primary me-2"></i> مراجعة ورقة الإجابة بالتفصيل</h4>
    <div class="d-flex flex-column gap-4">
        @foreach($questions as $index => $question)
            @php
                $answer = $studentAnswers->get($question->id);
                $isCorrect = false;
                $isPartiallyCorrect = false;
                $scoreObtained = 0.00;

                if ($answer) {
                    $scoreObtained = (float)$answer->score_obtained;
                    if ($question->question_type === 'essay') {
                        if ($answer->is_graded) {
                            $isCorrect = $scoreObtained >= $question->marks;
                            $isPartiallyCorrect = $scoreObtained > 0 && $scoreObtained < $question->marks;
                        }
                    } else {
                        $isCorrect = (bool)$answer->is_correct;
                    }
                }
            @endphp

            <div class="card border-0 shadow-sm rounded-3 bg-white overflow-hidden">
                <!-- Question Header -->
                <div class="card-header border-0 py-3 px-4 d-flex justify-content-between align-items-center bg-light">
                    <h6 class="fw-bold mb-0 text-dark">السؤال {{ $index + 1 }} <span class="badge bg-secondary bg-opacity-25 text-secondary-emphasis ms-2 small">{{ $question->question_type === 'mcq' ? 'اختيارات' : ($question->question_type === 'true_false' ? 'صح/خطأ' : 'سؤال مقالي') }}</span></h6>
                    <div class="d-flex align-items-center gap-2">
                        @if($answer)
                            @if($question->question_type === 'essay' && !$answer->is_graded)
                                <span class="badge bg-warning bg-opacity-10 text-warning"><i class="fas fa-spinner fa-spin"></i> غير مقيم بعد</span>
                            @elseif($isCorrect)
                                <span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-check-circle me-1"></i> إجابة صحيحة</span>
                            @elseif($isPartiallyCorrect)
                                <span class="badge bg-info bg-opacity-10 text-info"><i class="fas fa-check-circle me-1"></i> صحيحة جزئياً</span>
                            @else
                                <span class="badge bg-danger bg-opacity-10 text-danger"><i class="fas fa-times-circle me-1"></i> إجابة خاطئة</span>
                            @endif
                            <span class="badge bg-primary bg-opacity-10 text-primary font-monospace fw-bold">الدرجة: {{ $scoreObtained }} / {{ (float)$question->marks }}</span>
                        @else
                            <span class="badge bg-secondary bg-opacity-10 text-secondary"><i class="fas fa-ban me-1"></i> لم تتم الإجابة</span>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary font-monospace fw-bold">الدرجة: 0 / {{ (float)$question->marks }}</span>
                        @endif
                    </div>
                </div>

                <div class="card-body p-4">
                    <!-- Question Text -->
                    <div class="mb-4">
                        <p class="fs-6 text-dark fw-bold" style="white-space: pre-line;">{{ $question->question_text }}</p>
                        @if(!empty($question->image_urls))
                            <div class="my-3">
                                <div class="row g-2 justify-content-center">
                                    @foreach($question->image_urls as $imgIdx => $imgUrl)
                                    <div class="{{ count($question->image_urls) === 1 ? 'col-12 text-center' : 'col-sm-6 text-center' }}">
                                        <div class="border rounded p-1 bg-light position-relative">
                                            @if(count($question->image_urls) > 1)
                                            <span class="badge bg-secondary fs-7 position-absolute top-0 start-0 m-1">صورة {{ $imgIdx + 1 }}</span>
                                            @endif
                                            <a href="{{ $imgUrl }}" target="_blank" title="عرض صورة السؤال بالحجم الكامل">
                                                <img src="{{ $imgUrl }}" 
                                                     class="img-fluid rounded shadow-sm" 
                                                     style="max-height: 300px; max-width: 100%; object-fit: contain; background: #fff;" 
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

                    <!-- Answers/Options rendering -->
                    @if($question->question_type === 'mcq')
                        <div class="d-flex flex-column gap-2">
                            @foreach($question->options as $option)
                                @php
                                    $isSelected = $answer && $answer->selected_option_id == $option->id;
                                    $isOptCorrect = (bool)$option->is_correct;
                                    $cardClass = 'border-light-subtle bg-light';
                                    $icon = '<i class="far fa-circle text-secondary"></i>';

                                    if ($isSelected) {
                                        if ($isOptCorrect) {
                                            $cardClass = 'border-success bg-success bg-opacity-10 text-success';
                                            $icon = '<i class="fas fa-check-circle text-success"></i>';
                                        } else {
                                            $cardClass = 'border-danger bg-danger bg-opacity-10 text-danger';
                                            $icon = '<i class="fas fa-times-circle text-danger"></i>';
                                        }
                                    } elseif ($isOptCorrect) {
                                        $cardClass = 'border-success bg-success bg-opacity-5 text-success fw-bold';
                                        $icon = '<i class="fas fa-check-circle text-success opacity-50"></i>';
                                    }
                                @endphp
                                <div class="p-3 rounded border d-flex align-items-center gap-3 {{ $cardClass }}">
                                    <span>{!! $icon !!}</span>
                                    <span>{{ $option->option_text }}</span>
                                    @if($isSelected)
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary ms-auto small">إجابة الطالب</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                    @elseif($question->question_type === 'true_false')
                        <div class="row g-3">
                            @foreach($question->options as $option)
                                @php
                                    $isSelected = $answer && $answer->selected_option_id == $option->id;
                                    $isOptCorrect = (bool)$option->is_correct;
                                    $cardClass = 'border-light-subtle bg-light';
                                    $icon = '';

                                    if ($isSelected) {
                                        if ($isOptCorrect) {
                                            $cardClass = 'border-success bg-success bg-opacity-10 text-success';
                                            $icon = '<i class="fas fa-check-circle text-success me-2"></i>';
                                        } else {
                                            $cardClass = 'border-danger bg-danger bg-opacity-10 text-danger';
                                            $icon = '<i class="fas fa-times-circle text-danger me-2"></i>';
                                        }
                                    } elseif ($isOptCorrect) {
                                        $cardClass = 'border-success bg-success bg-opacity-5 text-success fw-bold';
                                        $icon = '<i class="fas fa-check-circle text-success opacity-50 me-2"></i>';
                                    }
                                @endphp
                                <div class="col-md-6">
                                    <div class="p-3 rounded border text-center {{ $cardClass }}">
                                        {!! $icon !!}
                                        <span>{{ $option->option_text }}</span>
                                        @if($isSelected)
                                            <span class="d-block text-secondary small mt-1">إجابة الطالب</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                    @elseif($question->question_type === 'essay')
                        <div class="border rounded p-3 bg-light">
                            <label class="form-label text-secondary small fw-bold d-block border-bottom pb-2 mb-2">إجابة الطالب المقالية:</label>
                            
                            @if($answer && $answer->student_text)
                                <p class="text-dark mb-3" style="white-space: pre-line;">{{ $answer->student_text }}</p>
                            @else
                                <p class="text-secondary small mb-3 italic">لا توجد إجابة نصية مكتوبة.</p>
                            @endif

                            @if($answer && $answer->student_file_path)
                                <div class="mt-3 p-2 bg-white rounded border border-light-subtle d-inline-flex align-items-center gap-3">
                                    <div class="bg-primary bg-opacity-10 text-primary p-2 rounded">
                                        <i class="fas fa-file-download fa-lg"></i>
                                    </div>
                                    <div>
                                        <span class="text-dark small d-block">الملف أو ورقة الحل المرفقة:</span>
                                        <a href="{{ asset('storage/' . $answer->student_file_path) }}" target="_blank" class="btn btn-sm btn-link p-0 text-decoration-none small fw-bold">
                                            <i class="fas fa-external-link-alt"></i> استعراض وتنزيل الملف المرفوع
                                        </a>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- Model answer/explanation -->
                    @if($question->explanation)
                        <div class="mt-4 p-3 bg-warning bg-opacity-10 rounded border border-warning border-opacity-25">
                            <strong class="text-warning-emphasis small d-block mb-1"><i class="fas fa-lightbulb"></i> تفسير الإجابة الصحيحة (للمدرس):</strong>
                            <p class="text-dark small mb-0" style="white-space: pre-line;">{{ $question->explanation }}</p>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
