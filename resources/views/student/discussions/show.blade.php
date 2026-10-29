@extends('layouts.app')

@section('title', 'محادثة حول: ' . ($discussion->lesson->title ?? 'درس'))

@section('content')
<div class="container-fluid container-md py-2 py-md-3 px-1 px-md-3 whatsapp-page-wrapper">
    <!-- Chat Main Card -->
    <div class="card border-0 shadow-sm whatsapp-chat-card overflow-hidden">
        
        <!-- WhatsApp Header -->
        <div class="whatsapp-header px-2 px-md-3 py-2 d-flex justify-content-between align-items-center border-bottom">
            <!-- Left Info Area (RTL right) -->
            <div class="d-flex align-items-center gap-2 overflow-hidden flex-grow-1" style="min-width: 0;">
                <a href="{{ route('student.discussions.index') }}" class="btn btn-sm btn-link text-body p-0 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 28px; height: 28px;" title="رجوع">
                    <i class="fas fa-arrow-right"></i>
                </a>
                
                <div class="position-relative flex-shrink-0">
                    <img src="https://ui-avatars.com/api/?name={{ urlencode($discussion->instructor->name ?? 'Instructor') }}&background=6366f1&color=fff&bold=true" 
                         alt="{{ $discussion->instructor->name ?? '' }}" 
                         class="rounded-circle shadow-sm"
                         style="width: 38px; height: 38px; object-fit: cover;">
                    <span class="position-absolute bottom-0 end-0 bg-success border border-2 border-white rounded-circle" style="width: 9px; height: 9px;"></span>
                </div>

                <div class="lh-sm overflow-hidden flex-grow-1" style="min-width: 0;">
                    <div class="d-flex align-items-center gap-1.5 overflow-hidden">
                        <span class="fw-bold text-body text-truncate" style="font-size: 0.92rem;">
                            {{ $discussion->instructor->name ?? 'المدرس' }}
                        </span>
                        <span class="badge bg-success bg-opacity-15 text-success py-0 px-1 fw-normal flex-shrink-0" style="font-size: 0.65rem;">
                            مباشر
                        </span>
                    </div>
                    <div class="text-muted small text-truncate" style="font-size: 0.72rem;">
                        <i class="fas fa-play-circle me-1 opacity-75"></i><span>{{ $discussion->lesson->title ?? 'الدرس' }}</span>
                        <span class="mx-1">•</span>
                        <span>{{ $discussion->course->title ?? '' }}</span>
                    </div>
                </div>
            </div>

            <!-- Right Controls Area (RTL left) -->
            <div class="d-flex align-items-center gap-1.5 flex-shrink-0 ms-2">
                @if($discussion->lesson)
                    <a href="{{ route('student.courses.learn', [$discussion->course, 'lesson' => $discussion->lesson->id]) }}" 
                       class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 d-none d-md-inline-flex align-items-center gap-1" style="font-size: 0.76rem;">
                        <i class="fas fa-play"></i>
                        <span>الذهاب للدرس</span>
                    </a>
                @endif

                <div id="discussionStatusBadge" class="d-none d-sm-block">
                    @if($discussion->status === 'answered')
                        <span class="badge bg-success bg-opacity-15 text-success rounded-pill px-2.5 py-1" style="font-size: 0.75rem;">
                            <i class="fas fa-check-double me-1"></i> تم الرد
                        </span>
                    @else
                        <span class="badge bg-warning bg-opacity-15 text-warning rounded-pill px-2.5 py-1" style="font-size: 0.75rem;">
                            <i class="fas fa-clock me-1"></i> بانتظار الرد
                        </span>
                    @endif
                </div>

                <!-- 3-Dots WhatsApp Options Menu -->
                <div class="dropdown">
                    <button class="btn btn-sm btn-link text-body p-0 d-flex align-items-center justify-content-center rounded-circle header-options-btn" 
                            type="button" 
                            data-bs-toggle="dropdown" 
                            aria-expanded="false" 
                            style="width: 32px; height: 32px;"
                            title="خيارات المحادثة">
                        <i class="fas fa-ellipsis-v"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-start shadow-sm border-0 py-1" style="font-size: 0.85rem; z-index: 1070; min-width: 190px;">
                        @if($discussion->lesson)
                            <li>
                                <a class="dropdown-item py-2" href="{{ route('student.courses.learn', [$discussion->course, 'lesson' => $discussion->lesson->id]) }}">
                                    <i class="fas fa-play-circle text-primary me-2"></i> الذهاب إلى الدرس
                                </a>
                            </li>
                        @endif
                        <li>
                            <div class="dropdown-item py-2 text-muted" style="pointer-events: none;">
                                <i class="fas fa-info-circle me-2"></i>
                                <span>الحالة: {{ $discussion->status === 'answered' ? 'تم الرد' : 'بانتظار الرد' }}</span>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <a class="dropdown-item py-2 text-danger fw-semibold" href="javascript:void(0)" onclick="confirmDeleteEntireDiscussion()">
                                <i class="fas fa-trash-alt me-2"></i> حذف المحادثة بالكامل
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Chat Stream Box (WhatsApp Wallpaper Background) -->
        <div class="whatsapp-chat-stream p-2 p-md-3" id="chatStream">
            <div class="d-flex flex-column gap-2" id="messagesContainer">
                @foreach($discussion->messages as $msg)
                    @php
                        $isMe = $msg->user_id === auth()->id();
                        $canEdit = $msg->user_id === auth()->id();
                        $canDelete = $msg->user_id === auth()->id() || auth()->user()->isAdmin();
                    @endphp
                    <div class="d-flex {{ $isMe ? 'justify-content-start flex-row-reverse' : 'justify-content-start' }} message-wrapper" data-msg-id="{{ $msg->id }}">
                        <div class="whatsapp-bubble {{ $isMe ? 'bubble-me' : 'bubble-other' }} shadow-sm position-relative">
                            
                            <!-- Header with Sender Role & Dropdown -->
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                <span class="fw-bold bubble-sender-name" style="font-size: 0.75rem;">
                                    {{ $isMe ? 'أنت' : ($msg->user->name ?? 'المدرس') }}
                                </span>

                                @if($canEdit || $canDelete)
                                    <div class="dropdown message-action-dropdown">
                                        <button class="btn btn-sm btn-link text-muted p-0 px-1 border-0 shadow-none bubble-more-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="fas fa-chevron-down" style="font-size: 0.65rem;"></i>
                                        </button>
                                        <ul class="dropdown-menu {{ $isMe ? 'dropdown-menu-start' : 'dropdown-menu-end' }} shadow border-0 py-1" style="font-size: 0.8rem; z-index: 1040;">
                                            @if($canEdit)
                                                <li>
                                                    <a class="dropdown-item py-1.5" href="javascript:void(0)" onclick="startEditMessage({{ $msg->id }})">
                                                        <i class="fas fa-pencil-alt text-primary me-2"></i> تعديل الرسالة
                                                    </a>
                                                </li>
                                            @endif
                                            @if($canDelete)
                                                <li>
                                                    <a class="dropdown-item py-1.5 text-danger" href="javascript:void(0)" onclick="deleteMessage({{ $msg->id }})">
                                                        <i class="fas fa-trash-alt me-2"></i> حذف الرسالة
                                                    </a>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                @endif
                            </div>

                            <!-- Bubble Body Content -->
                            <div id="bubble_content_{{ $msg->id }}">
                                @if(!empty($msg->message))
                                    <p class="mb-0 text-break bubble-text" id="msg_text_{{ $msg->id }}" style="white-space: pre-wrap; word-break: break-word;">{{ $msg->message }}</p>
                                @endif

                                <!-- Attachments -->
                                @if($msg->attachment_path)
                                    <div class="mt-1.5">
                                        @if($msg->attachment_type === 'image')
                                            <div class="rounded-3 overflow-hidden position-relative my-1 text-center" style="max-height: 240px; background: rgba(0,0,0,0.05);">
                                                <img src="{{ $msg->attachment_url }}" 
                                                     alt="{{ $msg->attachment_name }}" 
                                                     onclick="openImageLightbox('{{ $msg->attachment_url }}', '{{ addslashes($msg->attachment_name) }}')"
                                                     class="img-fluid rounded-3 whatsapp-attachment-image" 
                                                     style="max-height: 240px; width: auto; object-fit: cover; cursor: pointer;">
                                            </div>
                                        @elseif($msg->attachment_type === 'audio')
                                            <div class="p-2 rounded-3 d-flex align-items-center gap-2 my-1 whatsapp-audio-player-box">
                                                <audio controls src="{{ $msg->attachment_url }}" preload="metadata" style="max-width: 230px; height: 36px; outline: none;"></audio>
                                                <a href="{{ $msg->attachment_url }}" download="{{ $msg->attachment_name }}" class="btn btn-sm btn-link p-1 text-decoration-none text-body" title="تحميل">
                                                    <i class="fas fa-arrow-down"></i>
                                                </a>
                                            </div>
                                        @else
                                            <a href="{{ $msg->attachment_url }}" download="{{ $msg->attachment_name }}" target="_blank" 
                                               class="p-2 rounded-3 d-flex align-items-center gap-2.5 text-decoration-none my-1 whatsapp-file-box text-body">
                                                <div class="rounded-circle p-2 bg-primary text-white d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; flex-shrink: 0;">
                                                    <i class="fas fa-file-alt"></i>
                                                </div>
                                                <div class="flex-grow-1 overflow-hidden" style="min-width: 0;">
                                                    <div class="fw-semibold small text-truncate" style="font-size: 0.8rem;">{{ $msg->attachment_name }}</div>
                                                    <div class="text-muted" style="font-size: 0.7rem;">{{ $msg->formatted_size }}</div>
                                                </div>
                                                <i class="fas fa-download opacity-50 ms-1"></i>
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <!-- Time & Status Meta -->
                            <div class="d-flex align-items-center justify-content-end gap-1 mt-1 bubble-meta">
                                @if($msg->is_edited)
                                    <span class="edited-badge text-muted" title="تم التعديل: {{ $msg->edited_at ? $msg->edited_at->format('h:i A - Y/m/d') : '' }}">مُعدلة</span>
                                    <span>•</span>
                                @endif
                                <span class="bubble-time">{{ $msg->created_at->format('h:i A') }}</span>
                                @if($isMe)
                                    <i class="fas fa-check-double text-primary ms-1" style="font-size: 0.65rem;"></i>
                                @endif
                            </div>

                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- WhatsApp Bottom Bar (Input, Plus Menu, Mic, Send) -->
        <div class="whatsapp-bottom-bar p-2 p-md-2.5 border-top position-relative">
            <div id="replyAlertContainer"></div>

            <!-- Staged Attachment Preview Bar -->
            <div id="stagedAttachmentBar" class="p-2 rounded-3 mb-2 border d-none staged-attachment-card">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2 overflow-hidden" id="stagedPreviewContent"></div>
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-circle p-0 d-flex align-items-center justify-content-center" style="width: 26px; height: 26px; flex-shrink: 0;" onclick="clearStagedAttachment()" title="إلغاء">
                        <i class="fas fa-times" style="font-size: 0.75rem;"></i>
                    </button>
                </div>
            </div>

            <!-- Voice Recording Live Bar (replaces input row when recording) -->
            <div id="voiceRecordingBar" class="p-2 rounded-pill border d-none align-items-center justify-content-between gap-2 voice-recording-row">
                <div class="d-flex align-items-center gap-2.5 ps-2">
                    <span class="recording-dot-pulse"></span>
                    <span id="recordTimerText" class="fw-bold text-danger" style="font-size: 0.95rem; font-variant-numeric: tabular-nums;">00:00</span>
                    <span class="text-muted small d-none d-sm-inline">جاري تسجيل رسالة صوتية...</span>
                </div>
                <div class="d-flex align-items-center gap-1.5 pe-1">
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-circle p-0 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;" onclick="cancelAudioRecording()" title="إلغاء">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-success rounded-circle p-0 d-flex align-items-center justify-content-center text-white" style="width: 36px; height: 36px;" onclick="stopAudioRecording()" title="حفظ وإرفاق">
                        <i class="fas fa-check"></i>
                    </button>
                </div>
            </div>

            <!-- Hidden File Inputs -->
            <input type="file" id="imageFileInput" accept="image/*" class="d-none" onchange="handleFileSelect(event, 'image')">
            <input type="file" id="audioFileInput" accept="audio/*" class="d-none" onchange="handleFileSelect(event, 'audio')">
            <input type="file" id="docFileInput" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar,.7z,.csv" class="d-none" onchange="handleFileSelect(event, 'file')">

            <!-- Normal WhatsApp Input Row -->
            <div id="normalInputRow" class="d-flex align-items-end gap-1.5 gap-md-2 position-relative">
                
                <!-- (+) Plus Attach Button & Menu -->
                <div class="position-relative">
                    <button type="button" class="btn whatsapp-icon-btn whatsapp-attach-btn" id="attachToggleBtn" onclick="toggleAttachMenu(event)" title="إرفاق">
                        <i class="fas fa-plus"></i>
                    </button>

                    <!-- WhatsApp Style Floating Menu -->
                    <div id="whatsappAttachMenu" class="whatsapp-attach-popup shadow-lg d-none">
                        <button type="button" class="whatsapp-attach-option" onclick="triggerImageUpload()">
                            <span class="attach-circle-icon bg-pink">
                                <i class="fas fa-image"></i>
                            </span>
                            <span>صورة</span>
                        </button>
                        <button type="button" class="whatsapp-attach-option" onclick="triggerAudioUpload()">
                            <span class="attach-circle-icon bg-orange">
                                <i class="fas fa-volume-up"></i>
                            </span>
                            <span>ملف صوت</span>
                        </button>
                        <button type="button" class="whatsapp-attach-option" onclick="triggerDocUpload()">
                            <span class="attach-circle-icon bg-indigo">
                                <i class="fas fa-file-alt"></i>
                            </span>
                            <span>مستند / ملف</span>
                        </button>
                    </div>
                </div>

                <!-- Textarea (Auto-resizing Pill) -->
                <div class="flex-grow-1 position-relative">
                    <textarea id="replyMessageInput" 
                              class="form-control whatsapp-textarea" 
                              rows="1" 
                              placeholder="اكتب رسالتك للمدرس هنا..." 
                              oninput="autoResizeTextarea(this)"></textarea>
                </div>

                <!-- Voice Record Button (Standalone) -->
                <button type="button" class="btn whatsapp-icon-btn whatsapp-mic-btn" id="recordVoiceBtn" onclick="startAudioRecording()" title="تسجيل صوت">
                    <i class="fas fa-microphone"></i>
                </button>

                <!-- Send Button -->
                <button type="button" class="btn whatsapp-icon-btn whatsapp-send-btn text-white" id="replySubmitBtn" onclick="submitStudentReply()" title="إرسال">
                    <i class="fas fa-paper-plane"></i>
                </button>

            </div>
        </div>

    </div>
