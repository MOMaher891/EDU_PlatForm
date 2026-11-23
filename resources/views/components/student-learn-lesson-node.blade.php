@props(['lesson', 'currentLesson', 'lessonProgress', 'course'])

@php
    $isActive = $currentLesson && $currentLesson->id == $lesson['id'];
    $isCompleted = isset($lessonProgress[$lesson['id']]) && $lessonProgress[$lesson['id']];
    $isLocked = !empty($lesson['is_locked']);
@endphp

@if($isLocked)
    <div class="lesson-item locked text-decoration-none d-flex align-items-center justify-content-between p-2 mb-1 rounded opacity-50 cursor-not-allowed"
         data-lesson-id="{{ $lesson['id'] }}"
         data-order="{{ $lesson['order_index'] ?? 0 }}"
         data-type="{{ $lesson['file_type'] ?? 'file' }}"
         data-date="{{ $lesson['created_at_ts'] ?? 0 }}"
         data-title="{{ $lesson['title'] ?? '' }}"
         data-completed="0"
         style="user-select: none; background-color: rgba(255, 255, 255, 0.02);"
         title="هذا الدرس مغلق. يجب اجتياز اختبار: {{ $lesson['prerequisite_exam_title'] }} بنسبة {{ $lesson['required_pass_percentage'] }}%">
        <div class="d-flex align-items-center gap-2 text-truncate">
            <div class="lesson-play-btn d-flex align-items-center justify-content-center text-muted">
                <i class="fas fa-lock text-secondary"></i>
            </div>
            <span class="lesson-title text-truncate text-muted small" style="text-decoration: line-through;">{{ $lesson['title'] }}</span>
        </div>
        <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill fs-8 fw-semibold" style="font-size: 0.65rem;">مغلق</span>
    </div>
@else
    <a href="{{ route('student.courses.learn', ['course' => $course, 'lesson' => $lesson['id']]) }}"
       class="lesson-item {{ $isActive ? 'active' : '' }} {{ $isCompleted ? 'completed' : '' }} text-decoration-none d-flex align-items-center justify-content-between p-2 mb-1 rounded transition-all"
       data-lesson-id="{{ $lesson['id'] }}"
       data-order="{{ $lesson['order_index'] ?? 0 }}"
       data-type="{{ $lesson['file_type'] ?? 'file' }}"
       data-date="{{ $lesson['created_at_ts'] ?? 0 }}"
       data-title="{{ $lesson['title'] ?? '' }}"
       data-completed="{{ $isCompleted ? '1' : '0' }}"
       style="transition: all 0.2s ease;">
        
        <div class="d-flex align-items-center gap-2 text-truncate">
            <!-- Play / Completed Icon -->
            <div class="lesson-play-btn d-flex align-items-center justify-content-center">
                @if($isCompleted)
                    <i class="fas fa-check-circle text-success"></i>
                @else
                    @if($lesson['file_type'] === 'video')
                        <i class="fas fa-play-circle text-primary"></i>
                    @elseif($lesson['file_type'] === 'pdf')
                        <i class="fas fa-file-pdf text-danger"></i>
                    @elseif($lesson['file_type'] === 'image')
                        <i class="fas fa-image text-warning"></i>
                    @elseif($lesson['file_type'] === 'quiz')
                        <i class="fas fa-question-circle text-success"></i>
                    @else
                        <i class="fas fa-file-alt text-info"></i>
                    @endif
                @endif
            </div>

            <!-- Title -->
            <span class="lesson-title text-truncate small">{{ $lesson['title'] }}</span>
        </div>

        <!-- Duration / Meta -->
        <div class="d-flex align-items-center gap-1 flex-shrink-0">
            @if(!empty($lesson['video_duration']) && ($lesson['file_type'] ?? '') === 'video')
                <span class="badge bg-secondary bg-opacity-25 text-muted rounded-pill fs-7 font-monospace">
                    {{ gmdate('i:s', $lesson['video_duration']) }}
                </span>
            @elseif(($lesson['file_type'] ?? '') === 'pdf')
                <span class="badge bg-danger bg-opacity-15 text-danger rounded-pill" style="font-size: 0.65rem;">PDF</span>
            @elseif(($lesson['file_type'] ?? '') === 'quiz')
                <span class="badge bg-success bg-opacity-15 text-success rounded-pill" style="font-size: 0.65rem;">اختبار</span>
            @endif
        </div>
    </a>
@endif
