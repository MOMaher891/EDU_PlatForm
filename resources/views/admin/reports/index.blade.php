@extends('layouts.app')

@section('title', 'التقارير والإحصائيات الشاملة')

@section('content')
<div class="admin-reports-page py-4">
    <!-- Page Header & Filters -->
    <div class="container-fluid mb-4">
        <div class="row align-items-center g-3">
            <div class="col-md-6 col-lg-5">
                <h1 class="page-title d-flex align-items-center text-dark fw-bold mb-1">
                    <i class="fas fa-chart-bar me-3 text-primary"></i>
                    <span>التقارير والإحصائيات الشاملة</span>
                </h1>
                <p class="text-muted mb-0">نظرة عامة متكاملة على أداء المنصة المالي والتعليمي</p>
            </div>
            <div class="col-md-6 col-lg-7">
                <div class="d-flex flex-wrap justify-content-md-end gap-2 align-items-center">
                    <!-- Export Options -->
                    <div class="dropdown me-2">
                        <button class="btn btn-outline-primary dropdown-toggle py-2 px-3" type="button" id="exportDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-download me-2"></i>تصدير التقارير
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="exportDropdown">
                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="exportAllTables()"><i class="fas fa-file-csv me-2 text-success"></i>تصدير الجداول لـ CSV</a></li>
                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="window.print()"><i class="fas fa-print me-2 text-info"></i>طباعة التقرير الحالي</a></li>
                        </ul>
                    </div>

                    <!-- Period Filter Form -->
                    <form method="GET" action="{{ route('admin.reports.index') }}" class="d-flex align-items-center gap-2 flex-wrap text-start">
                        <div class="filter-group d-flex align-items-center bg-white border rounded-3 p-1 shadow-sm">
                            <select name="period" id="period-selector" class="form-select border-0 shadow-none py-1 px-3" style="width: auto;" onchange="toggleCustomDates(this.value)">
                                <option value="today" {{ $stats['period'] == 'today' ? 'selected' : '' }}>اليوم</option>
                                <option value="yesterday" {{ $stats['period'] == 'yesterday' ? 'selected' : '' }}>أمس</option>
                                <option value="this_week" {{ $stats['period'] == 'this_week' ? 'selected' : '' }}>هذا الأسبوع</option>
                                <option value="this_month" {{ $stats['period'] == 'this_month' ? 'selected' : '' }}>هذا الشهر</option>
                                <option value="last_month" {{ $stats['period'] == 'last_month' ? 'selected' : '' }}>الشهر الماضي</option>
                                <option value="this_year" {{ $stats['period'] == 'this_year' ? 'selected' : '' }}>هذا العام</option>
                                <option value="all_time" {{ $stats['period'] == 'all_time' ? 'selected' : '' }}>كل الأوقات</option>
                                <option value="custom" {{ $stats['period'] == 'custom' ? 'selected' : '' }}>فترة مخصصة</option>
                            </select>

                            <div id="custom-date-inputs" class="d-none align-items-center gap-2 px-2 border-start">
                                <input type="date" name="start_date" class="form-control form-control-sm border-0 bg-transparent py-0" value="{{ $stats['start_date'] }}" aria-label="تاريخ البدء">
                                <span class="text-muted">إلى</span>
                                <input type="date" name="end_date" class="form-control form-control-sm border-0 bg-transparent py-0" value="{{ $stats['end_date'] }}" aria-label="تاريخ الانتهاء">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary py-2 px-3 shadow-sm">
                            <i class="fas fa-filter"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Filter Badge -->
    <div class="container-fluid mb-4">
        <div class="bg-primary bg-opacity-10 border border-primary border-opacity-10 rounded-3 p-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2 text-primary">
                <i class="fas fa-calendar-check fs-5"></i>
                <span>الفترة الحالية المحددة:</span>
                <strong class="badge bg-primary px-3 py-2 text-white">
                    @switch($stats['period'])
                    @case('today') اليوم @break
                    @case('yesterday') أمس @break
                    @case('this_week') هذا الأسبوع @break
                    @case('this_month') هذا الشهر @break
                    @case('last_month') الشهر الماضي @break
                    @case('this_year') هذا العام @break
                    @case('all_time') كل الأوقات @break
                    @case('custom') مخصص (من {{ $stats['start_date'] }} إلى {{ $stats['end_date'] }}) @break
                    @endswitch
                </strong>
            </div>
            <div class="text-muted small">تتأثر جميع الجداول والبطاقات بالفلترة الحالية (ما عدا الرسوم البيانية السنوية)</div>
        </div>
    </div>

    <!-- Summary Stats Cards -->
    <div class="container-fluid mb-4">
        <div class="row g-4">
            <!-- Revenue Card -->
            <div class="col-xl-3 col-md-6" data-aos="fade-up">
                <div class="stats-card card border-0 shadow-sm overflow-hidden h-100">
                    <div class="card-body p-4 position-relative">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <p class="stats-label text-muted mb-1 text-uppercase fw-semibold tracking-wider">الإيرادات في هذه الفترة</p>
                                <h3 class="stats-number text-dark fw-bold mb-0">{{ \App\Models\Setting::formatPrice($stats['total_revenue']) }}</h3>
                            </div>
                            <div class="stats-icon-wrapper bg-success bg-opacity-10 text-success p-3 rounded-3">
                                <i class="fas fa-money-bill-wave fa-2x"></i>
                            </div>
                        </div>
                        <div class="stats-footer text-success mt-2 pt-2 border-top">
                            <span class="small font- Cairo">
                                <i class="fas fa-receipt me-1"></i>
                                كورسات: {{ \App\Models\Setting::formatPrice($stats['course_revenue']) }} · دروس: {{ \App\Models\Setting::formatPrice($stats['lesson_revenue']) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- New Users Card -->
            <div class="col-xl-3 col-md-6" data-aos="fade-up" data-aos-delay="100">
                <div class="stats-card card border-0 shadow-sm overflow-hidden h-100">
                    <div class="card-body p-4 position-relative">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <p class="stats-label text-muted mb-1 text-uppercase fw-semibold tracking-wider">مستخدمون جدد</p>
                                <h3 class="stats-number text-dark fw-bold mb-0">{{ number_format($stats['new_users']) }}</h3>
                            </div>
                            <div class="stats-icon-wrapper bg-primary bg-opacity-10 text-primary p-3 rounded-3">
                                <i class="fas fa-user-plus fa-2x"></i>
                            </div>
                        </div>
                        <div class="stats-footer text-primary mt-2 pt-2 border-top">
                            <span class="small font- Cairo">
                                <i class="fas fa-users me-1"></i>
                                طلاب: +{{ $stats['new_students'] }} · مدرسين: +{{ $stats['new_instructors'] }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- New Courses Card -->
            <div class="col-xl-3 col-md-6" data-aos="fade-up" data-aos-delay="200">
                <div class="stats-card card border-0 shadow-sm overflow-hidden h-100">
                    <div class="card-body p-4 position-relative">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <p class="stats-label text-muted mb-1 text-uppercase fw-semibold tracking-wider">كورسات مضافة حديثاً</p>
                                <h3 class="stats-number text-dark fw-bold mb-0">{{ number_format($stats['new_courses']) }}</h3>
                            </div>
                            <div class="stats-icon-wrapper bg-warning bg-opacity-10 text-warning p-3 rounded-3">
                                <i class="fas fa-book-open fa-2x"></i>
                            </div>
                        </div>
                        <div class="stats-footer text-warning mt-2 pt-2 border-top">
                            <span class="small font- Cairo">
                                <i class="fas fa-atlas me-1"></i>
                                إجمالي الكورسات المتاحة بالمنصة: {{ number_format($stats['total_courses']) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Enrollments Card -->
            <div class="col-xl-3 col-md-6" data-aos="fade-up" data-aos-delay="300">
                <div class="stats-card card border-0 shadow-sm overflow-hidden h-100">
                    <div class="card-body p-4 position-relative">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <p class="stats-label text-muted mb-1 text-uppercase fw-semibold tracking-wider">اشتراكات الطلاب بالدورة</p>
                                <h3 class="stats-number text-dark fw-bold mb-0">{{ number_format($stats['new_enrollments']) }}</h3>
                            </div>
                            <div class="stats-icon-wrapper bg-info bg-opacity-10 text-info p-3 rounded-3">
                                <i class="fas fa-graduation-cap fa-2x"></i>
                            </div>
                        </div>
                        <div class="stats-footer text-info mt-2 pt-2 border-top">
                            <span class="small font- Cairo">
                                <i class="fas fa-clipboard-check me-1"></i>
                                إجمالي التسجيلات بالنظام: {{ number_format($stats['total_enrollments']) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Navigation Tabs -->
    <div class="container-fluid mb-5">
        <ul class="nav nav-pills custom-nav-pills mb-4 d-flex gap-2 flex-wrap" id="reports-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active py-2.5 px-4 rounded-3 fw-semibold text-start shadow-sm" id="overview-tab" data-bs-toggle="pill" data-bs-target="#overview-content" type="button" role="tab" aria-controls="overview-content" aria-selected="true">
                    <i class="fas fa-chart-line me-2"></i>نظرة عامة
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link py-2.5 px-4 rounded-3 fw-semibold text-start shadow-sm" id="financial-tab" data-bs-toggle="pill" data-bs-target="#financial-content" type="button" role="tab" aria-controls="financial-content" aria-selected="false">
                    <i class="fas fa-dollar-sign me-2"></i>التقارير المالية
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link py-2.5 px-4 rounded-3 fw-semibold text-start shadow-sm" id="students-tab" data-bs-toggle="pill" data-bs-target="#students-content" type="button" role="tab" aria-controls="students-content" aria-selected="false">
                    <i class="fas fa-user-graduate me-2"></i>تفاعل الطلاب والتقدم
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link py-2.5 px-4 rounded-3 fw-semibold text-start shadow-sm" id="exams-tab" data-bs-toggle="pill" data-bs-target="#exams-content" type="button" role="tab" aria-controls="exams-content" aria-selected="false">
                    <i class="fas fa-file-signature me-2"></i>الامتحانات والتقييمات
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link py-2.5 px-4 rounded-3 fw-semibold text-start shadow-sm" id="courses-tab" data-bs-toggle="pill" data-bs-target="#courses-content" type="button" role="tab" aria-controls="courses-content" aria-selected="false">
                    <i class="fas fa-book me-2"></i>الكورسات والتصنيفات
                </button>
            </li>
        </ul>

        <div class="tab-content" id="reports-tabs-content">
            <!-- 1. OVERVIEW TAB -->
            <div class="tab-pane fade show active" id="overview-content" role="tabpanel" aria-labelledby="overview-tab">
                <div class="row g-4">
                    <!-- Main Revenue Chart -->
                    <div class="col-lg-8" data-aos="fade-up">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-transparent border-0 p-4 pb-0">
                                <h5 class="fw-bold text-dark mb-0"><i class="fas fa-chart-area me-2 text-primary"></i>الإيرادات الشهرية لعام {{ now()->year }}</h5>
                                <small class="text-muted">مقارنة مبيعات الكورسات، مبيعات الدروس والمبيعات الإجمالية</small>
                            </div>
                            <div class="card-body p-4">
                                <canvas id="revenueMonthlyChart" style="height: 320px; width: 100%;"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- User Distribution -->
                    <div class="col-lg-4" data-aos="fade-up" data-aos-delay="100">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-transparent border-0 p-4 pb-0">
                                <h5 class="fw-bold text-dark mb-0"><i class="fas fa-chart-pie me-2 text-info"></i>توزيع مستخدمي المنصة</h5>
                                <small class="text-muted">التوزيع الحالي للمسجلين حسب الرتب</small>
                            </div>
                            <div class="card-body p-4 d-flex flex-column justify-content-between">
                                <div>
                                    <canvas id="userRolesDoughnut" style="height: 200px; width: 100%;"></canvas>
                                </div>
                                <div class="mt-4 pt-3 border-top">
                                    <div class="row text-center text-dark">
                                        <div class="col-4">
                                            <div class="fw-bold text-primary">{{ number_format($userStats['students']) }}</div>
                                            <small class="text-muted">طالب</small>
                                        </div>
                                        <div class="col-4 border-start border-end">
                                            <div class="fw-bold text-success">{{ number_format($userStats['instructors']) }}</div>
                                            <small class="text-muted">مدرس</small>
                                        </div>
                                        <div class="col-4">
                                            <div class="fw-bold text-warning">{{ number_format($userStats['admins']) }}</div>
                                            <small class="text-muted">مدير</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Registrations Growth Chart -->
                    <div class="col-lg-7" data-aos="fade-up">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-transparent border-0 p-4 pb-0">
                                <h5 class="fw-bold text-dark mb-0"><i class="fas fa-user-check me-2 text-success"></i>منحنى نمو التسجيلات لعام {{ now()->year }}</h5>
                                <small class="text-muted">معدل انضمام الطلاب والمدرسين الجدد شهرياً</small>
                            </div>
                            <div class="card-body p-4">
                                <canvas id="registrationsMonthlyChart" style="height: 280px; width: 100%;"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Category Popularity Chart -->
                    <div class="col-lg-5" data-aos="fade-up" data-aos-delay="100">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-transparent border-0 p-4 pb-0">
                                <h5 class="fw-bold text-dark mb-0"><i class="fas fa-tags me-2 text-warning"></i>توزيع الكورسات بالمجموعات</h5>
                                <small class="text-muted">عدد الكورسات المنشأة في كل تصنيف</small>
                            </div>
                            <div class="card-body p-4">
                                <canvas id="categoriesDistributionChart" style="height: 280px; width: 100%;"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. FINANCIAL TAB -->
            <div class="tab-pane fade" id="financial-content" role="tabpanel" aria-labelledby="financial-tab">
                <div class="row g-4">
                    <!-- Revenue Summary Breakdown -->
                    <div class="col-lg-4" data-aos="fade-up">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-transparent border-0 p-4 pb-0">
                                <h5 class="fw-bold text-dark mb-0"><i class="fas fa-credit-card me-2 text-primary"></i>توزيع مصادر الدخل وبوابات الدفع</h5>
                                <small class="text-muted">تحليل نسب المعاملات وطرق السداد</small>
                            </div>
                            <div class="card-body p-4">
                                @if(count($paymentMethodsBreakdown) > 0)
                                <div class="mb-4">
                                    <canvas id="paymentMethodsDoughnut" style="height: 200px; width: 100%;"></canvas>
                                </div>
                                <ul class="list-group list-group-flush border-top">
                                    @foreach($paymentMethodsBreakdown as $method => $amount)
                                    <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center py-2 px-0 text-dark">
                                        <div>
                                            <i class="fas fa-circle text-primary me-2 font-size-xs" style="font-size: 8px;"></i>
                                            <span class="text-capitalize">{{ $method == 'online_gateway' ? 'بوابة الدفع الإلكتروني' : ($method == 'manual' ? 'تحويل يدوي / كاش' : $method) }}</span>
                                        </div>
                                        <span class="fw-bold">{{ \App\Models\Setting::formatPrice($amount) }}</span>
                                    </li>
                                    @endforeach
                                </ul>
                                @else
                                <div class="text-center py-5 text-muted">
                                    <i class="fas fa-cash-register fa-3x mb-3 text-opacity-50"></i>
                                    <p class="mb-0">لا توجد بيانات سداد مالية في الفترة المحددة</p>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Course Sales detailed table -->
                    <div class="col-lg-8" data-aos="fade-up" data-aos-delay="100">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-transparent border-0 p-4 pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <h5 class="fw-bold text-dark mb-0"><i class="fas fa-table me-2 text-success"></i>تفاصيل المبيعات حسب الكورسات</h5>
                                    <small class="text-muted">الإيرادات والاشتراكات التفصيلية لكل كورس</small>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="text" id="financial-search" class="form-control form-control-sm" placeholder="بحث باسم الكورس..." style="max-width: 200px;">
                                    <button class="btn btn-sm btn-outline-success" onclick="exportTableToCSV('financial-table', 'Course-Sales-Report')">
                                        <i class="fas fa-file-excel me-1"></i>تصدير
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-4">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle border-0 text-dark" id="financial-table">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="border-0 rounded-start">الكورس</th>
                                                <th class="border-0">المدرس</th>
                                                <th class="border-0 text-center">التسجيلات</th>
                                                <th class="border-0 text-center">مبيعات الدروس فردياً</th>
                                                <th class="border-0 rounded-end text-end">إجمالي الإيرادات</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($topCoursesStats as $course)
                                            <tr>
                                                <td class="fw-bold text-primary">{{ $course->title }}</td>
                                                <td>{{ $course->instructor_name }}</td>
                                                <td class="text-center"><span class="badge bg-primary bg-opacity-10 text-primary px-3">{{ number_format($course->enrollments_count) }}</span></td>
                                                <td class="text-center"><span class="badge bg-secondary bg-opacity-10 text-secondary px-3">{{ number_format($course->lesson_purchases_count) }}</span></td>
                                                <td class="text-end fw-bold text-success">{{ \App\Models\Setting::formatPrice($course->total_revenue) }}</td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="5" class="text-center py-5 text-muted">
                                                    <i class="fas fa-folder-open fa-3x mb-3 text-opacity-50"></i>
                                                    <p class="mb-0">لا توجد عمليات مبيعات مسجلة في هذه الفترة</p>
                                                </td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. STUDENT PROGRESS TAB -->
            <div class="tab-pane fade" id="students-content" role="tabpanel" aria-labelledby="students-tab">
                <div class="card border-0 shadow-sm" data-aos="fade-up">
                    <div class="card-header bg-transparent border-0 p-4 pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="fw-bold text-dark mb-0"><i class="fas fa-tasks me-2 text-info"></i>تقدم الطلاب ومشاهدات المحتوى</h5>
                            <small class="text-muted">رصد تقدم الطلاب الفعلي بمشاهدة الدروس وإتمامها خلال هذه الفترة</small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <input type="text" id="students-search" class="form-control form-control-sm" placeholder="بحث باسم الطالب..." style="max-width: 250px;">
                            <button class="btn btn-sm btn-outline-success" onclick="exportTableToCSV('students-table', 'Students-Engagement-Report')">
                                <i class="fas fa-file-excel me-1"></i>تصدير
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle border-0 text-dark" id="students-table">
                                <thead class="table-light">
                                    <tr>
                                        <th class="border-0 rounded-start">الطالب</th>
                                        <th class="border-0">البريد الإلكتروني</th>
                                        <th class="border-0 text-center">الكورسات المشترك بها</th>
                                        <th class="border-0 text-center">الدروس المنجزة في هذه الفترة</th>
                                        <th class="border-0 rounded-end text-end">ساعات المشاهدة في الفترة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($studentProgressStats as $student)
                                    <tr>
                                        <td class="fw-bold text-primary">{{ $student->name }}</td>
                                        <td>{{ $student->email }}</td>
                                        <td class="text-center"><span class="badge bg-info bg-opacity-10 text-info px-3">{{ number_format($student->enrollments_count) }}</span></td>
                                        <td class="text-center"><span class="badge bg-success bg-opacity-10 text-success px-3">{{ number_format($student->completed_lessons_count) }} درس</span></td>
                                        <td class="text-end fw-bold text-warning">{{ $student->watch_time_hours }} ساعة</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            <i class="fas fa-running fa-3x mb-3 text-opacity-50"></i>
                                            <p class="mb-0">لا يوجد نشاط تفاعل طلابي مسجل في هذه الفترة</p>
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. EXAMS TAB -->
            <div class="tab-pane fade" id="exams-content" role="tabpanel" aria-labelledby="exams-tab">
                <div class="row g-4 mb-4">
                    <!-- Metrics side -->
                    <div class="col-lg-4" data-aos="fade-up">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-transparent border-0 p-4 pb-0">
                                <h5 class="fw-bold text-dark mb-0"><i class="fas fa-poll me-2 text-danger"></i>ملخص أداء التقييمات</h5>
                                <small class="text-muted">مؤشرات النجاح والتجاوزات في الفترة الحالية</small>
                            </div>
                            <div class="card-body p-4 d-flex flex-column justify-content-between">
                                <div class="mb-4">
                                    <canvas id="examsPassFailChart" style="height: 180px; width: 100%;"></canvas>
                                </div>
                                <div class="border-top pt-3 text-dark">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted"><i class="fas fa-clipboard-list text-primary me-2"></i>إجمالي المحاولات:</span>
                                        <strong class="text-dark">{{ number_format($stats['exams_attempts']) }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted"><i class="fas fa-check-circle text-success me-2"></i>محاولات ناجحة:</span>
                                        <strong class="text-success">{{ number_format($stats['exams_passed']) }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted"><i class="fas fa-times-circle text-danger me-2"></i>محاولات راسبة:</span>
                                        <strong class="text-danger">{{ number_format($stats['exams_failed']) }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted"><i class="fas fa-percentage text-info me-2"></i>متوسط النسبة المئوية:</span>
                                        <strong class="text-info">{{ round($stats['exams_average'], 1) }}%</strong>
                                    </div>
                                    <div class="d-flex justify-content-between border-top pt-2 mt-2">
                                        <span class="text-muted"><i class="fas fa-exclamation-triangle text-warning me-2"></i>مخالفات متصفح/الغش:</span>
                                        <strong class="text-warning text-decoration-underline">{{ number_format($stats['exams_violations']) }} حالة غش</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Exam detailed stats -->
                    <div class="col-lg-8" data-aos="fade-up" data-aos-delay="100">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-transparent border-0 p-4 pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <h5 class="fw-bold text-dark mb-0"><i class="fas fa-file-signature me-2 text-danger"></i>تقرير نتائج الامتحانات بالتفصيل</h5>
                                    <small class="text-muted">معدلات النجاح والمتوسطات لكل اختبار بالمنصة</small>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="text" id="exams-search" class="form-control form-control-sm" placeholder="بحث باسم الامتحان..." style="max-width: 200px;">
                                    <button class="btn btn-sm btn-outline-success" onclick="exportTableToCSV('exams-table', 'Exams-Performance-Report')">
                                        <i class="fas fa-file-excel me-1"></i>تصدير
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-4">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle border-0 text-dark" id="exams-table">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="border-0 rounded-start">الامتحان</th>
                                                <th class="border-0">الكورس</th>
                                                <th class="border-0 text-center">المحاولات</th>
                                                <th class="border-0 text-center">متوسط الدرجة</th>
                                                <th class="border-0 text-center">ناجح / راسب</th>
                                                <th class="border-0 rounded-end text-end text-warning">حالات المخالفة</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($examsStats as $exam)
                                            <tr>
                                                <td class="fw-bold text-primary">{{ $exam->title }}</td>
                                                <td>{{ $exam->course_title }}</td>
                                                <td class="text-center"><span class="badge bg-primary bg-opacity-10 text-primary px-3">{{ number_format($exam->total_attempts) }}</span></td>
                                                <td class="text-center fw-bold">{{ round($exam->avg_score, 1) }}%</td>
                                                <td class="text-center">
                                                    <span class="text-success fw-semibold"><i class="fas fa-check me-1"></i>{{ $exam->passed_count }}</span>
                                                    <span class="mx-1 text-muted">/</span>
                                                    <span class="text-danger fw-semibold"><i class="fas fa-times me-1"></i>{{ $exam->failed_count }}</span>
                                                </td>
                                                <td class="text-end fw-bold {{ $exam->violations_count > 0 ? 'text-warning' : 'text-muted' }}">
                                                    @if($exam->violations_count > 0)
                                                    <i class="fas fa-exclamation-circle me-1"></i>
                                                    @endif
                                                    {{ number_format($exam->violations_count) }}
                                                </td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-5 text-muted">
                                                    <i class="fas fa-file-excel fa-3x mb-3 text-opacity-50"></i>
                                                    <p class="mb-0">لا توجد محاولات امتحانات مسجلة في هذه الفترة</p>
                                                </td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. COURSES TAB -->
            <div class="tab-pane fade" id="courses-content" role="tabpanel" aria-labelledby="courses-tab">
                <div class="row g-4">
                    <!-- Category table -->
                    <div class="col-lg-5" data-aos="fade-up">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-transparent border-0 p-4 pb-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="fw-bold text-dark mb-0"><i class="fas fa-folder me-2 text-warning"></i>توزيع الكورسات على التصنيفات</h5>
                                    <small class="text-muted">المقرر التعليمي والتصنيفات المتاحة</small>
                                </div>
                                <button class="btn btn-sm btn-outline-success" onclick="exportTableToCSV('categories-table', 'Course-Categories-Report')">
                                    <i class="fas fa-file-excel me-1"></i>تصدير
                                </button>
                            </div>
                            <div class="card-body p-4">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle border-0 text-dark" id="categories-table">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="border-0 rounded-start">التصنيف</th>
                                                <th class="border-0 rounded-end text-end">عدد الكورسات المضافة</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($categoryStats as $cat)
                                            <tr>
                                                <td class="fw-bold text-primary">{{ $cat->name }}</td>
                                                <td class="text-end fw-bold text-dark"><span class="badge bg-secondary bg-opacity-10 text-secondary px-3 py-2">{{ number_format($cat->courses_count) }}</span></td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="2" class="text-center py-5 text-muted">
                                                    <i class="fas fa-tags fa-3x mb-3 text-opacity-50"></i>
                                                    <p class="mb-0">لا توجد تصنيفات معرفة أو نشاط في هذه الفترة</p>
                                                </td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Top Selling Courses Detail -->
                    <div class="col-lg-7" data-aos="fade-up" data-aos-delay="100">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-transparent border-0 p-4 pb-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="fw-bold text-dark mb-0"><i class="fas fa-trophy me-2 text-primary"></i>الكورسات الأعلى أداءً وإيراداً</h5>
                                    <small class="text-muted">أعلى 10 كورسات تحقيقاً للإيرادات في الفترة الحالية</small>
                                </div>
                                <button class="btn btn-sm btn-outline-success" onclick="exportTableToCSV('courses-ranking-table', 'Top-Courses-Report')">
                                    <i class="fas fa-file-excel me-1"></i>تصدير
                                </button>
                            </div>
                            <div class="card-body p-4">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle border-0 text-dark" id="courses-ranking-table">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="border-0 rounded-start">الكورس</th>
                                                <th class="border-0">المدرس</th>
                                                <th class="border-0 text-center">الاشتراكات الكلية</th>
                                                <th class="border-0 rounded-end text-end">إيرادات الكورس في الفترة</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($topCoursesStats as $idx => $course)
                                            <tr>
                                                <td class="fw-bold">
                                                    <span class="me-2 text-muted">#{{ $idx + 1 }}</span>
                                                    <span class="text-primary">{{ $course->title }}</span>
                                                </td>
                                                <td>{{ $course->instructor_name }}</td>
                                                <td class="text-center fw-bold">{{ number_format($course->enrollments_count) }}</td>
                                                <td class="text-end fw-bold text-success">{{ \App\Models\Setting::formatPrice($course->total_revenue) }}</td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="4" class="text-center py-5 text-muted">
                                                    <i class="fas fa-graduation-cap fa-3x mb-3 text-opacity-50"></i>
                                                    <p class="mb-0">لا توجد بيانات كورسات مسجلة في هذه الفترة</p>
                                                </td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* CSS Stylesheet designed specifically for premium UI aesthetics */
    .admin-reports-page {
        background-color: var(--bs-body-bg);
        min-height: 100vh;
        font-family: 'Cairo', sans-serif;
    }

    /* Custom Navigation Tabs */
    .custom-nav-pills .nav-link {
        background-color: #ffffff;
        color: #475569;
        border: 1px solid #e2e8f0;
        transition: all 0.2s ease-in-out;
    }

    .custom-nav-pills .nav-link:hover {
        color: var(--primary-color);
        background-color: #f8fafc;
        border-color: #cbd5e1;
    }

    .custom-nav-pills .nav-link.active {
        background: linear-gradient(135deg, #4f46e5, #3730a3) !important;
        color: #ffffff !important;
        border-color: #4f46e5 !important;
        box-shadow: 0 4px 10px rgba(79, 70, 229, 0.25) !important;
    }

    /* Dark Mode Overrides for Navigation Pills */
    [data-bs-theme="dark"] .custom-nav-pills .nav-link {
        background-color: #1e293b;
        color: #cbd5e1;
        border-color: #334155;
    }

    [data-bs-theme="dark"] .custom-nav-pills .nav-link:hover {
        color: #ffffff;
        background-color: #334155;
    }

    /* Cards Premium Glow & Aesthetics */
    .stats-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1px solid #e2e8f0 !important;
    }

    .stats-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08) !important;
    }

    [data-bs-theme="dark"] .stats-card {
        border-color: rgba(255, 255, 255, 0.05) !important;
        background-color: #1e293b !important;
    }

    [data-bs-theme="dark"] .stats-card:hover {
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.35) !important;
    }

    .stats-icon-wrapper {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 60px;
        height: 60px;
    }

    .stats-number {
        font-size: 1.85rem;
        letter-spacing: -0.5px;
    }

    /* Tables styling */
    .table th {
        font-weight: 700;
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 14px 16px;
        color: #475569 !important;
    }

    [data-bs-theme="dark"] .table th {
        background-color: #334155 !important;
        color: #cbd5e1 !important;
    }

    .table td {
        padding: 14px 16px;
        vertical-align: middle;
    }

    [data-bs-theme="dark"] .table-light {
        background-color: #334155 !important;
    }

    /* Print CSS Stylesheet */
    @media print {

        .navbar,
        .dropdown,
        form,
        #reports-tabs,
        .filter-group,
        button,
        .dropdown-toggle,
        .stats-footer {
            display: none !important;
        }

        .admin-reports-page {
            background-color: #ffffff !important;
            color: #000000 !important;
            padding: 0 !important;
        }

        .card {
            box-shadow: none !important;
            border: 1px solid #000000 !important;
            margin-bottom: 2rem !important;
            page-break-inside: avoid;
        }

        .tab-content>.tab-pane {
            display: block !important;
            opacity: 1 !important;
            visibility: visible !important;
        }

        .table {
            width: 100% !important;
            border-collapse: collapse !important;
        }

        .table th,
        .table td {
            border: 1px solid #000000 !important;
            color: #000000 !important;
            padding: 8px !important;
        }
    }
</style>

<!-- Chart JS -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // Toggle Custom Date inputs container in the filter header
    function toggleCustomDates(value) {
        const customDateInputs = document.getElementById('custom-date-inputs');
        if (value === 'custom') {
            customDateInputs.classList.remove('d-none');
            customDateInputs.classList.add('d-flex');
        } else {
            customDateInputs.classList.remove('d-flex');
            customDateInputs.classList.add('d-none');
        }
    }

    // Initial state check
    document.addEventListener("DOMContentLoaded", function() {
        const periodSel = document.getElementById('period-selector');
        if (periodSel) {
            toggleCustomDates(periodSel.value);
        }
    });

    // CSV Export Client-side script with support for Arabic characters (UTF-8 BOM)
    function exportTableToCSV(tableId, filename) {
        const table = document.getElementById(tableId);
        if (!table) return;

        let csv = [];
        const rows = table.querySelectorAll("tr");

        for (let i = 0; i < rows.length; i++) {
            let row = [],
                cols = rows[i].querySelectorAll("td, th");

            for (let j = 0; j < cols.length; j++) {
                // Clean up text content
                let cellText = cols[j].innerText.trim().replace(/(\r\n|\n|\r)/gm, " ");
                cellText = cellText.replace(/"/g, '""'); // Escape double quotes
                row.push('"' + cellText + '"');
            }

            csv.push(row.join(","));
        }

        // Force UTF-8 BOM so Excel opens Arabic correctly
        const csvContent = "\uFEFF" + csv.join("\n");
        const blob = new Blob([csvContent], {
            type: "text/csv;charset=utf-8;"
        });
        const link = document.createElement("a");

        if (navigator.msSaveBlob) { // IE 10+
            navigator.msSaveBlob(blob, filename + ".csv");
        } else {
            const url = URL.createObjectURL(blob);
            link.setAttribute("href", url);
            link.setAttribute("download", filename + "-" + new Date().toISOString().slice(0, 10) + ".csv");
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    }

    // Export all tables function
    function exportAllTables() {
        exportTableToCSV('financial-table', 'Course-Sales-Report');
        setTimeout(() => exportTableToCSV('students-table', 'Students-Engagement-Report'), 300);
        setTimeout(() => exportTableToCSV('exams-table', 'Exams-Performance-Report'), 600);
        setTimeout(() => exportTableToCSV('categories-table', 'Course-Categories-Report'), 900);
        setTimeout(() => exportTableToCSV('courses-ranking-table', 'Top-Courses-Report'), 1200);
    }

    // Lightweight Instant Client-side Search for Tables
    function setupTableSearch(inputId, tableId) {
        const input = document.getElementById(inputId);
        const table = document.getElementById(tableId);
        if (!input || !table) return;

        input.addEventListener('keyup', function() {
            const filter = input.value.toLowerCase();
            const rows = table.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const firstCellText = row.cells[0] ? row.cells[0].innerText.toLowerCase() : '';
                const secondCellText = row.cells[1] ? row.cells[1].innerText.toLowerCase() : '';
                if (firstCellText.includes(filter) || secondCellText.includes(filter)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }

    document.addEventListener("DOMContentLoaded", function() {
        setupTableSearch('financial-search', 'financial-table');
        setupTableSearch('students-search', 'students-table');
        setupTableSearch('exams-search', 'exams-table');
    });

    // ==========================================
    // Chart.js Color Themes Handler (Dynamic Dark Mode)
    // ==========================================
    let activeCharts = {};

    function getChartColors(theme) {
        const isDark = theme === 'dark';
        return {
            text: isDark ? '#94a3b8' : '#475569',
            grid: isDark ? '#334155' : '#f1f5f9',
            border: isDark ? '#475569' : '#cbd5e1',
            tooltipBg: isDark ? '#1e293b' : '#ffffff',
            tooltipText: isDark ? '#f8fafc' : '#0f172a',
            tooltipBorder: isDark ? '#334155' : '#e2e8f0'
        };
    }

    function updateChartThemes(theme) {
        const colors = getChartColors(theme);

        Object.keys(activeCharts).forEach(chartKey => {
            const chart = activeCharts[chartKey];
            if (!chart) return;

            // Update gridlines & axes text
            if (chart.options.scales) {
                Object.keys(chart.options.scales).forEach(scaleKey => {
                    const scale = chart.options.scales[scaleKey];
                    if (scale.grid) scale.grid.color = colors.grid;
                    if (scale.ticks) scale.ticks.color = colors.text;
                });
            }

            // Update legend
            if (chart.options.plugins && chart.options.plugins.legend && chart.options.plugins.legend.labels) {
                chart.options.plugins.legend.labels.color = colors.text;
            }

            // Update tooltips
            if (chart.options.plugins && chart.options.plugins.tooltip) {
                chart.options.plugins.tooltip.backgroundColor = colors.tooltipBg;
                chart.options.plugins.tooltip.titleColor = colors.tooltipText;
                chart.options.plugins.tooltip.bodyColor = colors.tooltipText;
                chart.options.plugins.tooltip.borderColor = colors.tooltipBorder;
            }

            chart.update();
        });
    }

    // Watch for layout theme transitions dynamically
    const themeObserver = new MutationObserver(() => {
        const currentTheme = document.documentElement.getAttribute('data-bs-theme') || 'light';
        updateChartThemes(currentTheme);
    });
    themeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-bs-theme']
    });

    document.addEventListener("DOMContentLoaded", function() {
        const initialTheme = document.documentElement.getAttribute('data-bs-theme') || 'light';
        const chartColors = getChartColors(initialTheme);

        // 1. Revenue monthly Chart (Stacked bar chart)
        const monthlyRevData = @json($monthlyRevenueData);
        const monthsArabic = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

        const revLabels = monthlyRevData.map(item => monthsArabic[item.month - 1]);
        const paymentsDataset = monthlyRevData.map(item => item.payments);
        const ordersDataset = monthlyRevData.map(item => item.orders);
        const lessonsDataset = monthlyRevData.map(item => item.lessons);

        const revCtx = document.getElementById('revenueMonthlyChart').getContext('2d');
        activeCharts['revenue'] = new Chart(revCtx, {
            type: 'bar',
            data: {
                labels: revLabels,
                datasets: [{
                        label: 'اشتراكات الكورسات الأساسية',
                        data: paymentsDataset,
                        backgroundColor: 'rgba(99, 102, 241, 0.85)',
                        borderColor: 'rgb(99, 102, 241)',
                        borderRadius: 4
                    },
                    {
                        label: 'المدفوعات الفورية / الكارت',
                        data: ordersDataset,
                        backgroundColor: 'rgba(6, 182, 212, 0.85)',
                        borderColor: 'rgb(6, 182, 212)',
                        borderRadius: 4
                    },
                    {
                        label: 'مبيعات الدروس والمجلدات',
                        data: lessonsDataset,
                        backgroundColor: 'rgba(16, 185, 129, 0.85)',
                        borderColor: 'rgb(16, 185, 129)',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                family: 'Cairo'
                            },
                            color: chartColors.text
                        }
                    },
                    tooltip: {
                        backgroundColor: chartColors.tooltipBg,
                        titleColor: chartColors.tooltipText,
                        bodyColor: chartColors.tooltipText,
                        borderColor: chartColors.tooltipBorder,
                        borderWidth: 1,
                        bodyFont: {
                            family: 'Cairo'
                        },
                        titleFont: {
                            family: 'Cairo',
                            weight: 'bold'
                        }
                    }
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: {
                            color: chartColors.grid
                        },
                        ticks: {
                            font: {
                                family: 'Cairo'
                            },
                            color: chartColors.text
                        }
                    },
                    y: {
                        stacked: true,
                        grid: {
                            color: chartColors.grid
                        },
                        ticks: {
                            font: {
                                family: 'Cairo'
                            },
                            color: chartColors.text
                        }
                    }
                }
            }
        });

        // 2. User Roles Doughnut Chart
        const uStats = @json($userStats);
        const userRolesCtx = document.getElementById('userRolesDoughnut').getContext('2d');
        activeCharts['userRoles'] = new Chart(userRolesCtx, {
            type: 'doughnut',
            data: {
                labels: ['طلاب', 'مدرسين', 'مدراء'],
                datasets: [{
                    data: [uStats.students, uStats.instructors, uStats.admins],
                    backgroundColor: [
                        'rgba(99, 102, 241, 0.85)',
                        'rgba(16, 185, 129, 0.85)',
                        'rgba(245, 158, 11, 0.85)'
                    ],
                    borderWidth: 2,
                    borderColor: initialTheme === 'dark' ? '#1e293b' : '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                family: 'Cairo'
                            },
                            color: chartColors.text
                        }
                    },
                    tooltip: {
                        bodyFont: {
                            family: 'Cairo'
                        },
                        titleFont: {
                            family: 'Cairo'
                        }
                    }
                }
            }
        });

        // 3. Registrations Line Chart
        const regMonthlyData = @json($monthlyRegistrationsData);
        const studentsRegs = regMonthlyData.map(item => item.students);
        const instructorsRegs = regMonthlyData.map(item => item.instructors);

        const regCtx = document.getElementById('registrationsMonthlyChart').getContext('2d');
        activeCharts['registrations'] = new Chart(regCtx, {
            type: 'line',
            data: {
                labels: revLabels,
                datasets: [{
                        label: 'الطلاب الجدد',
                        data: studentsRegs,
                        borderColor: 'rgb(99, 102, 241)',
                        backgroundColor: 'rgba(99, 102, 241, 0.15)',
                        fill: true,
                        tension: 0.3
                    },
                    {
                        label: 'المدرسين الجدد',
                        data: instructorsRegs,
                        borderColor: 'rgb(16, 185, 129)',
                        backgroundColor: 'rgba(16, 185, 129, 0.15)',
                        fill: true,
                        tension: 0.3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                family: 'Cairo'
                            },
                            color: chartColors.text
                        }
                    },
                    tooltip: {
                        bodyFont: {
                            family: 'Cairo'
                        },
                        titleFont: {
                            family: 'Cairo'
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            color: chartColors.grid
                        },
                        ticks: {
                            font: {
                                family: 'Cairo'
                            },
                            color: chartColors.text
                        }
                    },
                    y: {
                        grid: {
                            color: chartColors.grid
                        },
                        ticks: {
                            font: {
                                family: 'Cairo'
                            },
                            color: chartColors.text
                        }
                    }
                }
            }
        });

        // 4. Categories Distribution
        const catStats = @json($categoryStats);
        const catLabels = catStats.map(item => item.name);
        const catCounts = catStats.map(item => item.courses_count);

        const catCtx = document.getElementById('categoriesDistributionChart').getContext('2d');
        activeCharts['categories'] = new Chart(catCtx, {
            type: 'bar',
            data: {
                labels: catLabels,
                datasets: [{
                    label: 'عدد الكورسات المنشأة',
                    data: catCounts,
                    backgroundColor: 'rgba(245, 158, 11, 0.8)',
                    borderColor: 'rgb(245, 158, 11)',
                    borderWidth: 1,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y', // Horizontal bars
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        bodyFont: {
                            family: 'Cairo'
                        },
                        titleFont: {
                            family: 'Cairo'
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            color: chartColors.grid
                        },
                        ticks: {
                            font: {
                                family: 'Cairo'
                            },
                            color: chartColors.text
                        }
                    },
                    y: {
                        grid: {
                            color: chartColors.grid
                        },
                        ticks: {
                            font: {
                                family: 'Cairo'
                            },
                            color: chartColors.text
                        }
                    }
                }
            }
        });

        // 5. Payment Methods Doughnut Chart (Financial Tab)
        const payBreakdown = @json($paymentMethodsBreakdown);
        const pmCtx = document.getElementById('paymentMethodsDoughnut');
        if (pmCtx && Object.keys(payBreakdown).length > 0) {
            const pmLabels = Object.keys(payBreakdown).map(k => k === 'online_gateway' ? 'دفع إلكتروني' : (k === 'manual' ? 'يدوي / كاش' : k));
            const pmValues = Object.values(payBreakdown);

            activeCharts['paymentMethods'] = new Chart(pmCtx.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: pmLabels,
                    datasets: [{
                        data: pmValues,
                        backgroundColor: [
                            'rgba(6, 182, 212, 0.85)',
                            'rgba(245, 158, 11, 0.85)',
                            'rgba(99, 102, 241, 0.85)',
                            'rgba(16, 185, 129, 0.85)'
                        ],
                        borderWidth: 2,
                        borderColor: initialTheme === 'dark' ? '#1e293b' : '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                font: {
                                    family: 'Cairo'
                                },
                                color: chartColors.text
                            }
                        },
                        tooltip: {
                            bodyFont: {
                                family: 'Cairo'
                            },
                            titleFont: {
                                family: 'Cairo'
                            }
                        }
                    }
                }
            });
        }

        // 6. Exams Pass/Fail Pie Chart (Exams Tab)
        const passCount = {
            {
                $stats['exams_passed']
            }
        };
        const failCount = {
            {
                $stats['exams_failed']
            }
        };
        const epCtx = document.getElementById('examsPassFailChart');
        if (epCtx) {
            activeCharts['examsPassFail'] = new Chart(epCtx.getContext('2d'), {
                type: 'pie',
                data: {
                    labels: ['محاولات ناجحة', 'محاولات راسبة'],
                    datasets: [{
                        data: [passCount, failCount],
                        backgroundColor: [
                            'rgba(16, 185, 129, 0.85)', // Success Green
                            'rgba(239, 68, 68, 0.85)' // Danger Red
                        ],
                        borderWidth: 2,
                        borderColor: initialTheme === 'dark' ? '#1e293b' : '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                font: {
                                    family: 'Cairo'
                                },
                                color: chartColors.text
                            }
                        },
                        tooltip: {
                            bodyFont: {
                                family: 'Cairo'
                            },
                            titleFont: {
                                family: 'Cairo'
                            }
                        }
                    }
                }
            });
        }

        // Run initial chart styling
        updateChartThemes(initialTheme);
    });
</script>
@endsection