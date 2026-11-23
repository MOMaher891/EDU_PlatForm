@props(['lesson', 'isEnrolled', 'paidLessonIds', 'course'])

@php
    $isPaid = in_array($lesson['id'], $paidLessonIds ?? []);
    $hasAccess = $isEnrolled || $lesson['is_free'] || $isPaid;
@endphp

<div class="student-lesson-card d-flex justify-content-between align-items-center py-2.5 px-3 mb-2 rounded-3 transition-all"
     data-lesson-id="{{ $lesson['id'] }}"
     data-order="{{ $lesson['order_index'] ?? 0 }}"
     data-type="{{ $lesson['file_type'] ?? 'file' }}"
     data-date="{{ $lesson['created_at_ts'] ?? 0 }}"
     data-title="{{ $lesson['title'] ?? '' }}">
    <div class="d-flex align-items-center gap-2 gap-sm-3 min-w-0 flex-grow-1">
        <div class="lesson-type-squircle">
            @if($lesson['file_type'] == 'video')
                <i class="fas fa-play text-indigo-500"></i>
            @elseif($lesson['file_type'] == 'pdf')
                <i class="fas fa-file-pdf text-rose-500"></i>
            @elseif($lesson['file_type'] == 'image')
                <i class="fas fa-image text-amber-500"></i>
            @elseif($lesson['file_type'] == 'quiz')
                <i class="fas fa-question-circle text-emerald-500"></i>
            @else
                <i class="fas fa-file-alt text-slate-500"></i>
            @endif
        </div>
        <div class="min-w-0 flex-grow-1 pe-1">
            <h6 class="lesson-title-text mb-1 text-truncate" title="{{ $lesson['title'] }}">{{ $lesson['title'] }}</h6>
            <div class="d-flex align-items-center gap-1.5 gap-sm-2 flex-wrap">
                @if($lesson['is_free'])
                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2 py-0.5" style="font-size: 0.72rem;">
                        <i class="fas fa-gift me-1"></i> مجاني
                    </span>
                @elseif($hasAccess)
                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2 py-0.5" style="font-size: 0.72rem;">
                        <i class="fas fa-unlock me-1"></i> متاح للدراسة
                    </span>
                @elseif($isPaid)
                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2 py-0.5" style="font-size: 0.72rem;">
                        <i class="fas fa-check-circle me-1"></i> تم الشراء
                    </span>
                @else
                    <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-2 py-0.5" style="font-size: 0.72rem;">
                        <i class="fas fa-lock me-1"></i> مدفوع
                    </span>
                    @if(isset($lesson['price']) && $lesson['price'] > 0)
                        <span class="text-primary small fw-bold">{{ \App\Models\Setting::formatPrice($lesson['price']) }}</span>
                    @endif
                @endif

                @if($lesson['video_duration'])
                    <small class="text-muted d-inline-flex align-items-center gap-1 ms-1" style="font-size: 0.75rem;">
                        <i class="fas fa-clock fs-7 opacity-75"></i>
                        <span>{{ gmdate('i:s', $lesson['video_duration']) }}</span>
                    </small>
                @endif
            </div>
        </div>
    </div>
    
    <div class="d-flex align-items-center gap-2 ms-2 flex-shrink-0">
        @if($hasAccess)
            <a href="{{ route('student.courses.learn', ['course' => $course->id, 'lesson' => $lesson['id']]) }}"
               class="btn btn-sm btn-outline-primary rounded-pill lesson-action-btn"
               title="مشاهدة الدرس">
                <i class="fas fa-play" style="font-size: 0.7rem;"></i>
                <span class="d-none d-sm-inline ms-1">مشاهدة</span>
            </a>
        @else
            @if(isset($lesson['price']) && $lesson['price'] > 0)
                <div class="form-check m-0 p-0 d-flex align-items-center">
                    <input type="checkbox" 
                           class="form-check-input lesson-select cursor-pointer border-primary m-0" 
                           value="{{ $lesson['id'] }}" 
                           data-price="{{ $lesson['price'] }}"
                           title="تحديد للشراء"
                           style="width: 1.25rem; height: 1.25rem;">
                </div>
            @else
                <span class="text-muted small p-1" title="يتطلب شراء المجلد أو الكورس">
                    <i class="fas fa-lock text-secondary opacity-75"></i>
                </span>
            @endif
        @endif
    </div>
</div>
