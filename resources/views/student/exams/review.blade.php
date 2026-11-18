@extends('layouts.app')

@section('title', 'نتائج الاختبار - ' . $exam->title)

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <!-- Result Summary Card -->
            @php
            $isPassed = $attempt->percentage >= $exam->pass_percentage;
            @endphp
            <div class="card border-0 shadow-lg bg-white rounded-3 overflow-hidden mb-4">
                <div class="p-4 text-center text-white" style="background: {{ $isPassed ? 'linear-gradient(135deg, #10b981 0%, #047857 100%)' : 'linear-gradient(135deg, #ef4444 0%, #b91c1c 100%)' }};">
                    <div class="rounded-circle bg-white bg-opacity-20 p-3 d-inline-block mb-3">
                        <i class="fas {{ $isPassed ? 'fa-award' : 'fa-times-circle' }} fa-3x"></i>
                    </div>
                    <h2 class="fw-bold mb-1">{{ $isPassed ? 'تهانينا، لقد اجتزت الاختبار!' : 'للأسف، لم تجتز الاختبار هذه المرة.' }}</h2>
                    <p class="mb-0 opacity-90">{{ $exam->title }}</p>
                </div>

                <div class="card-body p-4 text-center">
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-md-3">
                            <div class="p-2 border rounded bg-light">
                                <span class="text-secondary small d-block">درجة المحاولة</span>
                                <strong class="text-dark fs-4 font-monospace">{{ (float)$attempt->score }} / {{ (float)$exam->total_marks }}</strong>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-2 border rounded bg-light">
                                <span class="text-secondary small d-block">النسبة المئوية</span>
                                <strong class="text-dark fs-4 font-monospace">{{ $attempt->percentage }}%</strong>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-2 border rounded bg-light">
                                <span class="text-secondary small d-block">نسبة النجاح المطلوبة</span>
                                <strong class="text-dark fs-4 font-monospace">{{ $exam->pass_percentage }}%</strong>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-2 border rounded bg-light">
                                <span class="text-secondary small d-block">حالة التصحيح</span>
                                <strong class="text-dark fs-5">
                                    @if($attempt->grading_status === 'auto_graded')
                                    تلقائي كامل
                                    @elseif($attempt->grading_status === 'pending_teacher_grade')
                                    <span class="text-warning"><i class="fas fa-spinner fa-spin"></i> بانتظار المدرس</span>
                                    @elseif($attempt->grading_status === 'fully_graded')
                                    معتمد ونهائي
                                    @endif
                                </strong>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-center gap-3">
                        @if($isPassed && $nextLesson)
                        <a href="{{ route('student.courses.learn', ['course' => $course->id, 'lesson' => $nextLesson->id]) }}" class="btn btn-success px-4 fw-bold">
                            <i class="fas fa-arrow-left me-1"></i> الانتقال إلى الدرس التالي
                        </a>
                        @else
                        <a href="{{ route('student.courses.learn', $course) }}" class="btn btn-primary px-4 fw-bold">
                            <i class="fas fa-play-circle me-1"></i> العودة لدروس المقرر
                        </a>
                        @endif
                        @php
                        $attemptsCount = \App\Models\ExamAttempt::where('exam_id', $exam->id)
                        ->where('student_id', auth()->id())
                        ->where('status', '!=', 'in_progress')
                        ->count();
                        @endphp
                        @if($attemptsCount < $exam->max_attempts && !$isPassed)
                            <a href="{{ route('student.exams.take', $exam) }}" class="btn btn-outline-danger px-4 fw-bold">
                                <i class="fas fa-redo me-1"></i> إعادة المحاولة (متبقي {{ $exam->max_attempts - $attemptsCount }})
                            </a>
                            @endif
                    </div>
                </div>
            </div>

            <!-- Answers visibility banner or items -->
            <h4 class="fw-bold text-dark mb-3"><i class="fas fa-tasks text-primary me-2"></i> تفاصيل الإجابات والأسئلة</h4>

            @if(!$showAnswers)
            <div class="card border-0 shadow-sm p-4 bg-white text-center">
                <div class="rounded-circle bg-warning bg-opacity-10 p-3 text-warning d-inline-block mb-3 mx-auto" style="width: fit-content;">
                    <i class="fas fa-eye-slash fa-2x"></i>
                </div>
                <h5 class="fw-bold text-dark">الإجابات النموذجية مخفية حالياً</h5>
                <p class="text-secondary mb-0 small">
                    سيتم إتاحة الإجابات النموذجية وتفسير الأسئلة لاحقاً بناءً على ضوابط النشر المحددة من قبل مدرس المادة.
                </p>
            </div>
            @else
            @foreach($questions as $index => $question)
            @php
            $studAns = $studentAnswers->get($question->id);
            $isCorrect = $studAns && $studAns->is_graded && $studAns->score_obtained == $question->marks;
            @endphp
            <div class="card border-0 shadow-sm bg-white mb-4">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-dark mb-0">سؤال #{{ $index + 1 }}</h6>
                    <div>
                        @if($question->question_type === 'essay')
                        <span class="badge bg-warning bg-opacity-10 text-warning">
                            @if($studAns && $studAns->is_graded)
                            تقييم مقالي: {{ (float)$studAns->score_obtained }} / {{ (float)$question->marks }} درجة
                            @else
                            بانتظار تقييم المدرس
                            @endif
                        </span>
                        @else
                        @if($isCorrect)
                        <span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-check-circle me-1"></i> إجابة صحيحة (+{{ (float)$question->marks }})</span>
                        @else
                        <span class="badge bg-danger bg-opacity-10 text-danger"><i class="fas fa-times-circle me-1"></i> إجابة خاطئة (0 / {{ (float)$question->marks }})</span>
                        @endif
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <!-- Question text -->
                    <p class="text-dark fw-bold fs-6 mb-3" style="white-space: pre-line;">{{ $question->question_text }}</p>

                    <!-- Question images if exists -->
                    @if(!empty($question->image_urls))
                    <div class="my-3">
                        <div class="row g-2 justify-content-center">
                            @foreach($question->image_urls as $imgIdx => $imgUrl)
                            <div class="{{ count($question->image_urls) === 1 ? 'col-12 text-center' : 'col-sm-6 text-center' }}">
                                <div class="border rounded p-1 bg-light position-relative h-100 d-flex flex-column align-items-center justify-content-center">
                                    @if(count($question->image_urls) > 1)
                                    <span class="badge bg-secondary bg-opacity-75 fs-7 position-absolute top-0 start-0 m-1">صورة {{ $imgIdx + 1 }}</span>
                                    @endif
                                    <a href="{{ $imgUrl }}" target="_blank" title="عرض صورة السؤال بالحجم الكامل">
                                        <img src="{{ $imgUrl }}" 
                                             class="img-fluid rounded shadow-sm" 
                                             style="max-height: 300px; max-width: 100%; object-fit: contain;" 
                                             alt="صورة السؤال">
                                    </a>
                                    <div class="small text-muted mt-1"><i class="fas fa-external-link-alt me-1"></i> صورة السؤال (انقر للتكبير)</div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <!-- MCQ / TrueFalse Answers review -->
                    @if($question->question_type === 'mcq' || $question->question_type === 'true_false')
                    <div class="d-flex flex-column gap-2 mb-3">
                        @foreach($question->options as $option)
                        @php
                        $isStudentSelected = $studAns && $studAns->selected_option_id == $option->id;
                        $borderClass = '';
                        $bgClass = '';
                        $icon = '';

                        if ($option->is_correct) {
                        $borderClass = 'border-success';
                        $bgClass = 'bg-success bg-opacity-10';
                        $icon = '<i class="fas fa-check text-success me-2" title="الخيار الصحيح"></i>';
                        } elseif ($isStudentSelected && !$option->is_correct) {
                        $borderClass = 'border-danger';
                        $bgClass = 'bg-danger bg-opacity-10';
                        $icon = '<i class="fas fa-times text-danger me-2" title="إجابتك الخاطئة"></i>';
                        }
                        @endphp
                        <div class="p-3 border rounded d-flex align-items-center {{ $borderClass }} {{ $bgClass }}">
                            {!! $icon !!}
                            <span class="text-dark {{ $isStudentSelected ? 'fw-bold' : '' }}">
                                {{ $option->option_text }}
                                @if($isStudentSelected)
                                <span class="badge bg-secondary bg-opacity-25 text-dark small ms-2">إجابتك</span>
                                @endif
                            </span>
                        </div>
                        @endforeach
                    </div>
                    @endif

                    <!-- Essay review -->
                    @if($question->question_type === 'essay' && $studAns)
                    <div class="mb-3">
                        <h6 class="fw-bold text-secondary small mb-1">إجابتك المسلمة:</h6>
                        @if($question->essay_submission_type !== 'file_only')
                        <div class="p-3 bg-light rounded text-dark fs-6 mb-2" style="white-space: pre-line; border-left: 3px solid #6366f1;">
                            {{ $studAns->student_text ?: 'لم تسلم إجابة نصية.' }}
                        </div>
                        @endif

                        @if($question->essay_submission_type !== 'text_only' && $studAns->student_file_path)
                        <div class="mt-2">
                            @php
                            $ext = strtolower(pathinfo($studAns->student_file_path, PATHINFO_EXTENSION));
                            $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                            $url = asset('storage/' . $studAns->student_file_path);
                            @endphp
                            @if($isImg)
                            <div class="mb-2">
                                <img src="{{ $url }}" class="img-fluid rounded border max-height-300" style="max-height: 250px;" alt="">
                            </div>
                            @endif
                            <a href="{{ $url }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2 fs-7">
                                <i class="fas fa-external-link-alt"></i> استعراض الملف المرفق
                            </a>
                        </div>
                        @endif
                    </div>

                    @if($studAns->teacher_feedback)
                    <div class="p-3 rounded bg-warning bg-opacity-10 border border-warning border-opacity-25 mt-3">
                        <h6 class="fw-bold text-warning small mb-1"><i class="fas fa-comment-dots me-1"></i> ملاحظات المعلم:</h6>
                        <p class="mb-0 text-dark small">{{ $studAns->teacher_feedback }}</p>
                    </div>
                    @endif
                    @endif

                    <!-- Explanation of correct answers -->
                    @if($question->explanation)
                    <div class="p-3 bg-light rounded mt-3 text-secondary small">
                        <i class="far fa-lightbulb text-warning me-1"></i> <strong>تفسير الحل:</strong> {{ $question->explanation }}
                    </div>
                    @endif

                </div>
            </div>
            @endforeach
            @endif

        </div>
    </div>
</div>
@endsection