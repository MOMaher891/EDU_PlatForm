@extends('layouts.app')

@section('title', 'لوحة تحكم الإدارة')

@section('content')
@php
    try {
        $currency = \App\Models\Setting::getCached()->default_currency ?? 'USD';
    } catch (\Throwable $e) {
        $currency = 'USD';
    }
@endphp
<div class="admin-dashboard">
    <!-- Header Section -->
    <div class="dashboard-header py-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8" data-aos="fade-right">
                    <div class="text-white">
                        <h1 class="display-5 fw-bold mb-2">
                            <i class="fas fa-tachometer-alt me-3"></i>
                            لوحة تحكم الإدارة
                        </h1>
                        <p class="lead mb-0">مرحباً {{ auth()->user()->name }}، إدارة شاملة للمنصة التعليمية</p>
                    </div>
                </div>
                <div class="col-md-4 text-md-end" data-aos="fade-left">
                    <div class="text-white">
                        <div class="d-flex align-items-center justify-content-md-end">
                            <i class="fas fa-calendar-alt me-2"></i>
                            <span>{{ now()->format('Y/m/d') }}</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-md-end mt-1">
                            <i class="fas fa-clock me-2"></i>
                            <span id="current-time"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-4">
        <!-- Statistics Cards -->
        <div class="row g-4 mb-5">
            <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-card card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon bg-primary bg-opacity-10 rounded-circle p-3 me-3">
                                <i class="fas fa-users fa-2x text-primary"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h3 class="fw-bold mb-1 counter" data-target="{{ $totalUsers }}">0</h3>
                                <p class="text-muted mb-0">إجمالي المستخدمين</p>
                                <small class="text-success">
                                    <i class="fas fa-arrow-up me-1"></i>
                                    +{{ $monthlyStats['users'] }} هذا الشهر
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-card card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon bg-success bg-opacity-10 rounded-circle p-3 me-3">
                                <i class="fas fa-book fa-2x text-success"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h3 class="fw-bold mb-1 counter" data-target="{{ $totalCourses }}">0</h3>
                                <p class="text-muted mb-0">إجمالي الكورسات</p>
                                <small class="text-success">
                                    <i class="fas fa-arrow-up me-1"></i>
                                    +{{ $monthlyStats['courses'] }} هذا الشهر
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-card card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon bg-warning bg-opacity-10 rounded-circle p-3 me-3">
                                <i class="fas fa-graduation-cap fa-2x text-warning"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h3 class="fw-bold mb-1 counter" data-target="{{ $totalEnrollments }}">0</h3>
                                <p class="text-muted mb-0">التسجيلات</p>
                                <small class="text-success">
                                    <i class="fas fa-arrow-up me-1"></i>
                                    +{{ $monthlyStats['enrollments'] }} هذا الشهر
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-card card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon bg-info bg-opacity-10 rounded-circle p-3 me-3">
                                <i class="fas fa-dollar-sign fa-2x text-info"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h3 class="fw-bold mb-1">
                                    @if($currency === 'USD')
                                        $<span class="counter" data-decimals="1" data-target="{{ $totalRevenue }}">0</span>
                                    @elseif($currency === 'EUR')
                                        €<span class="counter" data-decimals="1" data-target="{{ $totalRevenue }}">0</span>
                                    @elseif($currency === 'GBP')
                                        £<span class="counter" data-decimals="1" data-target="{{ $totalRevenue }}">0</span>
                                    @else
                                        <span class="counter" data-decimals="1" data-target="{{ $totalRevenue }}">0</span> <small class="fs-6 fw-normal">{{ $currency === 'EGP' ? 'ج.م' : ($currency === 'SAR' ? 'ر.س' : $currency) }}</small>
                                    @endif
                                </h3>
                                <p class="text-muted mb-0">إجمالي الإيرادات</p>
                                <small class="text-success">
                                    <i class="fas fa-arrow-up me-1"></i>
                                    +{{ \App\Models\Setting::formatPrice($monthlyStats['revenue']) }} هذا الشهر
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-5">
            <div class="col-12" data-aos="fade-up">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3">
                            <i class="fas fa-bolt me-2"></i>
                            إجراءات سريعة
                        </h5>
                        <div class="quick-actions-grid">
                            <a href="{{ route('admin.users.index') }}" class="quick-action-card action-users">
                                <div class="quick-action-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <span class="quick-action-label">إدارة المستخدمين</span>
                            </a>
                            <a href="{{ route('admin.courses.index') }}" class="quick-action-card action-courses">
                                <div class="quick-action-icon">
                                    <i class="fas fa-book"></i>
                                </div>
                                <span class="quick-action-label">إدارة الكورسات</span>
                            </a>
                            <a href="{{ route('admin.exams.index') }}" class="quick-action-card action-exams">
                                <div class="quick-action-icon">
                                    <i class="fas fa-file-signature"></i>
                                </div>
                                <span class="quick-action-label">إدارة الامتحانات</span>
                            </a>
                            <a href="{{ route('admin.categories.index') }}" class="quick-action-card action-categories">
                                <div class="quick-action-icon">
                                    <i class="fas fa-folder"></i>
                                </div>
                                <span class="quick-action-label">التصنيفات</span>
                            </a>
                            <a href="{{ route('admin.lesson-payments.index') }}" class="quick-action-card action-payments position-relative" id="quickActionPaymentsCard">
                                <span id="quickActionPaymentsBadge" 
                                      class="pending-payments-pill {{ ($pendingPaymentsCount ?? 0) > 0 ? '' : 'd-none' }}" 
                                      title="مدفوعات قيد المراجعة والانتظار">
                                    <i class="fas fa-clock" style="font-size: 0.62rem;"></i>
                                    <span id="quickActionPaymentsCount">{{ ($pendingPaymentsCount ?? 0) > 99 ? '99+' : ($pendingPaymentsCount ?? 0) }}</span>
                                </span>
                                <div class="quick-action-icon">
                                    <i class="fas fa-credit-card"></i>
                                </div>
                                <span class="quick-action-label">المدفوعات</span>
                            </a>
                            <a href="{{ route('admin.reports.index') }}" class="quick-action-card action-reports">
                                <div class="quick-action-icon">
                                    <i class="fas fa-chart-bar"></i>
                                </div>
                                <span class="quick-action-label">التقارير</span>
                            </a>
                            <a href="{{ route('admin.settings.index') }}" class="quick-action-card action-settings">
                                <div class="quick-action-icon">
                                    <i class="fas fa-cog"></i>
                                </div>
                                <span class="quick-action-label">الإعدادات</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Recent Activities -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-4" data-aos="fade-up">
                    <div class="card-header bg-transparent border-0 p-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="fw-bold mb-0">
                                <i class="fas fa-clock me-2"></i>
                                الأنشطة الأخيرة
                            </h5>
                            <a href="{{ route('admin.activities.index') }}" class="btn btn-sm btn-outline-primary">عرض المزيد</a>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="activity-list">
                            @forelse($recentActivities as $activity)
                                <div class="activity-item d-flex align-items-center p-4 border-bottom">
                                    <div class="activity-icon bg-light rounded-circle p-2 me-3">
                                        <i class="fas fa-bolt text-primary"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1">{{ $activity->description }}</h6>
                                        <small class="text-muted">
                                            {{ $activity->user->name ?? 'نظام' }} · {{ $activity->type }}
                                        </small>
                                    </div>
                                    <small class="text-muted">{{ $activity->created_at->diffForHumans() }}</small>
                                </div>
                            @empty
                                <div class="p-4 text-center text-muted">لا توجد أنشطة بعد</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Charts Section -->
                <div class="card border-0 shadow-sm" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-header bg-transparent border-0 p-4">
                        <h5 class="fw-bold mb-0">
                            <i class="fas fa-chart-line me-2"></i>
                            إحصائيات الأداء
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="performanceChart" height="300"></canvas>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- System Status -->
                <div class="card border-0 shadow-sm mb-4" data-aos="fade-up">
                    <div class="card-header bg-transparent border-0 p-4">
                        <h5 class="fw-bold mb-0">
                            <i class="fas fa-server me-2"></i>
                            حالة النظام
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="system-status">
                            <div class="status-item d-flex justify-content-between align-items-center mb-3">
                                <div class="d-flex align-items-center">
                                    <div class="status-dot bg-success me-2"></div>
                                    <span>الخادم</span>
                                </div>
                                <span class="badge bg-success">متصل</span>
                            </div>

                            <div class="status-item d-flex justify-content-between align-items-center mb-3">
                                <div class="d-flex align-items-center">
                                    <div class="status-dot bg-success me-2"></div>
                                    <span>قاعدة البيانات</span>
                                </div>
                                <span class="badge bg-success">متصلة</span>
                            </div>

                            <div class="status-item d-flex justify-content-between align-items-center mb-3">
                                <div class="d-flex align-items-center">
                                    <div class="status-dot bg-warning me-2"></div>
                                    <span>التخزين</span>
                                </div>
                                <span class="badge bg-warning">75% مستخدم</span>
                            </div>

                            <div class="status-item d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <div class="status-dot bg-success me-2"></div>
                                    <span>النسخ الاحتياطي</span>
                                </div>
                                <span class="badge bg-success">محدث</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Top Courses -->
                <div class="card border-0 shadow-sm mb-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-header bg-transparent border-0 p-4">
                        <h5 class="fw-bold mb-0">
                            <i class="fas fa-trophy me-2"></i>
                            أفضل الكورسات
                        </h5>
                    </div>
                    <div class="card-body">
                        @php
                            $topCourses = \App\Models\Course::withCount('enrollments')
                                ->orderBy('enrollments_count', 'desc')
                                ->take(5)
                                ->get();
                        @endphp

                        @foreach($topCourses as $index => $course)
                            <div class="course-item d-flex align-items-center mb-3">
                                <div class="course-rank bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 30px; height: 30px;">
                                    {{ $index + 1 }}
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1">{{ Str::limit($course->title, 30) }}</h6>
                                    <small class="text-muted">{{ $course->enrollments_count }} طالب</small>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="card border-0 shadow-sm" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-header bg-transparent border-0 p-4">
                        <h5 class="fw-bold mb-0">
                            <i class="fas fa-chart-pie me-2"></i>
                            إحصائيات سريعة
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="quick-stats">
                            <div class="stat-row d-flex justify-content-between align-items-center mb-3">
                                <span class="text-muted">الطلاب النشطين اليوم</span>
                                <span class="fw-bold text-primary">{{ rand(150, 300) }}</span>
                            </div>

                            <div class="stat-row d-flex justify-content-between align-items-center mb-3">
                                <span class="text-muted">الكورسات المنشورة هذا الشهر</span>
                                <span class="fw-bold text-success">{{ rand(5, 15) }}</span>
                            </div>

                            <div class="stat-row d-flex justify-content-between align-items-center mb-3">
                                <span class="text-muted">متوسط التقييم</span>
                                <span class="fw-bold text-warning">4.8 ⭐</span>
                            </div>

                            <div class="stat-row d-flex justify-content-between align-items-center">
                                <span class="text-muted">معدل إكمال الكورسات</span>
                                <span class="fw-bold text-info">78%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    .dashboard-header {
        position: relative;
        overflow: hidden;
    }

    .dashboard-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
        opacity: 0.3;
    }

    .stat-card {
        transition: all 0.3s ease;
        border-radius: 16px;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1) !important;
    }

    .stat-icon {
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Quick Actions Modern Grid */
    .quick-actions-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 1rem;
    }

    .quick-action-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 1.25rem 0.5rem;
        min-height: 115px;
        background: #ffffff;
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 14px;
        text-decoration: none;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .quick-action-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        margin-bottom: 0.75rem;
        transition: transform 0.25s ease;
    }

    .quick-action-label {
        font-size: 0.85rem;
        font-weight: 600;
        color: #1e293b;
        text-align: center;
        line-height: 1.3;
        transition: color 0.2s ease;
    }

    /* Color variations */
    .action-users .quick-action-icon { background: rgba(59, 130, 246, 0.12); color: #2563eb; }
    .action-courses .quick-action-icon { background: rgba(16, 185, 129, 0.12); color: #059669; }
    .action-exams .quick-action-icon { background: rgba(239, 68, 68, 0.12); color: #dc2626; }
    .action-categories .quick-action-icon { background: rgba(245, 158, 11, 0.12); color: #d97706; }
    .action-payments .quick-action-icon { background: rgba(6, 182, 212, 0.12); color: #0891b2; }
    .action-reports .quick-action-icon { background: rgba(139, 92, 246, 0.12); color: #7c3aed; }
    .action-settings .quick-action-icon { background: rgba(100, 116, 139, 0.12); color: #475569; }

    /* Pending Payments Notification Badge */
    .quick-action-card.action-payments {
        position: relative;
    }
    .pending-payments-pill {
        position: absolute;
        top: 6px;
        inset-inline-end: 6px;
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: #ffffff !important;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 0.18rem 0.52rem;
        border-radius: 999px;
        box-shadow: 0 4px 10px rgba(239, 68, 68, 0.4);
        display: inline-flex;
        align-items: center;
        gap: 3.5px;
        z-index: 5;
        border: 2px solid #ffffff;
        animation: pulsePaymentsBadge 2s infinite cubic-bezier(0.4, 0, 0.6, 1);
        pointer-events: none;
        transition: transform 0.25s ease;
    }
    [data-bs-theme="dark"] .pending-payments-pill {
        border-color: #1e293b;
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.55);
    }
    @keyframes pulsePaymentsBadge {
        0%, 100% {
            transform: scale(1);
        }
        50% {
            transform: scale(1.08);
        }
    }

    /* Hover effects */
    .quick-action-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.1);
    }
    .action-users:hover { border-color: rgba(37, 99, 235, 0.4); }
    .action-courses:hover { border-color: rgba(5, 150, 105, 0.4); }
    .action-exams:hover { border-color: rgba(220, 38, 38, 0.4); }
    .action-categories:hover { border-color: rgba(217, 119, 6, 0.4); }
    .action-payments:hover { border-color: rgba(8, 145, 178, 0.4); }
    .action-reports:hover { border-color: rgba(124, 58, 237, 0.4); }
    .action-settings:hover { border-color: rgba(71, 85, 105, 0.4); }

    .quick-action-card:hover .quick-action-icon {
        transform: scale(1.1);
    }

    /* Dark mode styles */
    [data-bs-theme="dark"] .quick-action-card {
        background: rgba(30, 41, 59, 0.7);
        border-color: rgba(255, 255, 255, 0.08);
    }
    [data-bs-theme="dark"] .quick-action-label {
        color: #f1f5f9;
    }
    [data-bs-theme="dark"] .action-users .quick-action-icon { background: rgba(59, 130, 246, 0.2); color: #60a5fa; }
    [data-bs-theme="dark"] .action-courses .quick-action-icon { background: rgba(16, 185, 129, 0.2); color: #34d399; }
    [data-bs-theme="dark"] .action-exams .quick-action-icon { background: rgba(239, 68, 68, 0.2); color: #f87171; }
    [data-bs-theme="dark"] .action-categories .quick-action-icon { background: rgba(245, 158, 11, 0.2); color: #fbbf24; }
    [data-bs-theme="dark"] .action-payments .quick-action-icon { background: rgba(6, 182, 212, 0.2); color: #22d3ee; }
    [data-bs-theme="dark"] .action-reports .quick-action-icon { background: rgba(139, 92, 246, 0.2); color: #a78bfa; }
    [data-bs-theme="dark"] .action-settings .quick-action-icon { background: rgba(148, 163, 184, 0.2); color: #cbd5e1; }

    [data-bs-theme="dark"] .quick-action-card:hover {
        background: #1e293b;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.5);
    }

    .activity-item {
        transition: all 0.3s ease;
    }

    .activity-item:hover {
        background: rgba(0, 0, 0, 0.02);
    }

    .activity-icon {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
    }

    .course-rank {
        font-size: 0.875rem;
        font-weight: bold;
    }

    .counter {
        transition: all 0.3s ease;
    }

    @media (max-width: 1199px) {
        .quick-actions-grid {
            grid-template-columns: repeat(4, 1fr);
        }
    }

    @media (max-width: 768px) {
        .quick-actions-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
        }

        .quick-action-card {
            min-height: 95px;
            padding: 1rem 0.5rem;
        }

        .quick-action-icon {
            width: 40px;
            height: 40px;
            font-size: 1.15rem;
            margin-bottom: 0.5rem;
        }

        .quick-action-label {
            font-size: 0.8rem;
        }
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Update current time
    function updateTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('ar-SA', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
        document.getElementById('current-time').textContent = timeString;
    }

    updateTime();
    setInterval(updateTime, 1000);

    // Counter Animation
    function animateCounters() {
        const counters = document.querySelectorAll('.counter');

        counters.forEach(counter => {
            const decimals = parseInt(counter.getAttribute('data-decimals') || '0');
            const target = parseFloat(counter.getAttribute('data-target'));
            const increment = target / 100;
            let current = 0;

            const updateCounter = () => {
                if (current < target) {
                    current += increment;
                    counter.textContent = decimals > 0 ? current.toFixed(decimals) : Math.ceil(current).toLocaleString();
                    setTimeout(updateCounter, 20);
                } else {
                    counter.textContent = decimals > 0 ? target.toFixed(decimals) : Math.ceil(target).toLocaleString();
                }
            };

            updateCounter();
        });
    }

    // Trigger counter animation when page loads
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(animateCounters, 500);
    });

    // Performance Chart
    const ctx = document.getElementById('performanceChart').getContext('2d');
    const performanceChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو'],
            datasets: [{
                label: 'التسجيلات',
                data: [120, 190, 300, 500, 200, 300],
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'الإيرادات',
                data: [100, 150, 250, 400, 180, 280],
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // Realtime Pending Payments Polling
    (function() {
        let lastCount = {{ (int) ($pendingPaymentsCount ?? 0) }};
        let isPolling = false;

        function checkPendingPayments() {
            if (isPolling || document.hidden) return;
            isPolling = true;

            fetch('{{ route("payments.pending-count") }}', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (!data || typeof data.count === 'undefined') return;

                const count = parseInt(data.count, 10);
                const formatted = data.formatted || (count > 99 ? '99+' : count);
                const badge = document.getElementById('quickActionPaymentsBadge');
                const countText = document.getElementById('quickActionPaymentsCount');

                if (badge && countText) {
                    if (count > 0) {
                        countText.textContent = formatted;
                        badge.classList.remove('d-none');
                        badge.style.display = 'inline-flex';

                        if (count > lastCount) {
                            badge.animate([
                                { transform: 'scale(1)' },
                                { transform: 'scale(1.25)' },
                                { transform: 'scale(1)' }
                            ], { duration: 400, iterations: 2 });
                        }
                    } else {
                        badge.classList.add('d-none');
                        badge.style.display = 'none';
                    }
                }
                lastCount = count;
            })
            .catch(err => console.debug('Pending payments check:', err))
            .finally(() => {
                isPolling = false;
            });
        }

        // Poll every 8 seconds
        setInterval(checkPendingPayments, 8000);
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) checkPendingPayments();
        });
    })();
</script>
@endpush
@endsection
