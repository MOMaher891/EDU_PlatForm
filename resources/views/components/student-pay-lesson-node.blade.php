@props(['lesson'])

<li class="list-group-item d-flex justify-content-between align-items-center py-2.5 px-3 my-1.5 border rounded shadow-sm bg-white transition-all">
    <div class="d-flex align-items-center">
        @if(isset($lesson['price']) && $lesson['price'] > 0)
            <input class="form-check-input me-2 lesson-checkbox" 
                   type="checkbox" 
                   value="{{ $lesson['id'] }}" 
                   id="lesson-{{ $lesson['id'] }}" 
                   name="lessons[]" 
                   data-price="{{ $lesson['price'] }}" 
                   {{ in_array($lesson['id'], (array) request()->input('lessons', [])) ? 'checked' : '' }}
                   style="width: 1.15rem; height: 1.15rem;">
        @else
            <i class="fas fa-lock text-secondary opacity-75 me-2" style="font-size: 0.9rem;" title="يتطلب شراء المجلد بالكامل"></i>
        @endif
        
        <label class="form-check-label fw-semibold text-dark ms-2" @if(isset($lesson['price']) && $lesson['price'] > 0) for="lesson-{{ $lesson['id'] }}" @endif>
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
        @if(isset($lesson['price']) && $lesson['price'] > 0)
            {{ \App\Models\Setting::formatPrice($lesson['price']) }}
        @else
            مشمول في المجلد
        @endif
    </span>
</li>
