@props(['lesson', 'currentLesson', 'lessonProgress', 'course'])

@php
    $isActive = $currentLesson && $currentLesson->id == $lesson['id'];
    $isCompleted = isset($lessonProgress[$lesson['id']]) && $lessonProgress[$lesson['id']];
@endphp

<a href="{{ route('student.courses.learn', ['course' => $course, 'lesson' => $lesson['id']]) }}"
   class="lesson-item {{ $isActive ? 'active' : '' }} {{ $isCompleted ? 'completed' : '' }} text-decoration-none d-flex align-items-center justify-content-between p-2 mb-1 rounded transition-all"
   data-lesson-id="{{ $lesson['id'] }}"
   style="transition: all 0.2s ease;">
    
    <div class="d-flex align-items-center gap-2 text-truncate">
        <!-- Play / Completed Icon -->
        <div class="lesson-play-btn d-flex align-items-center justify-content-center">
            @if($isCompleted)
                <i class="fas fa-check-circle text-success"></i>
            @else
                @if($lesson['file_type'] === 'video')
                    <i class="fas fa-play-circle"></i>
                @elseif($lesson['file_type'] === 'pdf')
                    <i class="fas fa-file-pdf text-danger"></i>
                @elseif($lesson['file_type'] === 'image')
                    <i class="fas fa-image text-warning"></i>
                @elseif($lesson['file_type'] === 'quiz')
                    <i class="fas fa-question-circle text-success"></i>
                @else
                    <i class="fas fa-file-alt"></i>
                @endif
            @endif
        </div>

        <!-- Title -->
        <span class="lesson-title text-truncate text-white-50 small">{{ $lesson['title'] }}</span>
    </div>

    <!-- Duration / Meta -->
    @if(!empty($lesson['video_duration']))
        <span class="badge bg-secondary bg-opacity-25 text-white-50 rounded-pill fs-7 font-monospace">
            {{ gmdate('i:s', $lesson['video_duration']) }}
        </span>
    @endif
</a>
