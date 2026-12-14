@extends('layouts.app')

@section('title', $course->title . ' - التعلم')

@section('content')
<div class="learning-interface"
    data-course-id="{{ $course->id }}"
    data-current-lesson="{{ $currentLesson->id ?? '' }}"
    data-next-lesson="{{ $nextLesson->id ?? '' }}"
    data-prev-lesson="{{ $prevLesson->id ?? '' }}">

    <!-- Content Display Section -->
    <div class="content-section">
        <div class="content-container">
            @if($currentLesson)
            <!-- Lesson Header -->
            <div class="lesson-header p-3 mb-3 bg-white border rounded-3 shadow-sm d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="lesson-title-section">
                    <h1 class="lesson-title fw-bold text-dark mb-1" style="font-size: 1.15rem;">{{ $currentLesson->title }}</h1>
                    <div class="lesson-meta d-flex align-items-center gap-2">
                        <span class="badge bg-light text-muted border rounded-pill px-2.5 py-1 font-monospace" style="font-size: 0.72rem;">
                            الدرس {{ $currentLesson->order_index }}
                        </span>
                        @if($currentLesson->video_duration)
                        <span class="badge bg-light text-muted border rounded-pill px-2.5 py-1 font-monospace" style="font-size: 0.72rem;">
                            <i class="fas fa-clock text-primary me-1"></i>
                            {{ gmdate('H:i:s', $currentLesson->video_duration) }}
                        </span>
                        @endif
                        @if($currentLesson->file_size && !$currentLesson->hasVideo())
                        <span class="badge bg-light text-muted border rounded-pill px-2.5 py-1" style="font-size: 0.72rem;">
                            <i class="fas fa-file text-info me-1"></i>
                            {{ $currentLesson->file_size_human }}
                        </span>
                        @endif
                    </div>
                </div>

                <!-- Lesson Actions -->
                <div class="lesson-actions d-flex align-items-center gap-2">
                    <button class="action-btn bookmark-btn" title="إضافة إشارة مرجعية" aria-label="إشارة مرجعية">
                        <i class="fas fa-bookmark"></i>
                    </button>
                    <button class="action-btn note-btn" title="اسأل المدرس عن هذا الدرس" onclick="openDiscussionsTab()" aria-label="استفسار">
                        <i class="fas fa-comment-dots"></i>
                    </button>
                    @if($currentLesson->hasVideo())
                    <button class="action-btn speed-btn font-monospace fw-bold" title="سرعة التشغيل" aria-label="سرعة التشغيل" style="font-size: 0.78rem;">
                        1x
                    </button>
                    @endif
                    <button class="action-btn fullscreen-btn" title="ملء الشاشة" onclick="toggleFullscreen()" aria-label="ملء الشاشة">
                        <i class="fas fa-expand"></i>
                    </button>
                </div>
            </div>

            <!-- Content Display -->
            <div class="lesson-display-content">
                @if($currentLesson->hasVideo())
                <!-- Video Content -->
                <div class="video-container">
                    <div class="video-wrapper">
                        <!-- Floating Side Navigation Buttons (Next / Prev on Sides of Content) -->
                        @if($prevLesson)
                        <a href="{{ route('student.courses.learn', [$course, 'lesson' => $prevLesson->id]) }}"
                            class="floating-media-nav nav-prev"
                            title="الدرس السابق: {{ $prevLesson->title }}"
                            aria-label="الدرس السابق">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                        @else
                        <button class="floating-media-nav nav-prev disabled" disabled title="لا يوجد درس سابق" aria-label="لا يوجد درس سابق">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        @endif

                        @if($nextLesson)
                        <a href="{{ route('student.courses.learn', [$course, 'lesson' => $nextLesson->id]) }}"
                            class="floating-media-nav nav-next"
                            title="الدرس التالي: {{ $nextLesson->title }}"
                            aria-label="الدرس التالي">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        @else
                        <button class="floating-media-nav nav-next disabled" disabled title="لا يوجد درس تالي" aria-label="لا يوجد درس تالي">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                        @endif
                        @if($currentLesson->hasFile() && $currentLesson->isVideo())
                        <!-- Main Video Player -->
                        <div class="enhanced-video-player">


                            <video id="lessonVideo"
                                class="video-player"
                                controls
                                preload="metadata"
                                crossorigin="anonymous"
                                disablePictureInPicture
                                controlsList="nodownload noremoteplayback"
                                oncontextmenu="return false;"
                                onselectstart="return false;"
                                ondragstart="return false;"
                                ondrop="return false;"
                                oncopy="return false;"
                                oncut="return false;"
                                onpaste="return false;">
                                <source src="{{ route('student.secure.video', $currentLesson) }}" type="{{ $currentLesson->mime_type ?? 'video/mp4' }}">
                                متصفحك لا يدعم تشغيل الفيديو
                            </video>

                            <!-- Video Progress Bar -->
                            <div class="video-progress-container">
                                <div class="video-progress-bar" style="width: 0%"></div>
                            </div>

                            <!-- Anti-Recording Watermark -->
                            <div class="watermark-overlay" id="watermarkOverlay">
                                <div class="watermark-text">
                                    {{ auth()->user()->name ?? 'User' }} - {{ now()->format('Y-m-d H:i') }}
                                </div>
                            </div>

                            <!-- Video Controls Overlay -->
                            <div class="video-controls-overlay">
                                <div class="video-info">
                                    <span class="video-title">{{ $currentLesson->title }}</span>
                                    @if($currentLesson->video_duration)
                                    <span class="video-duration">{{ gmdate('H:i:s', $currentLesson->video_duration) }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @elseif($currentLesson->video_embed_url)
                        <!-- External Embed Video (YouTube / Vimeo / Telegram) -->
                        <div class="external-video-container">
                            @if(str_contains($currentLesson->video_embed_url, 't.me'))
                            <!-- Telegram Video Custom Layout -->
                            <div class="telegram-video-card p-4 rounded-4 text-center mb-3"
                                style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); 
                                                        border: 1px solid rgba(255,255,255,0.08); 
                                                        color: #f8fafc; 
                                                        min-height: 280px; 
                                                        display: flex; 
                                                        flex-direction: column; 
                                                        align-items: center; 
                                                        justify-content: center;
                                                        border-radius: 16px;">

                                <div class="telegram-logo-box mb-3 d-flex align-items-center justify-content-center"
                                    style="width: 70px; height: 70px; 
                                                            border-radius: 50%; 
                                                            background: rgba(34, 158, 217, 0.15); 
                                                            box-shadow: 0 0 20px rgba(34, 158, 217, 0.25);">
                                    <i class="fab fa-telegram-plane fa-2x" style="color: #229ED9;"></i>
                                </div>

                                <h5 class="fw-bold mb-2 text-white">مشاهدة الفيديو على تطبيق تيليجرام</h5>

                                <p class="small mb-4 px-3" style="max-width: 480px; line-height: 1.6; color: rgba(255, 255, 255, 0.75);">
                                    @if(str_contains($currentLesson->video_embed_url, 't.me/c/'))
                                    هذا الفيديو مستضاف على <strong>قناة تيليجرام خاصة</strong>. لمشاهدة الفيديو، يرجى التأكد من انضمامك للقناة أولاً ثم اضغط على الزر أدناه لفتح الفيديو مباشرة في تطبيق تيليجرام الخاص بك.
                                    @else
                                    هذا الفيديو مستضاف على قناة تيليجرام. يمكنك مشاهدته مباشرة عبر تطبيق تيليجرام أو استخدام شاشة المعاينة أدناه.
                                    @endif
                                </p>

                                <a href="{{ $currentLesson->playable_video_url }}" target="_blank"
                                    class="btn px-4 py-2.5 fw-bold d-inline-flex align-items-center gap-2"
                                    style="background-color: #229ED9; 
                                                          color: white; 
                                                          border-radius: 30px; 
                                                          box-shadow: 0 4px 15px rgba(34, 158, 217, 0.35); 
                                                          border: none; 
                                                          transition: all 0.2s ease-in-out;">
                                    <i class="fab fa-telegram-plane fs-5"></i>
                                    <span>فتح الفيديو في تيليجرام</span>
                                </a>

                                @if(!str_contains($currentLesson->video_embed_url, 't.me/c/'))
                                <!-- Preview Iframe for Public Channel Messages -->
                                <div class="w-100 mt-4 border-top pt-4" style="border-color: rgba(255,255,255,0.06) !important;">
                                    <span class="small d-block mb-3" style="color: rgba(255, 255, 255, 0.7);">شاشة معاينة البث:</span>
                                    <div class="ratio ratio-16x9 mx-auto rounded-3 overflow-hidden shadow-sm" style="max-width: 600px; border: 1px solid rgba(255,255,255,0.1);">
                                        <iframe src="{{ $currentLesson->video_embed_url }}"
                                            frameborder="0"
                                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                            allowfullscreen
                                            class="video-player">
                                        </iframe>
                                    </div>
                                </div>
                                @endif
                            </div>
                            @else
                            <iframe src="{{ $currentLesson->video_embed_url }}"
                                frameborder="0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                allowfullscreen
                                class="video-player">
                            </iframe>
                            <div class="external-video-info">
                                @if(str_contains($currentLesson->video_embed_url, 'youtube'))
                                <i class="fab fa-youtube me-2 text-danger"></i>
                                <span>فيديو YouTube</span>
                                @elseif(str_contains($currentLesson->video_embed_url, 'vimeo'))
                                <i class="fab fa-vimeo-v me-2 text-info"></i>
                                <span>فيديو Vimeo</span>
                                @elseif(str_contains($currentLesson->video_embed_url, 'drive.google.com'))
                                <i class="fab fa-google-drive me-2 text-primary"></i>
                                <span>فيديو Google Drive</span>
                                @else
                                <i class="fas fa-video me-2"></i>
                                <span>فيديو خارجي</span>
                                @endif
                            </div>
                            @endif
                        </div>
                        @elseif($currentLesson->playable_video_url)
                        <!-- Direct Video URL -->
                        <div class="external-video-container">
                            <video id="lessonVideo" class="video-player" controls preload="metadata">
                                <source src="{{ $currentLesson->playable_video_url }}" type="video/mp4">
                                متصفحك لا يدعم تشغيل الفيديو
                            </video>
                            <div class="external-video-info">
                                <i class="fas fa-external-link-alt me-2"></i>
                                <span>رابط فيديو خارجي</span>
                            </div>
                        </div>
                        @endif

                        <!-- Video Loading Spinner -->
                        <div class="video-loading-spinner" id="videoLoadingSpinner" style="display: none;">
                            <div class="spinner-border text-light" role="status">
                                <span class="visually-hidden">جاري التحميل...</span>
                            </div>
                        </div>
                    </div>
                </div>

                @elseif($currentLesson->hasFile())
                <!-- File / Image / PDF Content -->
                <div class="file-content-wrapper mb-3">
                    @if($currentLesson->isImage())
                    <!-- Modern Image Viewer -->
                    <div class="modern-image-viewer rounded-4 overflow-hidden border shadow-sm">
                        <div class="image-stage d-flex align-items-center justify-content-center p-3 p-md-4 position-relative">
                            <img src="{{ $currentLesson->file_url }}"
                                alt="{{ $currentLesson->title }}"
                                class="img-fluid rounded-3 lesson-image-display"
                                onclick="openImageModal(this.src)"
                                title="انقر لتكبير الصورة">
                            <button type="button" class="image-zoom-pill position-absolute top-0 end-0 m-3 rounded-circle" onclick="openImageModal('{{ $currentLesson->file_url }}')" title="تكبير الصورة">
                                <i class="fas fa-expand"></i>
                            </button>
                        </div>
                        <div class="image-viewer-bar px-3 py-2.5 d-flex justify-content-between align-items-center flex-wrap gap-2 border-top">
                            <div class="d-flex align-items-center gap-2 text-muted small">
                                <i class="fas fa-image text-warning"></i>
                                <span class="fw-medium text-truncate" style="max-width: 250px;">{{ $currentLesson->file_name ?? $currentLesson->title }}</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 fs-8 d-inline-flex align-items-center gap-1.5" onclick="openImageModal('{{ $currentLesson->file_url }}')">
                                    <i class="fas fa-search-plus"></i>
                                    <span>تكبير</span>
                                </button>
                                <a href="{{ route('student.lessons.download', $currentLesson) }}" class="btn btn-sm btn-primary rounded-pill px-3 py-1 fs-8 d-inline-flex align-items-center gap-1.5 shadow-sm">
                                    <i class="fas fa-download"></i>
                                    <span>تحميل</span>
                                </a>
                            </div>
                        </div>
                    </div>
                    @elseif($currentLesson->isPdf())
                    <!-- Modern PDF Viewer -->
                    <div class="modern-pdf-viewer rounded-4 overflow-hidden border shadow-sm">
                        <div class="pdf-wrapper">
                            <iframe src="{{ $currentLesson->file_url }}"
                                class="pdf-viewer w-100"
                                frameborder="0">
                            </iframe>
                        </div>
                        <div class="pdf-viewer-bar px-3 py-2.5 d-flex justify-content-between align-items-center flex-wrap gap-2 border-top bg-light">
                            <div class="d-flex align-items-center gap-2 text-muted small">
                                <i class="fas fa-file-pdf text-danger"></i>
                                <span class="fw-medium text-truncate" style="max-width: 250px;">{{ $currentLesson->file_name ?? $currentLesson->title }}</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <a href="{{ $currentLesson->file_url }}" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 fs-8 d-inline-flex align-items-center gap-1.5">
                                    <i class="fas fa-external-link-alt"></i>
                                    <span>فتح في نافذة جديدة</span>
                                </a>
                                <a href="{{ route('student.lessons.download', $currentLesson) }}" class="btn btn-sm btn-danger rounded-pill px-3 py-1 fs-8 d-inline-flex align-items-center gap-1.5 shadow-sm text-white">
                                    <i class="fas fa-download"></i>
                                    <span>تحميل PDF</span>
                                </a>
                            </div>
                        </div>
                    </div>
                    @else
                    <!-- Other File Types Card -->
                    <div class="modern-file-card p-4 p-md-5 rounded-4 bg-white border shadow-sm text-center">
                        <div class="file-icon-badge mb-3 d-inline-flex align-items-center justify-content-center rounded-circle">
                            <i class="{{ $currentLesson->file_icon ?? 'fas fa-file-alt' }} fa-3x text-primary"></i>
                        </div>
                        <h4 class="fw-bold mb-1 text-dark">{{ $currentLesson->file_name ?? basename($currentLesson->file_path) }}</h4>
                        @if($currentLesson->file_size)
                        <p class="text-muted small mb-4 font-monospace">{{ $currentLesson->file_size_human }}</p>
                        @else
                        <p class="text-muted small mb-4">ملف مرفق مع الدرس</p>
                        @endif
                        <div class="d-flex justify-content-center align-items-center gap-2 flex-wrap">
                            <a href="{{ $currentLesson->file_url }}" target="_blank" class="btn btn-outline-primary px-4 py-2 rounded-pill fw-semibold d-inline-flex align-items-center gap-2">
                                <i class="fas fa-eye"></i>
                                <span>معاينة الملف</span>
                            </a>
                            <a href="{{ route('student.lessons.download', $currentLesson) }}" class="btn btn-primary px-4 py-2 rounded-pill fw-semibold shadow-sm d-inline-flex align-items-center gap-2" data-lesson-id="{{ $currentLesson->id }}">
                                <i class="fas fa-download"></i>
                                <span>تحميل الملف</span>
                            </a>
                        </div>
                    </div>
                    @endif
                </div>
                @elseif($currentLesson->file_type === 'quiz' && $currentLesson->exam)
                <!-- Quiz / Exam Content Area -->
                <div class="quiz-container my-3 mx-auto position-relative" style="max-width: 760px;">
                    <!-- Main Exam Hero Card -->
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden exam-hero-card">
                        <div class="card-body p-4 p-md-5 text-center">
                            
                            <div class="exam-icon-badge mb-3 d-inline-flex align-items-center justify-content-center">
                                <i class="fas fa-file-signature fa-2x"></i>
                            </div>
                            
                            <div class="mb-2">
                                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1 rounded-pill fs-7 fw-bold">
                                    <i class="fas fa-graduation-cap me-1"></i> اختبار تقييمي شامل
                                </span>
                            </div>

                            <h2 class="fw-bold mb-2 exam-main-title">{{ $currentLesson->exam->title }}</h2>

                            @if($currentLesson->exam->description && trim($currentLesson->exam->description) !== trim($currentLesson->exam->title))
                            <p class="text-muted mb-4 fs-6 exam-description" style="max-width: 580px; margin: 0 auto;">
                                {{ $currentLesson->exam->description }}
                            </p>
                            @endif

                            @php
                                $examObj = $currentLesson->exam;
                                $isFutureStart = $examObj->start_time && now()->lessThan($examObj->start_time);
                                $isPastEnd = $examObj->end_time && now()->greaterThan($examObj->end_time);
                                $isAvailableNow = !$isFutureStart && !$isPastEnd;
                            @endphp

                            <!-- Exam Availability Banner -->
                            <div class="mb-3 d-flex justify-content-center align-items-center gap-2 flex-wrap">
                                @if($examObj->isAlwaysAvailable())
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2 rounded-pill fs-7">
                                        <i class="fas fa-infinity me-1"></i> متاح دائماً (طول العمر بدون تاريخ انتهاء)
                                    </span>
                                @elseif($isFutureStart)
                                    <span class="badge bg-warning bg-opacity-15 text-warning border border-warning border-opacity-25 px-3 py-2 rounded-pill fs-7">
                                        <i class="fas fa-clock me-1"></i> يبدأ الاختبار في: {{ $examObj->start_time->format('Y-m-d H:i') }}
                                    </span>
                                @elseif($isPastEnd)
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-2 rounded-pill fs-7">
                                        <i class="fas fa-calendar-times me-1"></i> انتهت فترة إتاحة هذا الاختبار ({{ $examObj->end_time->format('Y-m-d H:i') }})
                                    </span>
                                @else
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-3 py-2 rounded-pill fs-7">
                                        <i class="fas fa-hourglass-half me-1"></i> متاح للتقديم حتى: {{ $examObj->end_time ? $examObj->end_time->format('Y-m-d H:i') : 'غير محدد' }}
                                    </span>
                                @endif
                            </div>

                            <!-- 4 Modern Stat Badges -->
                            <div class="row g-3 justify-content-center my-4">
                                <div class="col-6 col-md-3">
                                    <div class="exam-stat-card p-3 rounded-3 text-center">
                                        <i class="fas fa-stopwatch text-primary mb-1 fs-5"></i>
                                        <span class="d-block text-muted small fw-medium">الزمن المتاح</span>
                                        <strong class="fs-5 font-monospace stat-value">{{ $currentLesson->exam->duration_minutes }} <small class="fs-7">دقيقة</small></strong>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="exam-stat-card p-3 rounded-3 text-center">
                                        <i class="fas fa-award text-warning mb-1 fs-5"></i>
                                        <span class="d-block text-muted small fw-medium">الدرجة الكلية</span>
                                        <strong class="fs-5 font-monospace stat-value">{{ (float)$currentLesson->exam->total_marks }} <small class="fs-7">درجة</small></strong>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="exam-stat-card p-3 rounded-3 text-center">
                                        <i class="fas fa-chart-line text-success mb-1 fs-5"></i>
                                        <span class="d-block text-muted small fw-medium">نسبة النجاح</span>
                                        <strong class="fs-5 font-monospace stat-value">{{ $currentLesson->exam->pass_percentage }}%</strong>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="exam-stat-card p-3 rounded-3 text-center">
                                        <i class="fas fa-redo text-info mb-1 fs-5"></i>
                                        <span class="d-block text-muted small fw-medium">أقصى محاولات</span>
                                        <strong class="fs-5 font-monospace stat-value">{{ $currentLesson->exam->max_attempts }} <small class="fs-7">محاولات</small></strong>
                                    </div>
                                </div>
                            </div>

                            @php
                            $attemptsCount = \App\Models\ExamAttempt::where('exam_id', $currentLesson->exam->id)
                                ->where('student_id', auth()->id())
                                ->where('status', '!=', 'in_progress')
                                ->count();

                            $activeAttempt = \App\Models\ExamAttempt::where('exam_id', $currentLesson->exam->id)
                                ->where('student_id', auth()->id())
                                ->where('status', 'in_progress')
                                ->first();

                            $bestAttempt = \App\Models\ExamAttempt::where('exam_id', $currentLesson->exam->id)
                                ->where('student_id', auth()->id())
                                ->where('status', 'completed')
                                ->orderByDesc('percentage')
                                ->first();
                            @endphp

                            <!-- Best Attempt Status Banner (if attempted) -->
                            @if($bestAttempt)
                            <div class="exam-result-banner p-3 rounded-3 mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2 text-start">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="result-trophy-icon">
                                        <i class="fas fa-trophy fa-lg text-warning"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold mb-0">أفضل نتيجة محققة:</div>
                                        <div class="small text-muted font-monospace">
                                            {{ (float)$bestAttempt->score }} من {{ (float)$currentLesson->exam->total_marks }} درجة ({{ $bestAttempt->percentage }}%)
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    @if($bestAttempt->percentage >= $currentLesson->exam->pass_percentage)
                                    <span class="badge bg-success bg-opacity-20 text-success border border-success border-opacity-25 px-3 py-2 rounded-pill fs-7 fw-bold">
                                        <i class="fas fa-check-circle me-1"></i> تم الاجتياز بنجاح
                                    </span>
                                    @else
                                    <span class="badge bg-danger bg-opacity-20 text-danger border border-danger border-opacity-25 px-3 py-2 rounded-pill fs-7 fw-bold">
                                        <i class="fas fa-times-circle me-1"></i> لم يتم الاجتياز بعد
                                    </span>
                                    @endif
                                </div>
                            </div>
                            @endif

                            <!-- Main CTA Actions -->
                            <div class="d-flex justify-content-center align-items-center gap-3 flex-wrap pt-2">
                                @if($bestAttempt && $currentLesson->exam->canShowAnswers())
                                <a href="{{ route('student.exams.review', $bestAttempt) }}" class="btn btn-outline-info btn-lg px-4 py-2 rounded-pill fw-bold shadow-sm d-inline-flex align-items-center gap-2">
                                    <i class="fas fa-eye"></i>
                                    <span>عرض الإجابات</span>
                                </a>
                                @endif

                                @if($activeAttempt)
                                <a href="{{ route('student.exams.take', $currentLesson->exam) }}" class="btn btn-warning btn-lg px-5 py-2 rounded-pill fw-bold text-dark shadow-sm d-inline-flex align-items-center gap-2">
                                    <i class="fas fa-play-circle"></i>
                                    <span>استئناف محاولة الاختبار</span>
                                </a>
                                @elseif($isFutureStart)
                                <button class="btn btn-secondary btn-lg px-5 py-2 rounded-pill fw-bold cursor-not-allowed" disabled>
                                    <i class="fas fa-clock me-1"></i> الاختبار لم يبدأ بعد
                                </button>
                                @elseif($isPastEnd)
                                <button class="btn btn-secondary btn-lg px-5 py-2 rounded-pill fw-bold cursor-not-allowed" disabled>
                                    <i class="fas fa-calendar-times me-1"></i> انتهت فترة إتاحة الاختبار
                                </button>
                                @elseif($attemptsCount < $currentLesson->exam->max_attempts)
                                    @php
                                    $hasPassed = $bestAttempt && ($bestAttempt->percentage >= $currentLesson->exam->pass_percentage);
                                    @endphp
                                    <a href="{{ route('student.exams.take', $currentLesson->exam) }}" class="btn btn-success btn-lg px-5 py-2 rounded-pill fw-bold shadow-sm d-inline-flex align-items-center gap-2 text-white">
                                        <i class="fas fa-play-circle"></i>
                                        <span>{{ $hasPassed ? 'تحسين درجات الامتحان' : 'بدء الاختبار الآن' }}</span>
                                    </a>
                                @else
                                    <button class="btn btn-secondary btn-lg px-5 py-2 rounded-pill fw-bold cursor-not-allowed" disabled>
                                        <i class="fas fa-ban me-1"></i> تم استهلاك جميع المحاولات
                                    </button>
                                @endif
                            </div>

                        </div>

                        <!-- Integrated Clean Horizontal Footer Navigation (Next / Prev) -->
                        <div class="card-footer py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2 exam-card-footer border-top">
                            <button type="button" class="btn btn-sm btn-outline-secondary px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2" id="prevLesson" {{ !$prevLesson ? 'disabled' : '' }}>
                                <i class="fas fa-chevron-right"></i>
                                <span>الدرس السابق</span>
                            </button>

                            <span class="text-muted small">
                                الدرس {{ $currentLesson->order_index }}
                            </span>

                            <button type="button" class="btn btn-sm btn-primary px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2" id="nextLesson" {{ !$nextLesson ? 'disabled' : '' }}>
                                <span>الدرس التالي</span>
                                <i class="fas fa-chevron-left"></i>
                            </button>
                        </div>
                    </div>
                </div>
                @elseif($currentLesson->file_type === 'quiz')
                <!-- Fallback when quiz lesson has no linked exam -->
                <div class="quiz-container my-3 mx-auto position-relative" style="max-width: 760px;">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden exam-hero-card">
                        <div class="card-body p-4 p-md-5 text-center">
                            <div class="exam-icon-badge mb-3 d-inline-flex align-items-center justify-content-center">
                                <i class="fas fa-unlink fa-2x text-warning"></i>
                            </div>
                            <h4 class="fw-bold mb-2 exam-main-title">هذا الدرس غير مربوط باختبار حالياً</h4>
                            <p class="text-muted mb-0">
                                تم إنشاء الدرس بنوع «اختبار» ولكن لم يتم ربطه باختبار منشأ بعد. يرجى اختيار الاختبار من إعدادات الدرس في مستكشف ملفات الكورس، أو إنشاء الاختبار من صفحة إدارة الامتحانات.
                            </p>
                        </div>
                        <div class="card-footer py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2 exam-card-footer border-top">
                            <button type="button" class="btn btn-sm btn-outline-secondary px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2" id="prevLesson" {{ !$prevLesson ? 'disabled' : '' }} onclick="@if($prevLesson) window.location.href='{{ route('student.courses.learn', [$course, 'lesson' => $prevLesson->id]) }}' @endif">
                                <i class="fas fa-chevron-right"></i>
                                <span>الدرس السابق</span>
                            </button>
                            <span class="text-muted small">الدرس {{ $currentLesson->order_index }}</span>
                            <button type="button" class="btn btn-sm btn-primary px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2" id="nextLesson" {{ !$nextLesson ? 'disabled' : '' }} onclick="@if($nextLesson) window.location.href='{{ route('student.courses.learn', [$course, 'lesson' => $nextLesson->id]) }}' @endif">
                                <span>الدرس التالي</span>
                                <i class="fas fa-chevron-left"></i>
                            </button>
                        </div>
                    </div>
                </div>
                @endif
            </div>

            @if($currentLesson->file_type !== 'quiz')
            <!-- Unified Lesson Control Bar (Directly Under Video/Content) -->
            <div class="lesson-control-bar mt-3 mb-3 p-3 rounded-3 bg-white border shadow-sm">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <!-- Navigation Controls -->
                    <div class="d-flex align-items-center gap-2 nav-buttons-group">
                        <button class="btn btn-sm btn-outline-secondary px-3.5 py-2 rounded-pill fw-semibold align-items-center gap-1.5 transition-all" 
                                id="prevLesson" 
                                {{ !$prevLesson ? 'disabled' : '' }} 
                                onclick="@if($prevLesson) window.location.href='{{ route('student.courses.learn', [$course, 'lesson' => $prevLesson->id]) }}' @endif"
                                style="display: inline-flex;">
                            <i class="fas fa-chevron-right fs-8"></i>
                            <span>الدرس السابق</span>
                        </button>

                        <button class="btn btn-sm btn-primary px-4 py-2 rounded-pill fw-bold align-items-center gap-1.5 shadow-sm transition-all" 
                                id="nextLesson" 
                                {{ !$nextLesson ? 'disabled' : '' }} 
                                onclick="@if($nextLesson) window.location.href='{{ route('student.courses.learn', [$course, 'lesson' => $nextLesson->id]) }}' @endif"
                                style="display: inline-flex;">
                            <span>الدرس التالي</span>
                            <i class="fas fa-chevron-left fs-8"></i>
                        </button>
                    </div>

                    <!-- Progress Status & Toggle -->
                    <div class="d-flex align-items-center gap-2 status-buttons-group">
                        <span id="lessonStatusBadge" class="badge {{ isset($lessonProgress[$currentLesson->id]) && $lessonProgress[$currentLesson->id] ? 'bg-success bg-opacity-15 text-success border border-success border-opacity-25' : 'bg-warning bg-opacity-15 text-warning border border-warning border-opacity-25' }} px-3 py-2 rounded-pill fs-7 d-inline-flex align-items-center gap-1.5">
                            <i class="fas {{ isset($lessonProgress[$currentLesson->id]) && $lessonProgress[$currentLesson->id] ? 'fa-check-circle' : 'fa-clock' }}"></i>
                            <span id="lessonStatusText">{{ isset($lessonProgress[$currentLesson->id]) && $lessonProgress[$currentLesson->id] ? 'تم إكمال الدرس' : 'قيد التقدم' }}</span>
                        </span>

                        <button id="markComplete" class="btn btn-sm btn-success px-3.5 py-2 rounded-pill fw-bold shadow-sm align-items-center gap-1.5" style="display: {{ isset($lessonProgress[$currentLesson->id]) && $lessonProgress[$currentLesson->id] ? 'none !important' : 'inline-flex !important' }};">
                            <i class="fas fa-check"></i>
                            <span>تحديد كمكتمل</span>
                        </button>
                        <button id="markIncomplete" class="btn btn-sm btn-outline-danger px-3.5 py-2 rounded-pill fw-semibold align-items-center gap-1.5" style="display: {{ isset($lessonProgress[$currentLesson->id]) && $lessonProgress[$currentLesson->id] ? 'inline-flex !important' : 'none !important' }};">
                            <i class="fas fa-undo"></i>
                            <span>إلغاء الإكمال</span>
                        </button>
                    </div>
                </div>
            </div>
            @endif

            <!-- Lesson Content - Under Control Bar -->
            @if($currentLesson->content)
            <div class="lesson-text-content mb-4 p-4 rounded-3 bg-white border shadow-sm">
                <div class="content-header d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                        <i class="fas fa-align-left fs-7"></i>
                    </div>
                    <h5 class="fw-bold mb-0 text-dark">محتوى الدرس</h5>
                </div>
                <div class="content-body text-secondary" style="line-height: 1.8; font-size: 0.95rem;">
                    {!! $currentLesson->content !!}
                </div>
            </div>
            @endif
            @else
            <div class="no-lesson-placeholder">
                <i class="fas fa-play-circle fa-5x text-muted"></i>
                <p class="mt-3 text-muted">اختر درساً للبدء</p>
            </div>
            @endif
        </div>
    </div>

    <!-- Sidebar -->
    <div class="course-sidebar">
        <!-- Sidebar Toggle Trigger -->
        <button class="sidebar-toggle-trigger" onclick="toggleSidebar()" title="إخفاء/إظهار القائمة الجانبية">
            <i class="fas fa-chevron-left" id="sidebarToggleIcon"></i>
        </button>

        <!-- Course Header -->
        <div class="sidebar-header course-sidebar-header">
            <div class="course-info">
                <img src="{{ $course->thumbnail_url }}"
                    alt="{{ $course->title }}" class="course-thumbnail">
                <div class="course-details">
                    <h6 class="course-title" title="{{ $course->title }}"><bdi>{{ $course->title }}</bdi></h6>
                    <p class="instructor-name">
                        <i class="fas fa-chalkboard-teacher me-1 opacity-75"></i>
                        <span>{{ $course->instructor->name }}</span>
                    </p>
                </div>
            </div>

            <!-- Progress Overview -->
            @php
            $totalAccessibleLessons = isset($flatLessons) ? $flatLessons->count() : $course->getTotalLessons();
            $totalCompletedLessons = 0;
            if (isset($flatLessons) && isset($lessonProgress)) {
                foreach ($flatLessons as $l) {
                    if (!empty($lessonProgress[$l->id]) && ($lessonProgress[$l->id] == 1 || $lessonProgress[$l->id] === true)) {
                        $totalCompletedLessons++;
                    }
                }
            }
            $calculatedProgress = $totalAccessibleLessons > 0 ? round(($totalCompletedLessons / $totalAccessibleLessons) * 100) : 0;
            $displayProgress = ($enrollment && $enrollment->progress > 0) ? round($enrollment->progress) : $calculatedProgress;
            @endphp
            <div class="course-progress-card">
                <div class="progress-stats-row">
                    <span class="progress-label">التقدم في الدورة</span>
                    <div class="progress-counter">
                        <span class="completed-lessons">{{ $totalCompletedLessons }}</span>
                        <span class="total-lessons">/ {{ $totalAccessibleLessons }}</span>
                        <span class="progress-unit">دروس</span>
                    </div>
                </div>
                <div class="progress-bar-wrapper">
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: {{ $displayProgress }}%"></div>
                    </div>
                    <span class="progress-percentage">{{ $displayProgress }}%</span>
                </div>
            </div>
        </div>

        <!-- Course Content -->
        <div class="sidebar-content">
            <div class="content-tabs">
                <button class="tab-btn active" data-tab="curriculum"><i class="fas fa-layer-group"></i> المقرر</button>
                <button class="tab-btn" data-tab="notes"><i class="fas fa-comments"></i> الأسئلة والنقاش</button>
                <button class="tab-btn" data-tab="resources"><i class="fas fa-paperclip"></i> الموارد</button>
            </div>

            <!-- Curriculum Tab -->
            <div class="tab-content active" data-tab="curriculum">
                <div class="curriculum-list p-2">
                    @if(isset($flatLessons) && count($flatLessons) > 1)
                    <!-- Sort & Filter Bar -->
                    <div class="curriculum-sort-filter-bar mb-2 pb-2 border-bottom">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-1 text-muted small">
                                <i class="fas fa-arrow-down-short-wide text-primary" style="font-size: 0.8rem;"></i>
                                <span class="fw-semibold fs-8">ترتيب المحتوى:</span>
                            </div>
                            <div class="dropdown">
                                <button class="btn btn-sm border py-1 px-2.5 rounded-3 d-flex align-items-center gap-1.5 curriculum-sort-btn" 
                                        type="button" 
                                        data-bs-toggle="dropdown" 
                                        aria-expanded="false" 
                                        style="font-size: 0.76rem; font-weight: 600;">
                                    <span id="currentSortLabel">ترتيب المقرر (الافتراضي)</span>
                                    <i class="fas fa-chevron-down text-muted" style="font-size: 0.65rem;"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow border-0 py-1" style="font-size: 0.78rem; min-width: 210px; border-radius: 12px; z-index: 1050;">
                                    <li>
                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-1.5 active" onclick="applyCurriculumSort('default', this)">
                                            <i class="fas fa-folder-tree text-primary" style="width: 16px;"></i>
                                            <span>ترتيب المقرر (الافتراضي)</span>
                                        </button>
                                    </li>
                                    <li><hr class="dropdown-divider my-1"></li>
                                    <li>
                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-1.5" onclick="applyCurriculumSort('type', this)">
                                            <i class="fas fa-shapes text-info" style="width: 16px;"></i>
                                            <span>حسب النوع (فيديو، ملفات، اختبارات)</span>
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-1.5" onclick="applyCurriculumSort('date_desc', this)">
                                            <i class="fas fa-calendar-plus text-success" style="width: 16px;"></i>
                                            <span>تاريخ الرفع (الأحدث أولاً)</span>
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-1.5" onclick="applyCurriculumSort('date_asc', this)">
                                            <i class="fas fa-calendar-alt text-secondary" style="width: 16px;"></i>
                                            <span>تاريخ الرفع (الأقدم أولاً)</span>
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-1.5" onclick="applyCurriculumSort('title', this)">
                                            <i class="fas fa-sort-alpha-down text-warning" style="width: 16px;"></i>
                                            <span>أبجدياً (أ - ي)</span>
                                        </button>
                                    </li>
                                    <li><hr class="dropdown-divider my-1"></li>
                                    <li>
                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-1.5" onclick="applyCurriculumSort('uncompleted', this)">
                                            <i class="fas fa-clock text-warning" style="width: 16px;"></i>
                                            <span>الدروس المتبقية (غير المكتملة)</span>
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-1.5" onclick="applyCurriculumSort('completed', this)">
                                            <i class="fas fa-check-circle text-success" style="width: 16px;"></i>
                                            <span>الدروس المكتملة فقط</span>
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Default Tree View -->
                    <div id="curriculumTreeDefault">
                        @foreach($folderTree as $node)
                        @if($node['type'] === 'folder')
                        <x-student-learn-folder-node :folder="$node" :currentLesson="$currentLesson" :lessonProgress="$lessonProgress" :course="$course" />
                        @else
                        <x-student-learn-lesson-node :lesson="$node" :currentLesson="$currentLesson" :lessonProgress="$lessonProgress" :course="$course" />
                        @endif
                        @endforeach

                        @if(count($folderTree) === 0)
                        <div class="text-center py-4 text-muted small">
                            <i class="fas fa-folder-open fa-2x mb-2 opacity-50 text-secondary"></i>
                            <div>لا توجد دروس متاحة حالياً.</div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Notes / Discussions Tab -->
            <div class="tab-content" data-tab="notes">
                <div class="discussion-chat-panel p-2">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-2 border-bottom" style="border-color: rgba(255,255,255,0.08) !important;">
                        <div>
                            <h6 class="fw-bold mb-0 text-white" style="font-size: 0.95rem;">
                                <i class="fas fa-comments text-primary me-1"></i> استفسارات الدرس
                            </h6>
                            <div class="text-secondary small" style="font-size: 0.78rem;">
                                المدرس: {{ $course->instructor->name ?? 'مدرس الكورس' }}
                            </div>
                        </div>
                        <a href="{{ route('student.discussions.index') }}" target="_blank" class="btn btn-sm btn-outline-primary py-1 px-2.5 rounded-2" style="font-size: 0.75rem; white-space: nowrap;">
                            <i class="fas fa-external-link-alt me-1"></i> كل استفساراتي
                        </a>
                    </div>

                    <!-- Chat Stream Container -->
                    <div class="chat-stream-box rounded-3 p-3 mb-3" id="lessonChatStream" style="background: rgba(15, 23, 42, 0.65); border: 1px solid rgba(255, 255, 255, 0.1); min-height: 220px; max-height: 340px; overflow-y: auto; overflow-x: hidden;">
                        <div class="text-center py-4 text-muted small" id="chatLoading">
                            <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                            <div>جاري تحميل المحادثة...</div>
                        </div>
                        <div class="d-flex flex-column gap-2.5 w-100" id="chatMessagesList" style="display: none;">
                            <!-- Dynamically loaded messages -->
                        </div>
                    </div>

                    <!-- Input Form -->
                    <form id="lessonChatForm" onsubmit="handleSendLessonDiscussion(event)">
                        <div class="mb-2">
                            <textarea id="lessonChatMessageInput" 
                                      class="form-control rounded-3" 
                                      rows="2" 
                                      placeholder="اكتب سؤالك أو استفسارك للمدرس حول هذا الدرس..." 
                                      onkeydown="event.stopPropagation()"
                                      required></textarea>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small" id="chatStatusText" style="font-size: 0.75rem;">
                                <i class="fas fa-clock me-1"></i> بانتظار كتابة رسالتك
                            </span>
                            <button type="submit" class="btn btn-primary btn-sm px-3 py-1 rounded-3 fw-bold" id="chatSubmitBtn">
                                <i class="fas fa-paper-plane me-1"></i> إرسال للمدرس
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Resources Tab -->
            <div class="tab-content" data-tab="resources">
                <div class="resources-section">
                    <h6>الموارد الإضافية</h6>
                    <div class="resources-list">
                        @if($currentLesson && $currentLesson->hasFile())
                        <div class="resource-item">
                            <i class="fas fa-file me-2"></i>
                            <span>{{ $currentLesson->file_name ?? 'ملف الدرس' }}</span>
                            <a href="{{ route('student.lessons.download', $currentLesson) }}"
                                class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-download"></i>
                            </a>
                        </div>
                        @endif

                        @if($course->requirements)
                        <div class="resource-item">
                            <h6>المتطلبات المسبقة</h6>
                            <ul>
                                @foreach($course->requirements as $requirement)
                                <li>{{ $requirement }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Notes Modal -->
<div class="modal fade" id="notesModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">إضافة ملاحظة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <textarea id="lessonNote" class="form-control" rows="5" placeholder="اكتب ملاحظاتك هنا..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-outline-danger" id="clearNote">مسح</button>
                <button type="button" class="btn btn-primary" id="saveNote">حفظ</button>
            </div>
        </div>
    </div>
</div>

<!-- Image Modal -->
<div class="modal fade" id="imageModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">عرض الصورة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <img id="modalImage" src="" alt="" class="img-fluid">
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    function toggleSidebar() {
        const container = document.querySelector('.learning-interface');
        const icon = document.getElementById('sidebarToggleIcon');
        if (container) {
            container.classList.toggle('sidebar-collapsed');

            // Save state to localStorage
            const isCollapsed = container.classList.contains('sidebar-collapsed');
            localStorage.setItem('sidebar_collapsed', isCollapsed ? 'true' : 'false');

            // Update icon direction
            if (icon) {
                if (isCollapsed) {
                    icon.className = 'fas fa-chevron-right';
                } else {
                    icon.className = 'fas fa-chevron-left';
                }
            }
        }
    }

    // Curriculum Content Sorting & Filtering inside each chapter
    function applyCurriculumSort(sortType, element) {
        if (element) {
            document.querySelectorAll('.curriculum-sort-filter-bar .dropdown-item').forEach(el => el.classList.remove('active'));
            element.classList.add('active');
            const labelText = element.querySelector('span') ? element.querySelector('span').innerText : '';
            const currentSortLabel = document.getElementById('currentSortLabel');
            if (currentSortLabel && labelText) currentSortLabel.innerText = labelText;
        }

        localStorage.setItem('curriculum_sort_pref', sortType);

        const treeRoot = document.getElementById('curriculumTreeDefault');
        if (!treeRoot) return;

        // Collect all containers that hold lesson items:
        // 1. Any folder's children container (.sidebar-folder-children)
        // 2. The tree root itself (for root-level lessons)
        const containers = Array.from(treeRoot.querySelectorAll('.sidebar-folder-children'));
        containers.push(treeRoot);

        const typePriority = { 'video': 1, 'pdf': 2, 'image': 3, 'file': 4, 'quiz': 99 };

        containers.forEach(container => {
            const items = Array.from(container.children).filter(el => el.classList.contains('lesson-item'));
            if (items.length <= 1) return;

            // Anchor point: preserve where lessons sit relative to next siblings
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
                } else if (sortType === 'uncompleted') {
                    const compA = parseInt(a.dataset.completed) || 0;
                    const compB = parseInt(b.dataset.completed) || 0;
                    if (compA !== compB) return compA - compB; // uncompleted (0) first
                    return (parseInt(a.dataset.order) || 0) - (parseInt(b.dataset.order) || 0);
                } else if (sortType === 'completed') {
                    const compA = parseInt(a.dataset.completed) || 0;
                    const compB = parseInt(b.dataset.completed) || 0;
                    if (compA !== compB) return compB - compA; // completed (1) first
                    return (parseInt(a.dataset.order) || 0) - (parseInt(b.dataset.order) || 0);
                } else {
                    // 'default' - restores original order
                    return (parseInt(a.dataset.order) || 0) - (parseInt(b.dataset.order) || 0);
                }
            });

            // Re-insert sorted items: moves the exact DOM element into new position without duplication
            items.forEach(item => {
                container.insertBefore(item, nextSibling);
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        const savedSort = localStorage.getItem('curriculum_sort_pref');
        if (savedSort && savedSort !== 'default') {
            const targetBtn = document.querySelector(`.curriculum-sort-filter-bar button[onclick*="'${savedSort}'"]`);
            if (targetBtn) {
                applyCurriculumSort(savedSort, targetBtn);
            }
        }
    });

    // Load sidebar collapsed state early
    (function() {
        const isCollapsed = localStorage.getItem('sidebar_collapsed') === 'true';
        if (isCollapsed) {
            document.addEventListener('DOMContentLoaded', function() {
                const container = document.querySelector('.learning-interface');
                const icon = document.getElementById('sidebarToggleIcon');
                if (container) {
                    container.classList.add('sidebar-collapsed');
                }
                if (icon) {
                    icon.className = 'fas fa-chevron-right';
                }
            });
        }
    })();

    // Lesson Discussion / Realtime Chat Functions
    let lastKnownMessageCount = -1;
    let lastKnownLatestId = 0;
    let discussionPollTimer = null;
    let isFetchingDiscussion = false;

    function renderDiscussionMessages(messages, isInitial = false) {
        const messagesList = document.getElementById('chatMessagesList');
        if (!messagesList) return;

        messagesList.style.display = 'flex';
        messagesList.innerHTML = '';

        if (messages && messages.length > 0) {
            messages.forEach(msg => {
                const bubble = document.createElement('div');
                bubble.className = `d-flex flex-column ${msg.is_me ? 'align-items-start' : 'align-items-end'} w-100 mb-2`;
                bubble.setAttribute('data-msg-id', msg.id);
                let attachmentHtml = '';
                if (msg.has_attachment && msg.attachment_url) {
                    if (msg.attachment_type === 'image') {
                        attachmentHtml = `<div class="mt-1.5 text-center"><img src="${msg.attachment_url}" class="rounded-2 shadow-sm" style="max-height: 140px; max-width: 100%; cursor: pointer; object-fit: cover;" onclick="window.open('${msg.attachment_url}', '_blank')"></div>`;
                    } else if (msg.attachment_type === 'audio') {
                        attachmentHtml = `<div class="mt-1.5"><audio controls src="${msg.attachment_url}" style="max-width: 100%; height: 34px; outline: none;"></audio></div>`;
                    } else {
                        attachmentHtml = `<div class="mt-1.5"><a href="${msg.attachment_url}" download="${escapeHtml(msg.attachment_name)}" target="_blank" class="p-1.5 rounded-2 d-flex align-items-center gap-2 text-decoration-none ${msg.is_me ? 'text-white' : 'text-light'}" style="background: rgba(0,0,0,0.15); font-size: 0.78rem;"><i class="fas fa-file-download fa-lg"></i><span class="text-truncate flex-grow-1">${escapeHtml(msg.attachment_name)}</span></a></div>`;
                    }
                }

                bubble.innerHTML = `
                    <div style="max-width: 88%; width: fit-content;">
                        <div class="d-flex align-items-center gap-1.5 mb-1 ${msg.is_me ? 'justify-content-start' : 'justify-content-end'}" style="font-size: 0.72rem;">
                            <strong class="${msg.is_me ? 'text-primary' : 'text-success'}">${msg.role_label}</strong>
                            <span class="text-muted small" style="font-size: 0.7rem;">${msg.created_at}</span>
                            ${msg.is_edited ? '<span class="badge bg-secondary bg-opacity-25 small" style="font-size: 0.6rem;">مُعدلة</span>' : ''}
                        </div>
                        <div class="p-2.5 rounded-3 shadow-sm text-break" 
                             style="${msg.is_me 
                                ? 'background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #ffffff; border-radius: 12px 12px 2px 12px;' 
                                : 'background: #1e293b; color: #f8fafc; border: 1px solid rgba(255,255,255,0.12); border-radius: 12px 12px 12px 2px;'} 
                                font-size: 0.85rem; line-height: 1.5; word-break: break-word; overflow-wrap: anywhere; white-space: pre-wrap;">
                            ${msg.message ? escapeHtml(msg.message) : ''}
                            ${attachmentHtml}
                        </div>
                    </div>
                `;
                messagesList.appendChild(bubble);
            });

            const stream = document.getElementById('lessonChatStream');
            if (stream) {
                stream.scrollTop = stream.scrollHeight;
            }
        } else {
            messagesList.innerHTML = `
                <div class="text-center py-4 text-muted small">
                    <i class="fas fa-comments fa-2x mb-2 text-primary opacity-50"></i>
                    <div>لا توجد أسئلة سابقة حول هذا الدرس.</div>
                    <div class="text-secondary" style="font-size: 0.8rem;">اكتب سؤالك وسيقوم المدرس بالرد عليك هنا.</div>
                </div>
            `;
        }
    }

    function loadLessonDiscussion(silent = false) {
        const lessonId = '{{ $currentLesson->id ?? "" }}';
        if (!lessonId || isFetchingDiscussion) return;

        isFetchingDiscussion = true;
        const chatLoading = document.getElementById('chatLoading');
        const statusText = document.getElementById('chatStatusText');

        if (!silent && chatLoading && lastKnownMessageCount === -1) {
            chatLoading.style.display = 'block';
        }

        fetch(`/student/lessons/${lessonId}/discussions`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (chatLoading) chatLoading.style.display = 'none';

            const messages = data.messages || [];
            const latestId = data.latest_id || 0;

            if (lastKnownMessageCount === -1 || messages.length !== lastKnownMessageCount || latestId !== lastKnownLatestId) {
                renderDiscussionMessages(messages, lastKnownMessageCount === -1);
                lastKnownMessageCount = messages.length;
                lastKnownLatestId = latestId;
            }

            if (statusText && data.status_label) {
                statusText.innerHTML = `<i class="fas fa-circle text-success me-1" style="font-size: 0.5rem; vertical-align: middle;"></i> ${data.status_label}`;
            }
        })
        .catch(err => {
            console.error('Error loading discussions:', err);
            if (!silent && chatLoading) chatLoading.innerHTML = '<span class="text-danger small">تعذر تحميل المحادثة</span>';
        })
        .finally(() => {
            isFetchingDiscussion = false;
        });
    }

    function startDiscussionPolling() {
        if (discussionPollTimer) clearInterval(discussionPollTimer);
        discussionPollTimer = setInterval(() => {
            if (!document.hidden) {
                loadLessonDiscussion(true);
            }
        }, 3500);
    }

    function handleSendLessonDiscussion(e) {
        e.preventDefault();
        const lessonId = '{{ $currentLesson->id ?? "" }}';
        const input = document.getElementById('lessonChatMessageInput');
        const submitBtn = document.getElementById('chatSubmitBtn');
        const statusText = document.getElementById('chatStatusText');

        if (!input || !input.value.trim() || !lessonId) return;

        const message = input.value.trim();
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> جاري الإرسال...';

        fetch(`/student/lessons/${lessonId}/discussions`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ message: message })
        })
        .then(res => res.json())
        .then(data => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-paper-plane me-1"></i> إرسال للمدرس';
            if (data.success) {
                input.value = '';
                loadLessonDiscussion(false);
                if (statusText) {
                    statusText.innerHTML = '<span class="text-success"><i class="fas fa-check-circle me-1"></i> تم إرسال رسالتك للمدرس</span>';
                }
            } else {
                alert(data.message || 'حدث خطأ أثناء الإرسال');
            }
        })
        .catch(err => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-paper-plane me-1"></i> إرسال للمدرس';
            console.error('Send discussion error:', err);
            alert('حدث خطأ أثناء الإرسال. يرجى المحاولة ثانية.');
        });
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function openDiscussionsTab() {
        const tabBtn = document.querySelector('.tab-btn[data-tab="notes"]');
        if (tabBtn) {
            tabBtn.click();
            const input = document.getElementById('lessonChatMessageInput');
            if (input) {
                setTimeout(() => input.focus(), 250);
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const tabNotesBtn = document.querySelector('.tab-btn[data-tab="notes"]');
        if (tabNotesBtn) {
            tabNotesBtn.addEventListener('click', function() {
                loadLessonDiscussion(false);
            });
        }
        @if($currentLesson)
        loadLessonDiscussion(false);
        startDiscussionPolling();
        @endif

        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                loadLessonDiscussion(true);
            }
        });
    });
