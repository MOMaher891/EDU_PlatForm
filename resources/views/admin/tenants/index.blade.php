@extends('layouts.app')

@section('title', 'إدارة الـ Tenants')

@section('content')
<div class="tenants-management-index">
    <!-- Header Section -->
    <div class="dashboard-header py-4 text-white" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div data-aos="fade-right">
                    <h1 class="display-5 fw-bold mb-2">
                        <i class="fas fa-school me-3 text-primary"></i>
                        إدارة منصات الـ Tenants
                    </h1>
                    <p class="lead mb-0 text-white-50">إضافة وتفعيل وإيقاف وحذف المنصات والمدارس المشتركة</p>
                </div>
                <div data-aos="fade-left">
                    <a href="{{ route('central.admin.tenants.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus-circle me-1"></i>
                        إنشاء Tenant جديد (Onboarding)
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-4">
        <!-- Main Card List -->
        <div class="card border-0 shadow-sm" data-aos="fade-up">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4 py-3">اسم المنصة / المعرف</th>
                                <th class="py-3">النطاق (Domain)</th>
                                <th class="py-3">قاعدة البيانات</th>
                                <th class="py-3">فترة التجربة (Trial)</th>
                                <th class="py-3">الحالة</th>
                                <th class="text-end pe-4 py-3" style="width: 250px;">الإجراءات والتحكم</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tenants as $tenant)
                                <tr>
                                    <!-- Platform Info -->
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark fs-5">{{ $tenant->name }}</div>
                                        <small class="text-muted">ID: {{ $tenant->id }}</small>
                                    </td>

                                    <!-- Domain Link -->
                                    <td>
                                        @php 
                                            $currentHost = request()->getHost();
                                            $domain = $tenant->domains->first(function($d) use ($currentHost) {
                                                return str_ends_with($d->domain, '.' . $currentHost);
                                            }) ?? $tenant->domains->first();
                                            $port = request()->getPort();
                                            $url = 'http://' . ($domain ? $domain->domain : '');
                                            if ($port && $port != 80 && $port != 443) {
                                                $url .= ':' . $port;
                                            }
                                        @endphp
                                        @if($domain)
                                            <a href="{{ $url }}" target="_blank" class="fw-semibold text-decoration-none">
                                                {{ $domain->domain }}{{ ($port && $port != 80 && $port != 443) ? ':' . $port : '' }}
                                                <i class="fas fa-external-link-alt ms-1 small"></i>
                                            </a>
                                        @else
                                            <span class="text-danger small">لا يوجد نطاق مخصص</span>
                                        @endif
                                    </td>

                                    <!-- Database Info -->
                                    <td>
                                        <code class="px-2 py-1 bg-light rounded text-dark small border">{{ $tenant->database_name ?? 'tenant_' . $tenant->id }}</code>
                                    </td>

                                    <!-- Trial Info -->
                                    <td>
                                        @if($tenant->trial_ends_at)
                                            @if($tenant->trial_ends_at->isFuture())
                                                <span class="text-success small">
                                                    <i class="far fa-clock me-1"></i>
                                                    ينتهي في {{ $tenant->trial_ends_at->format('Y-m-d') }}
                                                </span>
                                            @else
                                                <span class="text-danger small">
                                                    <i class="fas fa-history me-1"></i>
                                                    منتهي ({{ $tenant->trial_ends_at->format('Y-m-d') }})
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>

                                    <!-- Status Badge -->
                                    <td>
                                        @if($tenant->status === 'active')
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1.5">
                                                <i class="fas fa-check-circle me-1"></i>
                                                نشط
                                            </span>
                                        @else
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1.5">
                                                <i class="fas fa-ban me-1"></i>
                                                موقوف
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Action Buttons -->
                                    <td class="text-end pe-4">
                                        <div class="d-flex justify-content-end gap-1">
                                            <!-- Support Impersonate -->
                                            @if($tenant->status === 'active')
                                                <form action="{{ route('central.admin.tenants.impersonate', $tenant) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-primary" title="دخول سريع كمسؤول (Support Login)">
                                                        <i class="fas fa-user-secret me-1"></i>
                                                        دخول دعم
                                                    </button>
                                                </form>
                                            @else
                                                <button class="btn btn-sm btn-outline-secondary" disabled title="لا يمكن تسجيل دخول دعم لمنصة موقوفة">
                                                    <i class="fas fa-user-secret me-1"></i>
                                                    دخول دعم
                                                </button>
                                            @endif

                                            <!-- Suspend / Activate Toggle -->
                                            <form action="{{ route('central.admin.tenants.toggle-status', $tenant) }}" method="POST" class="d-inline">
                                                @csrf
                                                @if($tenant->status === 'active')
                                                    <button type="submit" class="btn btn-sm btn-outline-warning" title="إيقاف حساب المشترك">
                                                        <i class="fas fa-pause-circle me-1"></i>
                                                        إيقاف
                                                    </button>
                                                @else
                                                    <button type="submit" class="btn btn-sm btn-outline-success" title="تفعيل حساب المشترك">
                                                        <i class="fas fa-play-circle me-1"></i>
                                                        تفعيل
                                                    </button>
                                                @endif
                                            </form>

                                            <!-- Delete / Archive -->
                                            <form action="{{ route('central.admin.tenants.destroy', $tenant) }}" method="POST" class="d-inline" onsubmit="return confirm('تنبيه: هل أنت متأكد من رغبتك بحذف هذا الـ Tenant بالكامل؟ سيتم مسح قاعدة البيانات وكافة الملفات المرتبطة به نهائياً ولا يمكن استرجاعها!');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف بالكامل">
                                                    <i class="fas fa-trash-alt me-1"></i>
                                                    حذف
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fas fa-school fa-3x mb-3 text-light"></i>
                                        <p class="mb-0">لا توجد منصات مشتركة مسجلة بعد.</p>
                                        <a href="{{ route('central.admin.tenants.create') }}" class="btn btn-sm btn-primary mt-3">قم بإضافة أول Tenant الآن</a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($tenants->hasPages())
                <div class="card-footer bg-transparent border-0 px-4 py-3">
                    {{ $tenants->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
