@extends('layouts.app')

@section('title', 'طلب دفع #' . $payment->id)

@section('content')
<div class="container py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="mb-1">
                @if($payment->is_full_course)
                    طلب شراء الكورس كاملاً #{{ $payment->id }}
                @else
                    طلب دفع دروس #{{ $payment->id }}
                @endif
            </h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.lesson-payments.index') }}">مبيعات الكورسات والدروس</a></li>
                    <li class="breadcrumb-item active" aria-current="page">طلب #{{ $payment->id }}</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('admin.lesson-payments.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-right me-1"></i> العودة للقائمة
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <!-- Payment Details Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title mb-0 fw-bold text-dark">
                        <i class="fas fa-info-circle text-primary me-2"></i> بيانات الطلب
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="text-muted small d-block">الطالب:</label>
                            <span class="fw-bold fs-6">{{ $payment->student->name ?? '-' }}</span>
                            <span class="text-muted small d-block">{{ $payment->student->email ?? '-' }}</span>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small d-block">الكورس والمدرس:</label>
                            <span class="fw-bold fs-6">{{ $payment->course->title ?? '-' }}</span>
                            <span class="text-muted small d-block">المدرس: {{ $payment->course->instructor->name ?? '-' }}</span>
                        </div>

                        <div class="col-md-6">
                            <label class="text-muted small d-block">نوع الشراء:</label>
                            @if($payment->is_full_course)
                                <span class="badge bg-primary fs-6">شراء الكورس كاملاً</span>
                            @else
                                <span class="badge bg-secondary fs-6">دروس / مجلدات محددة</span>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <label class="text-muted small d-block">المبلغ الإجمالي:</label>
                            <span class="h5 fw-bold text-success mb-0">
                                {{ number_format($payment->total_cost, 2) }} {{ \App\Models\Setting::getCached()->default_currency ?? 'EGP' }}
                            </span>
                        </div>

                        @if(!$payment->is_full_course)
                        <div class="col-12">
                            <label class="text-muted small d-block">المجلدات:</label>
                            <span class="fw-semibold">{{ $payment->sections_names }}</span>
                        </div>
                        <div class="col-12">
                            <label class="text-muted small d-block">الدروس المختارة:</label>
                            <span class="fw-semibold">{{ $payment->lessons_names }}</span>
                        </div>
                        @endif

                        @if($payment->notes)
                        <div class="col-12">
                            <div class="alert alert-light border rounded-3 mb-0">
                                <label class="text-muted small fw-bold d-block mb-1">
                                    <i class="fas fa-comment-alt text-primary me-1"></i> ملاحظات الطالب المرفقة مع التحويل:
                                </label>
                                <p class="mb-0 text-dark">{{ $payment->notes }}</p>
                            </div>
                        </div>
                        @endif

                        <div class="col-md-6">
                            <label class="text-muted small d-block">تاريخ الطلب:</label>
                            <span class="fw-semibold">{{ $payment->created_at->format('Y-m-d H:i') }}</span>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small d-block">الحالة الحالية:</label>
                            @php $status = (int) $payment->status; @endphp
                            <span class="badge fs-6 {{ $status === 0 ? 'bg-warning text-dark' : ($status === 1 ? 'bg-success' : 'bg-danger') }}">
                                {{ $status === 0 ? 'قيد المراجعة' : ($status === 1 ? 'مقبول (مفعّل)' : 'مرفوض') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Receipt Attachment Card -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 fw-bold text-dark">
                        <i class="fas fa-receipt text-success me-2"></i> إيصال التحويل البنكي
                    </h5>
                    @if($payment->attachment_url)
                        <a class="btn btn-sm btn-outline-primary" href="{{ $payment->attachment_url }}" target="_blank">
                            <i class="fas fa-external-link-alt me-1"></i> فتح بحجم كامل
                        </a>
                    @endif
                </div>
                <div class="card-body p-4 text-center">
                    @if($payment->attachment_url)
                        <div class="mb-3">
                            <a href="{{ $payment->attachment_url }}" target="_blank">
                                <img src="{{ $payment->attachment_url }}" alt="صورة إيصال التحويل" class="img-fluid rounded border shadow-sm" style="max-height: 480px; object-fit: contain;">
                            </a>
                        </div>
                        <div class="text-muted small">
                            اضغط على الصورة أو زر "فتح بحجم كامل" لمشاهدتها بدقتها الأصلية.
                        </div>
                    @else
                        <div class="py-4 text-muted">
                            <i class="fas fa-file-excel fa-2x mb-2 text-secondary opacity-50"></i>
                            <p class="mb-0">لا يوجد إيصال مرفق لهذا الطلب.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Action Column -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm sticky-top" style="top: 100px;">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title mb-0 fw-bold text-dark">
                        <i class="fas fa-check-double text-primary me-2"></i> تحديث الحالة
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('admin.lesson-payments.status', $payment) }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-bold">الحالة:</label>
                            <select class="form-select form-select-lg" name="status">
                                <option value="0" {{ (int)$payment->status === 0 ? 'selected' : '' }}>⏳ قيد المراجعة</option>
                                <option value="1" {{ (int)$payment->status === 1 ? 'selected' : '' }}>✅ مقبول (تفعيل الاشتراك)</option>
                                <option value="2" {{ (int)$payment->status === 2 ? 'selected' : '' }}>❌ مرفوض (رفض الطلب)</option>
                            </select>
                            <div class="form-text text-muted mt-2">
                                عند اختيار <strong>"مقبول"</strong>، سيتم فوراً تفعيل الكورس للطالب ليتمكن من دراسة جميع محتوياته.
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            <i class="fas fa-save me-2"></i> حفظ التحديث
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
