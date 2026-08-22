@extends('layouts.app')

@section('title', 'تفاصيل الكورس - ' . $course->title)

@section('content')
<div class="instructor-course-show-page">
    <!-- Page Header -->
    <div class="page-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item">
                                <a href="{{ route('instructor.dashboard') }}">
                                    <i class="fas fa-home"></i>
                                    الرئيسية
                                </a>
                            </li>
                            <li class="breadcrumb-item">
                                <a href="{{ route('instructor.courses.index') }}">
                                    <i class="fas fa-book"></i>
                                    الكورسات
                                </a>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">
                                تفاصيل الكورس
                            </li>
                        </ol>
                    </nav>
                    <h1 class="page-title">
                        <i class="fas fa-book me-3"></i>
                        تفاصيل الكورس
                    </h1>
                </div>
                <div class="col-md-6 text-end">
                    <div class="header-actions d-flex align-items-center justify-content-md-end justify-content-center gap-2">
                        <a href="{{ route('instructor.courses.index') }}" class="btn btn-outline-light">
                            <i class="fas fa-arrow-right me-1"></i>
                            العودة للقائمة
                        </a>
                        <div class="dropdown">
                            <button class="btn btn-light dropdown-toggle fw-semibold" type="button" id="courseActionsDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-cog me-1"></i>
                                خيارات الإدارة
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg text-start" aria-labelledby="courseActionsDropdown" style="font-family: 'Cairo', sans-serif;">
                                <li>
                                    <a class="dropdown-item py-2 text-start" href="{{ route('instructor.courses.edit', $course) }}">
                                        <i class="fas fa-edit me-2 text-primary"></i>
                                        تعديل بيانات الكورس
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2 text-start" href="{{ route('instructor.courses.exams.index', $course) }}">
                                        <i class="fas fa-file-signature me-2 text-warning"></i>
                                        الامتحانات وبوابات العبور
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <!-- Course Explorer & Details -->
            <div class="col-lg-8">
                <!-- Course Header -->
                <div class="card border-0 shadow-sm mb-4" data-aos="fade-up">
                    <div class="card-body p-0">
                        <div class="course-header">
                            <div class="course-thumbnail">
                                <img src="{{ $course->thumbnail_url }}"
                                     alt="{{ $course->title }}" class="w-100">
                            </div>
                            <div class="course-info p-4">
                                <div class="course-meta mb-3">
                                    <span class="badge bg-info me-2">{{ $course->category->name }}</span>
                                    <span class="badge bg-secondary me-2">{{ $course->level }}</span>
                                    @if($course->is_featured)
                                        <span class="badge bg-warning">مميز</span>
                                    @endif
                                </div>
                                <h2 class="course-title mb-3">{{ $course->title }}</h2>
                                <p class="course-description text-muted mb-0">{{ $course->short_description }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Course Contents Folder Tree -->
                <div class="card border-0 shadow-sm mb-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-folder-open me-2 text-primary"></i>
                            مستكشف ملفات ومحتوى الكورس
                        </h5>
                    </div>
                    <div class="card-body">
                        <!-- Embed the new File Explorer component -->
                        <x-file-explorer :course="$course" />
                    </div>
                </div>

                <!-- Course Description -->
                <div class="card border-0 shadow-sm mb-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-file-text me-2"></i>
                            الوصف التفصيلي
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="course-description-content">
                            {!! nl2br(e($course->description)) !!}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Course Info Card -->
                <div class="card border-0 shadow-sm mb-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-header bg-white">
                        <h6 class="card-title mb-0">
                            <i class="fas fa-info-circle me-2"></i>
                            معلومات الكورس
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="course-info-list">
                            <div class="info-item mb-3">
                                <div class="info-label">المدرب:</div>
                                <div class="info-value">
                                    <div class="d-flex align-items-center">
                                        <img src="https://ui-avatars.com/api/?name={{ urlencode($course->instructor->name) }}&background=6366f1&color=fff&size=32"
                                             alt="{{ $course->instructor->name }}" class="rounded-circle me-2">
                                        <span>{{ $course->instructor->name }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="info-item mb-3">
                                <div class="info-label">التصنيف:</div>
                                <div class="info-value">
                                    <span class="badge bg-info">{{ $course->category->name }}</span>
                                </div>
                            </div>
                            <div class="info-item mb-3">
                                <div class="info-label">المستوى:</div>
                                <div class="info-value">
                                    <span class="badge bg-secondary">{{ $course->level }}</span>
                                </div>
                            </div>
                            <div class="info-item mb-3">
                                <div class="info-label">المدة:</div>
                                <div class="info-value">{{ $course->duration_hours }} ساعة</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pricing -->
                <div class="card border-0 shadow-sm mb-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-header bg-white">
                        <h6 class="card-title mb-0">
                            <i class="fas fa-dollar-sign me-2"></i>
                            التسعير
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="pricing-info">
                            @if($course->discount_price)
                                <div class="original-price text-decoration-line-through text-muted">
                                    {{ \App\Models\Setting::formatPrice($course->price) }}
                                </div>
                                <div class="discount-price text-success fw-bold fs-4">
                                    {{ \App\Models\Setting::formatPrice($course->discount_price) }}
                                </div>
                                <div class="discount-badge">
                                    <span class="badge bg-danger">{{ $course->getDiscountPercentage() }}% خصم</span>
                                </div>
                            @else
                                <div class="price fw-bold fs-4">
                                    {{ \App\Models\Setting::formatPrice($course->price) }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Status -->
                <div class="card border-0 shadow-sm mb-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="card-header bg-white">
                        <h6 class="card-title mb-0">
                            <i class="fas fa-toggle-on me-2"></i>
                            حالة الكورس
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="status-info">
                            <div class="status-item mb-2">
                                <span class="status-label">النشر:</span>
                                @if($course->is_published)
                                    <span class="badge bg-success">منشور</span>
                                @else
                                    <span class="badge bg-warning">مسودة</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.page-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 2rem 0;
    margin-bottom: 2rem;
}

.page-title {
    font-size: 2rem;
    font-weight: 700;
    margin: 0;
}

.breadcrumb {
    background: transparent;
    padding: 0;
    margin-bottom: 1rem;
}

.breadcrumb-item a {
    color: rgba(255, 255, 255, 0.8);
    text-decoration: none;
}

.breadcrumb-item.active {
    color: white;
}

.course-thumbnail img {
    height: 220px;
    object-fit: cover;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
    border-bottom: 1px solid #f1f3f4;
}

.info-item:last-child {
    border-bottom: none;
}

.info-label {
    font-weight: 600;
}

.pricing-info {
    text-align: center;
}

.original-price {
    font-size: 1.1rem;
}

.discount-price {
    font-size: 1.5rem;
}

.status-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.status-label {
    font-weight: 600;
}
</style>
@endsection
