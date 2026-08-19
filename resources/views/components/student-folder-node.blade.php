@props(['folder', 'isEnrolled', 'paidLessonIds', 'course'])

<div class="student-folder-node mb-2" x-data="{ open: false }">
    <div class="d-flex align-items-center justify-content-between p-2.5 rounded-3 hover-bg cursor-pointer bg-light bg-opacity-50 transition-all border border-light" 
         @click="open = !open" 
         style="transition: all 0.2s ease;">
        <div class="d-flex align-items-center gap-2">
            <span class="d-inline-block transition-transform" :style="open ? 'transform: rotate(-90deg);' : ''" style="transition: transform 0.2s ease;">
                <i class="fas fa-chevron-left text-muted fs-7"></i>
            </span>
            <i class="fas fa-folder fa-lg text-warning"></i>
            <span class="fw-bold text-dark fs-6">{{ $folder['title'] }}</span>
        </div>
        <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-2.5 py-1">
            {{ count($folder['children']) }} عناصر
        </span>
    </div>

    <div class="folder-children-list ms-4 ps-2 border-start border-light-subtle mt-2" 
         x-show="open" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 transform -translate-y-2"
         x-transition:enter-end="opacity-100 transform translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 transform translate-y-0"
         x-transition:leave-end="opacity-0 transform -translate-y-2">
        
        @foreach($folder['children'] as $child)
            @if($child['type'] === 'folder')
                <x-student-folder-node :folder="$child" :isEnrolled="$isEnrolled" :paidLessonIds="$paidLessonIds" :course="$course" />
            @else
                <x-student-lesson-node :lesson="$child" :isEnrolled="$isEnrolled" :paidLessonIds="$paidLessonIds" :course="$course" />
            @endif
        @endforeach
    </div>
</div>
