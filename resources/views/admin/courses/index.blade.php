@extends('layouts.app')

@section('title', 'إدارة الكورسات')

@section('content')
@php
    $levelLabels = [
        'beginner' => 'مبتدئ',
        'intermediate' => 'متوسط',
        'advanced' => 'متقدم',
    ];
@endphp
<div class="admin-courses-page">
    <div class="container-fluid py-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
                <li class="breadcrumb-item active" aria-current="page">إدارة الكورسات</li>
            </ol>
        </nav>

        <!-- Page Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold page-heading mb-1">
                    <i class="fas fa-book-open text-primary me-2"></i>
                    إدارة الكورسات
                </h1>
                <p class="text-muted mb-0">تنظيم ومتابعة الكورسات، المدربين، الأسعار، وعدد الطلاب المسجلين.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.courses.create') }}" class="btn btn-primary px-3 shadow-sm">
                    <i class="fas fa-plus-circle me-1"></i>
                    إضافة كورس جديد
                </a>
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-right me-1"></i>
                    لوحة التحكم
                </a>
            </div>
        </div>

        <!-- Compact Statistics Row -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="stat-pill-card">
                    <div class="stat-pill-icon bg-primary bg-opacity-10 text-primary">
                        <i class="fas fa-book"></i>
                    </div>
                    <div>
                        <div class="stat-pill-value">{{ $courses->total() }}</div>
                        <div class="stat-pill-label">إجمالي الكورسات</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="stat-pill-card">
                    <div class="stat-pill-icon bg-success bg-opacity-10 text-success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div>
                        <div class="stat-pill-value">{{ $courses->where('is_published', true)->count() }}</div>
                        <div class="stat-pill-label">المنشورة (في الصفحة)</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="stat-pill-card">
                    <div class="stat-pill-icon bg-warning bg-opacity-10 text-warning">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div>
                        <div class="stat-pill-value">{{ $courses->where('is_published', false)->count() }}</div>
                        <div class="stat-pill-label">المسودات (في الصفحة)</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="stat-pill-card">
                    <div class="stat-pill-icon bg-info bg-opacity-10 text-info">
                        <i class="fas fa-star"></i>
                    </div>
                    <div>
                        <div class="stat-pill-value">{{ $courses->where('is_featured', true)->count() }}</div>
                        <div class="stat-pill-label">المميزة (في الصفحة)</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card border-0 shadow-sm courses-card mb-4">
            <div class="card-body p-3">
                <form method="GET" action="{{ route('admin.courses.index') }}" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label for="search" class="form-label small text-muted mb-1">بحث</label>
                        <div class="input-group">
                            <span class="input-group-text filter-input-addon"><i class="fas fa-search"></i></span>
                            <input type="text" id="search" class="form-control filter-control" name="search"
                                   value="{{ request('search') }}"
                                   placeholder="ابحث بعنوان الكورس...">
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label for="category" class="form-label small text-muted mb-1">التصنيف</label>
                        <select id="category" class="form-select filter-control" name="category">
                            <option value="">جميع التصنيفات</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ request('category') == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label for="status" class="form-label small text-muted mb-1">الحالة</label>
                        <select id="status" class="form-select filter-control" name="status">
                            <option value="">جميع الحالات</option>
                            <option value="published" {{ request('status') == 'published' ? 'selected' : '' }}>منشور</option>
                            <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>مسودة</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label for="level" class="form-label small text-muted mb-1">المستوى</label>
                        <select id="level" class="form-select filter-control" name="level">
                            <option value="">جميع المستويات</option>
                            <option value="beginner" {{ request('level') == 'beginner' ? 'selected' : '' }}>مبتدئ</option>
                            <option value="intermediate" {{ request('level') == 'intermediate' ? 'selected' : '' }}>متوسط</option>
                            <option value="advanced" {{ request('level') == 'advanced' ? 'selected' : '' }}>متقدم</option>
                        </select>
                    </div>

                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary filter-btn flex-grow-1">
                            <i class="fas fa-filter me-1"></i>
                            تصفية
                        </button>
                        @if(request()->hasAny(['search', 'category', 'status', 'level']))
                            <a href="{{ route('admin.courses.index') }}" class="btn btn-outline-secondary filter-btn" title="إعادة تعيين">
                                <i class="fas fa-undo"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <!-- Courses Table -->
        <div class="card border-0 shadow-sm courses-card">
            <div class="card-header courses-card-header py-3 px-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0 fw-semibold">
                        <i class="fas fa-list-ul text-primary me-2"></i>
                        قائمة الكورسات
                        <span class="badge bg-primary bg-opacity-10 text-primary ms-2">{{ $courses->total() }}</span>
                    </h5>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-secondary btn-sm" onclick="exportCourses()">
                            <i class="fas fa-download me-1"></i> تصدير
                        </button>
                        <button class="btn btn-outline-secondary btn-sm" onclick="bulkActions()">
                            <i class="fas fa-tasks me-1"></i> إجراءات مجمعة
                        </button>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                @if($courses->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 courses-table">
                            <thead>
                                <tr>
                                    <th width="44" class="text-center ps-3">
                                        <input class="form-check-input" type="checkbox" id="selectAll">
                                    </th>
                                    <th class="text-start">الكورس</th>
                                    <th class="text-start">المدرب والتصنيف</th>
                                    <th class="text-center">السعر</th>
                                    <th class="text-center">الطلاب</th>
                                    <th class="text-center">الحالة</th>
                                    <th class="text-center">تاريخ الإنشاء</th>
                                    <th class="text-center pe-3">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($courses as $course)
                                    <tr class="course-row" data-course-id="{{ $course->id }}">
                                        <td class="text-center ps-3">
                                            <input class="form-check-input course-checkbox" type="checkbox" value="{{ $course->id }}">
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="course-thumb flex-shrink-0">
                                                    @if($course->thumbnail)
                                                        <img src="{{ $course->thumbnail_url }}" alt="{{ $course->title }}">
                                                    @else
                                                        <div class="course-thumb-placeholder">
                                                            <i class="fas fa-book"></i>
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="min-w-0">
                                                    <a href="{{ route('admin.courses.show', $course) }}" class="course-name fw-bold text-decoration-none d-block mb-1" dir="auto">
                                                        {{ $course->title }}
                                                    </a>
                                                    <div class="d-flex flex-wrap align-items-center gap-2 small">
                                                        <span class="badge bg-secondary bg-opacity-10 text-secondary">
                                                            {{ $levelLabels[$course->level] ?? $course->level }}
                                                        </span>
                                                        <span class="text-muted">
                                                            <i class="far fa-clock me-1"></i>{{ $course->duration_hours }} ساعة
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2 mb-1">
                                                <img src="https://ui-avatars.com/api/?name={{ urlencode($course->instructor->name) }}&background=6366f1&color=fff&size=24"
                                                     alt="{{ $course->instructor->name }}" class="rounded-circle" width="24" height="24">
                                                <span class="fw-medium small">{{ $course->instructor->name }}</span>
                                            </div>
                                            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">
                                                {{ $course->category->name }}
                                            </span>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            @if($course->discount_price)
                                                <div class="fw-bold text-success mb-1">
                                                    {{ \App\Models\Setting::formatPrice($course->discount_price) }}
                                                </div>
                                                <div class="d-inline-flex align-items-center gap-1 small">
                                                    <span class="text-decoration-line-through text-muted">
                                                        {{ \App\Models\Setting::formatPrice($course->price) }}
                                                    </span>
                                                    <span class="badge bg-danger bg-opacity-10 text-danger">
                                                        -{{ $course->getDiscountPercentage() }}%
                                                    </span>
                                                </div>
                                            @elseif((float)$course->price == 0)
                                                <span class="badge bg-success bg-opacity-10 text-success">مجاني</span>
                                            @else
                                                <span class="fw-bold">{{ \App\Models\Setting::formatPrice($course->price) }}</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-primary bg-opacity-10 text-primary px-2 py-1">
                                                <i class="fas fa-user-graduate me-1"></i>
                                                {{ $course->enrollments_count ?? 0 }} طالب
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-inline-flex flex-column align-items-center gap-1">
                                                @if($course->is_published)
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                                                        <i class="fas fa-check-circle me-1"></i>منشور
                                                    </span>
                                                @else
                                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25">
                                                        <i class="fas fa-edit me-1"></i>مسودة
                                                    </span>
                                                @endif
                                                @if($course->is_featured)
                                                    <span class="badge bg-primary bg-opacity-10 text-primary">
                                                        <i class="fas fa-star me-1"></i>مميز
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="small text-muted font-monospace">{{ $course->created_at->format('Y/m/d') }}</span>
                                        </td>
                                        <td class="text-center pe-3 text-nowrap">
                                            <div class="d-inline-flex align-items-center gap-1">
                                                <a href="{{ route('admin.courses.show', $course) }}"
                                                   class="btn btn-sm btn-outline-primary px-2"
                                                   data-bs-toggle="tooltip" title="عرض التفاصيل">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('admin.courses.edit', $course) }}"
                                                   class="btn btn-sm btn-outline-secondary px-2"
                                                   data-bs-toggle="tooltip" title="تعديل">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-danger px-2"
                                                        onclick="deleteCourse({{ $course->id }})"
                                                        data-bs-toggle="tooltip" title="حذف">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="card-footer courses-card-footer py-3 px-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <p class="mb-0 text-muted small">
                                عرض {{ $courses->firstItem() ?? 0 }} إلى {{ $courses->lastItem() ?? 0 }}
                                من أصل {{ $courses->total() }} كورس
                            </p>
                            <div>
                                {{ $courses->appends(request()->query())->links('pagination::bootstrap-5') }}
                            </div>
                        </div>
                    </div>
                @else
                    <div class="text-center py-5 px-3">
                        <div class="empty-courses-icon mx-auto mb-3">
                            <i class="fas fa-book-open fa-2x text-primary"></i>
                        </div>
                        <h5 class="fw-semibold mb-1">لا توجد كورسات مطابقة</h5>
                        <p class="text-muted small mb-3">لم يتم العثور على كورسات بالمعايير المحددة.</p>
                        <a href="{{ route('admin.courses.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus me-1"></i>
                            إضافة كورس جديد
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<style>
.admin-courses-page {
    min-height: 100vh;
}

