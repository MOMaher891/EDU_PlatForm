@props(['lesson'])

<li class="list-group-item d-flex justify-content-between align-items-center py-2.5 my-1 border rounded shadow-sm bg-white">
    <div class="d-flex align-items-center">
        <input class="form-check-input me-2 lesson-checkbox" 
               type="checkbox" 
               value="{{ $lesson['id'] }}" 
               id="lesson-{{ $lesson['id'] }}" 
               name="lessons[]" 
               data-price="{{ $lesson['price'] ?? 0 }}" 
               {{ in_array($lesson['id'], (array) request()->input('lessons', [])) ? 'checked' : '' }}
               style="width: 1.15rem; height: 1.15rem;">
        
        <label class="form-check-label fw-semibold text-dark ms-2" for="lesson-{{ $lesson['id'] }}">
            @if($lesson['file_type'] === 'video')
                <i class="fas fa-play-circle text-primary me-1"></i>
            @elseif($lesson['file_type'] === 'pdf')
                <i class="fas fa-file-pdf text-danger me-1"></i>
            @else
                <i class="fas fa-file-alt text-secondary me-1"></i>
            @endif
            {{ $lesson['title'] }}
        </label>
    </div>
    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-1.5 fw-bold">
        {{ \App\Models\Setting::formatPrice($lesson['price'] ?? 0) }}
    </span>
</li>
