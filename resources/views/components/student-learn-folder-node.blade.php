@props(['folder', 'currentLesson', 'lessonProgress', 'course'])

@php
    // Check if this folder contains the currently active lesson
    $hasActiveLesson = false;
    $checkActive = function($nodes, $activeId) use (&$checkActive, &$hasActiveLesson) {
        foreach($nodes as $node) {
            if ($node['type'] === 'file' && $node['id'] == $activeId) {
                $hasActiveLesson = true;
                return;
            }
            if ($node['type'] === 'folder' && !empty($node['children'])) {
                $checkActive($node['children'], $activeId);
            }
        }
    };
    if (isset($currentLesson->id)) {
        $checkActive($folder['children'], $currentLesson->id);
    }
@endphp

<div class="sidebar-folder-item" x-data="{ open: {{ $hasActiveLesson ? 'true' : 'false' }} }">
    <div class="sidebar-folder-header d-flex align-items-center justify-content-between p-2 rounded cursor-pointer transition-all"
         @click="open = !open"
         :class="open ? 'bg-light bg-opacity-25' : ''"
         style="user-select: none;">
        <div class="d-flex align-items-center gap-2">
            <span class="transition-transform" :style="open ? 'transform: rotate(-90deg);' : ''" style="transition: transform 0.2s ease;">
                <i class="fas fa-chevron-left text-muted fs-7"></i>
            </span>
            <i class="fas fa-folder text-warning"></i>
            <span class="fw-bold text-white-50 text-truncate" style="max-width: 170px;">{{ $folder['title'] }}</span>
        </div>
        <span class="badge bg-secondary bg-opacity-25 text-white-50 rounded-pill small">
            {{ count($folder['children']) }}
        </span>
    </div>

    <div class="sidebar-folder-children ms-3 ps-2 border-start border-secondary border-opacity-25" 
         x-show="open" 
         x-transition>
        @foreach($folder['children'] as $child)
            @if($child['type'] === 'folder')
                <x-student-learn-folder-node :folder="$child" :currentLesson="$currentLesson" :lessonProgress="$lessonProgress" :course="$course" />
            @else
                <x-student-learn-lesson-node :lesson="$child" :currentLesson="$currentLesson" :lessonProgress="$lessonProgress" :course="$course" />
            @endif
        @endforeach
    </div>
</div>