.page-heading {
    color: #0f172a;
}

[data-bs-theme="dark"] .page-heading {
    color: #f8fafc;
}

.stat-pill-card {
    background: #ffffff;
    border: 1px solid rgba(0, 0, 0, 0.06);
    border-radius: 12px;
    padding: 1rem 1.25rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
    transition: transform 0.2s ease;
}

.stat-pill-card:hover {
    transform: translateY(-2px);
}

[data-bs-theme="dark"] .stat-pill-card {
    background: #1e293b;
    border-color: rgba(255, 255, 255, 0.08);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
}

.stat-pill-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    flex-shrink: 0;
}

.stat-pill-value {
    font-size: 1.4rem;
    font-weight: 700;
    line-height: 1.2;
    color: #0f172a;
}

[data-bs-theme="dark"] .stat-pill-value {
    color: #f8fafc;
}

.stat-pill-label {
    font-size: 0.8rem;
    color: #64748b;
}

[data-bs-theme="dark"] .stat-pill-label {
    color: #94a3b8;
}

.courses-card {
    border-radius: 12px;
    overflow: hidden;
    background-color: #ffffff;
}

[data-bs-theme="dark"] .courses-card {
    background-color: #1e293b;
    border: 1px solid rgba(255, 255, 255, 0.08) !important;
}

