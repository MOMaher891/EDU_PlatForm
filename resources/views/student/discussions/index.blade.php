@extends('layouts.app')

@section('title', 'استفساراتي ومحادثاتي مع المدرسين')

@section('content')
<div class="container py-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">
                <i class="fas fa-comments text-primary me-2"></i> استفساراتي ومحادثاتي مع المدرسين
            </h2>
            <p class="text-muted mb-0">تابع كل الأسئلة والمناقشات التي طرحتها على المدرسين حول الدروس</p>
        </div>
        <div>
            <a href="{{ route('student.enrolled-courses.index') }}" class="btn btn-outline-primary">
                <i class="fas fa-graduation-cap me-1"></i> كورساتي المسجلة
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <!-- <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form action="{{ route('student.discussions.index') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <select name="course_id" class="form-select rounded-3">
                        <option value="">جميع الكورسات</option>
                        @foreach($enrolledCourses as $course)
                            <option value="{{ $course->id }}" {{ request('course_id') == $course->id ? 'selected' : '' }}>
                                {{ $course->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <select name="status" class="form-select rounded-3">
                        <option value="">جميع الحالات</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>بانتظار رد المدرس</option>
                        <option value="answered" {{ request('status') === 'answered' ? 'selected' : '' }}>تم الرد من المدرس</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary rounded-3 flex-grow-1">
                        <i class="fas fa-filter me-1"></i> تصفية
                    </button>
                    @if(request()->hasAny(['course_id', 'status']))
                        <a href="{{ route('student.discussions.index') }}" class="btn btn-outline-secondary rounded-3" title="إلغاء التصفية">
                            <i class="fas fa-undo"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div> -->

    <!-- Discussions List -->
    @if($discussions->count() > 0)
    <div class="row g-3">
        @foreach($discussions as $discussion)
        @php
        $unreadCount = $discussion->unreadMessagesFor(auth()->user());
        @endphp
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-3 transition-card {{ $unreadCount > 0 ? 'border-start border-4 border-primary' : '' }}">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div class="d-flex align-items-start gap-3">
                        <img src="https://ui-avatars.com/api/?name={{ urlencode($discussion->instructor->name ?? 'Instructor') }}&background=6366f1&color=fff"
                            alt="{{ $discussion->instructor->name ?? '' }}"
                            class="rounded-circle"
                            style="width: 48px; height: 48px; object-fit: cover;">
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                <h6 class="fw-bold mb-0 text-body">{{ $discussion->lesson->title ?? 'درس محذوف' }}</h6>
                                @if($discussion->status === 'answered')
                                <span class="badge badge-status-answered rounded-pill px-3 py-1">
                                    <i class="fas fa-check-circle me-1"></i> تم الرد من المدرس
                                </span>
                                @else
                                <span class="badge badge-status-pending rounded-pill px-3 py-1">
                                    <i class="fas fa-clock me-1"></i> بانتظار رد المدرس
                                </span>
                                @endif

                                @if($unreadCount > 0)
                                <span class="badge bg-danger rounded-pill px-2 py-1">
                                    {{ $unreadCount }} رسائل جديدة
                                </span>
                                @endif
                            </div>
                            <div class="text-muted small mb-2">
                                <span class="me-3"><i class="fas fa-book me-1"></i> {{ $discussion->course->title ?? '' }}</span>
                                <span class="me-3"><i class="fas fa-chalkboard-teacher me-1"></i> المدرس: {{ $discussion->instructor->name ?? '' }}</span>
                                <span><i class="fas fa-history me-1"></i> {{ $discussion->last_reply_at ? $discussion->last_reply_at->diffForHumans() : $discussion->created_at->diffForHumans() }}</span>
                            </div>
                            @if($discussion->latestMessage)
                            <p class="text-secondary small mb-0 text-truncate" style="max-width: 650px;">
                                <strong class="{{ $discussion->latestMessage->user_id === auth()->id() ? 'text-primary' : 'text-success' }}">
                                    {{ $discussion->latestMessage->user_id === auth()->id() ? 'أنت' : $discussion->instructor->name }}:
                                </strong>
                                {{ $discussion->latestMessage->message }}
                            </p>
                            @endif
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0 align-self-end align-self-md-center">
                        @if($discussion->lesson)
                        <a href="{{ route('student.courses.learn', [$discussion->course, 'lesson' => $discussion->lesson->id]) }}"
                            class="btn btn-sm btn-outline-secondary rounded-3"
                            title="فتح الدرس">
                            <i class="fas fa-play me-1"></i> الدرس
                        </a>
                        @endif
                        <a href="{{ route('student.discussions.show', $discussion) }}"
                            class="btn btn-sm btn-primary rounded-3 px-3">
                            <i class="fas fa-comment-dots me-1"></i> عرض المحادثة والرد
                        </a>
                        <button type="button" 
                                class="btn btn-sm btn-outline-danger rounded-3 px-2.5" 
                                onclick="deleteDiscussion({{ $discussion->id }}, '{{ addslashes($discussion->lesson->title ?? 'الدرس') }}')" 
                                title="حذف المحادثة بالكامل">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="mt-4">
        {{ $discussions->links() }}
    </div>
    @else
    <div class="card border-0 shadow-sm rounded-4 text-center py-5 px-3">
        <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px;">
            <i class="fas fa-comments fa-2x text-primary"></i>
        </div>
        <h5 class="fw-bold mb-2">لا توجد محادثات أو استفسارات حالياً</h5>
        <p class="text-muted mb-4" style="max-width: 450px; margin: 0 auto;">
            يمكنك طرح أي سؤال أو استفسار للمدرس مباشرة أثناء مشاهدة أي درس عبر تبويب "الأسئلة والمناقشة" في صفحة الدرس.
        </p>
        <div>
            <a href="{{ route('student.enrolled-courses.index') }}" class="btn btn-primary px-4 py-2 rounded-3">
                <i class="fas fa-graduation-cap me-1"></i> تصفح كورساتي والبدء في التعلم
            </a>
        </div>
    </div>
    @endif
</div>

@push('scripts')
<script>
function deleteDiscussion(discussionId, lessonTitle) {
    if (!confirm(`هل أنت متأكد من حذف محادثة "${lessonTitle}" نهائياً؟\nسيتم حذف جميع الرسائل والملفات المرفقة بها نهائياً من النظام.`)) {
        return;
    }

    fetch(`/student/discussions/${discussionId}`, {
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