</script>
<script src="{{ asset('js/learning-interface.js') }}"></script>
<script>
    // Comprehensive Video Security System
    class VideoSecurity {
        constructor() {
            this.video = null;
            this.init();
        }

        init() {
            this.video = document.getElementById('lessonVideo');
            if (this.video) {
                // Add a small delay to ensure page is fully loaded
                setTimeout(() => {
                    this.setupSecurityMeasures();
                    this.startSecurityMonitoring();
                }, 1000);
            }
        }

        setupSecurityMeasures() {
            try {
                // Disable right-click context menu and copying/selection specifically on the video element itself
                if (this.video) {
                    this.video.addEventListener('contextmenu', e => e.preventDefault());
                    this.video.addEventListener('dragstart', e => e.preventDefault());
                    this.video.addEventListener('drop', e => e.preventDefault());
                    this.video.addEventListener('selectstart', e => e.preventDefault());
                    this.video.addEventListener('copy', e => e.preventDefault());
                    this.video.addEventListener('cut', e => e.preventDefault());
                    this.video.addEventListener('paste', e => e.preventDefault());
                }

                // Disable keyboard shortcuts for developer tools
                @if($appSettings->block_devtools ?? false)
                document.addEventListener('keydown', e => this.handleKeySecurity(e));
                @endif

                // Add watermark
                this.addWatermark();
            } catch (error) {
                console.error('Error setting up security measures:', error);
            }
        }

        handleKeySecurity(e) {
            // Block common developer tools shortcuts
            const blockedKeys = [
                'F12', 'Ctrl+Shift+I', 'Ctrl+Shift+J', 'Ctrl+U', 'Ctrl+S',
                'Ctrl+Shift+C', 'Ctrl+Shift+E', 'Ctrl+Shift+M', 'Ctrl+Shift+P',
                'Ctrl+Shift+O', 'Ctrl+Shift+K', 'Ctrl+P'
            ];

            const keyCombo = this.getKeyCombo(e);
            if (blockedKeys.includes(keyCombo)) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        }

        getKeyCombo(e) {
            let combo = '';
            if (e.ctrlKey) combo += 'Ctrl+';
            if (e.shiftKey) combo += 'Shift+';
            if (e.altKey) combo += 'Alt+';
            if (e.metaKey) combo += 'Meta+';
            combo += e.key;
            return combo;
        }

        addWatermark() {
            // Add dynamic watermark with user info and timestamp
            const watermark = document.getElementById('watermarkOverlay');
            if (watermark) {
                const updateWatermark = () => {
                    const now = new Date();
                    const user = '{{ auth()->user()->name ?? "User" }}';
                    const dateStr = now.toLocaleDateString('ar-SA');
                    const timeStr = now.toLocaleTimeString('ar-SA');
                    const txt = watermark.querySelector('.watermark-text');
                    if (txt) {
                        txt.textContent = `${user} - ${dateStr} ${timeStr}`;
                    }
                };

                const moveWatermark = () => {
                    // Generate random top/left percentages to keep it floating around the video container
                    const randomTop = Math.floor(Math.random() * 70) + 10; // 10% to 80%
                    const randomLeft = Math.floor(Math.random() * 65) + 10; // 10% to 75%

                    watermark.style.bottom = 'auto';
                    watermark.style.right = 'auto';
                    watermark.style.top = randomTop + '%';
                    watermark.style.left = randomLeft + '%';
                };

                updateWatermark();
                moveWatermark();

                setInterval(updateWatermark, 1000);
                setInterval(moveWatermark, 6000); // Moves every 6 seconds smoothly (transition set in CSS)
            }
        }


        startSecurityMonitoring() {
            // Continuous security monitoring
            setInterval(() => {
                this.checkVideoIntegrity();
            }, 5000);
        }

        checkVideoIntegrity() {
            if (this.video) {
                // Check if video source has been tampered with
                const currentSrc = this.video.currentSrc || this.video.src;
                const expectedSrc = '{{ (isset($currentLesson) && $currentLesson) ? route('student.secure.video', $currentLesson) : '' }}';

                if (currentSrc !== expectedSrc) {
                    console.warn('Video source tampering detected');
                    this.video.pause();
                    this.video.src = expectedSrc;
                }
            }
        }
    }

    // Initialize learning interface with current lesson data
    document.addEventListener('DOMContentLoaded', function() {
        if (window.learningInterface) {
            window.learningInterface.currentLesson = {{ $currentLesson->id ?? 'null' }};
            window.learningInterface.nextLessonId = {{ $nextLesson->id ?? 'null' }};
            window.learningInterface.prevLessonId = {{ $prevLesson->id ?? 'null' }};
        }

        // Initialize video security system
        window.videoSecurity = new VideoSecurity();

        // Check if video element exists and set up event listeners
        const video = document.getElementById('lessonVideo');
        if (video) {
            // Add error handling
            video.addEventListener('error', function(e) {
                console.error('Video error occurred:', e);
            });
        }
    });

    // Image modal function
    function openImageModal(src) {
        document.getElementById('modalImage').src = src;
        new bootstrap.Modal(document.getElementById('imageModal')).show();
    }

    // Keyboard shortcuts info
    document.addEventListener('keydown', function(e) {
        const target = e.target;
        if (target && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.isContentEditable)) {
            return;
        }
        if (e.key === '?') {
            e.preventDefault();
            showKeyboardShortcuts();
        }
    });

    function showKeyboardShortcuts() {
        const shortcuts = [{
                key: 'Space',
                action: 'تشغيل/إيقاف الفيديو'
            },
            {
                key: '← →',
                action: 'الدرس السابق/التالي'
            },
            {
                key: 'M',
                action: 'كتم/إلغاء كتم الصوت'
            },
            {
                key: 'F',
                action: 'ملء الشاشة'
            },
            {
                key: '?',
                action: 'عرض اختصارات لوحة المفاتيح'
            }
        ];

        let message = 'اختصارات لوحة المفاتيح:\n\n';
        shortcuts.forEach(shortcut => {
            message += `${shortcut.key}: ${shortcut.action}\n`;
        });

        alert(message);
    }

    // Fullscreen toggle function
    function toggleFullscreen() {
        if (window.learningInterface && typeof window.learningInterface.toggleFullscreen === 'function') {
            window.learningInterface.toggleFullscreen();
            return;
        }

        const target = document.querySelector('.enhanced-video-player') ||
            document.querySelector('.external-video-container') ||
            document.querySelector('.video-container') ||
            document.querySelector('.content-section') ||
            document.getElementById('lessonVideo');

        if (!target) return;

        const isFullscreen = document.fullscreenElement ||
            document.webkitFullscreenElement ||
            document.mozFullScreenElement ||
            document.msFullscreenElement;

        if (isFullscreen) {
            if (document.exitFullscreen) {
                document.exitFullscreen();
            } else if (document.webkitExitFullscreen) {
                document.webkitExitFullscreen();
            } else if (document.mozCancelFullScreen) {
                document.mozCancelFullScreen();
            } else if (document.msExitFullscreen) {
                document.msExitFullscreen();
            }
        } else {
            if (target.requestFullscreen) {
                target.requestFullscreen();
            } else if (target.webkitRequestFullscreen) {
                target.webkitRequestFullscreen();
            } else if (target.mozRequestFullScreen) {
                target.mozRequestFullScreen();
            } else if (target.msRequestFullscreen) {
                target.msRequestFullscreen();
            } else {
                const video = target.querySelector('video') || document.getElementById('lessonVideo');
                if (video && video.webkitEnterFullscreen) {
                    video.webkitEnterFullscreen();
                }
            }
        }
    }

    // Additional security measures
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            // Pause video when tab is not active
            const video = document.getElementById('lessonVideo');
            if (video && !video.paused) {
                video.pause();
            }
        }
    });

    // Prevent print
    window.addEventListener('beforeprint', function(e) {
        e.preventDefault();
        alert('لا يُسمح بطباعة هذا المحتوى');
    });

    // Prevent save page
    window.addEventListener('beforeunload', function(e) {
        // This will show a warning when trying to leave the page
        if (document.getElementById('lessonVideo') && !document.getElementById('lessonVideo').paused) {
            e.preventDefault();
            e.returnValue = 'هل أنت متأكد من أنك تريد مغادرة الصفحة؟';
        }
    });

    // Test function for security system
    function testSecuritySystem() {
        if (window.videoSecurity) {
            console.log('Testing security system...');
            console.log('Video element:', window.videoSecurity.video);
            console.log('Last user interaction:', window.videoSecurity.lastUserInteraction);
            console.log('Current time:', Date.now());

            // Test security alert
            window.videoSecurity.showSecurityAlert('اختبار النظام الأمني - هذا مجرد اختبار');

            // Test danger page creation
            setTimeout(() => {
                window.videoSecurity.createDangerPage();
            }, 2000);
        } else {
            console.log('Security system not initialized');
            alert('النظام الأمني لم يتم تهيئته بعد');
        }
    }
