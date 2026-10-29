@extends('layouts.app')

@section('title', 'مبيعات الكورسات والدروس (التحويل البنكي) - المدرس')

@section('content')
<div class="container py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="mb-1">طلبات الدفع والتحويل البنكي لكورساتي</h2>
            <p class="text-muted mb-0">مراجعة إيصالات التحويل البنكي والموافقة عليها لتفعيل الكورسات والدروس للطلاب.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>الطالب</th>
                        <th>الكورس</th>
                        <th>نوع الشراء</th>
                        <th>المحتوى المختار</th>
                        <th>المبلغ</th>
                        <th>الحالة</th>
                        <th>التاريخ</th>
                        <th class="text-center">إجراء</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr>
                            <td class="fw-bold">#{{ $payment->id }}</td>
                            <td>
                                <div class="fw-bold">{{ $payment->student->name ?? '-' }}</div>
                                <small class="text-muted">{{ $payment->student->email ?? '-' }}</small>
                            </td>
                            <td>{{ $payment->course->title ?? '-' }}</td>
                            <td>
                                @if($payment->is_full_course)
                                    <span class="badge bg-primary">الكورس كاملاً</span>
                                @else
                                    <span class="badge bg-secondary">دروس محددة</span>
                                @endif
                            </td>
                            <td style="max-width: 250px;">
                                @if($payment->is_full_course)
                                    <span class="text-muted small">وصول شامل لكل محتويات الكورس</span>
                                @else
                                    <span class="text-truncate d-block small" title="{{ $payment->lessons_names }}">{{ $payment->lessons_names }}</span>
                                @endif
                            </td>
                            <td class="fw-bold text-success">{{ number_format($payment->total_cost, 2) }}</td>
                            <td>
                                @php $status = (int) $payment->status; @endphp
                                <span class="badge {{ $status === 0 ? 'bg-warning text-dark' : ($status === 1 ? 'bg-success' : 'bg-danger') }}">
                                    {{ $status === 0 ? 'قيد المراجعة' : ($status === 1 ? 'مقبول' : 'مرفوض') }}
                                </span>
                            </td>
                            <td class="small text-muted">{{ $payment->created_at->format('Y-m-d H:i') }}</td>
                            <td class="text-center">
                                <a href="{{ route('instructor.lesson-payments.show', $payment) }}" class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye me-1"></i> فحص واعتماد
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fas fa-receipt fa-3x mb-3 text-secondary opacity-50 d-block"></i>
                                لا توجد طلبات دفع حالياً
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($payments->hasPages())
        <div class="card-footer bg-white border-top">
            {{ $payments->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
