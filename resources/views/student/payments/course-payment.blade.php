@extends('layouts.app')

@section('title', 'شراء الكورس بالتحويل البنكي - ' . $course->title)

@section('content')
<div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('student.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item"><a href="{{ route('student.courses.show', $course) }}">{{ $course->title }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">طلب شراء الكورس</li>
        </ol>
    </nav>

    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i> {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($pendingPayment)
        <div class="card border-warning mb-4 shadow-sm">
            <div class="card-body p-4 text-center">
                <div class="mb-3">
                    <span class="badge bg-warning text-dark p-3 rounded-circle">
                        <i class="fas fa-hourglass-half fa-2x"></i>
                    </span>
                </div>
                <h4 class="fw-bold text-dark mb-2">لديك طلب شراء سابق قيد المراجعة</h4>
                <p class="text-muted mb-3">
                    لقد قمت بالفعل بإرسال إيصال تحويل بنكي لشراء هذا الكورس بتاريخ 
                    <strong>{{ $pendingPayment->created_at->format('Y-m-d H:i') }}</strong>، 
                    وهو حالياً قيد المراجعة والتحقق من قبل المدرس.
                </p>
                <div class="d-flex justify-content-center gap-2">
                    <a href="{{ $pendingPayment->attachment_url }}" target="_blank" class="btn btn-outline-primary">
                        <i class="fas fa-receipt me-1"></i> عرض إيصال التحويل المرفوع
                    </a>
                    <a href="{{ route('student.courses.show', $course) }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-right me-1"></i> العودة للكورس
                    </a>
                </div>
            </div>
        </div>
    @endif

    <div class="row g-4">
        <!-- Main Form Column -->
        <div class="col-lg-8">
            <form action="{{ route('student.courses.pay.store', $course) }}" method="POST" enctype="multipart/form-data" id="coursePaymentForm">
                @csrf

                <!-- Course Summary Header Card -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center gap-3">
                            @if($course->thumbnail)
                                <img src="{{ $course->thumbnail_url }}" alt="{{ $course->title }}" class="rounded-3 object-fit-cover shadow-sm" style="width: 100px; height: 75px;">
                            @else
                                <div class="bg-primary bg-opacity-10 text-primary rounded-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 100px; height: 75px;">
                                    <i class="fas fa-graduation-cap fa-2x"></i>
                                </div>
                            @endif
                            <div class="flex-grow-1">
                                <span class="badge bg-primary bg-opacity-10 text-primary mb-1">شراء الكورس كاملاً</span>
                                <h4 class="fw-bold text-dark mb-1">{{ $course->title }}</h4>
                                <div class="text-muted small">
                                    <i class="fas fa-user-tie me-1"></i> المدرس: {{ $course->instructor->name ?? 'غير محدد' }}
                                    <span class="mx-2">•</span>
                                    <i class="fas fa-book-open me-1"></i> وصول دائم لجميع الدروس والمجلدات
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Options Card -->
                <div class="card border-0 shadow-sm mb-4" x-data="{ paymentOption: 'manual', previewUrl: null }">
                    <div class="card-header py-3 bg-light border-bottom">
                        <h5 class="card-title mb-0 fw-bold text-dark d-flex align-items-center gap-2">
                            <i class="fas fa-wallet text-indigo-600"></i>
                            طريقة الدفع
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="{{ $activeGateways->isNotEmpty() ? 'col-md-6' : 'col-12' }}">
                                <div class="payment-option-card p-3 border rounded-3 cursor-pointer d-flex align-items-start gap-3 transition" 
                                     :class="paymentOption === 'manual' ? 'border-primary bg-primary bg-opacity-10 shadow-sm' : 'bg-white'"
                                     @click="paymentOption = 'manual'">
                                    <input class="form-check-input mt-1" type="radio" name="payment_option" id="option_manual" value="manual" 
                                           :checked="paymentOption === 'manual'" 
                                           @change="paymentOption = 'manual'"
                                           style="width: 1.15rem; height: 1.15rem;">
                                    <div>
                                        <label class="fw-bold text-dark mb-1 cursor-pointer" for="option_manual">
                                            <i class="fas fa-money-bill-wave text-success me-1"></i> تحويل بنكي / محفظة إلكترونية
                                        </label>
                                        <p class="text-muted small mb-0">تحويل خارجي (فودافون كاش، إنستاباي، تحويل بنكي) ورفع إيصال التحويل لتأكيده وتفعيله من المدرس.</p>
                                    </div>
                                </div>
                            </div>

                            @if($activeGateways->isNotEmpty())
                            <div class="col-md-6">
                                <div class="payment-option-card p-3 border rounded-3 cursor-pointer d-flex align-items-start gap-3 transition" 
                                     :class="paymentOption === 'online' ? 'border-primary bg-primary bg-opacity-10 shadow-sm' : 'bg-white'"
                                     @click="paymentOption = 'online'">
                                    <input class="form-check-input mt-1" type="radio" name="payment_option" id="option_online" value="online" 
                                           :checked="paymentOption === 'online'" 
                                           @change="paymentOption = 'online'"
                                           style="width: 1.15rem; height: 1.15rem;">
                                    <div>
                                        <label class="fw-bold text-dark mb-1 cursor-pointer" for="option_online">
                                            <i class="fas fa-credit-card text-primary me-1"></i> دفع إلكتروني فوري
                                        </label>
                                        <p class="text-muted small mb-0">الدفع عبر بطاقات الفيزا أو الماستركارد أو بوابات الدفع الإلكترونية لتفعيل فوري.</p>
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>

                        <!-- Manual Transfer Section -->
                        <div class="mt-4" x-show="paymentOption === 'manual'" x-transition>
                            <!-- Transfer Instructions -->
                            <div class="transfer-instructions-box p-3 rounded-3 mb-4 border border-info border-opacity-25 bg-info bg-opacity-10 text-dark">
                                <div class="d-flex align-items-start">
                                    <i class="fas fa-info-circle fa-lg mt-1 me-3 text-info"></i>
                                    <div>
                                        <h6 class="fw-bold mb-2 text-dark">تعليمات التحويل البنكي / المحفظة الإلكترونية:</h6>
                                        <ol class="small mb-0 ps-3 text-secondary">
                                            <li class="mb-1">قم بتحويل المبلغ المطلوب (<strong>{{ \App\Models\Setting::formatPrice($course->getEffectivePrice()) }}</strong>) عبر حسابك البنكي أو المحفظة الإلكترونية (فودافون كاش، إنستاباي، إلخ).</li>
                                            <li class="mb-1">احفظ صورة واضحة أو لقطة شاشة لإيصال التحويل تتضمن تفاصيل العملية ورقم التحويل.</li>
                                            <li class="mb-1">ارفع صورة الإيصال في الحقل أدناه ثم اضغط "إرسال طلب شراء الكورس".</li>
                                            <li>يقوم المدرس أو الإدارة بمراجعة صورة التحويل وتفعيل اشتراكك في الكورس مباشرة.</li>
                                        </ol>
                                    </div>
                                </div>
                            </div>

                            <!-- Receipt Attachment Input -->
                            <div class="mb-4">
                                <label for="attachment" class="form-label fw-bold text-dark">
                                    <i class="fas fa-paperclip text-primary me-1"></i> صورة إيصال التحويل (مطلوب)
                                </label>
                                <input type="file" 
                                       class="form-control form-control-lg @error('attachment') is-invalid @enderror" 
                                       id="attachment" 
                                       name="attachment" 
                                       accept="image/*,.pdf"
                                       ::required="paymentOption === 'manual'"
                                       @change="const file = $event.target.files[0]; if (file && file.type.startsWith('image/')) { previewUrl = URL.createObjectURL(file); } else { previewUrl = null; }">
                                @error('attachment')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text text-muted">
                                    الصيغ المدعومة: JPG, PNG, WEBP, JPEG أو PDF (الحد الأقصى 10 ميجابايت).
                                </div>

                                <!-- Image Preview Container -->
                                <div class="mt-3 p-2 border rounded-3 bg-light text-center" x-show="previewUrl" style="display: none;">
                                    <p class="small text-muted mb-2 fw-bold">معاينة الإيصال المحدد:</p>
                                    <img :src="previewUrl" alt="معاينة إيصال التحويل" class="img-fluid rounded border shadow-sm" style="max-height: 250px; object-fit: contain;">
                                </div>
                            </div>

                            <!-- Optional Notes -->
                            <div class="mb-3">
                                <label for="notes" class="form-label fw-bold text-dark">
                                    <i class="fas fa-comment-alt text-muted me-1"></i> ملاحظات إضافية (اختياري)
                                </label>
                                <textarea class="form-control" 
                                          id="notes" 
                                          name="notes" 
                                          rows="2" 
                                          placeholder="مثال: تم التحويل من رقم هاتف 010xxxxxxxx أو اسم المحول">{{ old('notes') }}</textarea>
                                <div class="form-text text-muted">يمكنك كتابة رقم الهاتف المحول منه أو اسم صاحب الحساب لتسهيل التحقق.</div>
                            </div>
                        </div>

                        <!-- Online Gateway Info -->
                        <div class="mt-4 p-3 border rounded-3 bg-light text-center" x-show="paymentOption === 'online'" x-transition style="display: none;">
                            <i class="fas fa-lock text-success fa-2x mb-2"></i>
                            <h6 class="fw-bold text-dark">الدفع الإلكتروني الآمن</h6>
                            <p class="text-muted small mb-0">عند المتابعة سيتم تحويلك إلى صفحة الدفع الآمنة لإتمام المعاملة ببطاقتك البنكية والتفعيل الفوري.</p>
                        </div>
                    </div>

                    <!-- Footer with Submit Button -->
                    <div class="card-footer bg-light border-top p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <span class="text-muted small d-block">المبلغ المطلوب سداده:</span>
                            <div class="h3 mb-0 fw-bold text-primary">
                                {{ \App\Models\Setting::formatPrice($course->getEffectivePrice()) }}
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg px-4" id="submitBtn">
                            <span x-show="paymentOption === 'manual'">
                                <i class="fas fa-paper-plane me-2"></i> إرسال طلب الشراء للمراجعة
                            </span>
                            <span x-show="paymentOption === 'online'" style="display: none;">
                                <i class="fas fa-arrow-left me-2"></i> الانتقال لبوابة الدفع
                            </span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Sidebar Summary Column -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm sticky-top" style="top: 100px;">
                <div class="card-header py-3 bg-white border-bottom">
                    <h5 class="card-title mb-0 fw-bold text-dark">
                        <i class="fas fa-receipt text-primary me-2"></i> تفاصيل الفاتورة
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">سعر الكورس الأصلي:</span>
                        <span class="fw-bold">{{ \App\Models\Setting::formatPrice($course->price) }}</span>
                    </div>

                    @if($course->discount_price && $course->price > $course->discount_price)
                        <div class="d-flex justify-content-between align-items-center mb-2 text-danger">
                            <span>الخصم المطبق:</span>
                            <span class="fw-bold">- {{ \App\Models\Setting::formatPrice($course->price - $course->discount_price) }}</span>
                        </div>
                    @endif

                    <hr class="my-3">

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="h5 fw-bold text-dark mb-0">المبلغ الإجمالي:</span>
                        <span class="h4 fw-bold text-primary mb-0">{{ \App\Models\Setting::formatPrice($course->getEffectivePrice()) }}</span>
                    </div>

                    <div class="border rounded-3 p-3 bg-light mb-3">
                        <div class="d-flex align-items-center mb-2 text-success">
                            <i class="fas fa-shield-alt fa-lg me-2"></i>
                            <span class="fw-bold small">شراء آمن ومضمون</span>
                        </div>
                        <p class="small text-muted mb-0">يتم تفعيل وصولك للكورس كاملاً بمجرد قيام المدرس بمراجعة صحة إيصال التحويل.</p>
                    </div>

                    <div class="d-grid">
                        <a href="{{ route('student.courses.show', $course) }}" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-2"></i> إلغاء والعودة للكورس
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