</div>

<!-- Image Lightbox Modal -->
<div class="modal fade" id="imageLightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-transparent border-0 text-center position-relative">
            <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 z-3" data-bs-dismiss="modal"></button>
            <img id="lightboxImage" src="" class="img-fluid rounded-4 shadow-lg mx-auto" style="max-height: 85vh; object-fit: contain;">
            <div class="mt-3">
                <a id="lightboxDownloadBtn" href="#" download class="btn btn-light rounded-pill px-4 shadow-sm fw-semibold">
                    <i class="fas fa-download me-1"></i> تحميل الصورة
                </a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const discussionId = {{ $discussion->id }};
    const currentUserId = {{ auth()->id() }};
    let studentLatestMsgId = {{ $discussion->messages->last()?->id ?? 0 }};
    let studentChatPollTimer = null;
    let isFetchingMessages = false;

    // Staged Attachment State
    let stagedAttachment = null; // { file: File, type: 'image'|'audio'|'file', previewUrl: string|null }

    // Audio Recorder State
    let mediaRecorder = null;
    let audioStream = null;
    let audioChunks = [];
    let recordTimerInterval = null;
    let recordDurationSeconds = 0;

    function scrollChatToBottom(smooth = false) {
        const chatBox = document.getElementById('chatStream');
        if (chatBox) {
            chatBox.scrollTo({
                top: chatBox.scrollHeight,
                behavior: smooth ? 'smooth' : 'auto'
            });
        }
    }

    function autoResizeTextarea(textarea) {
        textarea.style.height = 'auto';
        const newHeight = Math.min(textarea.scrollHeight, 120);
        textarea.style.height = (newHeight < 42 ? 42 : newHeight) + 'px';
    }

    function escapeHtmlText(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Toggle WhatsApp Attachment Menu
    function toggleAttachMenu(e) {
        e.stopPropagation();
        const menu = document.getElementById('whatsappAttachMenu');
        if (menu) {
            menu.classList.toggle('d-none');
        }
    }

    // Close menu when clicking outside
    document.addEventListener('click', function(e) {
        const menu = document.getElementById('whatsappAttachMenu');
        const attachBtn = document.getElementById('attachToggleBtn');
        if (menu && !menu.contains(e.target) && e.target !== attachBtn && !attachBtn?.contains(e.target)) {
            menu.classList.add('d-none');
        }
    });

    // Lightbox Function
    function openImageLightbox(url, name = 'image') {
        const modalEl = document.getElementById('imageLightboxModal');
        const imgEl = document.getElementById('lightboxImage');
        const dwnBtn = document.getElementById('lightboxDownloadBtn');
        if (!modalEl || !imgEl) return;

        imgEl.src = url;
        if (dwnBtn) {
            dwnBtn.href = url;
            dwnBtn.download = name || 'image';
        }
        const modal = new bootstrap.Modal(modalEl);
        modal.show();
    }

    // Attachment Triggers
    function triggerImageUpload() {
        document.getElementById('whatsappAttachMenu')?.classList.add('d-none');
        document.getElementById('imageFileInput').click();
    }
    function triggerAudioUpload() {
        document.getElementById('whatsappAttachMenu')?.classList.add('d-none');
        document.getElementById('audioFileInput').click();
    }
    function triggerDocUpload() {
        document.getElementById('whatsappAttachMenu')?.classList.add('d-none');
        document.getElementById('docFileInput').click();
    }

    function handleFileSelect(event, type) {
        const file = event.target.files && event.target.files[0];
        if (!file) return;

        if (file.size > 25 * 1024 * 1024) {
            alert('حجم الملف كبير جداً. الحد الأقصى المسموح به هو 25 ميجابايت.');
            event.target.value = '';
            return;
        }

        const previewUrl = (type === 'image' || type === 'audio') ? URL.createObjectURL(file) : null;
        setStagedAttachment(file, type, previewUrl);
        event.target.value = '';
    }

    function setStagedAttachment(file, type, previewUrl) {
        stagedAttachment = { file, type, previewUrl };

        const bar = document.getElementById('stagedAttachmentBar');
        const previewContainer = document.getElementById('stagedPreviewContent');
        if (!bar || !previewContainer) return;

        let content = '';
        const sizeFormatted = (file.size / 1024 > 1024) 
            ? (file.size / (1024 * 1024)).toFixed(2) + ' MB' 
            : (file.size / 1024).toFixed(1) + ' KB';

        if (type === 'image') {
            content = `
                <img src="${previewUrl}" class="rounded-2 shadow-sm" style="width: 40px; height: 40px; object-fit: cover;">
                <div class="overflow-hidden">
                    <div class="fw-bold small text-truncate" style="max-width: 200px;">${escapeHtmlText(file.name)}</div>
                    <div class="text-muted small" style="font-size: 0.72rem;">${sizeFormatted} - صورة</div>
                </div>
            `;
        } else if (type === 'audio') {
            content = `
                <div class="rounded-circle p-2 bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                    <i class="fas fa-volume-up"></i>
                </div>
                <div class="overflow-hidden">
                    <div class="fw-bold small text-truncate" style="max-width: 200px;">${escapeHtmlText(file.name)}</div>
                    <div class="text-muted small" style="font-size: 0.72rem;">${sizeFormatted} - رسالة صوتية</div>
                </div>
            `;
        } else {
            content = `
                <div class="rounded-circle p-2 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="overflow-hidden">
                    <div class="fw-bold small text-truncate" style="max-width: 200px;">${escapeHtmlText(file.name)}</div>
                    <div class="text-muted small" style="font-size: 0.72rem;">${sizeFormatted} - ملف مرفق</div>
                </div>
            `;
        }

        previewContainer.innerHTML = content;
        bar.classList.remove('d-none');
    }

    function clearStagedAttachment() {
        stagedAttachment = null;
        const bar = document.getElementById('stagedAttachmentBar');
        const previewContainer = document.getElementById('stagedPreviewContent');
        if (bar) bar.classList.add('d-none');
        if (previewContainer) previewContainer.innerHTML = '';
    }

    // Audio Recording Logic (WhatsApp Style)
    async function startAudioRecording() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alert('متصفحك لا يدعم تسجيل الصوت أو لم يتم منحه الإذن.');
            return;
        }

        try {
            audioStream = await navigator.mediaDevices.getUserMedia({ audio: true });
            audioChunks = [];
            
            let mimeType = 'audio/webm';
            if (!MediaRecorder.isTypeSupported('audio/webm')) {
                mimeType = MediaRecorder.isTypeSupported('audio/ogg') ? 'audio/ogg' : '';
            }

            mediaRecorder = mimeType ? new MediaRecorder(audioStream, { mimeType }) : new MediaRecorder(audioStream);

            mediaRecorder.ondataavailable = function(e) {
                if (e.data && e.data.size > 0) {
                    audioChunks.push(e.data);
                }
            };

            mediaRecorder.onstop = function() {
                if (audioChunks.length > 0) {
                    const blobType = mediaRecorder.mimeType || 'audio/webm';
                    const audioBlob = new Blob(audioChunks, { type: blobType });
                    const audioFile = new File([audioBlob], `voice_${Date.now()}.webm`, { type: blobType });
                    setStagedAttachment(audioFile, 'audio', URL.createObjectURL(audioBlob));
                }
                cleanupAudioStream();
            };

            mediaRecorder.start();

            // Toggle Bars
            document.getElementById('normalInputRow')?.classList.add('d-none');
            const recordingBar = document.getElementById('voiceRecordingBar');
            if (recordingBar) {
                recordingBar.classList.remove('d-none');
                recordingBar.classList.add('d-flex');
            }

            const timerText = document.getElementById('recordTimerText');
            recordDurationSeconds = 0;
            if (timerText) timerText.textContent = '00:00';
            if (recordTimerInterval) clearInterval(recordTimerInterval);
            recordTimerInterval = setInterval(() => {
                recordDurationSeconds++;
                const mins = String(Math.floor(recordDurationSeconds / 60)).padStart(2, '0');
                const secs = String(recordDurationSeconds % 60).padStart(2, '0');
                if (timerText) timerText.textContent = `${mins}:${secs}`;
            }, 1000);

        } catch (err) {
            console.error('Audio recording access error:', err);
            alert('تعذر الوصول إلى الميكروفون. يرجى التأكد من السماح بالمايك في المتصفح.');
            cleanupAudioStream();
        }
    }

    function stopAudioRecording() {
        if (mediaRecorder && mediaRecorder.state === 'recording') {
            mediaRecorder.stop();
        }
        if (recordTimerInterval) clearInterval(recordTimerInterval);
        
        const recordingBar = document.getElementById('voiceRecordingBar');
        if (recordingBar) {
            recordingBar.classList.add('d-none');
            recordingBar.classList.remove('d-flex');
        }
        document.getElementById('normalInputRow')?.classList.remove('d-none');
    }

    function cancelAudioRecording() {
        audioChunks = [];
        if (mediaRecorder && mediaRecorder.state === 'recording') {
            mediaRecorder.onstop = null;
            mediaRecorder.stop();
        }
        cleanupAudioStream();
        if (recordTimerInterval) clearInterval(recordTimerInterval);
        
        const recordingBar = document.getElementById('voiceRecordingBar');
        if (recordingBar) {
            recordingBar.classList.add('d-none');
            recordingBar.classList.remove('d-flex');
        }
        document.getElementById('normalInputRow')?.classList.remove('d-none');
    }

    function cleanupAudioStream() {
        if (audioStream) {
            audioStream.getTracks().forEach(track => track.stop());
            audioStream = null;
        }
    }

    // Clipboard Paste Image Support (Ctrl+V)
    document.addEventListener('DOMContentLoaded', function() {
        const messageInput = document.getElementById('replyMessageInput');
        if (messageInput) {
            messageInput.addEventListener('paste', function(e) {
                const items = (e.clipboardData || e.originalEvent.clipboardData).items;
                for (let index in items) {
                    const item = items[index];
                    if (item.kind === 'file' && item.type.startsWith('image/')) {
                        const blob = item.getAsFile();
                        const file = new File([blob], `pasted_image_${Date.now()}.png`, { type: item.type });
                        setStagedAttachment(file, 'image', URL.createObjectURL(blob));
                        break;
                    }
                }
            });

            // Enter key to send (Shift+Enter for newline)
            messageInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    submitStudentReply();
                }
            });
        }
    });

    // Render a single message
    function renderSingleMessage(msg) {
        const container = document.getElementById('messagesContainer');
        if (!container) return;

        const existing = container.querySelector(`[data-msg-id="${msg.id}"]`);
        if (existing) {
            if (msg.is_edited) {
                const textEl = document.getElementById(`msg_text_${msg.id}`);
                if (textEl && textEl.textContent !== msg.message) {
                    textEl.textContent = msg.message;
                }
                const metaRow = existing.querySelector('.bubble-meta');
                if (metaRow && !metaRow.querySelector('.edited-badge')) {
                    const badge = document.createElement('span');
                    badge.className = 'edited-badge text-muted';
                    badge.title = `تم التعديل: ${msg.edited_at || ''}`;
                    badge.textContent = 'مُعدلة';
                    metaRow.prepend(document.createTextNode(' • '));
                    metaRow.prepend(badge);
                }
            }
            return;
        }

        const isMe = msg.is_me;
        const wrapper = document.createElement('div');
        wrapper.className = `d-flex ${isMe ? 'justify-content-start flex-row-reverse' : 'justify-content-start'} message-wrapper`;
        wrapper.setAttribute('data-msg-id', msg.id);

        let attachmentHtml = '';
        if (msg.has_attachment && msg.attachment_url) {
            if (msg.attachment_type === 'image') {
                attachmentHtml = `
                    <div class="mt-1.5">
                        <div class="rounded-3 overflow-hidden position-relative my-1 text-center" style="max-height: 240px; background: rgba(0,0,0,0.05);">
                            <img src="${msg.attachment_url}" 
                                 alt="${escapeHtmlText(msg.attachment_name)}" 
                                 onclick="openImageLightbox('${msg.attachment_url}', '${escapeHtmlText(msg.attachment_name)}')"
                                 class="img-fluid rounded-3 whatsapp-attachment-image" 
                                 style="max-height: 240px; width: auto; object-fit: cover; cursor: pointer;">
                        </div>
                    </div>
                `;
            } else if (msg.attachment_type === 'audio') {
                attachmentHtml = `
                    <div class="mt-1.5">
                        <div class="p-2 rounded-3 d-flex align-items-center gap-2 my-1 whatsapp-audio-player-box">
                            <audio controls src="${msg.attachment_url}" preload="metadata" style="max-width: 230px; height: 36px; outline: none;"></audio>
                            <a href="${msg.attachment_url}" download="${escapeHtmlText(msg.attachment_name)}" class="btn btn-sm btn-link p-1 text-decoration-none text-body" title="تحميل">
                                <i class="fas fa-arrow-down"></i>
                            </a>
                        </div>
                    </div>
                `;
            } else {
                attachmentHtml = `
                    <div class="mt-1.5">
                        <a href="${msg.attachment_url}" download="${escapeHtmlText(msg.attachment_name)}" target="_blank" 
                           class="p-2 rounded-3 d-flex align-items-center gap-2.5 text-decoration-none my-1 whatsapp-file-box text-body">
                            <div class="rounded-circle p-2 bg-primary text-white d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; flex-shrink: 0;">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div class="flex-grow-1 overflow-hidden" style="min-width: 0;">
                                <div class="fw-semibold small text-truncate" style="font-size: 0.8rem;">${escapeHtmlText(msg.attachment_name)}</div>
                                <div class="text-muted" style="font-size: 0.7rem;">{{ $msg->formatted_size }}</div>
                            </div>
                            <i class="fas fa-download opacity-50 ms-1"></i>
                        </a>
                    </div>
                `;
            }
        }

        const canEdit = msg.can_edit;
        const canDelete = msg.can_delete;
        let actionDropdownHtml = '';
        if (canEdit || canDelete) {
            actionDropdownHtml = `
                <div class="dropdown message-action-dropdown">
                    <button class="btn btn-sm btn-link text-muted p-0 px-1 border-0 shadow-none bubble-more-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-chevron-down" style="font-size: 0.65rem;"></i>
                    </button>
                    <ul class="dropdown-menu ${isMe ? 'dropdown-menu-start' : 'dropdown-menu-end'} shadow border-0 py-1" style="font-size: 0.8rem; z-index: 1040;">
                        ${canEdit ? `
                            <li>
                                <a class="dropdown-item py-1.5" href="javascript:void(0)" onclick="startEditMessage(${msg.id})">
                                    <i class="fas fa-pencil-alt text-primary me-2"></i> تعديل الرسالة
                                </a>
                            </li>
                        ` : ''}
                        ${canDelete ? `
                            <li>
                                <a class="dropdown-item py-1.5 text-danger" href="javascript:void(0)" onclick="deleteMessage(${msg.id})">
                                    <i class="fas fa-trash-alt me-2"></i> حذف الرسالة
                                </a>
                            </li>
                        ` : ''}
                    </ul>
                </div>
            `;
        }

        const editedBadgeHtml = msg.is_edited ? `
            <span class="edited-badge text-muted" title="تم التعديل: ${msg.edited_at || ''}">مُعدلة</span>
            <span>•</span>
        ` : '';

        wrapper.innerHTML = `
            <div class="whatsapp-bubble ${isMe ? 'bubble-me' : 'bubble-other'} shadow-sm position-relative">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                    <span class="fw-bold bubble-sender-name" style="font-size: 0.75rem;">
                        ${escapeHtmlText(msg.role_label)}
                    </span>
                    ${actionDropdownHtml}
                </div>

                <div id="bubble_content_${msg.id}">
                    ${msg.message ? `<p class="mb-0 text-break bubble-text" id="msg_text_${msg.id}" style="white-space: pre-wrap; word-break: break-word;">${escapeHtmlText(msg.message)}</p>` : ''}
                    ${attachmentHtml}
                </div>

                <div class="d-flex align-items-center justify-content-end gap-1 mt-1 bubble-meta">
                    ${editedBadgeHtml}
                    <span class="bubble-time">${msg.time || msg.created_at}</span>
                    ${isMe ? '<i class="fas fa-check-double text-primary ms-1" style="font-size: 0.65rem;"></i>' : ''}
                </div>
            </div>
        `;

        container.appendChild(wrapper);
    }

    // Polling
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
                    } else {
                        renderSingleMessage(msg);
                    }
                });

                if (hasNew) {
                    studentLatestMsgId = newLatestId;
                    scrollChatToBottom(true);
                }

                const countText = document.getElementById('messagesCountText');
                if (countText) {
                    countText.textContent = `${messages.length} رسائل`;
                }
            }

            const statusBadge = document.getElementById('discussionStatusBadge');
            if (statusBadge && data.status) {
                if (data.status === 'answered') {
                    statusBadge.innerHTML = `
                        <span class="badge bg-success bg-opacity-15 text-success rounded-pill px-2.5 py-1" style="font-size: 0.75rem;">
                            <i class="fas fa-check-double me-1"></i> تم الرد
                        </span>
                    `;
                } else {
                    statusBadge.innerHTML = `
                        <span class="badge bg-warning bg-opacity-15 text-warning rounded-pill px-2.5 py-1" style="font-size: 0.75rem;">
                            <i class="fas fa-clock me-1"></i> بانتظار الرد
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

    // Submit Reply
    function submitStudentReply() {
        const input = document.getElementById('replyMessageInput');
        const submitBtn = document.getElementById('replySubmitBtn');
        const messageText = input ? input.value.trim() : '';

        if (!messageText && !stagedAttachment) {
            if (input) input.focus();
            return;
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

        const formData = new FormData();
        if (messageText) {
            formData.append('message', messageText);
        }
        if (stagedAttachment && stagedAttachment.file) {
            formData.append('attachment', stagedAttachment.file);
        }

        fetch(`{{ route('student.discussions.reply', $discussion) }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i>';

            if (data.success) {
                if (input) {
                    input.value = '';
                    input.style.height = '42px';
                }
                clearStagedAttachment();

                if (data.data) {
                    renderSingleMessage(data.data);
                    if (data.data.id > studentLatestMsgId) {
                        studentLatestMsgId = data.data.id;
                    }
                    scrollChatToBottom(true);
                }
                pollDiscussionMessages();
            } else {
                alert(data.message || 'حدث خطأ أثناء الإرسال');
            }
        })
        .catch(err => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i>';
            console.error('Reply send error:', err);
            alert('حدث خطأ أثناء إرسال الرد.');
        });
    }

    // Message Inline Editing
    let activeEditingMsgId = null;
    let originalMsgText = '';

    function startEditMessage(msgId) {
        if (activeEditingMsgId && activeEditingMsgId !== msgId) {
            cancelEditMessage(activeEditingMsgId);
        }

        const textEl = document.getElementById(`msg_text_${msgId}`);
        const bubble = document.getElementById(`bubble_content_${msgId}`) || document.querySelector(`[data-msg-id="${msgId}"] .whatsapp-bubble`);
        if (!bubble) return;

        activeEditingMsgId = msgId;
        originalMsgText = textEl ? textEl.textContent.trim() : '';

        let editBox = document.getElementById(`edit_box_${msgId}`);
        if (!editBox) {
            editBox = document.createElement('div');
            editBox.id = `edit_box_${msgId}`;
            editBox.className = 'edit-box mt-2 p-2 rounded-3 bg-body shadow-sm border';
            editBox.innerHTML = `
                <div class="fw-semibold small text-primary mb-1" style="font-size: 0.75rem;">
                    <i class="fas fa-pencil-alt me-1"></i> تعديل نص الرسالة:
                </div>
                <textarea class="form-control rounded-2 mb-2" id="edit_textarea_${msgId}" rows="2" style="font-size: 0.88rem;">${escapeHtmlText(originalMsgText)}</textarea>
                <div class="d-flex justify-content-end gap-1.5">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-0.5" style="font-size: 0.75rem;" onclick="cancelEditMessage(${msgId})">إلغاء</button>
                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 py-0.5" id="edit_save_btn_${msgId}" style="font-size: 0.75rem;" onclick="saveEditMessage(${msgId})">حفظ</button>
                </div>
            `;
            bubble.appendChild(editBox);
        } else {
            editBox.classList.remove('d-none');
            const ta = document.getElementById(`edit_textarea_${msgId}`);
            if (ta) ta.value = originalMsgText;
        }

        if (textEl) textEl.classList.add('d-none');
        const ta = document.getElementById(`edit_textarea_${msgId}`);
        if (ta) {
            ta.focus();
            ta.setSelectionRange(ta.value.length, ta.value.length);
        }
    }

    function cancelEditMessage(msgId) {
        const textEl = document.getElementById(`msg_text_${msgId}`);
        const editBox = document.getElementById(`edit_box_${msgId}`);
        if (editBox) editBox.remove();
        if (textEl) textEl.classList.remove('d-none');
        activeEditingMsgId = null;
    }

    function saveEditMessage(msgId) {
        const textarea = document.getElementById(`edit_textarea_${msgId}`);
        if (!textarea) return;

        const newText = textarea.value.trim();
        if (!newText) {
            alert('لا يمكن حفظ الرسالة فارغة.');
            return;
        }

        const saveBtn = document.getElementById(`edit_save_btn_${msgId}`);
        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        }

        fetch(`/student/discussions/${discussionId}/messages/${msgId}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ message: newText })
        })
        .then(async res => {
            const data = await res.json().catch(() => null);
            if (!res.ok) {
                const errMsg = data?.message || `خطأ في الخادم (رمز ${res.status})`;
                throw new Error(errMsg);
            }
            return data;
        })
        .then(data => {
            if (data && data.success) {
                try {
                    const wrapper = document.querySelector(`[data-msg-id="${msgId}"]`);
                    const bubble = document.getElementById(`bubble_content_${msgId}`) || wrapper?.querySelector('.whatsapp-bubble');
                    let textEl = document.getElementById(`msg_text_${msgId}`);

                    if (textEl) {
                        textEl.textContent = newText;
                        textEl.classList.remove('d-none');
                    } else if (bubble) {
                        const newP = document.createElement('p');
                        newP.id = `msg_text_${msgId}`;
                        newP.className = 'mb-0 text-break bubble-text';
                        newP.style.whiteSpace = 'pre-wrap';
                        newP.style.wordBreak = 'break-word';
                        newP.textContent = newText;
                        bubble.prepend(newP);
                    }

                    const editBox = document.getElementById(`edit_box_${msgId}`);
                    if (editBox) editBox.remove();

                    if (wrapper) {
                        const metaRow = wrapper.querySelector('.bubble-meta');
                        if (metaRow && !metaRow.querySelector('.edited-badge')) {
                            const badge = document.createElement('span');
                            badge.className = 'edited-badge text-muted';
                            badge.title = `تم التعديل: ${data.data?.edited_at || ''}`;
                            badge.textContent = 'مُعدلة';
                            const dot = document.createElement('span');
                            dot.textContent = ' • ';
                            metaRow.prepend(dot);
                            metaRow.prepend(badge);
                        }
                    }
                } catch (domErr) {
                    console.warn('DOM update warning:', domErr);
                }
                activeEditingMsgId = null;
            } else {
                alert(data?.message || 'حدث خطأ أثناء تعديل الرسالة');
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'حفظ';
                }
            }
        })
        .catch(err => {
            console.error('Edit error:', err);
            alert('حدث خطأ أثناء حفظ التعديل: ' + (err.message || 'يرجى التحقق من الاتصال بالإنترنت'));
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.textContent = 'حفظ';
            }
        });
    }

    // Message Deletion
    function deleteMessage(msgId) {
        if (!confirm('هل أنت متأكد من حذف هذه الرسالة؟')) return;

        fetch(`/student/discussions/${discussionId}/messages/${msgId}`, {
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
                const msgEl = document.querySelector(`[data-msg-id="${msgId}"]`);
                if (msgEl) {
                    msgEl.style.transition = 'all 0.25s ease';
                    msgEl.style.opacity = '0';
                    msgEl.style.transform = 'scale(0.9)';
                    setTimeout(() => {
                        msgEl.remove();
                        const countText = document.getElementById('messagesCountText');
                        if (countText && typeof data.remaining_count !== 'undefined') {
                            countText.textContent = `${data.remaining_count} رسائل`;
                        }
                    }, 250);
                }
            } else {
                alert(data.message || 'حدث خطأ أثناء حذف الرسالة');
            }
        })
        .catch(err => {
            console.error('Delete error:', err);
            alert('حدث خطأ أثناء محاولة حذف الرسالة.');
        });
    }

    // Entire Discussion Deletion
    function confirmDeleteEntireDiscussion() {
        if (!confirm('هل أنت متأكد من حذف هذه المحادثة نهائياً؟\nسيتم حذف جميع الرسائل والملفات المرفقة بها نهائياً من النظام.')) {
            return;
        }

        fetch(`{{ route('student.discussions.destroy', $discussion) }}`, {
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
                alert(data.message || 'تم حذف المحادثة بالكامل بنجاح.');
                window.location.href = data.redirect_url || `{{ route('student.discussions.index') }}`;
            } else {
                alert(data.message || 'حدث خطأ أثناء محاولة حذف المحادثة.');
            }
        })
        .catch(err => {
            console.error('Delete discussion error:', err);
            alert('حدث خطأ أثناء محاولة حذف المحادثة.');
        });
    }

    // Init
    document.addEventListener('DOMContentLoaded', function() {
        if (window.scrollTo) window.scrollTo(0, 0);
        scrollChatToBottom(false);
        setTimeout(() => scrollChatToBottom(false), 80);
        setTimeout(() => scrollChatToBottom(false), 300);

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
    /* Always hide footer on discussion chat screens */
    footer.footer {
        display: none !important;
    }

    /* WhatsApp Chat Card & Stream Layout */
    .whatsapp-chat-card {
        background: var(--bs-card-bg, #ffffff);
        display: flex !important;
        flex-direction: column !important;
    }

    @media (min-width: 769px) {
        .main-content {
            height: calc(100vh - 80px) !important;
            min-height: calc(100vh - 80px) !important;
            max-height: calc(100vh - 80px) !important;
            overflow: hidden !important;
            display: flex !important;
            flex-direction: column !important;
        }
        .whatsapp-page-wrapper {
            height: 100% !important;
            max-height: 100% !important;
            display: flex !important;
            flex-direction: column !important;
            padding-top: 10px !important;
            padding-bottom: 10px !important;
        }
        .whatsapp-chat-card {
            height: 100% !important;
            max-height: 100% !important;
            min-height: 0 !important;
            border-radius: 16px;
            flex: 1 1 0% !important;
            overflow: hidden !important;
        }
    }

    @media (max-width: 768px) {
        html, body {
            height: 100% !important;
            height: 100dvh !important;
            overflow: hidden !important;
            overscroll-behavior: none !important;
        }
        .app-container, .main-wrapper {
            height: 100% !important;
            height: 100dvh !important;
            overflow: hidden !important;
        }
        .main-content {
            margin-top: 56px !important;
            height: calc(100dvh - 56px) !important;
            min-height: calc(100dvh - 56px) !important;
            max-height: calc(100dvh - 56px) !important;
            padding: 0 !important;
            margin-bottom: 0 !important;
            overflow: hidden !important;
            display: flex !important;
            flex-direction: column !important;
        }
        .whatsapp-page-wrapper {
            padding: 0 !important;
            margin: 0 !important;
            height: 100% !important;
            max-height: 100% !important;
            width: 100% !important;
            max-width: 100% !important;
            display: flex !important;
            flex-direction: column !important;
            flex: 1 1 0% !important;
            overflow: hidden !important;
        }
        .whatsapp-chat-card {
            border-radius: 0 !important;
            border: none !important;
            box-shadow: none !important;
            height: 100% !important;
            max-height: 100% !important;
            min-height: 0 !important;
            flex: 1 1 0% !important;
            overflow: hidden !important;
        }
        .whatsapp-header {
            padding: 8px 12px !important;
        }
        .whatsapp-bottom-bar {
            padding: 6px 8px !important;
        }
    }

    .whatsapp-header {
        background: var(--bs-tertiary-bg, #f8fafc);
        flex-shrink: 0 !important;
        z-index: 10;
    }

    .whatsapp-chat-stream {
        flex: 1 1 0% !important;
        min-height: 0 !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        -webkit-overflow-scrolling: touch;
        background-color: var(--bs-tertiary-bg, #efeae2);
        background-image: radial-gradient(rgba(0, 0, 0, 0.04) 1px, transparent 0);
        background-size: 16px 16px;
    }
    [data-bs-theme="dark"] .whatsapp-chat-stream {
        background-color: #0b141a;
        background-image: radial-gradient(rgba(255, 255, 255, 0.04) 1px, transparent 0);
    }

    /* WhatsApp Message Bubbles */
    .whatsapp-bubble {
        max-width: 82%;
        min-width: 140px;
        padding: 8px 12px 6px 12px;
        border-radius: 12px;
        font-size: 0.9rem;
    }
    @media (min-width: 768px) {
        .whatsapp-bubble {
            max-width: 70%;
        }
    }

    /* Me (Student - Green/Blue Bubble) */
    .bubble-me {
        background: #d9fdd3;
        color: #111b21;
        border-bottom-left-radius: 2px !important;
    }
    [data-bs-theme="dark"] .bubble-me {
        background: #005c4b;
        color: #e9edef;
    }
    .bubble-me .bubble-sender-name {
        color: #008069;
    }
    [data-bs-theme="dark"] .bubble-me .bubble-sender-name {
        color: #25d366;
    }

    /* Other (Instructor - Clean Bubble) */
    .bubble-other {
        background: #ffffff;
        color: #111b21;
        border-bottom-right-radius: 2px !important;
        border: 1px solid rgba(0, 0, 0, 0.06);
    }
    [data-bs-theme="dark"] .bubble-other {
        background: #202c33;
        color: #e9edef;
        border-color: rgba(255, 255, 255, 0.06);
    }
    .bubble-other .bubble-sender-name {
        color: #4f46e5;
    }
    [data-bs-theme="dark"] .bubble-other .bubble-sender-name {
        color: #818cf8;
    }

    .bubble-text {
        line-height: 1.45;
        font-size: 0.88rem;
    }

    .bubble-meta {
        font-size: 0.68rem;
        opacity: 0.75;
    }

    /* Bottom Bar & WhatsApp Inputs */
    .whatsapp-bottom-bar {
        background: var(--bs-card-bg, #f0f2f5);
        flex-shrink: 0 !important;
        z-index: 20;
    }
    [data-bs-theme="dark"] .whatsapp-bottom-bar {
        background: #202c33;
    }

    .whatsapp-textarea {
        background: #ffffff;
        color: #111b21;
        border: 1px solid rgba(0, 0, 0, 0.1);
        border-radius: 20px !important;
        padding: 8px 14px;
        font-size: 0.92rem;
        resize: none;
        height: 40px;
        min-height: 40px;
        line-height: 1.35;
    }
    [data-bs-theme="dark"] .whatsapp-textarea {
        background: #2a3942;
        color: #e9edef;
        border-color: transparent;
    }
    .whatsapp-textarea:focus {
        box-shadow: none;
        border-color: #00a884;
    }

    /* Round WhatsApp Icon Buttons - Strict circles without distortion */
    .whatsapp-icon-btn {
        width: 40px !important;
        height: 40px !important;
        min-width: 40px !important;
        max-width: 40px !important;
        min-height: 40px !important;
        max-height: 40px !important;
        padding: 0 !important;
        border-radius: 50% !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex-shrink: 0 !important;
        border: none !important;
        line-height: 1 !important;
        box-sizing: border-box !important;
        aspect-ratio: 1 / 1 !important;
        box-shadow: none !important;
        transition: transform 0.15s ease, background-color 0.15s ease;
    }
    .whatsapp-icon-btn i {
        font-size: 1rem;
        line-height: 1;
        margin: 0 !important;
    }
    .whatsapp-icon-btn:hover {
        transform: scale(1.05);
    }
    .whatsapp-icon-btn:active {
        transform: scale(0.95);
    }

    @media (max-width: 576px) {
        .whatsapp-icon-btn {
            width: 38px !important;
            height: 38px !important;
            min-width: 38px !important;
            max-width: 38px !important;
            min-height: 38px !important;
            max-height: 38px !important;
        }
        .whatsapp-icon-btn i {
            font-size: 0.92rem;
        }
        .whatsapp-textarea {
            font-size: 0.88rem !important;
            padding: 8px 12px !important;
            height: 38px !important;
            min-height: 38px !important;
        }
    }

    .whatsapp-attach-btn {
        background: rgba(0, 0, 0, 0.05);
        color: #54656f;
    }
    [data-bs-theme="dark"] .whatsapp-attach-btn {
        background: #2a3942;
        color: #8696a0;
    }

    .whatsapp-mic-btn {
        background: rgba(239, 68, 68, 0.12);
        color: #ef4444;
    }
    [data-bs-theme="dark"] .whatsapp-mic-btn {
        background: #2a3942;
        color: #f87171;
    }

    .whatsapp-send-btn {
        background: #00a884 !important;
    }
    [data-bs-theme="dark"] .whatsapp-send-btn {
        background: #00a884 !important;
    }

    /* WhatsApp Floating Attachment Popup */
    .whatsapp-attach-popup {
        position: absolute;
        bottom: calc(100% + 8px);
        right: 0;
        background: #ffffff;
        border-radius: 16px;
        padding: 8px;
        min-width: 170px;
        z-index: 1060;
        display: flex;
        flex-direction: column;
        gap: 4px;
        border: 1px solid rgba(0, 0, 0, 0.08);
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.2);
        animation: scaleInAttach 0.18s ease-out;
    }
    [data-bs-theme="dark"] .whatsapp-attach-popup {
        background: #233138;
        border-color: rgba(255, 255, 255, 0.08);
    }
    @keyframes scaleInAttach {
        from { opacity: 0; transform: scale(0.85) translateY(10px); }
        to { opacity: 1; transform: scale(1) translateY(0); }
    }

    .whatsapp-attach-option {
        display: flex;
        align-items: center;
        gap: 12px;
        background: transparent;
        border: none;
        padding: 8px 12px;
        border-radius: 10px;
        color: inherit;
        font-size: 0.85rem;
        font-weight: 600;
        text-align: right;
        width: 100%;
        transition: background-color 0.15s ease;
    }
    .whatsapp-attach-option:hover {
        background: rgba(0, 0, 0, 0.05);
    }
    [data-bs-theme="dark"] .whatsapp-attach-option:hover {
        background: rgba(255, 255, 255, 0.07);
    }

    .attach-circle-icon {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        font-size: 0.85rem;
        flex-shrink: 0;
    }
    .bg-pink { background: linear-gradient(135deg, #ec4899, #be185d); }
    .bg-orange { background: linear-gradient(135deg, #f97316, #c2410c); }
    .bg-indigo { background: linear-gradient(135deg, #6366f1, #4338ca); }

    /* Recording Row */
    .voice-recording-row {
        background: rgba(239, 68, 68, 0.08);
        border-color: rgba(239, 68, 68, 0.25) !important;
        height: 44px;
    }
    .recording-dot-pulse {
        display: inline-block;
        width: 11px;
        height: 11px;
        background-color: #ef4444;
        border-radius: 50%;
        animation: pulseDot 1s infinite ease-in-out;
    }
    @keyframes pulseDot {
        0% { transform: scale(0.9); opacity: 1; }
        50% { transform: scale(1.3); opacity: 0.6; }
        100% { transform: scale(0.9); opacity: 1; }
    }

    .staged-attachment-card {
        background: rgba(0, 168, 132, 0.08);
        border-color: rgba(0, 168, 132, 0.25) !important;
    }

    .whatsapp-audio-player-box {
        background: rgba(0, 0, 0, 0.06);
    }
    [data-bs-theme="dark"] .whatsapp-audio-player-box {
        background: rgba(0, 0, 0, 0.2);
    }

    .whatsapp-file-box {
        background: rgba(0, 0, 0, 0.04);
        border: 1px solid rgba(0, 0, 0, 0.08);
    }
    [data-bs-theme="dark"] .whatsapp-file-box {
        background: rgba(0, 0, 0, 0.18);
        border-color: rgba(255, 255, 255, 0.08);
    }

    .bubble-more-btn {
        opacity: 0.35;
        transition: opacity 0.15s ease;
    }
    .message-wrapper:hover .bubble-more-btn {
        opacity: 0.9;
    }
</style>
@endsection
