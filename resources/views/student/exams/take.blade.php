@extends('layouts.app')

@section('title', 'تفاصيل ومحاولة الاختبار - ' . $exam->title)

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            
            <!-- Instructions Card -->
            <div class="card border-0 shadow-lg bg-white rounded-3 overflow-hidden text-center p-4">
                
                <div class="rounded-circle bg-danger bg-opacity-10 p-4 text-danger d-inline-block mb-3 mx-auto" style="width: fit-content;">
                    <i class="fas fa-shield-alt fa-3x"></i>
                </div>

                <h2 class="fw-bold text-dark mb-2">تعليمات أمن الاختبار والبدء</h2>
                <p class="text-secondary mb-4">أنت على وشك بدء اختبار: <span class="fw-bold text-dark">{{ $exam->title }}</span></p>

                <!-- Rules list -->
                <div class="text-start bg-light p-3 rounded-3 mb-4 border border-warning" style="border-right: 4px solid #f59e0b !important;">
                    <h6 class="fw-bold text-warning mb-2"><i class="fas fa-exclamation-triangle me-1"></i> قواعد وقوانين مكافحة الغش:</h6>
                    <ul class="list-unstyled mb-0 text-secondary small">
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-1"></i> سيتم تشغيل <strong>وضع ملء الشاشة (Fullscreen Lockdown)</strong> فوراً عند بدء الاختبار.</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-1"></i> <strong>يُمنع منعاً باتاً:</strong> الخروج من وضع ملء الشاشة، فتح نوافذ أو تبويبات أخرى، أو فقدان التركيز (Blur) عن صفحة الاختبار.</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-1"></i> يتم تسجيل أي خروج أو خرق كـ <strong>مخالفة أمنية</strong>.</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-1"></i> في حال تجاوزك لـ <strong>3 مخالفات أمنية</strong>، سيتم <strong>تسليم الاختبار تلقائياً</strong> وإغلاقه فوراً بنتيجة صفرية أو بالدرجات المحفوظة.</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-1"></i> تم تعطيل: الزر الأيمن للفأرة (Right Click)، النسخ واللصق، واختصارات لوحة المفاتيح مثل F12 و PrintScreen.</li>
                    </ul>
                </div>

                <!-- Parameters list -->
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="p-2 border rounded bg-light">
                            <span class="text-secondary small d-block">زمن الاختبار</span>
                            <strong class="text-dark">{{ $exam->duration_minutes }} دقيقة</strong>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 border rounded bg-light">
                            <span class="text-secondary small d-block">المحاولات المستهلكة</span>
                            <strong class="text-dark">{{ $attemptsCount }} / {{ $exam->max_attempts }} محاولات</strong>
                        </div>
                    </div>
                </div>

                <!-- Availability Notice -->
                <div class="mb-4">
                    @if($exam->isAlwaysAvailable())
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2 rounded-pill small">
                            <i class="fas fa-infinity me-1"></i> متاح دائماً (طول العمر بدون تاريخ انتهاء)
                        </span>
                    @elseif($exam->end_time)
                        <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-3 py-2 rounded-pill small">
                            <i class="fas fa-hourglass-half me-1"></i> متاح للتقديم حتى: {{ $exam->end_time->format('Y-m-d H:i') }}
                        </span>
                    @endif
                </div>

                <!-- Action Form -->
                <form action="{{ route('student.exams.start', $exam) }}" method="POST">
                    @csrf
                    <div class="d-grid gap-2">
                        @if($activeAttempt)
                            <a href="{{ route('student.exams.runner', $activeAttempt) }}" class="btn btn-warning btn-lg fw-bold text-white shadow-sm">
                                <i class="fas fa-play-circle me-1"></i> استئناف الاختبار الحالي
                            </a>
                        @else
                            <button type="submit" class="btn btn-danger btn-lg fw-bold shadow-sm" onclick="return confirm('هل أنت جاهز لبدء الاختبار والدخول في وضع ملء الشاشة؟')">
                                <i class="fas fa-sign-in-alt me-1"></i> أوافق وبدء محاولة الاختبار الآن
                            </button>
                        @endif
                        <a href="{{ route('student.courses.learn', $exam->course) }}" class="btn btn-outline-secondary">
                            إلغاء والعودة لدروس الكورس
                        </a>
                    </div>
                </form>

            </div>

        </div>
    </div>
</div>
@endsection
