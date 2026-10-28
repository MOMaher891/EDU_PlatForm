@props(['folder', 'isEnrolled', 'paidLessonIds', 'course'])

<div class="student-folder-wrapper mb-2.5" x-data="{ open: false }">
    <div class="student-folder-header d-flex align-items-center justify-content-between p-2.5 p-sm-3 rounded-3 cursor-pointer" 
         :class="{ 'is-open': open }"
         @click="open = !open">
        <div class="d-flex align-items-center gap-2 gap-sm-3 min-w-0 flex-grow-1">
            <div class="folder-icon-box">
                <i class="fas" :class="open ? 'fa-folder-open' : 'fa-folder'"></i>
            </div>
            <div class="min-w-0 flex-grow-1 pe-1">
                <h6 class="folder-title mb-0 text-truncate" title="{{ $folder['title'] }}">{{ $folder['title'] }}</h6>
                @if(isset($folder['price']) && $folder['price'] > 0)
                    <span class="badge bg-primary bg-opacity-10 text-primary small px-2 py-0.5 mt-1 d-inline-block" style="font-size: 0.75rem;">
                        {{ \App\Models\Setting::formatPrice($folder['price']) }}
                    </span>
                @endif
            </div>
        </div>

        <div class="d-flex align-items-center gap-1.5 gap-sm-2 flex-shrink-0 ms-2">
            <span class="folder-badge badge rounded-pill">
                <i class="fas fa-layer-group me-1 opacity-75"></i>
                {{ count($folder['children']) }} عناصر
            </span>
            <div class="folder-chevron-circle">
                <i class="fas fa-chevron-left" 
                   :style="open ? 'transform: rotate(-90deg);' : ''" 
                   style="transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1); font-size: 0.75rem;"></i>
            </div>
        </div>
    </div>

    <div class="folder-children-container" 
         x-show="open" 
         x-transition:enter="transition ease-out duration-250"
         x-transition:enter-start="opacity-0 transform -translate-y-2"
         x-transition:enter-end="opacity-100 transform translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 transform translate-y-0"
         x-transition:leave-end="opacity-0 transform -translate-y-2"
         style="display: none;">
        
        @foreach($folder['children'] as $child)
            @if($child['type'] === 'folder')
                <x-student-folder-node :folder="$child" :isEnrolled="$isEnrolled" :paidLessonIds="$paidLessonIds" :course="$course" />
            @else
                <x-student-lesson-node :lesson="$child" :isEnrolled="$isEnrolled" :paidLessonIds="$paidLessonIds" :course="$course" />
            @endif
        @endforeach
    </div>
</div>
