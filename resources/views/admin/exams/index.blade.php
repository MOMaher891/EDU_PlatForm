@extends('layouts.app')

@section('title', 'إدارة الامتحانات الشاملة - لوحة التحكم')

@section('content')
<div class="admin-exams-page">
    <div class="container-fluid py-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
                <li class="breadcrumb-item active" aria-current="page">إدارة الامتحانات الشاملة</li>
            </ol>
        </nav>

        <!-- Page Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold page-title mb-1">
                    <i class="fas fa-file-signature text-primary me-2"></i>
                    الامتحانات والاختبارات المضافة
                </h1>
                <p class="text-muted mb-0">عرض وإدارة كافة الامتحانات النشطة والمسودات وتحديد مجلداتها داخل الكورسات.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-primary px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#createExamCourseModal">
                    <i class="fas fa-plus-circle me-1"></i> إضافة اختبار جديد
                </button>
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-right me-1"></i> العودة للوحة التحكم
                </a>
            </div>
        </div>

        <!-- Filters -->
        <div class="card border-0 shadow-sm mb-4 exams-card">
            <div class="card-body p-3">
                <form action="{{ route('admin.exams.index') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label for="search" class="form-label small text-muted mb-1">بحث</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input type="text" id="search" name="search" class="form-control" value="{{ request('search') }}" placeholder="ابحث باسم الاختبار أو الكورس...">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="course_id" class="form-label small text-muted mb-1">الكورس</label>
                        <select id="course_id" name="course_id" class="form-select form-select-sm">
                            <option value="">جميع الكورسات</option>
                            @foreach($courses as $c)
                                <option value="{{ $c->id }}" {{ request('course_id') == $c->id ? 'selected' : '' }}>{{ $c->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="status" class="form-label small text-muted mb-1">الحالة</label>
                        <select id="status" name="status" class="form-select form-select-sm">
                            <option value="">الكل</option>
                            <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>منشور</option>
                            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>مسودة</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                            <i class="fas fa-filter me-1"></i> تصفية
                        </button>
                        @if(request()->hasAny(['search', 'course_id', 'status']))
                            <a href="{{ route('admin.exams.index') }}" class="btn btn-outline-secondary btn-sm" title="إعادة تعيين">
                                <i class="fas fa-undo"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <!-- Exams Table -->
        <div class="card border-0 shadow-sm exams-card">
            <div class="card-header exams-card-header d-flex justify-content-between align-items-center py-3 px-4">
                <h5 class="mb-0 fw-semibold">
                    <i class="fas fa-list-ul text-primary me-2"></i>
                    قائمة الامتحانات
                    <span class="badge bg-primary bg-opacity-10 text-primary ms-2">{{ $exams->total() }}</span>
                </h5>
            </div>

            <div class="card-body p-0">
                @if($exams->isEmpty())
                    <div class="text-center py-5 px-3">
                        <div class="empty-state-icon mx-auto mb-3">
                            <i class="fas fa-file-signature fa-2x text-primary"></i>
                        </div>
                        <h5 class="fw-semibold mb-1">لا يوجد اختبارات مطابقة حالياً</h5>
                        <p class="text-muted small mb-3">يمكنك إنشاء اختبار جديد مباشرة وربطه بأي كورس ومجلد بداخله.</p>
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createExamCourseModal">
                            <i class="fas fa-plus me-1"></i> إضافة اختبار جديد
                        </button>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 exams-table">
                            <thead>
                                <tr>
                                    <th class="ps-4">الاختبار</th>
                                    <th>الكورس والمجلد</th>
                                    <th class="text-center">الأسئلة والدرجة</th>
                                    <th class="text-center">الزمن والنجاح</th>
                                    <th class="text-center">الحالة</th>
                                    <th class="text-center pe-4">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($exams as $exam)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold exam-title mb-1">{{ $exam->title }}</div>
                                            <div class="d-flex flex-wrap align-items-center gap-2 small">
                                                <span class="text-muted font-monospace">
                                                    <i class="fas fa-redo-alt me-1"></i>{{ $exam->max_attempts }} محاولة
                                                </span>
                                                @if($exam->isAlwaysAvailable())
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                                                        <i class="fas fa-infinity me-1"></i> متاح دائماً
                                                    </span>
                                                @else
                                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 font-monospace">
                                                        <i class="far fa-calendar-alt me-1"></i>
                                                        {{ $exam->start_time ? $exam->start_time->format('m/d H:i') : 'الآن' }} - {{ $exam->end_time ? $exam->end_time->format('m/d H:i') : 'مفتوح' }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            @if($exam->course)
                                                <a href="{{ route('admin.courses.show', $exam->course) }}" class="fw-semibold text-primary text-decoration-none d-block mb-1">
                                                    {{ $exam->course->title }}
                                                </a>
                                                @if($exam->quizLesson && $exam->quizLesson->folder)
                                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25">
                                                        <i class="fas fa-folder me-1"></i> {{ $exam->quizLesson->folder->title }}
                                                    </span>
                                                @else
                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary">
                                                        <i class="fas fa-layer-group me-1"></i> المجلد الرئيسي
                                                    </span>
                                                @endif
                                            @else
                                                <span class="text-muted small">غير مرتبط بكورس</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex flex-column align-items-center gap-1">
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary">
                                                    <i class="fas fa-question-circle me-1"></i>{{ $exam->questions_count }} سؤال
                                                </span>
                                                <span class="badge bg-primary bg-opacity-10 text-primary font-monospace">
                                                    {{ (float)$exam->total_marks }} درجة
                                                </span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="small font-monospace mb-1">
                                                <i class="far fa-clock text-muted me-1"></i>{{ $exam->duration_minutes }} د
                                            </div>
                                            <span class="badge bg-info bg-opacity-10 text-info font-monospace">
                                                نجاح {{ $exam->pass_percentage }}%
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            @if($exam->is_published)
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                                    <i class="fas fa-check-circle me-1"></i> منشور
                                                </span>
                                            @else
                                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1">
                                                    <i class="fas fa-edit me-1"></i> مسودة
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-center pe-4">
                                            <div class="d-inline-flex align-items-center gap-1">
                                                @if($exam->course_id)
                                                    <a href="{{ route('admin.courses.exams.index', $exam->course_id) }}" class="btn btn-sm btn-outline-info" title="التحكم بالوصول والنتائج">
                                                        <i class="fas fa-key"></i>
                                                    </a>
                                                @endif
                                                <a href="{{ route('admin.exams.edit', $exam) }}" class="btn btn-sm btn-outline-primary" title="تعديل الاختبار والأسئلة">
                                                    <i class="fas fa-edit me-1"></i>تعديل
                                                </a>
                                                <form action="{{ route('admin.exams.destroy', $exam) }}" method="POST" onsubmit="return confirm('هل تريد حذف هذا الامتحان نهائياً؟')" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if($exams->hasPages())
                        <div class="d-flex justify-content-center py-3 border-top exams-pagination">
                            {{ $exams->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Modal: Select Course to Create Exam -->
<div class="modal fade" id="createExamCourseModal" tabindex="-1" aria-labelledby="createExamCourseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content exams-modal">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="createExamCourseModalLabel">
                    <i class="fas fa-plus-circle text-primary me-2"></i>
                    إضافة اختبار جديد
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="modal-body pt-3">
                <p class="text-muted small mb-3">اختر الكورس الذي تريد إضافة الاختبار إليه، وبعدها ستتمكن من تحديد المجلد (مثل Chapter 1) وإضافة الأسئلة.</p>
                <div class="mb-3">
                    <label for="targetCourseSelect" class="form-label fw-semibold">الكورس المطلوب <span class="text-danger">*</span></label>
                    <select id="targetCourseSelect" class="form-select">
                        <option value="">-- اختر الكورس --</option>
                        @foreach($courses as $c)
                            <option value="{{ $c->id }}" {{ request('course_id') == $c->id ? 'selected' : '' }}>{{ $c->title }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" id="proceedCreateExamBtn">
                    متابعة لإنشاء الاختبار <i class="fas fa-arrow-left ms-1"></i>
                </button>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
.admin-exams-page {
    min-height: 100vh;
}

.exams-card {
    border-radius: 12px;
    overflow: hidden;
    background-color: #ffffff;
}

[data-bs-theme="dark"] .exams-card,
[data-bs-theme="dark"] .exams-modal {
    background-color: #1e293b;
    border: 1px solid rgba(255, 255, 255, 0.08) !important;
}

.exams-card-header {
    background-color: transparent;
    border-bottom: 1px solid rgba(0, 0, 0, 0.07);
}

[data-bs-theme="dark"] .exams-card-header,
[data-bs-theme="dark"] .exams-pagination {
    border-color: rgba(255, 255, 255, 0.08) !important;
}

.exams-table thead th {
    background-color: #f8fafc;
    color: #475569;
    font-weight: 600;
    font-size: 0.85rem;
    padding: 0.9rem 0.75rem;
    border-bottom: 1px solid #e2e8f0;
    white-space: nowrap;
}

[data-bs-theme="dark"] .exams-table thead th {
    background-color: #0f172a;
    color: #94a3b8;
    border-bottom-color: rgba(255, 255, 255, 0.08);
}

.exams-table tbody td {
    padding: 1rem 0.75rem;
    border-bottom: 1px solid rgba(0, 0, 0, 0.05);
}

[data-bs-theme="dark"] .exams-table tbody td {
    border-bottom-color: rgba(255, 255, 255, 0.06);
}

.exam-title {
    color: #0f172a;
}

[data-bs-theme="dark"] .exam-title,
[data-bs-theme="dark"] .page-title {
    color: #f8fafc;
}

.empty-state-icon {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    background: rgba(13, 110, 253, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const proceedBtn = document.getElementById('proceedCreateExamBtn');
    const courseSelect = document.getElementById('targetCourseSelect');

    if (proceedBtn && courseSelect) {
        proceedBtn.addEventListener('click', function () {
            const courseId = courseSelect.value;
            if (!courseId) {
                courseSelect.focus();
                courseSelect.classList.add('is-invalid');
                return;
            }
            courseSelect.classList.remove('is-invalid');
            window.location.href = `/admin/courses/${courseId}/exams/create`;
        });

        courseSelect.addEventListener('change', function () {
            if (this.value) {
                this.classList.remove('is-invalid');
            }
        });
    }
});
</script>
@endpush
@endsection