</script>
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('css/learning-interface.css') }}">
<style>
    /* Quiz Hero Card Theme Styling */
    .exam-hero-card {
        background: #ffffff;
        border: 1px solid rgba(0, 0, 0, 0.08) !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06) !important;
    }
    .exam-main-title {
        color: #0f172a;
    }
    .exam-icon-badge {
        width: 68px;
        height: 68px;
        border-radius: 50%;
        background: rgba(16, 185, 129, 0.12);
        color: #10b981;
    }
    .exam-stat-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        transition: transform 0.2s ease, border-color 0.2s ease;
    }
    .exam-stat-card:hover {
        transform: translateY(-2px);
        border-color: #cbd5e1;
    }
    .exam-stat-card .stat-value {
        color: #1e293b;
    }
    .exam-result-banner {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #166534;
    }
    .exam-card-footer {
        background: #f8fafc;
        border-top-color: #e2e8f0 !important;
    }

    /* Dark Theme Overrides for Exam Card */
    [data-bs-theme="dark"] .exam-hero-card {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%) !important;
        border: 1px solid rgba(255, 255, 255, 0.08) !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35) !important;
    }
    [data-bs-theme="dark"] .exam-main-title {
        color: #f8fafc !important;
    }
    [data-bs-theme="dark"] .exam-icon-badge {
        background: rgba(16, 185, 129, 0.2) !important;
        color: #34d399 !important;
    }
    [data-bs-theme="dark"] .exam-stat-card {
        background: rgba(15, 23, 42, 0.6) !important;
        border-color: rgba(255, 255, 255, 0.08) !important;
    }
    [data-bs-theme="dark"] .exam-stat-card:hover {
        border-color: rgba(99, 102, 241, 0.4) !important;
    }
    [data-bs-theme="dark"] .exam-stat-card .stat-value {
        color: #f8fafc !important;
    }
    [data-bs-theme="dark"] .exam-result-banner {
        background: rgba(16, 185, 129, 0.1) !important;
        border-color: rgba(16, 185, 129, 0.25) !important;
        color: #f8fafc !important;
    }
    [data-bs-theme="dark"] .exam-card-footer {
        background: rgba(15, 23, 42, 0.5) !important;
        border-top-color: rgba(255, 255, 255, 0.08) !important;
    }

    /* Discussion Chat Panel Styling */
    .discussion-chat-panel {
        direction: rtl !important;
    }

    #lessonChatStream {
        scrollbar-width: thin;
        scrollbar-color: rgba(255, 255, 255, 0.2) transparent;
    }

    #lessonChatStream::-webkit-scrollbar {
        width: 5px;
    }

    #lessonChatStream::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.2);
        border-radius: 4px;
    }

    #lessonChatMessageInput {
        background: rgba(15, 23, 42, 0.75) !important;
        color: #f8fafc !important;
        border: 1px solid rgba(255, 255, 255, 0.15) !important;
        font-size: 0.88rem !important;
        resize: none;
    }

    #lessonChatMessageInput:focus {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25) !important;
    }

    #lessonChatMessageInput::placeholder {
        color: rgba(255, 255, 255, 0.45) !important;
    }

    /* Custom Curriculum Dark Theme matching user screenshot design */
    .curriculum-list {
        display: flex;
        flex-direction: column;
        gap: 16px;
        direction: rtl !important;
    }

    .section-item {
        background: #171d2c !important;
        border: 1px solid rgba(255, 255, 255, 0.08) !important;
        border-radius: 16px !important;
        overflow: hidden;
        transition: all 0.3s ease;
        margin-bottom: 14px;
        direction: rtl !important;
    }

    .section-header {
        display: flex !important;
        flex-direction: row !important;
        justify-content: space-between !important;
        align-items: center !important;
        padding: 16px 20px !important;
        background: #171d2c !important;
        cursor: pointer;
        border: none !important;
        user-select: none;
        direction: rtl !important;
    }

    .section-header:hover {
        background: #1e263a !important;
    }

    .section-info {
        text-align: right !important;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
    }

    .section-title {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 700;
        color: #ffffff !important;
    }

    .section-lessons-count {
        font-size: 0.82rem;
        color: #94a3b8;
        margin-top: 2px;
        display: block;
    }

    .section-left {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 12px !important;
        direction: rtl !important;
    }

    .section-toggle {
        color: #94a3b8;
        font-size: 0.9rem;
        transition: transform 0.3s ease;
    }

    .section-header.collapsed .section-toggle {
        transform: rotate(180deg);
    }

    .mini-progress-bar {
        width: 65px;
        height: 4px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 2px;
        overflow: hidden;
    }

    .mini-progress-fill {
        height: 100%;
        background: #22c55e;
        border-radius: 2px;
        transition: width 0.3s ease;
    }

    .progress-text {
        color: #cbd5e1;
        font-size: 0.9rem;
        font-weight: 600;
    }

    .section-lessons {
        padding: 0 16px 16px 16px;
        direction: rtl !important;
    }

    .lessons-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
        direction: rtl !important;
    }

    .lesson-item {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: space-between !important;
        padding: 14px 18px !important;
        border-radius: 12px !important;
        background: transparent;
        transition: all 0.2s ease-in-out;
        position: relative;
        border: 1px solid transparent;
        direction: rtl !important;
    }

    .lesson-item.active {
        background: #28324e !important;
        border-right: 4px solid #6366f1 !important;
        border-left: none !important;
        border-radius: 12px !important;
        color: #ffffff !important;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.25);
    }

    .lesson-play-btn {
        color: #ffffff;
        font-size: 1.1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-left: 12px;
    }

    .lesson-play-btn i {
        transition: transform 0.2s ease;
    }

    .lesson-item:hover .lesson-play-btn i {
        transform: scale(1.1);
    }

    .lesson-info-box {
        text-align: center;
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .lesson-title {
        font-size: 0.95rem;
        font-weight: 600;
        margin-bottom: 2px;
    }

    .lesson-duration-pill {
        background: #141a29;
        color: #94a3b8;
        border-radius: 20px;
        padding: 3px 12px;
        font-size: 0.78rem;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 4px;
    }

    .lesson-duration-pill i {
        font-size: 0.75rem;
    }

    .lesson-link-icon {
        color: #94a3b8;
        font-size: 0.95rem;
        opacity: 0.7;
        transition: opacity 0.2s ease;
        margin-right: 12px;
    }

    .lesson-item:hover .lesson-link-icon {
        opacity: 1;
        color: #6366f1;
    }

    /* Enhanced Video Player Styles */
    .enhanced-video-player {
        position: relative;
        background: #000;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
    }

    .enhanced-video-player .video-player {
        width: 100%;
        height: auto;
        aspect-ratio: 16 / 9;
        display: block;
    }

    /* Security Overlay - Clean Floating Badge */
    .security-overlay {
        position: absolute !important;
        top: 10px !important;
        left: 50% !important;
        transform: translateX(-50%) !important;
        right: auto !important;
        background: none !important;
        padding: 0 !important;
        z-index: 20 !important;
        pointer-events: none !important;
        width: auto !important;
        max-width: 90% !important;
    }

    .security-warning {
        display: inline-flex !important;
        align-items: center !important;
        gap: 8px !important;
        background: rgba(15, 23, 42, 0.88) !important;
        backdrop-filter: blur(10px) !important;
        -webkit-backdrop-filter: blur(10px) !important;
        border: 1px solid rgba(239, 68, 68, 0.4) !important;
        color: #f8fafc !important;
        font-size: 0.78rem !important;
        font-weight: 600 !important;
        padding: 5px 14px !important;
        border-radius: 20px !important;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3) !important;
        white-space: nowrap !important;
    }

    .security-warning i {
        font-size: 0.85rem !important;
        color: #ef4444 !important;
    }

    /* Floating Side Navigation on Player (Matches Reference Platform) */
    .floating-media-nav {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        width: 38px;
        height: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(15, 23, 42, 0.75) !important;
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        color: #ffffff !important;
        text-decoration: none !important;
        z-index: 40;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.35);
        border: 1px solid rgba(255, 255, 255, 0.18);
        cursor: pointer;
        font-size: 1.05rem;
        opacity: 0;
        pointer-events: none;
    }

    .video-wrapper:hover .floating-media-nav:not(.disabled),
    .media-wrapper:hover .floating-media-nav:not(.disabled),
    .external-video-container:hover .floating-media-nav:not(.disabled) {
        opacity: 0.85;
        pointer-events: auto;
    }

    .floating-media-nav:hover:not(.disabled) {
        opacity: 1 !important;
        background: rgba(79, 70, 229, 0.9) !important;
        color: #ffffff !important;
        width: 44px;
        box-shadow: 0 6px 20px rgba(79, 70, 229, 0.5);
    }

    .floating-media-nav.nav-prev:hover:not(.disabled) {
        transform: translateY(-50%) translateX(2px);
    }

    .floating-media-nav.nav-next:hover:not(.disabled) {
        transform: translateY(-50%) translateX(-2px);
    }

    .floating-media-nav.disabled {
        background: rgba(30, 41, 59, 0.5) !important;
        color: rgba(255, 255, 255, 0.3) !important;
        border-color: rgba(255, 255, 255, 0.05);
        cursor: not-allowed;
        box-shadow: none;
        pointer-events: none;
    }

    @media (max-width: 576px) {
        .floating-media-nav {
            width: 32px;
            height: 46px;
            font-size: 1rem;
        }
        .floating-media-nav:hover:not(.disabled) {
            width: 36px;
        }
    }

    /* Layout: Content (Video/Player) at the TOP, Course Curriculum (Sidebar) BELOW on Tablets & Mobile */
    @media (max-width: 1200px) {
        .learning-interface {
            display: flex !important;
            flex-direction: column !important;
            height: auto !important;
        }

        .content-section {
            order: 1 !important;
            width: 100% !important;
            margin: 0 0 20px 0 !important;
        }

        .course-sidebar {
            order: 2 !important;
            width: 100% !important;
            margin: 0 0 20px 0 !important;
            height: auto !important;
            max-height: none !important;
            overflow: visible !important;
        }

        .sidebar-toggle-trigger {
            display: none !important;
        }
    }

    /* Responsive Mobile Layout Adjustments */
    @media (max-width: 768px) {
        .learning-interface {
            padding: 8px !important;
            flex-direction: column !important;
            height: auto !important;
        }

        .content-section {
            order: 1 !important;
            margin: 0 0 15px 0 !important;
            border-radius: 12px !important;
            width: 100% !important;
        }

        .content-container {
            padding: 12px !important;
        }

        .course-sidebar {
            order: 2 !important;
            margin: 0 0 15px 0 !important;
            border-radius: 12px !important;
            width: 100% !important;
            height: auto !important;
            max-height: none !important;
            overflow: visible !important;
        }

        .learning-content {
            gap: 15px !important;
        }

        .lesson-header {
            flex-direction: column !important;
            align-items: center !important;
            gap: 12px !important;
            text-align: center !important;
            padding: 12px 15px !important;
        }

        .lesson-header .lesson-title {
            font-size: 1.05rem !important;
            line-height: 1.4 !important;
        }

        .lesson-header .lesson-meta {
            justify-content: center !important;
            flex-wrap: wrap !important;
        }

        .lesson-actions {
            width: 100% !important;
            justify-content: center !important;
            gap: 8px !important;
            flex-wrap: wrap !important;
        }

        .action-btn {
            padding: 8px 14px !important;
            font-size: 0.85rem !important;
            border-radius: 8px !important;
            min-width: unset !important;
        }

        /* Hide floating arrows on mobile as they collide with sidebar trigger and touch targets */
        .floating-media-nav {
            display: none !important;
        }

        /* Modern Image & Media Viewer Mobile Sizing */
        .modern-image-viewer .image-stage {
            min-height: 250px !important;
            max-height: 420px !important;
            padding: 10px !important;
        }

        .modern-image-viewer .lesson-image-display {
            max-height: 380px !important;
        }

        .modern-pdf-viewer .pdf-wrapper {
            height: 450px !important;
        }

        /* Unified Control Bar on Mobile - Touch-friendly Rows */
        .lesson-control-bar {
            padding: 12px !important;
            margin-top: 12px !important;
            margin-bottom: 12px !important;
            border-radius: 12px !important;
        }

        .lesson-control-bar > div {
            flex-direction: column !important;
            gap: 10px !important;
        }

        .lesson-control-bar .nav-buttons-group {
            width: 100% !important;
            display: flex !important;
            gap: 8px !important;
        }

        .lesson-control-bar .nav-buttons-group button {
            flex: 1 1 50% !important;
            justify-content: center !important;
            padding: 10px 12px !important;
            font-size: 0.86rem !important;
        }

        .lesson-control-bar .status-buttons-group {
            width: 100% !important;
            display: flex !important;
            gap: 8px !important;
            justify-content: space-between !important;
        }

        .lesson-control-bar .status-buttons-group #lessonStatusBadge {
            flex: 0 0 auto !important;
            padding: 8px 12px !important;
            font-size: 0.78rem !important;
            justify-content: center !important;
        }

        .lesson-control-bar .status-buttons-group #markComplete,
        .lesson-control-bar .status-buttons-group #markIncomplete {
            flex: 1 1 auto !important;
            justify-content: center !important;
            padding: 9px 14px !important;
            font-size: 0.86rem !important;
        }

        .enhanced-video-player .video-player,
        .video-player {
            min-height: unset !important;
            max-height: unset !important;
            height: auto !important;
            aspect-ratio: 16 / 9 !important;
            width: 100% !important;
        }

        .watermark-overlay .watermark-text {
            font-size: 0.65rem !important;
            opacity: 0.35 !important;
        }

        .course-sidebar {
            width: 100% !important;
            margin: 15px 0 0 0 !important;
            height: auto !important;
            max-height: none !important;
        }

        .curriculum-list {
            gap: 12px !important;
        }

        .section-header {
            padding: 12px 16px !important;
        }

        .section-title {
            font-size: 0.95rem !important;
        }

        .lesson-item {
            padding: 12px 14px !important;
        }

        .lesson-title {
            font-size: 0.88rem !important;
        }

        .progress-controls-unified {
            padding: 15px !important;
        }

        .simple-navigation .nav-controls {
            display: flex !important;
            gap: 10px !important;
            width: 100% !important;
        }

        .simple-navigation .btn {
            flex: 1 !important;
            padding: 10px !important;
            font-size: 0.88rem !important;
        }
    }

    /* Enhanced Security Alerts */
    .security-alert {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        max-width: 400px;
        animation: slideInRight 0.3s ease-out;
    }

    .security-alert-content {
        background: linear-gradient(135deg, #dc3545, #c82333);
        color: white;
        padding: 15px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 20px rgba(220, 53, 69, 0.4);
        display: flex;
        align-items: center;
        gap: 12px;
        border-left: 4px solid #ffc107;
    }

    .security-alert-content i {
        font-size: 1.2em;
        color: #ffc107;
        flex-shrink: 0;
    }

    .security-alert-content span {
        flex: 1;
        font-weight: 500;
        line-height: 1.4;
    }

    .security-alert-content button {
        background: none;
        border: none;
        color: white;
        font-size: 1.5em;
        cursor: pointer;
        padding: 0;
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        transition: background-color 0.2s ease;
    }

    .security-alert-content button:hover {
        background-color: rgba(255, 255, 255, 0.2);
    }

    /* Danger Page Overlay */
    .danger-page-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(135deg, #1a1a1a, #2d2d2d);
        z-index: 10000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        animation: fadeIn 0.5s ease-out;
    }

    .danger-content {
        background: white;
        border-radius: 16px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        max-width: 600px;
        width: 100%;
        overflow: hidden;
        animation: scaleIn 0.5s ease-out;
    }

    .danger-header {
        background: linear-gradient(135deg, #dc3545, #c82333);
        color: white;
        padding: 30px;
        text-align: center;
        position: relative;
    }

    .danger-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
        opacity: 0.3;
    }

    .danger-icon {
        font-size: 3em;
        color: #ffc107;
        margin-bottom: 15px;
        display: block;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
    }

    .danger-title {
        font-size: 2em;
        font-weight: 700;
        margin: 0;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
    }

    .danger-message {
        padding: 30px;
        color: #333;
    }

    .danger-message h2 {
        color: #dc3545;
        font-size: 1.5em;
        margin-bottom: 20px;
        text-align: center;
    }

    .danger-message p {
        font-size: 1.1em;
        line-height: 1.6;
        margin-bottom: 25px;
        text-align: center;
        color: #666;
    }

    .danger-details,
    .danger-consequences {
        margin-bottom: 25px;
    }

    .danger-details h3,
    .danger-consequences h3 {
        color: #dc3545;
        font-size: 1.2em;
        margin-bottom: 15px;
        border-bottom: 2px solid #f8f9fa;
        padding-bottom: 8px;
    }

    .danger-details ul,
    .danger-consequences ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .danger-details li,
    .danger-consequences li {
        padding: 8px 0;
        border-left: 3px solid #dc3545;
        padding-left: 15px;
        margin-bottom: 8px;
        background: #f8f9fa;
        border-radius: 0 4px 4px 0;
        position: relative;
    }

    .danger-details li::before,
    .danger-consequences li::before {
        content: '⚠️';
        margin-right: 10px;
        font-size: 0.9em;
    }

    .danger-actions {
        text-align: center;
        padding: 20px 30px 30px;
    }

    .danger-actions .btn {
        padding: 15px 30px;
        font-size: 1.1em;
        font-weight: 600;
        border-radius: 8px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
    }

    .danger-actions .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(220, 53, 69, 0.4);
    }

    .danger-footer {
        background: #f8f9fa;
        padding: 20px 30px;
        text-align: center;
        border-top: 1px solid #e9ecef;
    }

    .danger-footer p {
        margin: 0;
        color: #6c757d;
        font-size: 0.9em;
    }

    /* Watermark Overlay */
    .watermark-overlay {
        position: absolute;
        bottom: 20px;
        right: 20px;
        z-index: 5;
        pointer-events: none;
        transition: all 1.5s ease-in-out;
        /* Smooth transition for movements */
    }

    .watermark-text {
        background: rgba(0, 0, 0, 0.12);
        color: #ffffff;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 0.72rem;
        font-weight: 500;
        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.7);
        backdrop-filter: none;
        opacity: 0.35;
        white-space: nowrap;
        user-select: none;
    }

    /* Animations */
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }

        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    @keyframes scaleIn {
        from {
            transform: scale(0.9);
            opacity: 0;
        }

        to {
            transform: scale(1);
            opacity: 1;
        }
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .danger-content {
            margin: 20px;
            max-width: none;
        }

        .danger-header {
            padding: 20px;
        }

        .danger-title {
            font-size: 1.5em;
        }

        .danger-message {
            padding: 20px;
        }

        .security-alert {
            right: 10px;
            left: 10px;
            max-width: none;
        }
    }

    /* Enhanced Security Features */
    .security-features {
        position: relative;
    }

    .security-features::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(45deg, transparent 49%, rgba(220, 53, 69, 0.1) 50%, transparent 51%);
        background-size: 20px 20px;
        pointer-events: none;
        z-index: 1;
    }

    /* Anti-copy protection */
    .learning-interface {
        -webkit-user-select: text;
        -moz-user-select: text;
        -ms-user-select: text;
        user-select: text;
    }

    .learning-interface *:not(.learning-interface) {
        -webkit-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
        user-select: none;
    }

    /* Enhanced button styles for security actions */
    .security-btn {
        background: linear-gradient(135deg, #dc3545, #c82333);
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 6px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 2px 8px rgba(220, 53, 69, 0.3);
    }

    .security-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
    }

    .security-btn:active {
        transform: translateY(0);
    }

    /* Enhanced Video Container */
    .video-container {
        margin-bottom: 30px;
    }

    .video-wrapper {
        position: relative;
        width: 100%;
        background: #000;
        border-radius: 12px;
        overflow: hidden;
    }

    .video-player {
        width: 100%;
        height: auto;
        min-height: 450px;
    }

    /* Video Controls Overlay */
    .video-controls-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        background: linear-gradient(180deg, rgba(0, 0, 0, 0.7) 0%, transparent 30%);
        padding: 20px;
        opacity: 0;
        transition: opacity 0.3s ease;
        z-index: 15;
    }

    .enhanced-video-player:hover .video-controls-overlay {
        opacity: 1;
    }

    .video-info {
        display: flex;
        justify-content: space-between;
        align-items: center;
        color: white;
    }

    .video-title {
        font-weight: 600;
        font-size: 1.1rem;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5);
    }

    .video-duration {
        background: rgba(0, 0, 0, 0.6);
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.9rem;
        font-weight: 500;
    }

    .video-fallback {
        background: rgba(255, 255, 255, 0.95);
        padding: 15px;
        margin-top: 15px;
        border-radius: 8px;
        text-align: center;
        border: 1px solid #e9ecef;
    }

    .fallback-text {
        margin: 0;
        color: #6c757d;
        font-size: 0.9rem;
    }

    .fallback-link {
        color: #007bff;
        text-decoration: none;
        font-weight: 500;
    }

    .fallback-link:hover {
        text-decoration: underline;
    }

    /* External Video Containers */
    .external-video-container {
        position: relative;
        background: #f8f9fa;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #e9ecef;
    }

    .external-video-container .video-player {
        width: 100%;
        height: 450px;
        border: none;
    }

    .external-video-info {
        background: #e9ecef;
        padding: 10px 15px;
        text-align: center;
        color: #6c757d;
        font-size: 0.9rem;
        font-weight: 500;
    }

    /* Video Actions Bar */
    .video-actions-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 0;
        margin-top: 20px;
        border-top: 1px solid #e9ecef;
    }

    .video-actions-left,
    .video-actions-right {
        display: flex;
        gap: 10px;
    }

    .video-actions-bar .btn {
        border-radius: 6px;
        font-weight: 500;
        transition: all 0.2s ease;
    }

    .video-actions-bar .btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    /* Responsive Design */
    @media (max-width: 768px) {

        .enhanced-video-player .video-player,
        .video-player {
            min-height: 300px;
        }

        .external-video-container .video-player {
            height: 300px;
        }

        .video-actions-bar {
            flex-direction: column;
            gap: 15px;
            align-items: stretch;
        }

        .video-actions-left,
        .video-actions-right {
            justify-content: center;
        }
    }

    /* Animation for video loading */
    .video-player {
        transition: opacity 0.3s ease;
    }

    .video-player:not([src]) {
        opacity: 1;
    }

    /* Additional Security Features */
    .enhanced-video-player::before {
        display: none !important;
    }

    .enhanced-video-player::after {
        display: none !important;
    }

    @keyframes pulse {

        0%,
        100% {
            opacity: 1;
        }

        50% {
            opacity: 0.7;
        }
    }

    /* Disable text selection on video container */
    .enhanced-video-player {
        -webkit-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
        user-select: none;
    }

    /* Hide video controls on mobile when not interacting */
    @media (max-width: 768px) {
        .enhanced-video-player .video-player::-webkit-media-controls {
            opacity: 0;
            transition: opacity 0.3s;
        }

        .enhanced-video-player:hover .video-player::-webkit-media-controls {
            opacity: 1;
        }
    }

    /* Security indicator for external videos */
    .external-video-container::before {
        content: '⚠️';
        position: absolute;
        top: 10px;
        left: 10px;
        font-size: 1.2rem;
        z-index: 10;
    }

    /* Enhanced button styles */
    .btn-outline-primary {
        border-color: #007bff;
        color: #007bff;
    }

    .btn-outline-primary:hover {
        background-color: #007bff;
        border-color: #007bff;
        color: white;
    }

    .btn-outline-secondary {
        border-color: #6c757d;
        color: #6c757d;
    }

    .btn-outline-secondary:hover {
        background-color: #6c757d;
        border-color: #6c757d;
        color: white;
    }

    .content-section {
        flex: 1;
        display: flex;
        flex-direction: column;
        background: white;
        border-radius: 8px;
        margin: 20px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        overflow: hidden;
    }

    .content-container {
        flex: 1;
        padding: 20px;
        overflow-y: auto;
    }

    .lesson-header {
        border-color: rgba(0, 0, 0, 0.08) !important;
        transition: all 0.2s ease;
    }

    [data-bs-theme="dark"] .lesson-header {
        background: #1e293b !important;
        border-color: rgba(255, 255, 255, 0.08) !important;
    }

    [data-bs-theme="dark"] .lesson-header .lesson-title {
        color: #f1f5f9 !important;
    }

    .action-btn {
        width: 36px;
        height: 36px;
        border-radius: 9px;
        background: #f8fafc;
        border: 1px solid rgba(0, 0, 0, 0.08);
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
        padding: 0;
    }

    .action-btn:hover {
        background: #ffffff;
        color: var(--primary-color, #4f46e5);
        border-color: rgba(99, 102, 241, 0.3);
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.06);
    }

    [data-bs-theme="dark"] .action-btn {
        background: #0f172a !important;
        border-color: rgba(255, 255, 255, 0.08) !important;
        color: #94a3b8 !important;
    }

    [data-bs-theme="dark"] .action-btn:hover {
        background: #1e293b !important;
        color: #ffffff !important;
        border-color: rgba(99, 102, 241, 0.4) !important;
    }

    /* Lesson Control Bar (Next/Prev & Progress) */
    .lesson-control-bar {
        border-color: rgba(0, 0, 0, 0.08) !important;
    }

    [data-bs-theme="dark"] .lesson-control-bar {
        background: #1e293b !important;
        border-color: rgba(255, 255, 255, 0.08) !important;
    }

    .lesson-control-bar .badge {
        font-size: 0.76rem !important;
        font-weight: 600 !important;
        border-radius: 50rem !important;
        padding: 6px 12px !important;
    }

    .lesson-text-content {
        border-color: rgba(0, 0, 0, 0.08) !important;
    }

    [data-bs-theme="dark"] .lesson-text-content {
        background: #1e293b !important;
        border-color: rgba(255, 255, 255, 0.08) !important;
    }

    [data-bs-theme="dark"] .lesson-text-content .content-header h5 {
        color: #f1f5f9 !important;
    }

    [data-bs-theme="dark"] .lesson-text-content .content-body {
        color: #cbd5e1 !important;
    }

    /* Modern Media / Image / PDF Viewers */
    .modern-image-viewer {
        background: #ffffff;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    }

    .modern-image-viewer .image-stage {
        min-height: 400px;
        max-height: 600px;
        background: radial-gradient(circle at center, #1e293b 0%, #0f172a 100%);
        overflow: hidden;
    }

    .modern-image-viewer .lesson-image-display {
        max-height: 540px;
        max-width: 100%;
        object-fit: contain;
        cursor: zoom-in;
        transition: transform 0.25s ease, box-shadow 0.25s ease;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
    }

    .modern-image-viewer .lesson-image-display:hover {
        transform: scale(1.015);
    }

    .modern-image-viewer .image-zoom-pill {
        background: rgba(15, 23, 42, 0.75);
        border: 1px solid rgba(255, 255, 255, 0.25);
        color: #ffffff;
        width: 38px;
        height: 38px;
        display: flex;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(6px);
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .modern-image-viewer .image-zoom-pill:hover {
        background: #2563eb;
        border-color: #3b82f6;
        transform: scale(1.08);
    }

    .modern-image-viewer .image-viewer-bar {
        background: #f8fafc;
        border-top-color: #e2e8f0 !important;
    }

    [data-bs-theme="dark"] .modern-image-viewer {
        background: #1e293b;
        border-color: rgba(255, 255, 255, 0.08) !important;
    }

    [data-bs-theme="dark"] .modern-image-viewer .image-viewer-bar {
        background: rgba(15, 23, 42, 0.6);
        border-top-color: rgba(255, 255, 255, 0.08) !important;
    }

    .modern-pdf-viewer {
        background: #ffffff;
        border: 1px solid #e2e8f0 !important;
    }

    .modern-pdf-viewer .pdf-wrapper {
        width: 100%;
        height: 620px;
    }

    .modern-pdf-viewer .pdf-viewer {
        width: 100%;
        height: 100%;
    }

    .modern-file-card {
        border-color: #e2e8f0 !important;
    }

    .modern-file-card .file-icon-badge {
        width: 76px;
        height: 76px;
        background: rgba(59, 130, 246, 0.1);
    }

    [data-bs-theme="dark"] .modern-pdf-viewer,
    [data-bs-theme="dark"] .modern-file-card {
        background: #1e293b !important;
        border-color: rgba(255, 255, 255, 0.08) !important;
    }

    [data-bs-theme="dark"] .modern-pdf-viewer .pdf-viewer-bar {
        background: rgba(15, 23, 42, 0.6) !important;
        border-top-color: rgba(255, 255, 255, 0.08) !important;
    }

    .lesson-text-content {
        margin-top: 20px;
        padding: 20px;
        background: #f8f9fa;
        border-radius: 8px;
    }

    .progress-controls {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 20px;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 8px;
    }

    .progress-status .status {
        display: flex;
        align-items: center;
        gap: 5px;
        font-weight: 500;
    }

    .status.completed {
        color: #28a745;
    }

    .status.in-progress {
        color: #ffc107;
    }

    .lesson-navigation {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 20px;
        background: #f8f9fa;
        border-top: 1px solid #e9ecef;
    }

    .nav-btn {
        background: #007bff;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.2s;
    }

    .nav-btn:hover:not(:disabled) {
        background: #0056b3;
    }

    .nav-btn:disabled {
        background: #6c757d;
        cursor: not-allowed;
    }

    /* Sidebar Styles */
    .course-sidebar {
        width: 350px;
        background: white;
        border-radius: 8px;
        margin: 20px 20px 20px 0;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        display: flex;
        flex-direction: column;
        height: calc(100% - 40px);
        max-height: calc(100% - 40px);
        overflow: visible;
        position: relative;
    }

    @media (min-width: 1201px) {
        .learning-interface.sidebar-collapsed .course-sidebar {
            width: 0 !important;
            margin: 20px 0 20px 0 !important;
            box-shadow: none !important;
            border: none !important;
        }

        .learning-interface.sidebar-collapsed .course-sidebar>*:not(.sidebar-toggle-trigger) {
            display: none !important;
        }

        .learning-interface.sidebar-collapsed .sidebar-toggle-trigger {
            right: -30px !important;
        }
    }

    /* Scoped Course Sidebar Header */
    .course-sidebar-header,
    .course-sidebar .sidebar-header {
        height: auto !important;
        min-height: auto !important;
        max-height: none !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: stretch !important;
        justify-content: flex-start !important;
        white-space: normal !important;
        overflow: visible !important;
        padding: 16px !important;
        gap: 12px !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
        background: transparent !important;
        border-radius: 8px 8px 0 0 !important;
    }

    [data-bs-theme="light"] .course-sidebar-header,
    [data-bs-theme="light"] .course-sidebar .sidebar-header {
        border-bottom: 1px solid #e2e8f0 !important;
        background: #f8fafc !important;
    }

    [data-bs-theme="dark"] .course-sidebar-header,
    [data-bs-theme="dark"] .course-sidebar .sidebar-header {
        border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
        background: rgba(15, 23, 42, 0.6) !important;
    }

    .course-sidebar-header .course-info,
    .course-sidebar .course-info {
        display: flex !important;
        align-items: center !important;
        gap: 12px !important;
        margin: 0 !important;
        width: 100% !important;
        min-width: 0 !important;
    }

    .course-sidebar-header .course-thumbnail,
    .course-sidebar .course-thumbnail {
        width: 50px !important;
        height: 50px !important;
        min-width: 50px !important;
        border-radius: 10px !important;
        object-fit: cover !important;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2) !important;
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
    }

    [data-bs-theme="light"] .course-sidebar-header .course-thumbnail,
    [data-bs-theme="light"] .course-sidebar .course-thumbnail {
        border: 1px solid rgba(0, 0, 0, 0.08) !important;
    }

    .course-sidebar-header .course-details,
    .course-sidebar .course-details {
        flex: 1 !important;
        min-width: 0 !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: center !important;
        gap: 3px !important;
    }

    .course-sidebar-header .course-title,
    .course-sidebar .course-title {
        font-size: 0.95rem !important;
        font-weight: 700 !important;
        line-height: 1.35 !important;
        margin: 0 !important;
        white-space: normal !important;
        word-break: break-word !important;
        display: -webkit-box !important;
        -webkit-line-clamp: 2 !important;
        -webkit-box-orient: vertical !important;
        overflow: hidden !important;
    }

    [data-bs-theme="dark"] .course-sidebar-header .course-title,
    [data-bs-theme="dark"] .course-sidebar .course-title {
        color: #f1f5f9 !important;
    }

    [data-bs-theme="light"] .course-sidebar-header .course-title,
    [data-bs-theme="light"] .course-sidebar .course-title {
        color: #0f172a !important;
    }

    .course-sidebar-header .instructor-name,
    .course-sidebar .instructor-name {
        font-size: 0.8rem !important;
        margin: 0 !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }

    [data-bs-theme="dark"] .course-sidebar-header .instructor-name,
    [data-bs-theme="dark"] .course-sidebar .instructor-name {
        color: #94a3b8 !important;
    }

    [data-bs-theme="light"] .course-sidebar-header .instructor-name,
    [data-bs-theme="light"] .course-sidebar .instructor-name {
        color: #64748b !important;
    }

    /* Course Progress Card */
    .course-progress-card {
        width: 100% !important;
        padding: 10px 12px !important;
        border-radius: 10px !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 8px !important;
        box-sizing: border-box !important;
    }

    [data-bs-theme="dark"] .course-progress-card {
        background: rgba(30, 41, 59, 0.6) !important;
        border: 1px solid rgba(255, 255, 255, 0.07) !important;
    }

    [data-bs-theme="light"] .course-progress-card {
        background: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05) !important;
    }

    .course-progress-card .progress-stats-row {
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
        font-size: 0.8rem !important;
    }

    .course-progress-card .progress-label {
        font-weight: 600 !important;
        opacity: 0.85 !important;
    }

    .course-progress-card .progress-counter {
        display: flex !important;
        align-items: baseline !important;
        gap: 4px !important;
        direction: ltr !important;
    }

    .course-progress-card .completed-lessons {
        font-size: 1.05rem !important;
        font-weight: 800 !important;
        color: #3b82f6 !important;
        line-height: 1 !important;
    }

    .course-progress-card .total-lessons {
        font-weight: 600 !important;
        opacity: 0.7 !important;
        font-size: 0.85rem !important;
    }

    .course-progress-card .progress-unit {
        font-size: 0.75rem !important;
        opacity: 0.7 !important;
        margin-left: 2px !important;
    }

    .course-progress-card .progress-bar-wrapper {
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
        width: 100% !important;
    }

    .course-progress-card .progress-bar {
        flex: 1 !important;
        height: 7px !important;
        border-radius: 999px !important;
        overflow: hidden !important;
        margin: 0 !important;
        position: relative !important;
    }

    [data-bs-theme="dark"] .course-progress-card .progress-bar {
        background: rgba(255, 255, 255, 0.1) !important;
    }

    [data-bs-theme="light"] .course-progress-card .progress-bar {
        background: #e2e8f0 !important;
    }

    .course-progress-card .progress-fill {
        height: 100% !important;
        border-radius: 999px !important;
        background: linear-gradient(90deg, #3b82f6, #6366f1) !important;
        transition: width 0.4s ease !important;
    }

    .course-progress-card .progress-percentage {
        font-size: 0.78rem !important;
        font-weight: 700 !important;
        color: #3b82f6 !important;
        min-width: 34px !important;
        text-align: right !important;
        font-family: inherit !important;
        position: static !important;
    }

    .sidebar-content {
        flex: 1;
        display: flex;
        flex-direction: column;
        min-height: 0;
        overflow: hidden;
    }

    .content-tabs {
        display: flex !important;
        background: #f1f5f9 !important;
        padding: 4px !important;
        margin: 10px 12px 6px 12px !important;
        border-radius: 12px !important;
        border: 1px solid rgba(0, 0, 0, 0.06) !important;
        gap: 4px !important;
    }

    .tab-btn {
        flex: 1 !important;
        background: transparent !important;
        border: none !important;
        padding: 7px 6px !important;
        border-radius: 9px !important;
        font-size: 0.78rem !important;
        font-weight: 600 !important;
        color: #64748b !important;
        cursor: pointer !important;
        transition: all 0.2s ease !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 5px !important;
        white-space: nowrap !important;
        line-height: 1.2 !important;
    }

    .tab-btn:hover {
        color: #1e293b !important;
        background: rgba(255, 255, 255, 0.7) !important;
    }

    .tab-btn.active {
        background: linear-gradient(135deg, var(--primary-color, #4f46e5), #4338ca) !important;
        color: #ffffff !important;
        box-shadow: 0 2px 6px rgba(79, 70, 229, 0.25) !important;
    }

    .tab-btn.active::after {
        display: none !important;
    }

    .tab-btn i {
        font-size: 0.8rem !important;
    }

    .tab-btn.active i {
        color: #ffffff !important;
    }

    /* Dark Mode Support for Tabs */
    [data-bs-theme="dark"] .content-tabs {
        background: #1e293b !important;
        border-color: rgba(255, 255, 255, 0.08) !important;
    }

    [data-bs-theme="dark"] .tab-btn {
        color: #94a3b8 !important;
    }

    [data-bs-theme="dark"] .tab-btn:hover {
        color: #f8fafc !important;
        background: rgba(255, 255, 255, 0.08) !important;
    }

    [data-bs-theme="dark"] .tab-btn.active {
        background: linear-gradient(135deg, var(--primary-color, #6366f1), #4f46e5) !important;
        color: #ffffff !important;
        box-shadow: 0 2px 8px rgba(99, 102, 241, 0.35) !important;
    }

    .tab-content {
        display: none;
        flex: 1;
        padding: 6px 8px !important;
        overflow-y: auto;
    }

    .tab-content.active {
        display: block;
    }

    /* Folder & Lesson Tree Refinement in Learn Page Sidebar */
    .sidebar-folder-header {
        padding: 6px 10px !important;
        border-radius: 8px !important;
        transition: all 0.2s ease !important;
    }

    .sidebar-folder-header:hover {
        background: rgba(99, 102, 241, 0.06) !important;
    }

    [data-bs-theme="dark"] .sidebar-folder-header:hover {
        background: rgba(255, 255, 255, 0.05) !important;
    }

    .folder-title {
        font-size: 0.84rem !important;
        font-weight: 600 !important;
    }

    .curriculum-list .lesson-item {
        padding: 8px 10px !important;
        border-radius: 8px !important;
        margin-bottom: 3px !important;
        transition: all 0.2s ease !important;
    }

    .curriculum-list .lesson-item .lesson-title {
        font-size: 0.82rem !important;
        font-weight: 500 !important;
        line-height: 1.3 !important;
    }

    .curriculum-list .lesson-item .lesson-play-btn {
        font-size: 0.88rem !important;
        margin-left: 6px !important;
    }

    .curriculum-list .lesson-item.active {
        background: linear-gradient(135deg, #1e293b, #28324e) !important;
        color: #ffffff !important;
        border-right: 3px solid #6366f1 !important;
        border-radius: 8px !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15) !important;
    }

    .curriculum-list .lesson-item:not(.active):hover {
        background: rgba(99, 102, 241, 0.05) !important;
    }

    [data-bs-theme="dark"] .curriculum-list .lesson-item:not(.active):hover {
        background: rgba(255, 255, 255, 0.04) !important;
    }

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

    .curriculum-type-group-header {
        background: rgba(99, 102, 241, 0.06);
        border: 1px solid rgba(99, 102, 241, 0.12);
        color: #1e293b;
    }

    [data-bs-theme="dark"] .curriculum-type-group-header {
        background: rgba(255, 255, 255, 0.04) !important;
        border-color: rgba(255, 255, 255, 0.08) !important;
        color: #e2e8f0 !important;
    }

    /* Curriculum Styles */
    .section-item {
        margin-bottom: 15px;
    }

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.2s;
    }

    .section-header:hover {
        background: #e9ecef;
    }

    .section-title {
        margin: 0;
        font-size: 1rem;
    }

    .section-lessons-count {
        font-size: 0.8rem;
        color: #6c757d;
    }

    .section-progress {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .mini-progress-bar {
        width: 60px;
        height: 4px;
        background: #e9ecef;
        border-radius: 2px;
        overflow: hidden;
    }

    .mini-progress-fill {
        height: 100%;
        background: #28a745;
        transition: width 0.3s;
    }

    .section-lessons {
        padding: 10px 0;
    }

    .lesson-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 15px;
        margin: 5px 0;
        border-radius: 6px;
        transition: all 0.2s;
        cursor: pointer;
    }

    .lesson-item:hover {
        background: #f8f9fa;
    }

    .lesson-item.active {
        background: #e3f2fd;
        border-left: 3px solid #007bff;
    }

    .lesson-item.completed {
        background: #f8fff9;
    }

    .lesson-item.completed .lesson-icon i {
        color: #28a745;
    }

    .lesson-content {
        display: flex;
        align-items: center;
        gap: 10px;
        flex: 1;
    }

    .lesson-icon {
        width: 20px;
        text-align: center;
    }

    .lesson-title {
        margin: 0;
        font-size: 0.9rem;
    }

    .lesson-meta {
        display: flex;
        gap: 10px;
        font-size: 0.8rem;
        color: #6c757d;
    }

    .lesson-link {
        color: #6c757d;
        text-decoration: none;
    }

    .lesson-link:hover {
        color: #007bff;
    }

    /* Notes Styles */
    .notes-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }

    .notes-list {
        max-height: 300px;
        overflow-y: auto;
    }

    /* Resources Styles */
    .resources-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .resource-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px;
        background: #f8f9fa;
        border-radius: 6px;
    }

    /* Notifications */
    .notification {
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 6px;
        color: white;
        z-index: 9999;
        transform: translateX(100%);
        transition: transform 0.3s;
    }

    .notification.show {
        transform: translateX(0);
    }

    .notification-success {
        background: #28a745;
    }

    .notification-error {
        background: #dc3545;
    }

    .notification-info {
        background: #17a2b8;
    }

    /* Completion Message */
    .completion-message {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
    }

    .completion-content {
        background: white;
        padding: 30px;
        border-radius: 8px;
        text-align: center;
        max-width: 400px;
    }

    .completion-content i {
        font-size: 3rem;
        margin-bottom: 15px;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .learning-interface {
            display: flex !important;
            flex-direction: column !important;
            height: auto !important;
        }

        .content-section {
            order: 1 !important;
        }

        .course-sidebar {
            order: 2 !important;
            width: 100% !important;
            margin: 0 0 20px 0 !important;
            height: auto !important;
            max-height: none !important;
            overflow: visible !important;
        }

        .sidebar-content {
            height: auto !important;
            overflow: visible !important;
        }

        .tab-content {
            overflow-y: visible !important;
        }

        .lesson-header {
            flex-direction: column;
            gap: 15px;
        }

        .lesson-actions {
            align-self: flex-end;
        }
    }
</style>
@endpush