.courses-card-header,
.courses-card-footer {
    background-color: transparent;
    border-color: rgba(0, 0, 0, 0.07);
}

[data-bs-theme="dark"] .courses-card-header,
[data-bs-theme="dark"] .courses-card-footer {
    border-color: rgba(255, 255, 255, 0.08);
}

.courses-table thead th {
    background-color: #f8fafc;
    color: #475569;
    font-weight: 600;
    font-size: 0.85rem;
    padding: 0.85rem 0.75rem;
    border-bottom: 1px solid #e2e8f0;
    white-space: nowrap;
}

[data-bs-theme="dark"] .courses-table thead th {
    background-color: #0f172a;
    color: #94a3b8;
    border-bottom-color: rgba(255, 255, 255, 0.08);
}

.courses-table tbody td {
    padding: 0.95rem 0.75rem;
    border-bottom: 1px solid rgba(0, 0, 0, 0.05);
}

[data-bs-theme="dark"] .courses-table tbody td {
    border-bottom-color: rgba(255, 255, 255, 0.06);
}

.course-thumb img {
    width: 64px;
    height: 44px;
    object-fit: cover;
    border-radius: 8px;
    display: block;
}

.course-thumb-placeholder {
    width: 64px;
    height: 44px;
    border-radius: 8px;
    background: #e2e8f0;
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: center;
}

