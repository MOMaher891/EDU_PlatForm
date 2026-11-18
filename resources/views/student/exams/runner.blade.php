@extends('layouts.app')

@section('title', 'قاعة الامتحان - ' . $exam->title)

@section('content')
<!-- Custom styles to hide default layout components and establish lockdown styling -->
<style>
    /* Hide core platform layout navbar/footer */
    .navbar, footer, .footer { display: none !important; }
    .main-content { margin-top: 0 !important; min-height: 100vh !important; background: #0b0f19 !important; padding: 0 !important; }
    body { background-color: #0b0f19 !important; color: #f8fafc !important; user-select: none !important; -webkit-user-select: none !important; }
    
    /* Distraction-Free Header */
    .exam-runner-header {
        background-color: #111827;
        border-bottom: 1px solid #1f2937;
        position: sticky;
        top: 0;
        z-index: 1000;
        padding: 0.8rem 1.5rem;
    }
    
    .timer-badge {
        background-color: rgba(99, 102, 241, 0.1);
        border: 1px solid rgba(99, 102, 241, 0.2);
        color: #818cf8;
        font-size: 1.3rem;
    }
    
    .timer-badge.pulsing-danger {
        background-color: rgba(239, 68, 68, 0.15);
        border-color: rgba(239, 68, 68, 0.3);
        color: #f87171;
        animation: pulseTimer 1s infinite alternate;
    }
    
    @keyframes pulseTimer {
        from { transform: scale(1); opacity: 1; }
        to { transform: scale(1.05); opacity: 0.8; }
    }
    
    .question-nav-btn {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        transition: all 0.2s ease;
        border: 1px solid #374151;
        background-color: #1f2937;
        color: #9ca3af;
    }
    
    .question-nav-btn.active {
        background-color: #4f46e5 !important;
        border-color: #6366f1 !important;
        color: white !important;
    }
    
    .question-nav-btn.answered {
        border-color: #10b981 !important;
        background-color: rgba(16, 185, 129, 0.1) !important;
        color: #34d399 !important;
    }

    .option-card {
        background-color: #1f2937;
        border: 1px solid #374151;
        border-radius: 10px;
        padding: 1rem 1.2rem;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    
    .option-card:hover {
        background-color: #374151;
        border-color: #4b5563;
    }
    
    .option-card.selected {
        background-color: rgba(99, 102, 241, 0.15) !important;
        border-color: #6366f1 !important;
        box-shadow: 0 0 10px rgba(99, 102, 241, 0.2);
    }
    
    /* Security Overlay */
    .lockdown-overlay {
        position: fixed;
        top: 0; left: 0; right: 0; bottom: 0;
        background-color: rgba(11, 15, 25, 0.98);
        z-index: 99999;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 2rem;
    }
</style>

<!-- Main Exam Screen -->
<div class="d-flex flex-column min-vh-100" x-data="examRunner()" x-init="initRunner()">
    
    <!-- Top Security Header Bar -->
    <header class="exam-runner-header d-flex justify-content-between align-items-center">
        <div>
            <h4 class="fw-bold mb-0 text-white">{{ $exam->title }}</h4>
            <span class="badge bg-secondary bg-opacity-20 text-secondary mt-1">امتحان مراقب ومحمي</span>
        </div>
        
        <div class="d-flex align-items-center gap-3">
            <!-- Strike Violation Counter -->
            <div class="badge bg-danger bg-opacity-10 text-danger p-2 px-3 border border-danger border-opacity-25 rounded-pill fs-7">
                <i class="fas fa-exclamation-triangle me-1"></i> المخالفات الأمنية: <span dir="ltr"><span x-text="violations">0</span> / 3</span>
            </div>

            <!-- Countdown Timer -->
            <div class="timer-badge p-2 px-3 rounded font-monospace fw-bold" :class="isTimeLow ? 'pulsing-danger' : ''">
                <i class="far fa-clock me-1"></i> <span x-text="timerString">00:00</span>
            </div>
        </div>
    </header>

    <div class="container-fluid flex-grow-1 py-4 px-lg-5">
        <div class="row g-4">
            
            <!-- Left Side navigation -->
            <div class="col-lg-3 order-lg-1">
                <div class="card border-0 shadow bg-dark text-white p-3 mb-4" style="background-color: #111827 !important; border: 1px solid #1f2937 !important;">
                    <h6 class="fw-bold mb-3 border-bottom border-secondary pb-2"><i class="fas fa-th me-2 text-primary"></i> شبكة الأسئلة</h6>
                    <div class="d-flex flex-wrap gap-2 justify-content-start">
                        <template x-for="(q, index) in questions" :key="q.id">
                            <button type="button" 
                                    class="question-nav-btn" 
                                    :class="{ 'active': activeQuestionIndex === index, 'answered': isAnswered(q.id) }" 
                                    @click="activeQuestionIndex = index"
                                    x-text="index + 1">
                            </button>
                        </template>
                    </div>
                    <div class="mt-4 small text-secondary">
                        <div class="d-flex align-items-center mb-1"><span class="d-inline-block rounded-circle bg-success me-2" style="width: 10px; height: 10px;"></span> خيار مجاب</div>
                        <div class="d-flex align-items-center"><span class="d-inline-block rounded bg-primary me-2" style="width: 10px; height: 10px;"></span> السؤال النشط حالياً</div>
                    </div>
                </div>

                <div class="card border-0 shadow bg-dark text-white p-3" style="background-color: #111827 !important; border: 1px solid #1f2937 !important;">
                    <h6 class="fw-bold mb-2 text-warning"><i class="fas fa-info-circle me-1"></i> معلومات الحفظ</h6>
                    <p class="small text-secondary mb-0" x-text="saveStatus">جاري تهيئة الاتصال...</p>
                </div>
            </div>

            <!-- Right Question Content Area -->
            <div class="col-lg-9 order-lg-2">
                <template x-for="(q, index) in questions" :key="q.id">
                    <div class="card border-0 shadow bg-dark text-white p-4 mb-4" 
                         style="background-color: #111827 !important; border: 1px solid #1f2937 !important;" 
                         x-show="activeQuestionIndex === index">
                        
                        <!-- Question Info header -->
                        <div class="d-flex justify-content-between align-items-center border-bottom border-secondary pb-3 mb-4">
                            <h5 class="fw-bold mb-0 text-primary">سؤال رقم <span x-text="index + 1"></span></h5>
                            <span class="badge bg-secondary bg-opacity-25 text-white-50 font-monospace">الدرجة: <span x-text="q.marks"></span> درجة</span>
                        </div>

                        <!-- Question text -->
                        <div class="mb-4">
                            <p class="fs-5 text-white" x-text="q.question_text" style="white-space: pre-line;"></p>

                            <!-- Question images gallery if available -->
                            <template x-if="q.images && q.images.length > 0">
                                <div class="my-3">
                                    <div class="row g-3 justify-content-center">
                                        <template x-for="(img, idx) in q.images" :key="idx">
                                            <div :class="q.images.length === 1 ? 'col-12 text-center' : (q.images.length === 2 ? 'col-md-6 text-center' : 'col-md-4 col-sm-6 text-center')">
                                                <div class="position-relative border border-secondary rounded p-2 bg-black bg-opacity-40 shadow-sm h-100 d-flex flex-column align-items-center justify-content-center">
                                                    <span x-show="q.images.length > 1" class="position-absolute top-0 start-0 m-1 badge bg-secondary bg-opacity-75 fs-7 font-monospace" x-text="'صورة ' + (idx + 1)"></span>
                                                    <img :src="img.url" 
                                                         class="img-fluid rounded" 
                                                         :style="q.images.length === 1 ? 'max-height: 420px; max-width: 100%; object-fit: contain; cursor: zoom-in;' : 'max-height: 250px; max-width: 100%; object-fit: contain; cursor: zoom-in;'" 
                                                         alt="صورة السؤال"
                                                         @click="activeModalImage = img.url"
                                                         title="انقر لتكبير الصورة بدقة كاملة">
                                                    <div class="mt-1 small text-secondary">
                                                        <i class="fas fa-search-plus me-1"></i> انقر للتكبير
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Question Options / Answers Form inputs -->
                        <div>
                            <!-- MCQ Options -->
                            <div x-show="q.question_type === 'mcq'">
                                <div class="d-flex flex-column gap-3">
                                    <template x-for="option in q.options" :key="option.id">
                                        <div class="option-card" 
                                             :class="{ 'selected': isOptionSelected(q.id, option.id) }" 
                                             @click="selectOption(q.id, option.id)">
                                            <div class="d-flex align-items-center gap-3">
                                                <input type="radio" 
                                                       :name="'q-radio-' + q.id" 
                                                       :checked="isOptionSelected(q.id, option.id)" 
                                                       class="form-check-input mt-0"
                                                       style="pointer-events: none; width: 18px; height: 18px;">
                                                <span class="fs-6 text-white-50" x-text="option.option_text"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- True / False Options -->
                            <div x-show="q.question_type === 'true_false'">
                                <div class="row g-3">
                                    <template x-for="option in q.options" :key="option.id">
                                        <div class="col-md-6">
                                            <div class="option-card text-center" 
                                                 :class="{ 'selected': isOptionSelected(q.id, option.id) }" 
                                                 @click="selectOption(q.id, option.id)">
                                                <i class="fs-3 mb-2" 
                                                   :class="option.option_text === 'صح' ? 'fas fa-check-circle text-success' : 'fas fa-times-circle text-danger'"></i>
                                                <h5 class="fw-bold mb-0 text-white" x-text="option.option_text"></h5>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- Essay Form Inputs -->
                            <div x-show="q.question_type === 'essay'">
                                <div class="d-flex flex-column gap-4">
                                    <!-- Text submission -->
                                    <div x-show="q.essay_submission_type !== 'file_only'">
                                        <label class="form-label text-secondary small fw-bold">اكتب إجابتك هنا:</label>
                                        <textarea class="form-control bg-dark text-white border-secondary" 
                                                  rows="6" 
                                                  placeholder="اكتب إجابتك التفصيلية هنا..." 
                                                  @input.debounce.1000ms="saveTextAnswer(q.id, $event.target.value)"
                                                  x-text="getSavedText(q.id)"></textarea>
                                    </div>

                                    <!-- File upload submission -->
                                    <div x-show="q.essay_submission_type !== 'text_only'">
                                        <label class="form-label text-secondary small fw-bold">أرفق ملفاً أو صورة للحل (الحد الأقصى 10 ميجا بايت):</label>
                                        
                                        <div class="d-flex align-items-center gap-3">
                                            <input type="file" 
                                                   class="form-control bg-dark text-white border-secondary w-auto" 
                                                   @click="isSelectingFile = true"
                                                   @change="uploadFile(q.id, $event)">
                                            <span x-show="uploadingQId === q.id" class="spinner-border spinner-border-sm text-primary" role="status"></span>
                                        </div>

                                        <!-- Render file meta if exists -->
                                        <div class="mt-2" x-show="getSavedFileUrl(q.id)">
                                            <span class="text-success small d-block mb-1">
                                                <i class="fas fa-check-circle"></i> تم إرفاق الملف: 
                                                <strong x-text="getSavedFileName(q.id)"></strong>
                                            </span>
                                            <a :href="getSavedFileUrl(q.id)" target="_blank" class="btn btn-sm btn-outline-info p-1 px-2 py-0 fs-7">
                                                <i class="fas fa-external-link-alt"></i> استعراض الملف المرفوع
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </template>

                <!-- Footer Navigation Buttons -->
                <div class="d-flex justify-content-between align-items-center mt-3 mb-5">
                    <button type="button" class="btn btn-outline-secondary" @click="prevQuestion()" :disabled="activeQuestionIndex === 0">
                        <i class="fas fa-arrow-left me-1"></i> السؤال السابق
                    </button>
                    
                    <button type="button" class="btn btn-danger px-4" @click="triggerSubmit()" :disabled="!allQuestionsAnswered">
                        <i class="fas fa-check-circle me-1"></i> تسليم ورقة الإجابة وإنهاء الاختبار
                    </button>
                    
                    <button type="button" class="btn btn-outline-primary" @click="nextQuestion()" :disabled="activeQuestionIndex === questions.length - 1">
                        السؤال التالي <i class="fas fa-arrow-right ms-1"></i>
                    </button>
                </div>
            </div>

        </div>
    </div>

    <!-- Security Fullscreen Warning Screen Overlay -->
    <div class="lockdown-overlay" x-show="showLockdownOverlay" style="display: none;">
        <div class="rounded-circle bg-danger bg-opacity-10 p-4 text-danger d-inline-block mb-3">
            <i class="fas fa-lock fa-4x"></i>
        </div>
        <h2 class="fw-bold text-white mb-2">تم رصد محاولة خروج أو تحويل الصفحة!</h2>
        <p class="text-secondary mb-4 mx-auto" style="max-width: 500px;">
            يرجى العلم أن خروجك من وضع ملء الشاشة أو فتح تبويبات أخرى يعرض محاولتك للإلغاء الفوري. تم تسجيل مخالفة أمنية لحسابك.
        </p>
        <div class="badge bg-danger fs-6 p-2 px-3 mb-4">
            المخالفات المسجلة: <span dir="ltr"><span x-text="violations">0</span> / 3</span>
        </div>
        <div>
            <button type="button" @click="reEnterLockdown()" class="btn btn-danger btn-lg px-5 fw-bold">
                <i class="fas fa-expand me-1"></i> إعادة الدخول لوضع ملء الشاشة والاستمرار
            </button>
        </div>
    </div>

    <!-- In-Page Lightbox Modal for Question Images (Prevents security lockdown trigger) -->
    <div class="lockdown-overlay" x-show="activeModalImage" style="display: none; background-color: rgba(11, 15, 25, 0.95); z-index: 10000;" @click.self="activeModalImage = null">
        <div class="position-absolute top-0 end-0 m-4">
            <button type="button" class="btn btn-outline-light rounded-circle p-2" @click="activeModalImage = null" style="width: 44px; height: 44px;">
                <i class="fas fa-times fs-5"></i>
            </button>
        </div>
        <div class="text-center p-3" style="max-width: 90vw; max-height: 85vh;">
            <img :src="activeModalImage" class="img-fluid rounded border border-secondary shadow-lg" style="max-height: 80vh; max-width: 100%; object-fit: contain;" alt="صورة السؤال المكبرة">
            <div class="mt-3 text-secondary small">
                <kbd class="px-2 py-1 bg-secondary text-white rounded">Esc</kbd> أو انقر في أي مكان للإغلاق
            </div>
        </div>
    </div>

    <!-- Hidden Submission Form -->
    <form id="submitExamForm" action="{{ route('student.attempts.submit', $attempt) }}" method="POST" class="d-none">
        @csrf
    </form>
</div>

<script>
    function examRunner() {
        return {
            attemptId: {{ $attempt->id }},
            remainingSeconds: Math.floor({{ $remainingSeconds }}),
            violations: {{ $attempt->violation_count }},
            loading: false,
            activeQuestionIndex: 0,
            showLockdownOverlay: false,
            saveStatus: 'متصل بالخادم وتلقي البيانات.',
            uploadingQId: null,
            isSelectingFile: false,
            activeModalImage: null,
            
            // Core data passed from PHP Laravel controller
            questions: @json($questions),
            
            // Student answers mapped by question id
            answers: {},

            initRunner() {
                // Normalize images on each question
                this.questions.forEach(q => {
                    q.images = [];
                    if (q.image_urls && q.image_urls.length > 0) {
                        q.image_urls.forEach((url, i) => {
                            q.images.push({ url: url, path: (q.image_paths && q.image_paths[i]) ? q.image_paths[i] : null });
                        });
                    } else if (q.image_path) {
                        try {
                            const parsed = typeof q.image_path === 'string' ? JSON.parse(q.image_path) : q.image_path;
                            if (Array.isArray(parsed)) {
                                parsed.forEach(p => {
                                    const pStr = (typeof p === 'object' && p !== null) ? (p.path || '') : p;
                                    if (pStr) q.images.push({ url: '/storage/' + pStr.replace(/^\//, ''), path: pStr });
                                });
                            } else if (typeof q.image_path === 'string') {
                                q.images.push({ url: q.image_url || ('/storage/' + q.image_path.replace(/^\//, '')), path: q.image_path });
                            }
                        } catch (e) {
                            if (typeof q.image_path === 'string') {
                                q.images.push({ url: q.image_url || ('/storage/' + q.image_path.replace(/^\//, '')), path: q.image_path });
                            }
                        }
                    }
                });

                // Map the pre-saved answers passed from backend
                const preSaved = @json($savedAnswers);
                Object.keys(preSaved).forEach(qId => {
                    const ans = preSaved[qId];
                    this.answers[qId] = {
                        selected_option_id: ans.selected_option_id,
                        student_text: ans.student_text,
                        student_file_path: ans.student_file_path,
                        file_url: ans.student_file_path ? `/storage/${ans.student_file_path}` : null
                    };
                });

                // Start countdown
                this.startTimer();

                // Bind anti-cheat security handlers
                this.initSecurityLockdown();
            },

            startTimer() {
                const timerInterval = setInterval(() => {
                    if (this.remainingSeconds <= 0) {
                        clearInterval(timerInterval);
                        this.timerString = '00:00';
                        this.autoSubmit();
                        return;
                    }
                    this.remainingSeconds--;
                }, 1000);
            },

            get timerString() {
                const totalSec = Math.floor(this.remainingSeconds);
                const m = Math.floor(totalSec / 60).toString().padStart(2, '0');
                const s = (totalSec % 60).toString().padStart(2, '0');
                return `${m}:${s}`;
            },

            get isTimeLow() {
                return this.remainingSeconds < 60;
            },

            get allQuestionsAnswered() {
                return this.questions.every(q => this.isAnswered(q.id));
            },

            isAnswered(questionId) {
                const ans = this.answers[questionId];
                if (!ans) return false;
                
                // Active MCQ or true/false answer check
                if (ans.selected_option_id !== null && ans.selected_option_id !== undefined) return true;
                
                // Essay text check
                if (ans.student_text && ans.student_text.trim() !== '') return true;
                
                // Essay file check
                if (ans.student_file_path) return true;

                return false;
            },

            isOptionSelected(qId, oId) {
                return this.answers[qId] && this.answers[qId].selected_option_id == oId;
            },

            selectOption(qId, oId) {
                if (!this.answers[qId]) {
                    this.answers[qId] = { selected_option_id: null, student_text: '', student_file_path: null };
                }
                this.answers[qId].selected_option_id = oId;
                
                this.triggerAutosave(qId, { selected_option_id: oId });
            },

            saveTextAnswer(qId, value) {
                if (!this.answers[qId]) {
                    this.answers[qId] = { selected_option_id: null, student_text: '', student_file_path: null };
                }
                this.answers[qId].student_text = value;

                this.triggerAutosave(qId, { student_text: value });
            },

            getSavedText(qId) {
                return this.answers[qId] ? this.answers[qId].student_text : '';
            },

            getSavedFileUrl(qId) {
                return this.answers[qId] ? this.answers[qId].file_url : null;
            },

            getSavedFileName(qId) {
                if (this.answers[qId] && this.answers[qId].student_file_path) {
                    return this.answers[qId].student_file_path.split('/').pop();
                }
                return null;
            },

            uploadFile(qId, event) {
                const file = event.target.files[0];
                if (!file) return;

                this.uploadingQId = qId;
                this.saveStatus = 'جاري رفع الملف المرفق...';

                const formData = new FormData();
                formData.append('question_id', qId);
                formData.append('student_file', file);
                formData.append('_token', '{{ csrf_token() }}');

                fetch(`/student/attempts/${this.attemptId}/autosave`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        if (!this.answers[qId]) {
                            this.answers[qId] = { selected_option_id: null, student_text: '', student_file_path: null };
                        }
                        this.answers[qId].student_file_path = data.file_name;
                        this.answers[qId].file_url = data.file_url;
                        this.saveStatus = 'تم حفظ ورفع الملف بنجاح.';
                    } else {
                        alert('فشل الرفع: ' + (data.message || 'خطأ غير معروف.'));
                        this.saveStatus = 'فشل الرفع.';
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('خطأ فني أثناء رفع الملف.');
                    this.saveStatus = 'خطأ اتصال.';
                })
                .finally(() => {
                    this.uploadingQId = null;
                });
            },

            triggerAutosave(qId, data) {
                this.saveStatus = 'جاري المزامنة مع السيرفر...';

                const payload = {
                    question_id: qId,
                    selected_option_id: data.selected_option_id || null,
                    student_text: data.student_text || null,
                    _token: '{{ csrf_token() }}'
                };

                fetch(`/student/attempts/${this.attemptId}/autosave`, {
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
                        this.saveStatus = 'تم حفظ الإجابة تلقائياً.';
                    } else {
                        this.saveStatus = 'فشل المزامنة.';
                    }
                })
                .catch(err => {
                    console.error(err);
                    this.saveStatus = 'فشل الاتصال بالخادم. يرجى التأكد من الإنترنت.';
                });
            },

            prevQuestion() {
                if (this.activeQuestionIndex > 0) {
                    this.activeQuestionIndex--;
                }
            },

            nextQuestion() {
                if (this.activeQuestionIndex < this.questions.length - 1) {
                    this.activeQuestionIndex++;
                }
            },

            initSecurityLockdown() {
                // Context Menu lockout
                document.addEventListener('contextmenu', e => e.preventDefault());

                // Copy/Paste lockout
                document.addEventListener('copy', e => e.preventDefault());
                document.addEventListener('paste', e => e.preventDefault());

                // Keypress shortcut blocks
                document.addEventListener('keydown', e => {
                    if (e.key === 'Escape' && this.activeModalImage) {
                        this.activeModalImage = null;
                        return;
                    }
                    if (e.key === 'F12' || e.key === 'PrintScreen' || 
                        (e.ctrlKey && (e.key === 'c' || e.key === 'v' || e.key === 'Shift' || e.key === 'i' || e.key === 'I'))) {
                        e.preventDefault();
                    }
                });

                // Listen to window focus loss (tab switch/external program click)
                window.addEventListener('blur', () => {
                    if (this.isSelectingFile) return;
                    this.triggerSecurityViolation('focus_lost');
                });

                // Listen to window focus gain to reset file selection flag and re-enter fullscreen
                window.addEventListener('focus', () => {
                    if (this.isSelectingFile) {
                        this.reEnterLockdown();
                        setTimeout(() => {
                            this.isSelectingFile = false;
                        }, 1000);
                    }
                });

                // Fullscreen change events
                const fullscreenEvents = ['fullscreenchange', 'webkitfullscreenchange', 'mozfullscreenchange', 'MSFullscreenChange'];
                fullscreenEvents.forEach(evt => {
                    document.addEventListener(evt, () => {
                        const isFullscreen = document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement;
                        if (!isFullscreen && !this.loading && !this.isSelectingFile) {
                            this.triggerSecurityViolation('fullscreen_exit');
                        }
                    });
                });

                // Automatically enter fullscreen on page interaction
                setTimeout(() => {
                    this.reEnterLockdown();
                }, 500);
            },

            reEnterLockdown() {
                this.showLockdownOverlay = false;
                const docElm = document.documentElement;
                if (docElm.requestFullscreen) docElm.requestFullscreen();
                else if (docElm.webkitRequestFullscreen) docElm.webkitRequestFullscreen();
                else if (docElm.mozRequestFullScreen) docElm.mozRequestFullScreen();
                else if (docElm.msRequestFullscreen) docElm.msRequestFullscreen();
            },

            triggerSecurityViolation(type) {
                // If already submitted or submitting, ignore
                if (this.loading) return;

                this.showLockdownOverlay = true;

                // Sync violation strike with DB
                fetch(`/student/attempts/${this.attemptId}/violation`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ type: type })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        this.violations = data.violations;
                        if (data.force_submitted) {
                            this.loading = true;
                            alert('تجاوزت الحد الأقصى للمخالفات الأمنية المسموح بها! جاري إنهاء وتخزين ورقة الإجابة الآن.');
                            window.location.href = `/student/attempts/${this.attemptId}/review`;
                        }
                    }
                })
                .catch(err => console.error('Violation tracking failure:', err));
            },

            triggerSubmit() {
                if (confirm('هل أنت متأكد من رغبتك في تسليم ورقة إجابتك وإنهاء الاختبار؟ لا يمكن التراجع عن هذا الإجراء.')) {
                    this.loading = true;
                    document.getElementById('submitExamForm').submit();
                }
            },

            autoSubmit() {
                this.loading = true;
                alert('انتهى الوقت المسموح به لحل الاختبار! جاري تسليم ورقة الإجابة تلقائياً.');
                document.getElementById('submitExamForm').submit();
            }
        };
    }
</script>
@endsection
