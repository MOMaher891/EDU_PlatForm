@extends('layouts.app')

@section('title', 'إنشاء Tenant جديد')

@section('content')
<div class="tenants-management-create">
    <!-- Header Section -->
    <div class="dashboard-header py-4 text-white animate__animated animate__fadeIn" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold mb-2">
                        <i class="fas fa-plus-circle me-3 text-primary"></i>
                        إنشاء Tenant جديد (Onboarding)
                    </h1>
                    <p class="lead mb-0 text-white-50">تجهيز بيئة عمل متكاملة للمشترك الجديد مع قاعدة بيانات تلقائية</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <a href="{{ route('central.admin.tenants.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-right me-1"></i>
                        العودة للقائمة
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10" data-aos="fade-up">
                <form action="{{ route('central.admin.tenants.store') }}" method="POST" class="needs-validation" novalidate>
                    @csrf

                    <!-- Section 1: Platform Info -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
                            <h5 class="fw-bold mb-1"><i class="fas fa-school text-primary me-2"></i>بيانات منصة التعليم الجديدة</h5>
                            <p class="text-muted small mb-0">بيانات التسمية وتخصيص النطاق الموجه للمدرسة/المركز</p>
                        </div>
                        <hr class="mx-4 my-3 opacity-10">
                        <div class="card-body px-4 pb-4 pt-0">
                            <div class="row g-3">
                                <!-- Platform Name -->
                                <div class="col-md-6">
                                    <label for="name" class="form-label fw-semibold">اسم المنصة / الأكاديمية <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" placeholder="مثال: أكاديمية النخبة للتدريب" required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Subdomain -->
                                <div class="col-md-6">
                                    <label for="subdomain" class="form-label fw-semibold">النطاق الفرعي (Subdomain) <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="text" class="form-control text-start @error('subdomain') is-invalid @enderror" id="subdomain" name="subdomain" value="{{ old('subdomain') }}" placeholder="مثال: elite" style="direction: ltr;" required>
                                        <span class="input-group-text bg-light text-muted" id="domain-suffix" style="direction: ltr;">.{{ env('CENTRAL_DOMAIN', 'scigatemsa.com') }}</span>
                                    </div>
                                    <div class="form-text text-muted small">يرجى كتابة الحروف الإنجليزية الصغيرة والأرقام والشرطات فقط (بدون مسافات).</div>
                                    @error('subdomain')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Owner/Admin Credentials -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
                            <h5 class="fw-bold mb-1"><i class="fas fa-user-tie text-primary me-2"></i>بيانات مدير المنصة الأساسي (Owner)</h5>
                            <p class="text-muted small mb-0">سيقوم النظام بإنشاء هذا المستخدم تلقائياً كمسؤول (Admin) في قاعدة بيانات المنصة الجديدة</p>
                        </div>
                        <hr class="mx-4 my-3 opacity-10">
                        <div class="card-body px-4 pb-4 pt-0">
                            <div class="row g-3">
                                <!-- Admin Name -->
                                <div class="col-md-6">
                                    <label for="admin_name" class="form-label fw-semibold">اسم المدير بالكامل <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('admin_name') is-invalid @enderror" id="admin_name" name="admin_name" value="{{ old('admin_name') }}" placeholder="مثال: أحمد محمد علي" required>
                                    @error('admin_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Admin Phone -->
                                <div class="col-md-6">
                                    <label for="admin_phone" class="form-label fw-semibold">رقم الهاتف للواتساب</label>
                                    <input type="text" class="form-control @error('admin_phone') is-invalid @enderror" id="admin_phone" name="admin_phone" value="{{ old('admin_phone') }}" placeholder="مثال: +966500000000">
                                    @error('admin_phone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Admin Email -->
                                <div class="col-md-12">
                                    <label for="admin_email" class="form-label fw-semibold">البريد الإلكتروني للمسؤول <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control @error('admin_email') is-invalid @enderror" id="admin_email" name="admin_email" value="{{ old('admin_email') }}" placeholder="owner@domain.com" required>
                                    <div class="form-text text-muted small">سيستخدم هذا البريد لتسجيل دخول المدير على المنصة الجديدة لتجهيز الكورسات.</div>
                                    @error('admin_email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Admin Password -->
                                <div class="col-md-6">
                                    <label for="admin_password" class="form-label fw-semibold">كلمة المرور للمدير <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control @error('admin_password') is-invalid @enderror" id="admin_password" name="admin_password" placeholder="••••••••" required>
                                    @error('admin_password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Admin Password Confirmation -->
                                <div class="col-md-6">
                                    <label for="admin_password_confirmation" class="form-label fw-semibold">تأكيد كلمة المرور للمدير <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" id="admin_password_confirmation" name="admin_password_confirmation" placeholder="••••••••" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Billing & Plan Options -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
                            <h5 class="fw-bold mb-1"><i class="fas fa-calendar-alt text-primary me-2"></i>الخطة وفترة الصلاحية</h5>
                            <p class="text-muted small mb-0">بيانات الفوترة والمدد التجريبية للـ Tenant</p>
                        </div>
                        <hr class="mx-4 my-3 opacity-10">
                        <div class="card-body px-4 pb-4 pt-0">
                            <div class="row g-3">
                                <!-- Trial Days -->
                                <div class="col-md-6">
                                    <label for="trial_days" class="form-label fw-semibold">فترة التجربة باليوم (Trial Days)</label>
                                    <input type="number" class="form-control @error('trial_days') is-invalid @enderror" id="trial_days" name="trial_days" value="{{ old('trial_days', 14) }}" min="0" placeholder="مثال: 14">
                                    <div class="form-text text-muted small">سيتم قفل لوحة تحكم الـ Tenant تلقائياً بعد مرور هذه الأيام ما لم يقم بالترقية. اكتب 0 لإلغاء الفترة التجريبية.</div>
                                    @error('trial_days')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Plan selection placeholder -->
                                <div class="col-md-6">
                                    <label for="plan_id" class="form-label fw-semibold">باقة الاشتراك</label>
                                    <select class="form-select" id="plan_id" name="plan_id">
                                        <option value="1" selected>الباقة الأساسية (Basic Plan)</option>
                                        <option value="2">الباقة المتقدمة (Advanced Plan)</option>
                                        <option value="3">الباقة الاحترافية (Enterprise Plan)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Form submission -->
                    <div class="text-end mb-5">
                        <button type="submit" class="btn btn-primary btn-lg px-5 py-3 shadow">
                            <i class="fas fa-rocket me-2"></i>
                            إطلاق المنصة الجديدة وتجهيز النظام
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Example starter JavaScript for disabling form submissions if there are invalid fields
    (function () {
        'use strict'
        var forms = document.querySelectorAll('.needs-validation')
        Array.prototype.slice.call(forms)
            .forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
    })()
</script>
@endsection
