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

                    <!-- Target Folder -->
                    <div class="mb-3">
                        <label for="folderId" class="form-label fw-bold">
                            <i class="fas fa-folder-open text-warning me-1"></i>
                            مكان الاختبار (المجلد / الفصل)
                        </label>
                        <select class="form-select" id="folderId" x-model="folder_id" style="font-family: 'Cairo', sans-serif;">
                            <option value="">-- المجلد الرئيسي للكورس (بدون مجلد) --</option>
                            @foreach(($folders ?? []) as $folder)
                                <option value="{{ $folder['id'] }}">{{ $folder['label'] }}</option>
                            @endforeach
                        </select>
                        <small class="text-secondary d-block mt-1 fs-7">
                            اختر المجلد (مثل Chapter 1 أو Chapter 2) الذي سيظهر بداخله هذا الاختبار للطلاب.
                        </small>
                    </div>

                    <!-- Dependent Lesson (Prerequisite) -->
                    <div class="mb-3">
                        <label for="dependentLessonId" class="form-label fw-bold">الدرس الذي يعتمد على هذا الاختبار</label>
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
                        <div class="card border border-light shadow-sm p-3 mb-4 bg-light bg-opacity-10 position-relative question-card-item"
                             @paste="handleQuestionPaste(qIndex, $event)">
                            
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

                                <!-- Question Image Attachment (MCQ, True/False, Essay) -->
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                                        <label class="form-label small fw-bold text-dark mb-0">
                                            <i class="far fa-images text-primary me-1"></i> صور توضيحية مع السؤال (اختياري - يدعم رفع أكثر من صورة)
                                        </label>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary small text-nowrap">
                                            يدعم: رفع من الجهاز، السحب والإفلات، ولصق الحافظة <span dir="ltr" class="fw-bold">Ctrl+V</span>
                                        </span>
                                    </div>

                                    <!-- Hidden File Input supporting multiple images -->
                                    <input type="file" 
                                           accept="image/*" 
                                           multiple 
                                           class="d-none" 
                                           :id="'fileInput_' + qIndex"
                                           @change="handleFileSelect(qIndex, $event)">

                                    <!-- Attached Images Gallery Box (when has images) -->
                                    <div x-show="question.images && question.images.length > 0" class="p-3 border rounded-3 bg-white shadow-sm">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 border-bottom pb-2">
                                            <div class="d-flex align-items-center flex-wrap gap-2">
                                                <span class="badge bg-primary bg-opacity-10 text-primary text-nowrap">
                                                    <i class="fas fa-check-circle me-1"></i> تم إرفاق <span x-text="question.images.length"></span> صورة
                                                </span>
                                                <span class="text-muted fs-7">
                                                    يمكنك سحب صور إضافية أو لصقها مباشرة <kbd dir="ltr" class="text-nowrap px-1.5 py-0.5 bg-secondary text-white rounded">Ctrl + V</kbd>
                                                </span>
                                            </div>
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-primary py-1 px-2.5 fs-7 text-nowrap" 
                                                    @click="triggerFileInput(qIndex)">
                                                <i class="fas fa-plus me-1"></i> إضافة صورة أخرى للسؤال
                                            </button>
                                        </div>

                                        <!-- Images Grid -->
                                        <div class="row g-2">
                                            <template x-for="(img, imgIdx) in question.images" :key="imgIdx">
                                                <div class="col-sm-6 col-md-4 col-lg-3">
                                                    <div class="card h-100 border rounded position-relative overflow-hidden bg-light shadow-sm">
                                                        <!-- Image Index Badge -->
                                                        <span class="position-absolute top-0 start-0 m-1 badge bg-dark bg-opacity-75 fs-7 font-monospace" x-text="'صورة ' + (imgIdx + 1)"></span>

                                                        <!-- Delete Single Image Button -->
                                                        <button type="button" 
                                                                class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1 rounded-circle p-0 shadow"
                                                                style="width: 24px; height: 24px; line-height: 24px; text-align: center; z-index: 5;"
                                                                @click="removeSingleImage(qIndex, imgIdx)" 
                                                                title="حذف هذه الصورة">
                                                            <i class="fas fa-times fs-7"></i>
                                                        </button>

                                                        <!-- Thumbnail -->
                                                        <div class="text-center p-2" style="height: 140px; display: flex; align-items: center; justify-content: center; background: #fff;">
                                                            <img :src="img.url" 
                                                                 class="img-fluid rounded" 
                                                                 style="max-height: 100%; max-width: 100%; object-fit: contain; cursor: pointer;" 
                                                                 alt="صورة السؤال"
                                                                 @click="window.open(img.url, '_blank')"
                                                                 title="انقر لفتح الصورة بالحجم الكامل">
                                                        </div>

                                                        <!-- Action -->
                                                        <div class="card-footer bg-white p-1 text-center border-top">
                                                            <a :href="img.url" target="_blank" class="btn btn-sm btn-link text-decoration-none py-0 fs-7 text-secondary">
                                                                <i class="fas fa-external-link-alt me-1"></i> تكبير
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>

                                            <!-- Uploading indicator card -->
                                            <div class="col-sm-6 col-md-4 col-lg-3" x-show="uploadingIndex === qIndex">
                                                <div class="card h-100 border border-dashed rounded d-flex align-items-center justify-content-center p-3 text-center bg-light" style="min-height: 170px;">
                                                    <span class="spinner-border spinner-border-sm text-primary mb-2" role="status"></span>
                                                    <span class="text-primary small fw-semibold">جاري رفع الصور...</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Dropzone Upload Area (when no images attached yet) -->
                                    <div x-show="!question.images || question.images.length === 0">
                                        <label :for="'fileInput_' + qIndex"
                                               class="question-image-dropzone d-block border border-2 border-dashed rounded-3 p-3 text-center position-relative cursor-pointer mb-0"
                                               :class="{ 'border-primary bg-primary bg-opacity-10': activeDropIndex === qIndex }"
                                               tabindex="0"
                                               @dragover.prevent="activeDropIndex = qIndex"
                                               @dragleave.prevent="activeDropIndex = null"
                                               @drop.prevent="handleDrop(qIndex, $event)"
                                               @keydown.enter.prevent="triggerFileInput(qIndex)">

                                            <!-- Uploading Spinner -->
                                            <div x-show="uploadingIndex === qIndex" class="py-2">
                                                <span class="spinner-border spinner-border-sm text-primary me-2" role="status"></span>
                                                <span class="text-primary fw-bold small">جاري رفع ومعالجة الصور...</span>
                                            </div>

                                            <!-- Dropzone prompt -->
                                            <div x-show="uploadingIndex !== qIndex">
                                                <i class="fas fa-images text-primary fs-3 mb-2 d-block"></i>
                                                <div class="small fw-bold text-dark mb-1">
                                                    انقر لاختيار صورة أو أكثر من جهازك، أو اسحب الصور وأفلتها هنا
                                                </div>
                                                <div class="text-muted fs-7">
                                                    يمكنك إرفاق عدة صور بالسؤال، أو نسخ أي صورة ولصقها مباشرة عبر <kbd dir="ltr" class="text-nowrap px-1.5 py-0.5 bg-secondary text-white rounded">Ctrl + V</kbd>
                                                </div>
                                            </div>
                                        </label>
                                    </div>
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

    .cursor-pointer { cursor: pointer; }
    .question-image-dropzone {
        border-color: #cbd5e1 !important;
        background-color: #f8fafc;
        transition: all 0.2s ease-in-out;
    }
    .question-image-dropzone:hover, .question-image-dropzone:focus {
        border-color: #6366f1 !important;
        background-color: rgba(99, 102, 241, 0.05);
        outline: none;
    }
    [data-bs-theme="dark"] .question-image-dropzone {
        border-color: #334155 !important;
        background-color: #1e293b;
    }
    [data-bs-theme="dark"] .question-image-dropzone:hover, [data-bs-theme="dark"] .question-image-dropzone:focus {
        border-color: #818cf8 !important;
        background-color: rgba(129, 140, 248, 0.1);
    }
