@props(['folder'])

<div class="student-pay-folder mb-2" x-data="{ open: false }">
    <div class="d-flex align-items-center justify-content-between py-2.5 px-3 rounded bg-light border cursor-pointer transition-all" @click="open = !open">
        <div class="d-flex align-items-center gap-2">
            <span class="transition-transform" :style="open ? 'transform: rotate(-90deg);' : ''" style="transition: transform 0.2s ease;">
                <i class="fas fa-chevron-left text-muted small"></i>
            </span>
            <input class="form-check-input folder-checkbox me-1" 
                   type="checkbox" 
                   @click.stop 
                   @if(isset($folder['price']) && $folder['price'] > 0)
                       name="folders[]"
                       value="{{ $folder['id'] }}"
                       data-price="{{ $folder['price'] }}"
                   @endif
                   style="width: 1.15rem; height: 1.15rem; margin-top: 0;">
            <i class="fas fa-folder text-warning"></i>
            <span class="fw-bold text-dark">{{ $folder['title'] }}</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if(isset($folder['price']) && $folder['price'] > 0)
                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-1 fw-bold">
                    {{ \App\Models\Setting::formatPrice($folder['price']) }}
                </span>
            @endif
            <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-2">
                {{ count($folder['children']) }}
            </span>
        </div>
    </div>

    <div class="folder-children ms-4 ps-3 border-start mt-2" x-show="open" x-transition>
        @foreach($folder['children'] as $child)
            @if($child['type'] === 'folder')
                <x-student-pay-folder-node :folder="$child" />
            @else
                <x-student-pay-lesson-node :lesson="$child" />
            @endif
        @endforeach
    </div>
</div>
