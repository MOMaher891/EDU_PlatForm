@extends('layouts.app')

@section('title', 'اختيار دروس للدفع - ' . $course->title)

@section('content')
<div class="container py-4">
    <h2 class="mb-4">اختيار دروس من الكورس: {{ $course->title }}</h2>

    <form action="{{ route('student.courses.lessons.pay.store', $course) }}" method="POST" enctype="multipart/form-data" id="lessonPaymentForm">
        @csrf

        <div class="student-curriculum-pay-tree mb-4">
            @foreach($treeData as $node)
                @if($node['type'] === 'folder')
                    <x-student-pay-folder-node :folder="$node" />
                @else
                    <x-student-pay-lesson-node :lesson="$node" />
                @endif
            @endforeach

            @if(count($treeData) === 0)
                <div class="text-center py-5 text-muted border rounded bg-white shadow-sm">
                    <i class="fas fa-folder-open fa-3x mb-3 opacity-50 text-secondary"></i>
                    <h6 class="fw-bold text-dark">لا توجد دروس إضافية متاحة للشراء حالياً في هذا الكورس.</h6>
                </div>
            @endif
        </div>

        <div class="card mt-4">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <label class="form-label">إجمالي المبلغ</label>
                    <div class="h4 mb-0" id="totalAmount">0.00</div>
                </div>
                <div class="ms-3 flex-grow-1">
                    <label for="attachment" class="form-label">مرفق الدفع (مطلوب)</label>
                    <input type="file" class="form-control @error('attachment') is-invalid @enderror" id="attachment" name="attachment" required>
                    @error('attachment')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <button type="submit" class="btn btn-primary ms-3">إرسال طلب الدفع</button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('.lesson-checkbox');
    const totalEl = document.getElementById('totalAmount');

    function updateTotal() {
        let total = 0;
        checkboxes.forEach(cb => {
            if (cb.checked) {
                total += parseFloat(cb.getAttribute('data-price') || '0');
            }
        });
        totalEl.textContent = total.toFixed(2);
    }

    checkboxes.forEach(cb => cb.addEventListener('change', updateTotal));
    // Initialize total based on preselected lessons from query
    updateTotal();
});
</script>
@endsection