</style>
@endpush

<script>
    function examBuilder() {
        return {
            loading: false,
            courseId: {{ $course->id }},
            examId: {{ $exam ? $exam->id : 'null' }},
            uploadUrl: '{{ route($routePrefix . ".exams.upload-question-image", [], false) }}',
            activeDropIndex: null,
            uploadingIndex: null,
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
            folder_id: '{{ $currentFolderId ?? "" }}',
            dependent_lesson_id: '{{ $currentDependentLessonId ?? "" }}',
            questions: JSON.parse('{!! addslashes($questionsJson) !!}'),

            init() {
                this.questions.forEach(q => {
                    if (!q.images) {
                        q.images = [];
                    }
                    if (q.images.length === 0 && q.image_path) {
                        try {
                            const parsed = typeof q.image_path === 'string' ? JSON.parse(q.image_path) : q.image_path;
                            if (Array.isArray(parsed)) {
                                parsed.forEach(p => {
                                    const pathStr = (typeof p === 'object' && p !== null) ? (p.path || '') : p;
                                    if (pathStr) {
                                        q.images.push({ path: pathStr, url: '/storage/' + pathStr.replace(/^\//, '') });
                                    }
                                });
                            } else if (typeof q.image_path === 'string') {
                                q.images.push({ path: q.image_path, url: q.image_url || ('/storage/' + q.image_path.replace(/^\//, '')) });
                            }
                        } catch (e) {
                            if (typeof q.image_path === 'string') {
                                q.images.push({ path: q.image_path, url: q.image_url || ('/storage/' + q.image_path.replace(/^\//, '')) });
                            }
                        }
                    }
                });
            },

            addQuestion(type) {
                let defaultQuestion = {
                    question_text: '',
                    images: [],
                    image_path: null,
                    image_url: null,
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

            triggerFileInput(qIndex) {
                const el = document.getElementById('fileInput_' + qIndex);
                if (el) {
                    el.click();
                }
            },

            uploadImageFiles(qIndex, fileList) {
                if (this.uploadingIndex === qIndex) return;
                if (!fileList || fileList.length === 0) return;

                const validFiles = [];
                for (let i = 0; i < fileList.length; i++) {
                    const file = fileList[i];
                    if (file && file.type && file.type.startsWith('image/')) {
                        if (file.size > 10 * 1024 * 1024) {
                            alert(`الملف ${file.name} حجمه أكبر من 10 ميجابايت.`);
                            continue;
                        }
                        validFiles.push(file);
                    }
                }

                if (validFiles.length === 0) {
                    alert('يرجى اختيار أو لصق ملفات صور صالحة (PNG, JPG, WebP, GIF).');
                    return;
                }

                this.uploadingIndex = qIndex;

                const formData = new FormData();
                validFiles.forEach(file => {
                    formData.append('images[]', file);
                });
                formData.append('_token', '{{ csrf_token() }}');

                fetch(this.uploadUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.images && data.images.length > 0) {
                        if (!this.questions[qIndex].images) {
                            this.questions[qIndex].images = [];
                        }
                        data.images.forEach(img => {
                            this.questions[qIndex].images.push({
                                path: img.path,
                                url: img.url
                            });
                        });
                        this.questions[qIndex].image_path = this.questions[qIndex].images.map(i => i.path);
                        this.questions[qIndex].image_url = this.questions[qIndex].images[0].url;
                    } else {
                        alert('فشل رفع الصور: ' + (data.message || 'حدث خطأ أثناء الرفع.'));
                    }
                })
                .catch(err => {
                    console.error('Error uploading images:', err);
                    alert('حدث خطأ فني أثناء رفع الصور.');
                })
                .finally(() => {
                    this.uploadingIndex = null;
                    this.activeDropIndex = null;
                });
            },

            handleFileSelect(qIndex, event) {
                const files = event.target.files;
                if (files && files.length > 0) {
                    this.uploadImageFiles(qIndex, files);
                }
                event.target.value = '';
            },

            handleDrop(qIndex, event) {
                this.activeDropIndex = null;
                const files = event.dataTransfer.files;
                if (files && files.length > 0) {
                    this.uploadImageFiles(qIndex, files);
                }
            },

            handleQuestionPaste(qIndex, event) {
                if (this.uploadingIndex === qIndex) return;

                const clipboardData = event.clipboardData || window.clipboardData;
                if (!clipboardData) return;

                const pastedFiles = [];

                // 1. Check clipboardData.files
                if (clipboardData.files && clipboardData.files.length > 0) {
                    for (let i = 0; i < clipboardData.files.length; i++) {
                        const file = clipboardData.files[i];
                        if (file && file.type && file.type.startsWith('image/')) {
                            pastedFiles.push(file);
                        }
                    }
                }

                // 2. If no files in .files, check clipboardData.items (e.g. screenshot pasted directly)
                if (pastedFiles.length === 0 && clipboardData.items && clipboardData.items.length > 0) {
                    for (let i = 0; i < clipboardData.items.length; i++) {
                        const item = clipboardData.items[i];
                        if (item.kind === 'file' && item.type.startsWith('image/')) {
                            const file = item.getAsFile();
                            if (file) {
                                pastedFiles.push(file);
                                break; // Only take one image file to prevent duplicate entries
                            }
                        }
                    }
                }

                if (pastedFiles.length > 0) {
                    event.preventDefault();
                    event.stopPropagation();
                    this.uploadImageFiles(qIndex, pastedFiles);
                }
            },

            removeSingleImage(qIndex, imgIdx) {
                if (confirm('هل أنت متأكد من رغبتك في حذف هذه الصورة من السؤال؟')) {
                    this.questions[qIndex].images.splice(imgIdx, 1);
                    if (this.questions[qIndex].images.length > 0) {
                        this.questions[qIndex].image_path = this.questions[qIndex].images.map(i => i.path);
                        this.questions[qIndex].image_url = this.questions[qIndex].images[0].url;
                    } else {
                        this.questions[qIndex].image_path = null;
                        this.questions[qIndex].image_url = null;
                    }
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

                const preparedQuestions = this.questions.map(q => {
                    const item = Object.assign({}, q);
                    if (q.images && q.images.length > 0) {
                        item.images = q.images.map(img => img.path);
                        item.image_path = item.images;
                    } else {
                        item.images = [];
                        item.image_path = null;
                    }
                    return item;
                });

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
                    questions: preparedQuestions,
                    folder_id: this.folder_id || null,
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
