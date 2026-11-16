@extends('layouts.app')

@section('title', ($exam ? 'تعديل الاختبار' : 'إنشاء اختبار جديد') . ' - ' . $course->title)

@section('content')
<div class="container-fluid py-4" x-data="examBuilder()">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.courses.show', $course) }}">{{ $course->title }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.courses.exams.index', $course) }}">إدارة الامتحانات</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $exam ? 'تعديل الاختبار' : 'إنشاء اختبار جديد' }}</li>
        </ol>
    </nav>

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1">{{ $exam ? 'تعديل وتصميم الاختبار' : 'تصميم اختبار جديد للكورس' }}</h1>
            <p class="text-muted mb-0">كورس: {{ $course->title }}</p>
        </div>
        <div>
            <a href="{{ route($routePrefix . '.courses.exams.index', $course) }}" class="btn btn-outline-secondary me-2">
                <i class="fas fa-times me-1"></i> إلغاء العودة
            </a>
            <button type="button" @click="submitExam()" class="btn btn-primary" :disabled="loading">
                <i class="fas fa-save me-1"></i> <span x-text="loading ? 'جاري الحفظ...' : 'حفظ ونشر الاختبار'"></span>
            </button>
        </div>
    </div>

    <div class="row g-4">
        <!-- Sidebar Settings -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm p-4 bg-white mb-4">
                <div class="border-bottom pb-3 mb-3">
                    <h5 class="fw-bold text-dark mb-0"><i class="fas fa-cog me-2 text-primary"></i> إعدادات الاختبار العامة</h5>
                </div>
                <div>
                    <!-- Title -->
                    <div class="mb-3">
                        <label for="examTitle" class="form-label fw-bold">عنوان الاختبار</label>
                        <input type="text" class="form-control" id="examTitle" x-model="exam.title" placeholder="مثال: الاختبار النصفي الأول" required>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label for="examDesc" class="form-label fw-bold">وصف / تعليمات الاختبار</label>
                        <textarea class="form-control" id="examDesc" x-model="exam.description" rows="3" placeholder="اكتب وصفاً أو إرشادات للطلاب قبل بدء الاختبار..."></textarea>
                    </div>

                    <!-- Time & Attempts Row -->
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="examDuration" class="form-label fw-bold">مدة الاختبار (دقائق)</label>
                            <input type="number" class="form-control font-monospace" id="examDuration" x-model.number="exam.duration_minutes" min="1" required>
                        </div>
                        <div class="col-6">
                            <label for="examAttempts" class="form-label fw-bold">أقصى محاولات</label>
                            <input type="number" class="form-control font-monospace" id="examAttempts" x-model.number="exam.max_attempts" min="1" required>
                        </div>
                    </div>

                    <!-- Pass % -->
                    <div class="mb-3">
                        <label for="examPass" class="form-label fw-bold">الحد الأدنى للنجاح (%)</label>
                        <input type="number" class="form-control font-monospace" id="examPass" x-model.number="exam.pass_percentage" min="1" max="100" required>
                    </div>

                    <!-- Dependent Lesson (Prerequisite) -->
                    <div class="mb-3">
                        <label for="dependentLessonId" class="form-label fw-bold text-dark">الدرس الذي يعتمد على هذا الاختبار</label>
                        <select class="form-select" id="dependentLessonId" x-model="dependent_lesson_id" style="font-family: 'Cairo', sans-serif;">
                            <option value="">-- لا يوجد (اختبار حر غير معتمد على الدروس السابقة) --</option>
                            @foreach($lessons as $l)
                                <option value="{{ $l->id }}">{{ $l->title }}</option>
                            @endforeach
                        </select>
                        <small class="text-secondary d-block mt-1 fs-7" style="line-height: 1.4;">
                            <strong>اختبار حر (بدون اعتماد):</strong> يستطيع الطالب دخول الاختبار في أي وقت دون التقيد بمشاهدة الدروس التي قبله.<br>
                            <strong>اختبار مشروط:</strong> إذا حددت درساً، فسيتم إغلاق ذلك الدرس ولن يفتح للطالب إلا بعد اجتياز هذا الاختبار أولاً.
                        </small>
                    </div>

                    <hr class="my-4 text-muted">

                    <!-- Answer Visibility Controls -->
                    <div class="mb-3">
                        <label for="answersMode" class="form-label fw-bold">وضع إظهار الإجابات النموذجية</label>
                        <select class="form-select" id="answersMode" x-model="exam.show_answers_mode">
                            <option value="immediately">فوراً بعد الانتهاء من الاختبار</option>
                            <option value="after_exam_ends">بعد انتهاء تاريخ إغلاق الاختبار</option>
                            <option value="specific_date">في تاريخ ووقت محدد</option>
                            <option value="manual">يدوي (يتحكم به المدرس بنقرة زر)</option>
                            <option value="never">مخفية دائماً (عدم الإظهار أبداً)</option>
                        </select>
                    </div>

                    <!-- Specific Date Input -->
                    <div class="mb-3" x-show="exam.show_answers_mode === 'specific_date'">
                        <label for="answersVisibleAt" class="form-label fw-bold">تاريخ ووقت إظهار الإجابات</label>
                        <input type="datetime-local" class="form-control font-monospace" id="answersVisibleAt" x-model="exam.answers_visible_at">
                    </div>

                    <!-- Time boundary settings -->
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label for="startTime" class="form-label fw-bold">تاريخ البدء (Start Date)</label>
                            <input type="datetime-local" class="form-control font-monospace" id="startTime" x-model="exam.start_time">
                            <small class="text-secondary fs-7">اختياري</small>
                        </div>
                        <div class="col-6">
                            <label for="endTime" class="form-label fw-bold">تاريخ الانتهاء (End Date)</label>
                            <input type="datetime-local" class="form-control font-monospace" id="endTime" x-model="exam.end_time">
                            <small class="text-secondary fs-7">اختياري</small>
                        </div>
                    </div>
                    <div class="alert alert-light border border-info border-opacity-25 rounded-3 py-2 px-3 small text-muted mb-3 d-flex align-items-center gap-2">
                        <i class="fas fa-infinity text-info fs-6"></i>
                        <span>إذا تُرك تاريخ البدء وتاريخ الانتهاء فارغين، يظهر الاختبار للطلاب دائماً (طول العمر بدون تاريخ انتهاء).</span>
                    </div>

                    <!-- Published toggle -->
                    <div class="form-check form-switch mt-4">
                        <input class="form-check-input" type="checkbox" id="isPublished" x-model="exam.is_published">
                        <label class="form-check-label fw-bold" for="isPublished">نشر الاختبار وجعله متاحاً للطلاب</label>
                    </div>
                </div>
            </div>
        </div>

        <!-- Questions Editor -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm bg-white mb-4">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center exam-builder-sticky-header">
                    <h5 class="fw-bold text-dark mb-0"><i class="fas fa-list-ol me-2 text-primary"></i> أسئلة الاختبار (<span x-text="questions.length"></span>)</h5>
                    <div class="d-flex gap-2">
                        <button type="button" @click="addQuestion('mcq')" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-plus"></i> خيار متعدد (MCQ)
                        </button>
                        <button type="button" @click="addQuestion('true_false')" class="btn btn-sm btn-outline-success">
                            <i class="fas fa-plus"></i> صح / خطأ (T/F)
                        </button>
                        <button type="button" @click="addQuestion('essay')" class="btn btn-sm btn-outline-info">
                            <i class="fas fa-plus"></i> سؤال مقالي (Essay)
                        </button>
                    </div>
                </div>
                <div class="card-body p-4">
                    
                    <div x-show="questions.length === 0" class="text-center py-5">
                        <i class="fas fa-question-circle fa-3x text-muted opacity-30 mb-3"></i>
                        <h6 class="text-muted">لا يوجد أسئلة مضافة في هذا الاختبار بعد</h6>
                        <p class="text-secondary small mb-3">اختر أحد أنواع الأسئلة من القائمة في الأعلى أو من هنا لبدء الإضافة:</p>
                        <div class="d-flex justify-content-center gap-2 flex-wrap mt-3">
                            <button type="button" @click="addQuestion('mcq')" class="btn btn-outline-primary px-3 py-2 fw-semibold shadow-sm">
                                <i class="fas fa-plus me-1"></i> خيار متعدد (MCQ)
                            </button>
                            <button type="button" @click="addQuestion('true_false')" class="btn btn-outline-success px-3 py-2 fw-semibold shadow-sm">
                                <i class="fas fa-plus me-1"></i> صح / خطأ (T/F)
                            </button>
                            <button type="button" @click="addQuestion('essay')" class="btn btn-outline-info px-3 py-2 fw-semibold shadow-sm">
                                <i class="fas fa-plus me-1"></i> سؤال مقالي (Essay)
                            </button>
                        </div>
                    </div>

                    <!-- Questions List -->
                    <template x-for="(question, qIndex) in questions" :key="qIndex">
                        <div class="card border border-light shadow-sm p-3 mb-4 bg-light bg-opacity-10 position-relative question-card-item">
                            
                            <!-- Header / Controls -->
                            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-secondary font-monospace">سؤال #<span x-text="qIndex + 1"></span></span>
                                    <span class="badge bg-primary bg-opacity-10 text-primary" x-show="question.question_type === 'mcq'">اختيار من متعدد</span>
                                    <span class="badge bg-success bg-opacity-10 text-success" x-show="question.question_type === 'true_false'">صح / خطأ</span>
                                    <span class="badge bg-info bg-opacity-10 text-info" x-show="question.question_type === 'essay'">سؤال مقالي</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <!-- Reorder Buttons -->
                                    <button type="button" class="btn btn-sm btn-link text-muted p-1" @click="moveUp(qIndex)" :disabled="qIndex === 0">
                                        <i class="fas fa-chevron-up"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-link text-muted p-1" @click="moveDown(qIndex)" :disabled="qIndex === questions.length - 1">
                                        <i class="fas fa-chevron-down"></i>
                                    </button>
                                    <!-- Delete Button -->
                                    <button type="button" class="btn btn-sm btn-outline-danger p-1 px-2 border-0" @click="removeQuestion(qIndex)">
                                        <i class="fas fa-trash-alt"></i> حذف
                                    </button>
                                </div>
                            </div>

                            <!-- Question Fields -->
                            <div class="row g-3">
                                <!-- Text -->
                                <div class="col-12">
                                    <label class="form-label small fw-bold">نص السؤال</label>
                                    <input type="text" class="form-control question-text-input" x-model="question.question_text" placeholder="اكتب نص السؤال هنا..." required>
                                </div>

                                <!-- MCQ Type Editor (Options directly after question) -->
                                <div class="col-12" x-show="question.question_type === 'mcq'">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="form-label small fw-bold text-dark mb-0">الخيارات المتاحة (يجب تحديد الخيار الصحيح)</label>
                                        <button type="button" class="btn btn-sm btn-outline-secondary p-1 px-2 py-0 fs-7" @click="addOption(qIndex)">
                                            <i class="fas fa-plus"></i> إضافة خيار
                                        </button>
                                    </div>
                                    
                                    <template x-for="(option, oIndex) in question.options" :key="oIndex">
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <!-- Correct Choice Radio -->
                                            <input type="radio" :name="'correct-opt-' + qIndex" :checked="option.is_correct" @change="setCorrectOption(qIndex, oIndex)" class="form-check-input mt-0" style="width: 20px; height: 20px;" title="تعيين كخيار صحيح">
                                            
                                            <!-- Text Input -->
                                            <input type="text" class="form-control option-text-input" x-model="option.option_text" placeholder="اكتب نص الخيار..." required>
                                            
                                            <!-- Delete Option -->
                                            <button type="button" class="btn btn-sm btn-outline-danger p-2 py-1" @click="removeOption(qIndex, oIndex)" :disabled="question.options.length <= 2">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </template>
                                </div>

                                <!-- True/False Type Editor -->
                                <div class="col-12" x-show="question.question_type === 'true_false'">
                                    <label class="form-label small fw-bold text-dark">الإجابة الصحيحة</label>
                                    <div class="d-flex gap-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" :name="'correct-tf-' + qIndex" :checked="question.tf_correct === 'true'" @change="question.tf_correct = 'true'" :id="'tf-true-' + qIndex">
                                            <label class="form-check-label fw-bold text-success" :for="'tf-true-' + qIndex">صح (True)</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" :name="'correct-tf-' + qIndex" :checked="question.tf_correct === 'false'" @change="question.tf_correct = 'false'" :id="'tf-false-' + qIndex">
                                            <label class="form-check-label fw-bold text-danger" :for="'tf-false-' + qIndex">خطأ (False)</label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Essay Type Editor -->
                                <div class="col-12" x-show="question.question_type === 'essay'">
                                    <label for="essayType" class="form-label small fw-bold text-dark">نوع تسليم الإجابة المقالية</label>
                                    <select class="form-select" x-model="question.essay_submission_type">
                                        <option value="text_only">نص كتابي فقط</option>
                                        <option value="file_only">رفع ملف / صورة فقط</option>
                                        <option value="both">كتابة نص ورفع ملف معاً</option>
                                    </select>
                                    <small class="text-secondary d-block mt-1">يتيح للطلاب الكتابة في محرر نصوص أو تصوير ورقة الحل وإرفاقها.</small>
                                </div>

                                <!-- Marks & Explanation (After Choices) -->
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">درجات السؤال</label>
                                    <input type="number" class="form-control font-monospace" x-model.number="question.marks" step="0.5" min="0.1" required>
                                </div>

                                <div class="col-md-8">
                                    <label class="form-label small fw-bold">شرح / تفسير الإجابة الصحيحة</label>
                                    <input type="text" class="form-control" x-model="question.explanation" placeholder="تفسير بسيط يظهر للطلاب بعد التصحيح... (اختياري)">
                                </div>
                            </div>

                        </div>
                    </template>

                    <!-- Add Question Bottom Section (Quick action at the end of questions) -->
                    <div x-show="questions.length > 0" class="add-question-footer border border-2 border-dashed rounded-3 p-4 text-center mt-3">
                        <div class="fw-bold mb-3 d-flex align-items-center justify-content-center gap-2">
                            <i class="fas fa-plus-circle text-primary fs-5"></i>
                            <span class="fs-6">إضافة سؤال جديد إلى الاختبار:</span>
                        </div>
                        <div class="d-flex justify-content-center gap-2 flex-wrap">
                            <button type="button" @click="addQuestion('mcq')" class="btn btn-outline-primary px-3 py-2 fw-semibold shadow-sm d-inline-flex align-items-center gap-2">
                                <i class="fas fa-list-ul"></i>
                                <span>خيار متعدد (MCQ)</span>
                            </button>
                            <button type="button" @click="addQuestion('true_false')" class="btn btn-outline-success px-3 py-2 fw-semibold shadow-sm d-inline-flex align-items-center gap-2">
                                <i class="fas fa-check-circle"></i>
                                <span>صح / خطأ (T/F)</span>
                            </button>
                            <button type="button" @click="addQuestion('essay')" class="btn btn-outline-info px-3 py-2 fw-semibold shadow-sm d-inline-flex align-items-center gap-2">
                                <i class="fas fa-pen-nib"></i>
                                <span>سؤال مقالي (Essay)</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    .breadcrumb-item a { color: #6366f1; text-decoration: none; }
    .breadcrumb-item.active { color: #4b5563; }

    .exam-builder-sticky-header {
        position: sticky;
        top: 75px;
        z-index: 1020;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
        border-top-left-radius: inherit;
        border-top-right-radius: inherit;
    }
    [data-bs-theme="dark"] .exam-builder-sticky-header {
        background-color: #1e293b !important;
        border-color: rgba(255, 255, 255, 0.1) !important;
    }
    [data-bs-theme="light"] .exam-builder-sticky-header {
        background-color: #ffffff !important;
    }

    .add-question-footer {
        border-color: rgba(99, 102, 241, 0.35) !important;
        background: rgba(99, 102, 241, 0.03);
        transition: all 0.2s ease-in-out;
    }
    .add-question-footer:hover {
        border-color: rgba(99, 102, 241, 0.6) !important;
        background: rgba(99, 102, 241, 0.07);
    }
    [data-bs-theme="dark"] .add-question-footer {
        border-color: rgba(129, 140, 248, 0.35) !important;
        background: rgba(129, 140, 248, 0.05);
    }
    [data-bs-theme="dark"] .add-question-footer:hover {
        border-color: rgba(129, 140, 248, 0.6) !important;
        background: rgba(129, 140, 248, 0.1);
    }
</style>
@endpush

<script>
    function examBuilder() {
        return {
            loading: false,
            courseId: {{ $course->id }},
            examId: {{ $exam ? $exam->id : 'null' }},
            exam: {
                title: '{{ $exam ? $exam->title : "" }}',
                description: '{{ $exam ? $exam->description : "" }}',
                duration_minutes: {{ $exam ? $exam->duration_minutes : 30 }},
                pass_percentage: {{ $exam ? $exam->pass_percentage : 50 }},
                max_attempts: {{ $exam ? $exam->max_attempts : 1 }},
                is_published: {{ $exam ? ($exam->is_published ? 'true' : 'false') : 'true' }},
                show_answers_mode: '{{ $exam ? $exam->show_answers_mode : "immediately" }}',
                answers_visible_at: '{{ $exam && $exam->answers_visible_at ? $exam->answers_visible_at->format("Y-m-d\TH:i") : "" }}',
                start_time: '{{ $exam && $exam->start_time ? $exam->start_time->format("Y-m-d\TH:i") : "" }}',
                end_time: '{{ $exam && $exam->end_time ? $exam->end_time->format("Y-m-d\TH:i") : "" }}',
            },
            dependent_lesson_id: '{{ $currentDependentLessonId ?? "" }}',
            questions: JSON.parse('{!! addslashes($questionsJson) !!}'),

            init() {
                // Initialize default parameters if questions list is empty
            },

            addQuestion(type) {
                let defaultQuestion = {
                    question_text: '',
                    question_type: type,
                    marks: 1.0,
                    explanation: '',
                };

                if (type === 'mcq') {
                    defaultQuestion.options = [
                        { option_text: '', is_correct: true },
                        { option_text: '', is_correct: false }
                    ];
                } else if (type === 'true_false') {
                    defaultQuestion.tf_correct = 'true';
                } else if (type === 'essay') {
                    defaultQuestion.essay_submission_type = 'text_only';
                }

                this.questions.push(defaultQuestion);

                this.$nextTick(() => {
                    const cards = document.querySelectorAll('.question-card-item');
                    if (cards.length > 0) {
                        const lastCard = cards[cards.length - 1];
                        lastCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        const input = lastCard.querySelector('input.question-text-input');
                        if (input) {
                            setTimeout(() => input.focus(), 250);
                        }
                    }
                });
            },

            removeQuestion(index) {
                if (confirm('هل أنت متأكد من رغبتك في إزالة هذا السؤال؟')) {
                    this.questions.splice(index, 1);
                }
            },

            addOption(qIndex) {
                this.questions[qIndex].options.push({
                    option_text: '',
                    is_correct: false
                });

                this.$nextTick(() => {
                    const cards = document.querySelectorAll('.question-card-item');
                    if (cards[qIndex]) {
                        const optInputs = cards[qIndex].querySelectorAll('.option-text-input');
                        if (optInputs.length > 0) {
                            optInputs[optInputs.length - 1].focus();
                        }
                    }
                });
            },

            removeOption(qIndex, oIndex) {
                this.questions[qIndex].options.splice(oIndex, 1);
            },

            setCorrectOption(qIndex, oIndex) {
                this.questions[qIndex].options.forEach((opt, idx) => {
                    opt.is_correct = (idx === oIndex);
                });
            },

            moveUp(index) {
                if (index > 0) {
                    const temp = this.questions[index];
                    this.questions[index] = this.questions[index - 1];
                    this.questions[index - 1] = temp;
                }
            },

            moveDown(index) {
                if (index < this.questions.length - 1) {
                    const temp = this.questions[index];
                    this.questions[index] = this.questions[index + 1];
                    this.questions[index + 1] = temp;
                }
            },

            submitExam() {
                if (!this.exam.title.trim()) {
                    alert('يرجى كتابة عنوان للاختبار.');
                    return;
                }
                if (this.questions.length === 0) {
                    alert('يرجى إضافة سؤال واحد على الأقل للاختبار.');
                    return;
                }

                this.loading = true;

                const payload = {
                    title: this.exam.title,
                    description: this.exam.description,
                    duration_minutes: this.exam.duration_minutes,
                    pass_percentage: this.exam.pass_percentage,
                    max_attempts: this.exam.max_attempts,
                    is_published: this.exam.is_published ? 1 : 0,
                    show_answers_mode: this.exam.show_answers_mode,
                    answers_visible_at: this.exam.answers_visible_at || null,
                    start_time: this.exam.start_time || null,
                    end_time: this.exam.end_time || null,
                    questions: this.questions,
                    dependent_lesson_id: this.dependent_lesson_id || null,
                    _token: '{{ csrf_token() }}'
                };

                // Add Spoofed PUT method if editing
                let url = `/{{ $routePrefix }}/courses/${this.courseId}/exams`;
                if (this.examId) {
                    url = `/{{ $routePrefix }}/exams/${this.examId}`;
                    payload._method = 'PUT';
                }

                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(payload)
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = data.redirect;
                    } else {
                        alert('فشلت العملية: ' + (data.message || 'حدث خطأ غير معروف.'));
                        this.loading = false;
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('حدث خطأ فني أثناء الاتصال بالخادم.');
                    this.loading = false;
                });
            }
        };
    }
</script>
@endsection
