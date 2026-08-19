@props(['folder'])

<div class="student-pay-folder mb-2" x-data="{ open: true }">
    <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light border cursor-pointer" @click="open = !open">
        <div class="d-flex align-items-center gap-2">
            <span class="transition-transform" :style="open ? 'transform: rotate(-90deg);' : ''" style="transition: transform 0.2s ease;">
                <i class="fas fa-chevron-left text-muted small"></i>
            </span>
            <input class="form-check-input folder-checkbox me-1" 
                   type="checkbox" 
                   @click.stop 
                   @change="let checked = $event.target.checked; $el.closest('.student-pay-folder').querySelector('.folder-children').querySelectorAll('.lesson-checkbox, .folder-checkbox').forEach(cb => { if(cb.checked !== checked) { cb.checked = checked; cb.dispatchEvent(new Event('change')); } })"
                   style="width: 1.15rem; height: 1.15rem; margin-top: 0;">
            <i class="fas fa-folder text-warning"></i>
            <span class="fw-bold text-dark">{{ $folder['title'] }}</span>
        </div>
        <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-2">
            {{ count($folder['children']) }}
        </span>
    </div>

    <div class="folder-children ms-4 ps-2 border-start mt-2" x-show="open" x-transition>
        @foreach($folder['children'] as $child)
            @if($child['type'] === 'folder')
                <x-student-pay-folder-node :folder="$child" />
            @else
                <x-student-pay-lesson-node :lesson="$child" />
            @endif
        @endforeach
    </div>
</div>
