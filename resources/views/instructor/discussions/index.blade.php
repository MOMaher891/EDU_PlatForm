@extends('layouts.app')

@section('title', 'استفسارات ورسائل الطلاب حول الدروس')

@section('content')
<div class="container-fluid py-4 px-2 px-md-4" style="max-width: 1400px;">
    <!-- Header & Statistics -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1 d-flex align-items-center gap-2">
                <span class="rounded-circle bg-primary bg-opacity-10 text-primary p-2 d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="fas fa-comments fs-5"></i>
                </span>
                <span class="fs-4 fs-md-2">استفسارات وأسئلة الطلاب على الدروس</span>
            </h2>
            <p class="text-muted mb-0 small">متابعة رسائل الطلاب والرد على استفساراتهم في كل درس وجزء من الكورس في الوقت الفعلي</p>
        </div>

        @if($pendingCount > 0)
            <div class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 fs-6 px-3 py-2 rounded-pill d-flex align-items-center gap-2 shadow-sm">
                <span class="spinner-grow spinner-grow-sm text-danger" role="status"></span>
                <span>لديك <strong>{{ $pendingCount }}</strong> استفسار بانتظار ردك</span>
            </div>
        @else
            <div class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-6 px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-check-circle me-1"></i> تم الرد على جميع الاستفسارات
            </div>
        @endif
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: var(--bs-card-bg, #ffffff);">
        <div class="card-body p-3">
            <form action="{{ route('instructor.discussions.index') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-lg-4 col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent text-muted border-end-0">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" 
                               name="search" 
                               value="{{ request('search') }}" 
                               class="form-control border-start-0 ps-0" 
                               placeholder="بحث باسم الطالب أو عنوان الدرس...">
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-6">
                    <select name="course_id" class="form-select rounded-3">
                        <option value="">جميع الكورسات</option>
                        @foreach($courses as $c)
                            <option value="{{ $c->id }}" {{ request('course_id') == $c->id ? 'selected' : '' }}>
                                {{ $c->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-3 col-md-6 col-6">
                    <select name="status" class="form-select rounded-3">
                        <option value="">جميع الحالات</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>بانتظار الرد (غير مجابة)</option>
                        <option value="answered" {{ request('status') === 'answered' ? 'selected' : '' }}>تم الرد عليها</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary rounded-3 flex-grow-1 fw-bold">
                        <i class="fas fa-filter me-1"></i> تصفية
                    </button>
                    @if(request()->hasAny(['search', 'course_id', 'status']))
                        <a href="{{ route('instructor.discussions.index') }}" class="btn btn-outline-secondary rounded-3" title="إلغاء التصفية">
                            <i class="fas fa-undo"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Discussions Container -->
    @if($discussions->count() > 0)
        <!-- Desktop Table View (>= 768px) -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden d-none d-md-block" style="background: var(--bs-card-bg, #ffffff);">
            <div class="table-responsive">
                <table class="table align-middle mb-0 custom-discussions-table" style="min-width: 900px;">
                    <thead>
                        <tr style="border-bottom: 2px solid rgba(99, 102, 241, 0.15); background: rgba(99, 102, 241, 0.04);">
                            <th class="ps-4 py-3 text-secondary text-uppercase" style="font-size: 0.82rem; font-weight: 700;">الطالب (من مين)</th>
                            <th class="py-3 text-secondary text-uppercase" style="font-size: 0.82rem; font-weight: 700;">الكورس والدرس (انهي جزء)</th>
                            <th class="py-3 text-secondary text-uppercase" style="font-size: 0.82rem; font-weight: 700;">آخر رسالة</th>
                            <th class="py-3 text-secondary text-uppercase" style="font-size: 0.82rem; font-weight: 700;">تاريخ آخر نشاط</th>
                            <th class="py-3 text-secondary text-uppercase" style="font-size: 0.82rem; font-weight: 700;">الحالة</th>
                            <th class="text-center pe-4 py-3 text-secondary text-uppercase" style="font-size: 0.82rem; font-weight: 700;">الإجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($discussions as $disc)
                            @php
                                $unread = $disc->unreadMessagesFor(auth()->user());
                                $isPending = $disc->status === 'pending';
                            @endphp
                            <tr class="discussion-row {{ $isPending ? 'is-pending' : '' }}" 
                                style="border-bottom: 1px solid rgba(148, 163, 184, 0.12); transition: background-color 0.2s ease;">
                                <td class="ps-4 py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="https://ui-avatars.com/api/?name={{ urlencode($disc->student->name ?? 'Student') }}&background=6366f1&color=fff&bold=true" 
                                             alt="{{ $disc->student->name ?? '' }}" 
                                             class="rounded-circle shadow-sm"
                                             style="width: 42px; height: 42px; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold text-body" style="font-size: 0.95rem;">{{ $disc->student->name ?? 'طالب غير محدد' }}</div>
                                            <div class="text-muted small" style="font-size: 0.78rem;">{{ $disc->student->email ?? '' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3">
                                    <div class="fw-semibold text-primary mb-1" style="font-size: 0.92rem;">
                                        <i class="fas fa-play-circle me-1 text-primary opacity-75"></i> {{ $disc->lesson->title ?? 'درس محذوف' }}
                                    </div>
                                    <div class="text-muted small" style="font-size: 0.8rem;">
                                        <i class="fas fa-book me-1 opacity-75"></i> {{ $disc->course->title ?? '' }}
                                    </div>
                                </td>
                                <td class="py-3" style="max-width: 300px;">
                                    @if($disc->latestMessage)
                                        <div class="p-2 rounded-3 text-truncate small" 
                                             style="background: rgba(148, 163, 184, 0.08); border: 1px solid rgba(148, 163, 184, 0.1);">
                                            <span class="badge {{ $disc->latestMessage->user_id === $disc->student_id ? 'bg-primary' : 'bg-success' }} bg-opacity-25 text-{{ $disc->latestMessage->user_id === $disc->student_id ? 'primary' : 'success' }} me-1" style="font-size: 0.7rem;">
                                                {{ $disc->latestMessage->user_id === $disc->student_id ? 'الطالب' : 'أنت' }}
                                            </span>
                                            <span class="text-body-secondary">{{ $disc->latestMessage->message }}</span>
                                        </div>
                                    @else
                                        <span class="text-muted small">لا توجد رسائل بعد</span>
                                    @endif
                                </td>
                                <td class="py-3 text-nowrap">
                                    <div class="text-muted small d-flex align-items-center gap-1.5" style="font-size: 0.82rem;">
                                        <i class="far fa-clock opacity-75"></i>
                                        <span>{{ $disc->last_reply_at ? $disc->last_reply_at->diffForHumans() : $disc->created_at->diffForHumans() }}</span>
                                    </div>
                                </td>
                                <td class="py-3 text-nowrap">
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                        @if($isPending)
                                            <span class="badge badge-status-pending px-2.5 py-1.5 rounded-pill" style="font-size: 0.78rem;">
                                                <i class="fas fa-clock me-1"></i> بانتظار ردك
                                            </span>
                                        @else
                                            <span class="badge badge-status-answered px-2.5 py-1.5 rounded-pill" style="font-size: 0.78rem;">
                                                <i class="fas fa-check-circle me-1"></i> تم الرد
                                            </span>
                                        @endif

                                        @if($unread > 0)
                                            <span class="badge bg-danger rounded-pill px-2 py-1 shadow-sm animate-pulse" style="font-size: 0.72rem;">
                                                جديد ({{ $unread }})
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center pe-4 py-3 text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1.5">
                                        <a href="{{ route('instructor.discussions.show', $disc) }}" 
                                           class="btn btn-sm btn-primary rounded-pill px-3 py-1.5 fw-bold shadow-sm d-inline-flex align-items-center gap-1.5"
                                           style="font-size: 0.82rem;">
                                            <i class="fas fa-reply"></i>
                                            <span>فتح الشات والرد</span>
                                        </a>
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1.5 shadow-sm" 
                                                onclick="deleteDiscussion({{ $disc->id }}, '{{ addslashes($disc->student->name ?? 'طالب') }}')" 
                                                title="حذف المحادثة بالكامل">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-3 border-top">
                {{ $discussions->links() }}
            </div>
        </div>

        <!-- Mobile Cards View (< 768px) -->
        <div class="d-md-none d-flex flex-column gap-3">
            @foreach($discussions as $disc)
                @php
                    $unread = $disc->unreadMessagesFor(auth()->user());
                    $isPending = $disc->status === 'pending';
                @endphp
                <div class="card border-0 shadow-sm rounded-4 p-3 discussion-mobile-card {{ $isPending ? 'is-pending' : '' }}" 
                     style="background: var(--bs-card-bg, #ffffff);">
                    <!-- Top Bar: Student + Badges -->
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2.5">
                        <div class="d-flex align-items-center gap-2.5">
                            <img src="https://ui-avatars.com/api/?name={{ urlencode($disc->student->name ?? 'Student') }}&background=6366f1&color=fff&bold=true" 
                                 alt="{{ $disc->student->name ?? '' }}" 
                                 class="rounded-circle shadow-sm flex-shrink-0"
                                 style="width: 44px; height: 44px; object-fit: cover;">
                            <div>
                                <div class="fw-bold text-body" style="font-size: 0.95rem;">{{ $disc->student->name ?? 'طالب غير محدد' }}</div>
                                <div class="text-muted small" style="font-size: 0.76rem;">{{ $disc->student->email ?? '' }}</div>
                            </div>
                        </div>

                        <div class="d-flex flex-column align-items-end gap-1">
                            @if($isPending)
                                <span class="badge badge-status-pending px-2 py-1 rounded-pill" style="font-size: 0.7rem;">
                                    <i class="fas fa-clock me-1"></i> بانتظار ردك
                                </span>
                            @else
                                <span class="badge badge-status-answered px-2 py-1 rounded-pill" style="font-size: 0.7rem;">
                                    <i class="fas fa-check-circle me-1"></i> تم الرد
                                </span>
                            @endif

                            @if($unread > 0)
                                <span class="badge bg-danger rounded-pill px-2 py-0.5 shadow-sm animate-pulse" style="font-size: 0.68rem;">
                                    جديد ({{ $unread }})
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Lesson & Course Details -->
                    <div class="p-2.5 rounded-3 mb-2.5" style="background: rgba(99, 102, 241, 0.05); border: 1px solid rgba(99, 102, 241, 0.1);">
                        <div class="fw-semibold text-primary mb-1" style="font-size: 0.9rem;">
                            <i class="fas fa-play-circle me-1"></i> {{ $disc->lesson->title ?? 'درس محذوف' }}
                        </div>
                        <div class="text-muted small" style="font-size: 0.78rem;">
                            <i class="fas fa-book me-1 opacity-75"></i> {{ $disc->course->title ?? '' }}
                        </div>
                    </div>

                    <!-- Latest Message Preview -->
                    @if($disc->latestMessage)
                        <div class="p-2 rounded-3 mb-3 small" style="background: rgba(148, 163, 184, 0.08); border: 1px solid rgba(148, 163, 184, 0.12);">
                            <span class="badge {{ $disc->latestMessage->user_id === $disc->student_id ? 'bg-primary' : 'bg-success' }} bg-opacity-25 text-{{ $disc->latestMessage->user_id === $disc->student_id ? 'primary' : 'success' }} me-1" style="font-size: 0.68rem;">
                                {{ $disc->latestMessage->user_id === $disc->student_id ? 'الطالب' : 'أنت' }}
                            </span>
                            <span class="text-body-secondary" style="font-size: 0.82rem; line-height: 1.4;">{{ Str::limit($disc->latestMessage->message, 110) }}</span>
                        </div>
                    @endif

                    <!-- Bottom Action + Time -->
                    <div class="d-flex justify-content-between align-items-center pt-2.5 border-top" style="border-color: rgba(148, 163, 184, 0.12) !important;">
                        <div class="text-muted small d-flex align-items-center gap-1" style="font-size: 0.78rem;">
                            <i class="far fa-clock opacity-75"></i>
                            <span>{{ $disc->last_reply_at ? $disc->last_reply_at->diffForHumans() : $disc->created_at->diffForHumans() }}</span>
                        </div>

                        <div class="d-flex align-items-center gap-1.5">
                            <a href="{{ route('instructor.discussions.show', $disc) }}" 
                               class="btn btn-sm btn-primary rounded-pill px-3 py-1.5 fw-bold shadow-sm d-inline-flex align-items-center gap-1.5"
                               style="font-size: 0.82rem;">
                                <i class="fas fa-reply"></i>
                                <span>فتح الشات والرد</span>
                            </a>
                            <button type="button" 
                                    class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1.5 shadow-sm" 
                                    onclick="deleteDiscussion({{ $disc->id }}, '{{ addslashes($disc->student->name ?? 'طالب') }}')" 
                                    title="حذف المحادثة بالكامل">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="mt-2">
                {{ $discussions->links() }}
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm rounded-4 text-center py-5 px-3" style="background: var(--bs-card-bg, #ffffff);">
            <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width: 72px; height: 72px;">
                <i class="fas fa-comments fa-2x text-primary"></i>
            </div>
            <h5 class="fw-bold text-body mb-1">لا توجد استفسارات حالياً</h5>
            <p class="text-muted small mb-0" style="max-width: 450px; margin: 0 auto;">
                عندما يقوم أي طالب بإرسال رسالة أو سؤال حول أي درس في كورساتك، ستظهر هنا فوراً في الوقت الفعلي.
            </p>
        </div>
    @endif
</div>

<style>
    .custom-discussions-table {
        --bs-table-bg: transparent;
        --bs-table-hover-bg: rgba(99, 102, 241, 0.04);
    }
    .discussion-row:hover {
        background-color: rgba(99, 102, 241, 0.04) !important;
    }
    .discussion-row.is-pending {
        border-inline-start: 4px solid #f59e0b !important;
        background-color: rgba(245, 158, 11, 0.03);
    }
    .discussion-mobile-card.is-pending {
        border-inline-start: 4px solid #f59e0b !important;
    }
    [data-bs-theme="dark"] .discussion-row.is-pending {
        background-color: rgba(245, 158, 11, 0.07);
    }
    [data-bs-theme="dark"] .discussion-mobile-card.is-pending {
        background-color: rgba(245, 158, 11, 0.04) !important;
    }
    .animate-pulse {
        animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
    }
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: .7; }
    }
    .badge-status-pending {
        background-color: rgba(245, 158, 11, 0.15) !important;
        color: #78350f !important;
        border: 1px solid rgba(245, 158, 11, 0.35) !important;
        font-weight: 700 !important;
    }
    [data-bs-theme="dark"] .badge-status-pending {
        background-color: rgba(245, 158, 11, 0.22) !important;
        color: #fde047 !important;
        border-color: rgba(245, 158, 11, 0.45) !important;
    }
    .badge-status-answered {
        background-color: rgba(16, 185, 129, 0.15) !important;
        color: #065f46 !important;
        border: 1px solid rgba(16, 185, 129, 0.35) !important;
        font-weight: 700 !important;
    }
    [data-bs-theme="dark"] .badge-status-answered {
        background-color: rgba(16, 185, 129, 0.22) !important;
        color: #86efac !important;
        border-color: rgba(16, 185, 129, 0.45) !important;
    }
</style>

@push('scripts')
<script>
function deleteDiscussion(discussionId, studentName) {
    if (!confirm(`هل أنت متأكد من حذف محادثة الطالب "${studentName}" نهائياً؟\nسيتم حذف جميع الرسائل والملفات المرفقة بها نهائياً من النظام.`)) {
        return;
    }

    fetch(`/instructor/discussions/${discussionId}`, {
        method: 'DELETE',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            alert(data.message || 'حدث خطأ أثناء محاولة حذف المحادثة.');
        }
    })
    .catch(err => {
        console.error('Delete discussion error:', err);
        alert('حدث خطأ أثناء محاولة حذف المحادثة.');
    });
}
</script>
@endpush
@endsection
