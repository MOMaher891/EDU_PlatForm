@extends('layouts.app')

@section('title', 'إدارة الامتحانات الشاملة - لوحة التحكم')

@section('content')
<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item active" aria-current="page">إدارة الامتحانات الشاملة</li>
        </ol>
    </nav>

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1">الامتحانات والاختبارات المضافة</h1>
            <p class="text-muted mb-0">عرض وإدارة كافة الامتحانات النشطة والمسودات في المنصة.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-right me-1"></i> العودة للوحة التحكم
        </a>
    </div>

    <!-- Exams Table -->
    <div class="card border-0 shadow-sm bg-white">
        <div class="card-body p-4">
            @if($exams->isEmpty())
                <div class="text-center py-5">
                    <i class="fas fa-file-signature fa-3x text-muted opacity-30 mb-3"></i>
                    <h5 class="text-muted">لا يوجد اختبارات مضافة حالياً في المنصة</h5>
                    <p class="text-secondary small">يمكن إنشاء الامتحانات وربطها بالدروس من خلال إعدادات الكورسات.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light text-secondary small text-uppercase">
                            <tr>
                                <th>اسم الاختبار</th>
                                <th>الكورس المرتبط</th>
                                <th>الأسئلة</th>
                                <th>الدرجة الكلية</th>
                                <th>زمن الحل</th>
                                <th>الحد الأدنى للنجاح</th>
                                <th>الحالة</th>
                                <th class="text-end">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($exams as $exam)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $exam->title }}</div>
                                        <small class="text-muted font-monospace d-block">محاولات: {{ $exam->max_attempts }}</small>
                                        @if($exam->isAlwaysAvailable())
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-8 mt-1 d-inline-block">
                                                <i class="fas fa-infinity me-1"></i> متاح طول العمر
                                            </span>
                                        @else
                                            <small class="text-secondary d-block fs-8 mt-1 font-monospace">
                                                <i class="far fa-calendar-alt me-1"></i>
                                                {{ $exam->start_time ? $exam->start_time->format('Y-m-d H:i') : 'من الآن' }} &larr; {{ $exam->end_time ? $exam->end_time->format('Y-m-d H:i') : 'مفتوح' }}
                                            </small>
                                        @endif
                                    </td>
                                    <td>
                                        @if($exam->course)
                                            <a href="{{ route('admin.courses.show', $exam->course) }}" class="fw-semibold text-primary text-decoration-none">
                                                {{ $exam->course->title }}
                                            </a>
                                        @else
                                            <span class="text-muted small">غير مرتبط بكورس</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary">{{ $exam->questions_count }} سؤال</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary bg-opacity-10 text-primary font-monospace">{{ (float)$exam->total_marks }} درجة</span>
                                    </td>
                                    <td class="font-monospace">
                                        {{ $exam->duration_minutes }} دقيقة
                                    </td>
                                    <td>
                                        <span class="badge bg-info bg-opacity-10 text-info font-monospace">{{ $exam->pass_percentage }}%</span>
                                    </td>
                                    <td>
                                        @if($exam->is_published)
                                            <span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-check-circle me-1"></i> منشور</span>
                                        @else
                                            <span class="badge bg-warning bg-opacity-10 text-warning"><i class="fas fa-edit me-1"></i> مسودة</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-2">
                                            <a href="{{ route('admin.courses.exams.index', $exam->course_id) }}" class="btn btn-sm btn-outline-info" title="إدارة بوابات العبور والتقييم">
                                                <i class="fas fa-key"></i> التحكم بالوصول
                                            </a>
                                            <a href="{{ route('admin.exams.edit', $exam) }}" class="btn btn-sm btn-outline-primary" title="تعديل الأسئلة">
                                                <i class="fas fa-edit"></i> تعديل
                                            </a>
                                            <form action="{{ route('admin.exams.destroy', $exam) }}" method="POST" onsubmit="return confirm('هل تريد حذف هذا الامتحان نهائياً؟')" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف">
                                                    <i class="fas fa-trash-alt"></i> حذف
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="d-flex justify-content-center mt-4">
                    {{ $exams->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
