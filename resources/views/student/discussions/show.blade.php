@extends('layouts.app')

@section('title', 'محادثة حول: ' . ($discussion->lesson->title ?? 'درس'))

@section('content')
<div class="container py-4" style="max-width: 900px;">
    <!-- Back & Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('student.discussions.index') }}" class="btn btn-outline-secondary rounded-3">
                <i class="fas fa-arrow-right"></i>
            </a>
            <div>
                <h4 class="fw-bold mb-1 text-body">
                    {{ $discussion->lesson->title ?? 'الدرس' }}
                </h4>
                <div class="text-muted small">
                    <span class="me-3"><i class="fas fa-book me-1"></i> {{ $discussion->course->title ?? '' }}</span>
                    <span><i class="fas fa-chalkboard-teacher me-1"></i> المدرس: {{ $discussion->instructor->name ?? '' }}</span>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <div id="discussionStatusBadge">
                @if($discussion->status === 'answered')
                    <span class="badge badge-status-answered rounded-pill px-3 py-2">
                        <i class="fas fa-check-circle me-1"></i> تم الرد من المدرس
                    </span>
                @else
                    <span class="badge badge-status-pending rounded-pill px-3 py-2">
                        <i class="fas fa-clock me-1"></i> بانتظار رد المدرس
                    </span>
                @endif
            </div>

            @if($discussion->lesson)
                <a href="{{ route('student.courses.learn', [$discussion->course, 'lesson' => $discussion->lesson->id]) }}" 
                   class="btn btn-outline-primary rounded-3 btn-sm px-3">
                    <i class="fas fa-play me-1"></i> الذهاب للدرس
                </a>
            @endif
        </div>
    </div>

    <!-- Chat Messages Card -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-transparent border-bottom p-3 d-flex justify-content-between align-items-center">
            <span class="fw-semibold text-secondary small">
                <i class="fas fa-comments me-1"></i> سجل المحادثة والرسائل
                <span class="badge bg-success bg-opacity-10 text-success ms-2 px-2 py-1" style="font-size: 0.7rem;">
                    <i class="fas fa-circle text-success me-1" style="font-size: 0.45rem; vertical-align: middle;"></i> مباشر Realtime
                </span>
            </span>
            <span class="text-muted small" id="messagesCountText">
                {{ $discussion->messages->count() }} رسائل
            </span>
        </div>

        <!-- Chat Stream Box -->
        <div class="card-body p-4" style="background-color: var(--bs-tertiary-bg, #f8fafc); min-height: 350px; max-height: 520px; overflow-y: auto;" id="chatStream">
            <div class="d-flex flex-column gap-3" id="messagesContainer">
                @foreach($discussion->messages as $msg)
                    @php
                        $isMe = $msg->user_id === auth()->id();
                    @endphp
                    <div class="d-flex {{ $isMe ? 'justify-content-start flex-row-reverse' : 'justify-content-start' }} gap-2" data-msg-id="{{ $msg->id }}">
                        <img src="https://ui-avatars.com/api/?name={{ urlencode($msg->user->name) }}&background={{ $isMe ? '3b82f6' : '10b981' }}&color=fff"
                             alt="{{ $msg->user->name }}"
                             class="rounded-circle align-self-end mb-1"
                             style="width: 36px; height: 36px; object-fit: cover;">
                        
                        <div style="max-width: 75%;">
                            <div class="d-flex align-items-center gap-2 mb-1 {{ $isMe ? 'flex-row-reverse' : '' }}">
                                <span class="fw-bold small {{ $isMe ? 'text-primary' : 'text-success' }}">
                                    {{ $isMe ? 'أنت' : 'المدرس (' . $msg->user->name . ')' }}
                                </span>
                                <span class="text-muted" style="font-size: 0.75rem;">
                                    {{ $msg->created_at->format('h:i A - Y/m/d') }}
                                </span>
                            </div>

                            <div class="p-3 rounded-4 shadow-sm {{ $isMe ? 'chat-bubble-me' : 'chat-bubble-other' }}"
                                 style="{{ $isMe 
                                    ? 'background: linear-gradient(135deg, #2563eb, #1d4ed8); color: white; border-bottom-right-radius: 4px !important;' 
                                    : 'border-bottom-left-radius: 4px !important;' }}">
                                <p class="mb-0 text-break" style="white-space: pre-wrap; line-height: 1.6; word-break: break-word;">{{ $msg->message }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Reply Input Box -->
        <div class="card-footer bg-transparent border-top p-3">
            <div id="replyAlertContainer"></div>

            <form id="studentReplyForm" action="{{ route('student.discussions.reply', $discussion) }}" method="POST" onsubmit="handleStudentReplySubmit(event)">
                @csrf
                <div class="mb-2">
                    <textarea name="message" 
                              id="replyMessageInput"
                              class="form-control rounded-3" 
                              rows="3" 
                              placeholder="اكتب ردك أو استفسارك الإضافي للمدرس هنا..." 
                              required></textarea>
                </div>
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="text-muted small">
                        <i class="fas fa-info-circle me-1"></i> يتم تحديث المحادثة تلقائياً عند وصول أي رد جديد
                    </span>
                    <button type="submit" id="replySubmitBtn" class="btn btn-primary px-4 py-2 rounded-3 fw-bold">
                        <i class="fas fa-paper-plane me-1"></i> إرسال الرد للمدرس
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let studentLatestMsgId = {{ $discussion->messages->last()?->id ?? 0 }};
    let studentChatPollTimer = null;
    let isFetchingMessages = false;

    function scrollChatToBottom(smooth = false) {
        const chatBox = document.getElementById('chatStream');
        if (chatBox) {
            chatBox.scrollTo({
                top: chatBox.scrollHeight,
                behavior: smooth ? 'smooth' : 'auto'
            });
        }
    }

    function renderSingleMessage(msg) {
        const container = document.getElementById('messagesContainer');
        if (!container) return;

        // Check if message already exists
        if (container.querySelector(`[data-msg-id="${msg.id}"]`)) return;

        const wrapper = document.createElement('div');
        wrapper.className = `d-flex ${msg.is_me ? 'justify-content-start flex-row-reverse' : 'justify-content-start'} gap-2`;
        wrapper.setAttribute('data-msg-id', msg.id);

        const avatarBg = msg.is_me ? '3b82f6' : '10b981';
        const roleClass = msg.is_me ? 'text-primary' : 'text-success';
        const bubbleStyle = msg.is_me 
            ? 'background: linear-gradient(135deg, #2563eb, #1d4ed8); color: white; border-bottom-right-radius: 4px !important;' 
            : 'background: white; color: #1e293b; border: 1px solid rgba(0,0,0,0.08); border-bottom-left-radius: 4px !important;';

        wrapper.innerHTML = `
            <img src="https://ui-avatars.com/api/?name=${encodeURIComponent(msg.user_name)}&background=${avatarBg}&color=fff"
                 alt="${escapeHtmlText(msg.user_name)}"
                 class="rounded-circle align-self-end mb-1"
                 style="width: 36px; height: 36px; object-fit: cover;">
            
            <div style="max-width: 75%;">
                <div class="d-flex align-items-center gap-2 mb-1 ${msg.is_me ? 'flex-row-reverse' : ''}">
                    <span class="fw-bold small ${roleClass}">
                        ${escapeHtmlText(msg.role_label)}
                    </span>
                    <span class="text-muted" style="font-size: 0.75rem;">
                        ${msg.created_at}
                    </span>
                </div>

                <div class="p-3 rounded-4 shadow-sm" style="${bubbleStyle}">
                    <p class="mb-0 text-break" style="white-space: pre-wrap; line-height: 1.6; word-break: break-word;">${escapeHtmlText(msg.message)}</p>
                </div>
            </div>
        `;

        container.appendChild(wrapper);
    }

    function escapeHtmlText(text) {
        const div = document.createElement('div');
        div.textContent = text || '';
        return div.innerHTML;
    }

    function pollDiscussionMessages() {
        if (isFetchingMessages) return;
        isFetchingMessages = true;

        fetch(`{{ route('student.discussions.messages', $discussion) }}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) return;

            const messages = data.messages || [];
            const newLatestId = data.latest_id || 0;

            if (newLatestId > studentLatestMsgId || messages.length > 0) {
                let hasNew = false;
                messages.forEach(msg => {
                    if (msg.id > studentLatestMsgId) {
                        renderSingleMessage(msg);
                        hasNew = true;
                    }
                });

                if (hasNew) {
                    studentLatestMsgId = newLatestId;
                    scrollChatToBottom(true);
                }

                // Update count
                const countText = document.getElementById('messagesCountText');
                if (countText) {
                    countText.textContent = `${messages.length} رسائل`;
                }
            }

            // Update status badge
            const statusBadge = document.getElementById('discussionStatusBadge');
            if (statusBadge && data.status) {
                if (data.status === 'answered') {
                    statusBadge.innerHTML = `
                        <span class="badge badge-status-answered rounded-pill px-3 py-2">
                            <i class="fas fa-check-circle me-1"></i> تم الرد من المدرس
                        </span>
                    `;
                } else {
                    statusBadge.innerHTML = `
                        <span class="badge badge-status-pending rounded-pill px-3 py-2">
                            <i class="fas fa-clock me-1"></i> بانتظار رد المدرس
                        </span>
                    `;
                }
            }
        })
        .catch(err => {
            console.error('Discussion poll error:', err);
        })
        .finally(() => {
            isFetchingMessages = false;
        });
    }

    function handleStudentReplySubmit(e) {
        e.preventDefault();
        const input = document.getElementById('replyMessageInput');
        const submitBtn = document.getElementById('replySubmitBtn');
        const alertBox = document.getElementById('replyAlertContainer');

        if (!input || !input.value.trim()) return;

        const messageText = input.value.trim();
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> جاري الإرسال...';

        fetch(`{{ route('student.discussions.reply', $discussion) }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ message: messageText })
        })
        .then(res => res.json())
        .then(data => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-paper-plane me-1"></i> إرسال الرد للمدرس';

            if (data.success) {
                input.value = '';
                if (alertBox) {
                    alertBox.innerHTML = `
                        <div class="alert alert-success alert-dismissible fade show py-2 px-3 mb-3 small" role="alert">
                            <i class="fas fa-check-circle me-1"></i> ${data.message}
                            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
                        </div>
                    `;
                    setTimeout(() => { alertBox.innerHTML = ''; }, 3000);
                }
                pollDiscussionMessages();
            } else {
                alert(data.message || 'حدث خطأ أثناء الإرسال');
            }
        })
        .catch(err => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-paper-plane me-1"></i> إرسال الرد للمدرس';
            console.error('Reply send error:', err);
            alert('حدث خطأ أثناء إرسال الرد. يرجى المحاولة ثانية.');
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        scrollChatToBottom(false);

        // Start realtime polling every 3.5 seconds
        if (studentChatPollTimer) clearInterval(studentChatPollTimer);
        studentChatPollTimer = setInterval(() => {
            if (!document.hidden) {
                pollDiscussionMessages();
            }
        }, 3500);

        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                pollDiscussionMessages();
            }
        });
    });
</script>
@endpush

<style>
    .chat-bubble-other {
        background: #ffffff;
        color: #1e293b;
        border: 1px solid rgba(0, 0, 0, 0.08);
    }
    [data-bs-theme="dark"] .chat-bubble-other {
        background: #1e293b;
        color: #f8fafc;
        border: 1px solid rgba(255, 255, 255, 0.12);
    }
</style>
@endsection
