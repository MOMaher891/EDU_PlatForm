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

        @php
            $activeGateways = \App\Models\PaymentGateway::where('is_active', true)->orderBy('sort_order', 'asc')->get();
        @endphp

        <!-- Payment Options Card -->
        <div class="card mb-4 border-0 shadow-sm" x-data="{ paymentOption: '{{ $activeGateways->isNotEmpty() ? 'online' : 'manual' }}' }">
            <div class="card-header py-3 bg-light border-bottom">
                <h5 class="card-title mb-0 fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="fas fa-wallet text-indigo-600"></i>
                    طريقة الدفع المفضلة
                </h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @if($activeGateways->isNotEmpty())
                    <div class="col-md-6">
                        <div class="payment-option-card p-3 border rounded-3 cursor-pointer d-flex align-items-start gap-3 transition" 
                             :class="paymentOption === 'online' ? 'border-primary bg-primary bg-opacity-10' : 'bg-white'"
                             @click="paymentOption = 'online'">
                            <input class="form-check-input mt-1" type="radio" name="payment_option" id="option_online" value="online" 
                                   :checked="paymentOption === 'online'" 
                                   @change="paymentOption = 'online'"
                                   style="width: 1.15rem; height: 1.15rem;">
                            <div>
                                <label class="fw-bold text-dark mb-1 cursor-pointer" for="option_online">دفع إلكتروني فوري</label>
                                <p class="text-muted small mb-0">الدفع عبر الفيزا، كارت ميزة، المحافظ الإلكترونية أو PayPal وتفعيل فوري للدروس</p>
                            </div>
                        </div>
                    </div>
                    @endif
                    <div class="{{ $activeGateways->isNotEmpty() ? 'col-md-6' : 'col-12' }}">
                        <div class="payment-option-card p-3 border rounded-3 cursor-pointer d-flex align-items-start gap-3 transition" 
                             :class="paymentOption === 'manual' ? 'border-primary bg-primary bg-opacity-10' : 'bg-white'"
                             @click="paymentOption = 'manual'">
                            <input class="form-check-input mt-1" type="radio" name="payment_option" id="option_manual" value="manual" 
                                   :checked="paymentOption === 'manual'" 
                                   @change="paymentOption = 'manual'"
                                   style="width: 1.15rem; height: 1.15rem;">
                            <div>
                                <label class="fw-bold text-dark mb-1 cursor-pointer" for="option_manual">تحويل بنكي / يدوي</label>
                                <p class="text-muted small mb-0">إرفاق صورة إيصال التحويل (مثل فودافون كاش أو تحويل بنكي) ليقوم المشرف بتفعيل الدروس يدوياً</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Attachment (Only visible for manual) -->
                <div class="mt-4 p-3 border rounded-3 bg-light" x-show="paymentOption === 'manual'" x-transition style="display: none;">
                    <label for="attachment" class="form-label fw-bold text-dark">مرفق الدفع (مطلوب)</label>
                    <input type="file" class="form-control @error('attachment') is-invalid @enderror" id="attachment" name="attachment" ::required="paymentOption === 'manual'">
                    @error('attachment')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text text-muted">يرجى رفع صورة واضحة لإيصال التحويل البنكي أو صورة من تحويل المحفظة الإلكترونية.</div>
                </div>
            </div>
            
            <div class="card-footer bg-light border-top p-3 d-flex justify-content-between align-items-center">
                <div>
                    <label class="form-label text-muted fw-bold mb-0">إجمالي المبلغ:</label>
                    <div class="h4 mb-0 fw-bold text-indigo-600">
                        <span id="totalAmount">0.00</span>
                        <span class="small text-muted">{{ \App\Models\Setting::getCached()->default_currency ?? 'EGP' }}</span>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg px-4" id="submitBtn">
                    <span x-show="paymentOption === 'online'">الانتقال للدفع الإلكتروني</span>
                    <span x-show="paymentOption === 'manual'">إرسال طلب الدفع</span>
                </button>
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


