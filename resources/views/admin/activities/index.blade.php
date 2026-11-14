@extends('layouts.app')

@section('title', 'سجل الأنشطة')

@section('content')
<div class="container py-4">
    <!-- Header Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                    <i class="fas fa-history fa-lg"></i>
                </div>
                <div>
                    <h5 class="mb-1 fw-bold">سجل الأنشطة</h5>
                    <p class="text-muted small mb-0">
                        متابعة أحدث الحركات والأنشطة داخل المنصة 
                        <span class="badge bg-secondary bg-opacity-25 text-secondary rounded-pill ms-2">إجمالي {{ $activities->total() }}</span>
                    </p>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                @if($activities->total() > 0)
                <button type="button" class="btn btn-outline-danger btn-sm d-flex align-items-center gap-2 px-3 py-2 rounded-pill fw-semibold" data-bs-toggle="modal" data-bs-target="#clearActivitiesModal">
                    <i class="fas fa-trash-alt"></i>
                    <span>مسح جميع الأنشطة</span>
                </button>
                @endif
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-2 px-3 py-2 rounded-pill">
                    <i class="fas fa-arrow-right"></i>
                    <span>عودة للوحة التحكم</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">الوقت</th>
                            <th>المستخدم</th>
                            <th>النوع</th>
                            <th>الوصف</th>
                            <th>الكورس / الدرس</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($activities as $activity)
                            <tr>
                                <td class="ps-4 text-nowrap">
                                    <div class="fw-semibold text-body" title="{{ $activity->created_at }}">
                                        {{ $activity->created_at->diffForHumans() }}
                                    </div>
                                    <small class="text-muted">{{ $activity->created_at->format('Y-m-d H:i') }}</small>
                                </td>
                                <td>
                                    @if($activity->user)
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 32px; height: 32px; font-size: 0.8rem;">
                                                {{ mb_substr($activity->user->name, 0, 1) }}
                                            </div>
                                            <div>
                                                <div class="fw-bold">{{ $activity->user->name }}</div>
                                                <small class="text-muted">{{ $activity->user->email }}</small>
                                            </div>
                                        </div>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-25 text-secondary">النظام</span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $typeClass = 'bg-secondary bg-opacity-10 text-secondary';
                                        if (str_contains($activity->type, 'complete')) {
                                            $typeClass = 'bg-success bg-opacity-10 text-success border border-success border-opacity-25';
                                        } elseif (str_contains($activity->type, 'course')) {
                                            $typeClass = 'bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25';
                                        } elseif (str_contains($activity->type, 'payment') || str_contains($activity->type, 'invoice')) {
                                            $typeClass = 'bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25';
                                        } elseif (str_contains($activity->type, 'exam') || str_contains($activity->type, 'quiz')) {
                                            $typeClass = 'bg-info bg-opacity-10 text-info border border-info border-opacity-25';
                                        }
                                    @endphp
                                    <span class="badge {{ $typeClass }} px-2 py-1 rounded-pill small">
                                        {{ $activity->type }}
                                    </span>
                                </td>
                                <td>
                                    <span class="text-break">{{ $activity->description }}</span>
                                </td>
                                <td>
                                    @if($activity->course)
                                        <div class="d-flex align-items-center gap-1 text-primary">
                                            <i class="fas fa-graduation-cap small"></i>
                                            <span class="small fw-semibold">{{ $activity->course->title }}</span>
                                        </div>
                                    @endif
                                    @if($activity->lesson)
                                        <div class="d-flex align-items-center gap-1 text-muted">
                                            <i class="fas fa-play-circle small"></i>
                                            <span class="small">{{ $activity->lesson->title }}</span>
                                        </div>
                                    @endif
                                    @if(!$activity->course && !$activity->lesson)
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="py-4">
                                        <i class="fas fa-clipboard-list fa-3x text-muted mb-3 opacity-50"></i>
                                        <h6 class="text-muted">لا توجد أنشطة مسجلة حالياً</h6>
                                        <p class="text-muted small mb-0">عند قيام الطلاب أو المدرسين بأي نشاط في المنصة، سيظهر السجل هنا.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($activities->hasPages())
            <div class="p-3 border-top d-flex justify-content-center">
                {{ $activities->links() }}
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal تأكيد مسح جميع الأنشطة -->
<div class="modal fade" id="clearActivitiesModal" tabindex="-1" aria-labelledby="clearActivitiesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-4 pt-0">
                <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px;">
                    <i class="fas fa-exclamation-triangle fa-2x"></i>
                </div>
                <h5 class="modal-title fw-bold mb-2" id="clearActivitiesModalLabel">تأكيد مسح جميع الأنشطة</h5>
                <p class="text-muted mb-4">
                    هل أنت متأكد من رغبتك في حذف جميع سجلات الأنشطة نهائياً؟
                    <br>
                    <strong class="text-danger">تحذير:</strong> هذا الإجراء سيقوم بحذف كافة السجلات الحالية ولا يمكن التراجع عنه.
                </p>

                <form action="{{ route('admin.activities.clear') }}" method="POST" class="d-inline">
                    @csrf
                    @method('DELETE')
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-outline-secondary px-4 rounded-pill" data-bs-dismiss="modal">
                            إلغاء
                        </button>
                        <button type="submit" class="btn btn-danger px-4 rounded-pill d-inline-flex align-items-center gap-2">
                            <i class="fas fa-trash-alt"></i>
                            <span>نعم، امسح الكل</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection


