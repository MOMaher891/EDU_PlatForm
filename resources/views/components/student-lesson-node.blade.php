@props(['lesson', 'isEnrolled', 'paidLessonIds', 'course'])

@php
    $isPaid = in_array($lesson['id'], $paidLessonIds ?? []);
    $hasAccess = $isEnrolled || $lesson['is_free'] || $isPaid;
@endphp

<div class="student-lesson-item d-flex justify-content-between align-items-center py-3 px-3 mb-2 rounded-3 border border-light-subtle bg-white shadow-sm transition-all hover-shadow" 
     style="transition: all 0.25s ease;">
    <div class="d-flex align-items-center gap-3">
        <div class="lesson-type-icon d-flex align-items-center justify-content-center rounded-circle" 
             style="width: 40px; height: 40px; background-color: rgba(99, 102, 241, 0.08);">
            @if($lesson['file_type'] == 'video')
                <i class="fas fa-play text-primary"></i>
            @elseif($lesson['file_type'] == 'pdf')
                <i class="fas fa-file-pdf text-danger"></i>
            @elseif($lesson['file_type'] == 'image')
                <i class="fas fa-image text-warning"></i>
            @elseif($lesson['file_type'] == 'quiz')
                <i class="fas fa-question-circle text-success"></i>
            @else
                <i class="fas fa-file-alt text-secondary"></i>
            @endif
        </div>
        <div>
            <h6 class="mb-1 text-dark fw-bold fs-6">{{ $lesson['title'] }}</h6>
            <div class="d-flex align-items-center gap-2">
                @if($lesson['is_free'])
                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill">مجاني</span>
                @elseif($hasAccess)
                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill">متاح للتعلم</span>
                @elseif($isPaid)
                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill">تم الشراء</span>
                @else
                    <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill">مدفوع</span>
                    @if(isset($lesson['price']) && $lesson['price'] > 0)
                        <span class="text-primary small fw-bold">{{ \App\Models\Setting::formatPrice($lesson['price']) }}</span>
                    @endif
                @endif
            </div>
        </div>
    </div>
    
    <div class="d-flex align-items-center gap-3">
        @if($lesson['video_duration'])
            <small class="text-muted d-flex align-items-center gap-1">
                <i class="fas fa-clock fs-7"></i>
                <span>{{ gmdate('i:s', $lesson['video_duration']) }}</span>
            </small>
        @endif
        
        @if($hasAccess)
            <a href="{{ route('student.courses.learn', ['course' => $course->id, 'lesson' => $lesson['id']]) }}"
               class="btn btn-sm btn-outline-primary px-3 rounded-pill">
                <i class="fas fa-play me-1 small"></i>
                <span>مشاهدة</span>
            </a>
        @else
            @if(isset($lesson['price']) && $lesson['price'] > 0)
                <div class="form-check">
                    <input type="checkbox" 
                           class="form-check-input lesson-select cursor-pointer border-primary" 
                           value="{{ $lesson['id'] }}" 
                           data-price="{{ $lesson['price'] }}"
                           style="width: 1.2rem; height: 1.2rem;">
                </div>
            @else
                <span class="text-muted small" title="يتطلب شراء المجلد بالكامل">
                    <i class="fas fa-lock text-secondary opacity-75"></i>
                </span>
            @endif
        @endif
    </div>
</div>

<style>
.hover-shadow:hover {
    box-shadow: 0 4px 12px rgba(99, 102, 241, 0.08) !important;
    transform: translateY(-1px);
    border-color: rgba(99, 102, 241, 0.25) !important;
}
</style>