[data-bs-theme="dark"] .course-thumb-placeholder {
    background: #334155;
    color: #94a3b8;
}

.course-name {
    color: #0f172a;
    transition: color 0.15s ease;
}

.course-name:hover {
    color: #4f46e5;
}

[data-bs-theme="dark"] .course-name {
    color: #f8fafc;
}

[data-bs-theme="dark"] .course-name:hover {
    color: #818cf8;
}

.filter-control,
.filter-input-addon,
.filter-btn {
    min-height: 40px;
    padding-top: 0.45rem;
    padding-bottom: 0.45rem;
    line-height: 1.5;
    font-size: 0.875rem;
}

.courses-table .form-check-input {
    border-color: #94a3b8;
    cursor: pointer;
}

[data-bs-theme="dark"] .courses-table .form-check-input {
    border-color: #64748b;
    background-color: #0f172a;
}

.empty-courses-icon {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    background: rgba(13, 110, 253, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
}

.pagination {
    margin: 0;
    gap: 4px;
}

.pagination svg, nav svg {
    width: 16px !important;
    height: 16px !important;
    vertical-align: middle;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    const selectAll = document.getElementById('selectAll');
    const courseCheckboxes = document.querySelectorAll('.course-checkbox');

    if (selectAll) {
        selectAll.addEventListener('change', function() {
            courseCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });

        courseCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                if (!this.checked) {
                    selectAll.checked = false;
                } else {
                    selectAll.checked = Array.from(courseCheckboxes).every(cb => cb.checked);
                }
            });
        });
    }
});

function deleteCourse(courseId) {
    if (confirm('هل أنت متأكد من حذف هذا الكورس؟')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/admin/courses/${courseId}`;

        const token = document.createElement('input');
        token.type = 'hidden';
        token.name = '_token';
        token.value = '{{ csrf_token() }}';
        form.appendChild(token);

        const method = document.createElement('input');
        method.type = 'hidden';
        method.name = '_method';
        method.value = 'DELETE';
        form.appendChild(method);

        document.body.appendChild(form);
        form.submit();
    }
}

function exportCourses() {
    alert('سيتم إضافة ميزة التصدير قريباً');
}

function bulkActions() {
    const selectedCourses = Array.from(document.querySelectorAll('.course-checkbox:checked')).map(cb => cb.value);
    if (selectedCourses.length === 0) {
        alert('يرجى اختيار كورسات أولاً');
        return;
    }
    alert(`تم اختيار ${selectedCourses.length} كورس`);
}
</script>
@endsection
