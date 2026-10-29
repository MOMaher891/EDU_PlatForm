<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonDiscussion;
use App\Models\LessonDiscussionMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LessonDiscussionController extends Controller
{
    /**
     * Send a message from within the lesson page (Student).
     */
    public function sendFromLesson(Request $request, Lesson $lesson)
    {
        $request->validate([
            'message' => 'nullable|string|max:5000',
            'attachment' => 'nullable|file|max:25600',
        ]);

        if (trim((string)$request->message) === '' && !$request->hasFile('attachment')) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'يرجى كتابة رسالتك أو استفسارك أولاً أو إرفاق ملف / تسجيل صوتي',
                ], 422);
            }
            return back()->withErrors(['message' => 'يرجى كتابة رسالتك أو استفسارك أولاً']);
        }

        $user = Auth::user();

        // Find or create the discussion thread for this student on this lesson
        $discussion = LessonDiscussion::firstOrCreate(
            [
                'course_id' => $lesson->course_id,
                'lesson_id' => $lesson->id,
                'student_id' => $user->id,
            ],
            [
                'instructor_id' => $lesson->course->instructor_id,
                'status' => 'pending',
                'last_reply_at' => now(),
            ]
        );

        $discussion->update([
            'status' => 'pending',
            'last_reply_at' => now(),
        ]);

        $attachmentData = $this->handleAttachmentUpload($request, $discussion);

        $message = $discussion->messages()->create(array_merge([
            'user_id' => $user->id,
            'message' => $request->message ?? '',
            'is_read' => false,
        ], $attachmentData));

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'تم إرسال استفسارك للمدرس بنجاح',
                'data' => $this->formatMessageData($message, $user, $discussion),
            ]);
        }

        return back()->with('success', 'تم إرسال استفسارك للمدرس بنجاح');
    }

    /**
     * Get the discussion thread and messages for current lesson (AJAX for student).
     */
    public function getLessonDiscussion(Lesson $lesson)
    {
        $user = Auth::user();

        $discussion = LessonDiscussion::with(['messages.user', 'instructor'])
            ->where('course_id', $lesson->course_id)
            ->where('lesson_id', $lesson->id)
            ->where('student_id', $user->id)
            ->first();

        if ($discussion) {
            // Mark any unread replies from instructor as read
            $discussion->markAsReadFor($user);
        }

        $latestId = $discussion ? ($discussion->messages->last()?->id ?? 0) : 0;

        return response()->json([
            'success' => true,
            'has_discussion' => (bool)$discussion,
            'discussion_id' => $discussion?->id,
            'latest_id' => $latestId,
            'status' => $discussion?->status ?? 'new',
            'status_label' => match($discussion?->status) {
                'answered' => 'تم الرد من المدرس',
                'pending' => 'بانتظار رد المدرس',
                default => 'ابدأ محادثة مع المدرس',
            },
            'messages' => $discussion ? $discussion->messages->map(function ($msg) use ($user, $discussion) {
                return $this->formatMessageData($msg, $user, $discussion);
            }) : [],
        ]);
    }

    /**
     * List all student discussions (Student portal page).
     */
    public function indexStudent(Request $request)
    {
        $user = Auth::user();

        $query = LessonDiscussion::with(['course', 'lesson', 'instructor', 'latestMessage'])
            ->where('student_id', $user->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('course_id')) {
            $query->where('course_id', $request->course_id);
        }

        $discussions = $query->orderByDesc('last_reply_at')->paginate(15);
        $enrolledCourses = $user->enrolledCourses()->get();

        return view('student.discussions.index', compact('discussions', 'enrolledCourses'));
    }

    /**
     * Show detailed discussion chat for student.
     */
    public function showStudent(LessonDiscussion $discussion)
    {
        $user = Auth::user();

        abort_if($discussion->student_id !== $user->id, 403);

        $discussion->load(['course', 'lesson', 'instructor', 'messages.user']);
        $discussion->markAsReadFor($user);

        return view('student.discussions.show', compact('discussion'));
    }

    /**
     * Reply to discussion (Student).
     */
    public function replyStudent(Request $request, LessonDiscussion $discussion)
    {
        $user = Auth::user();

        abort_if($discussion->student_id !== $user->id, 403);

        $request->validate([
            'message' => 'nullable|string|max:5000',
            'attachment' => 'nullable|file|max:25600',
        ]);

        if (trim((string)$request->message) === '' && !$request->hasFile('attachment')) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'يرجى كتابة رسالتك أو إرفاق ملف / تسجيل صوتي',
                ], 422);
            }
            return back()->withErrors(['message' => 'يرجى كتابة رسالتك أو إرفاق ملف / تسجيل صوتي']);
        }

        $attachmentData = $this->handleAttachmentUpload($request, $discussion);

        $msg = $discussion->messages()->create(array_merge([
            'user_id' => $user->id,
            'message' => $request->message ?? '',
            'is_read' => false,
        ], $attachmentData));

        $discussion->update([
            'status' => 'pending',
            'last_reply_at' => now(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'تم إرسال ردك للمدرس بنجاح',
                'data' => $this->formatMessageData($msg, $user, $discussion),
            ]);
        }

        return back()->with('success', 'تم إرسال ردك للمدرس بنجاح');
    }

    /**
     * List all discussions for instructor (Instructor portal).
     */
    public function indexInstructor(Request $request)
    {
        $user = Auth::user();

        $query = LessonDiscussion::with(['course', 'lesson', 'student', 'latestMessage']);

        if (!$user->isAdmin()) {
            $query->where('instructor_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('course_id')) {
            $query->where('course_id', $request->course_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('student', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                       ->orWhere('email', 'like', "%{$search}%");
                })->orWhereHas('lesson', function ($lq) use ($search) {
                    $lq->where('title', 'like', "%{$search}%");
                });
            });
        }

        $discussions = $query->orderByDesc('last_reply_at')->paginate(15);
        $courses = $user->isAdmin() ? Course::all() : Course::where('instructor_id', $user->id)->get();
        $pendingCount = LessonDiscussion::query()
            ->when(!$user->isAdmin(), fn($q) => $q->where('instructor_id', $user->id))
            ->where('status', 'pending')
            ->count();

        return view('instructor.discussions.index', compact('discussions', 'courses', 'pendingCount'));
    }

    /**
     * Show detailed discussion chat for instructor.
     */
    public function showInstructor(LessonDiscussion $discussion)
    {
        $user = Auth::user();

        abort_if(!$user->isAdmin() && $discussion->instructor_id !== $user->id, 403);

        $discussion->load(['course', 'lesson', 'student', 'messages.user']);
        $discussion->markAsReadFor($user);

        return view('instructor.discussions.show', compact('discussion'));
    }

    /**
     * Reply to discussion (Instructor).
     */
    public function replyInstructor(Request $request, LessonDiscussion $discussion)
    {
        $user = Auth::user();

        abort_if(!$user->isAdmin() && $discussion->instructor_id !== $user->id, 403);

        $request->validate([
            'message' => 'nullable|string|max:5000',
            'attachment' => 'nullable|file|max:25600',
        ]);

        if (trim((string)$request->message) === '' && !$request->hasFile('attachment')) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'يرجى كتابة نص الرد أو إرفاق ملف / تسجيل صوتي',
                ], 422);
            }
            return back()->withErrors(['message' => 'يرجى كتابة نص الرد أو إرفاق ملف / تسجيل صوتي']);
        }

        $attachmentData = $this->handleAttachmentUpload($request, $discussion);

        $msg = $discussion->messages()->create(array_merge([
            'user_id' => $user->id,
            'message' => $request->message ?? '',
            'is_read' => false,
        ], $attachmentData));

        $discussion->update([
            'status' => 'answered',
            'last_reply_at' => now(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'تم إرسال الرد للطالب بنجاح',
                'data' => $this->formatMessageData($msg, $user, $discussion),
            ]);
        }

        return back()->with('success', 'تم إرسال الرد للطالب بنجاح');
    }

    /**
     * Get all messages for a discussion (Realtime polling for student/instructor).
     */
    public function getMessages(Request $request, LessonDiscussion $discussion)
    {
        $user = Auth::user();

        $isStudent = $discussion->student_id === $user->id;
        $isInstructor = $discussion->instructor_id === $user->id || $user->isAdmin();

        abort_if(!$isStudent && !$isInstructor, 403);

        $discussion->markAsReadFor($user);

        $messages = $discussion->messages()
            ->with('user')
            ->orderBy('id', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'status' => $discussion->status,
            'status_label' => match($discussion->status) {
                'answered' => 'تم الرد من المدرس',
                'pending' => 'بانتظار رد المدرس',
                default => 'محادثة جارية',
            },
            'latest_id' => $messages->last()?->id ?? 0,
            'messages' => $messages->map(function ($msg) use ($user, $discussion) {
                return $this->formatMessageData($msg, $user, $discussion);
            }),
        ]);
    }

    /**
     * Get unread or pending discussions count for navbar (Realtime).
     */
    public function unreadCount()
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['count' => 0, 'formatted' => '0']);
        }

        if ($user->isInstructor() || $user->isAdmin()) {
            $count = LessonDiscussion::query()
                ->when(!$user->isAdmin(), fn($q) => $q->where('instructor_id', $user->id))
                ->where('status', 'pending')
                ->count();

            return response()->json([
                'success' => true,
                'role' => 'instructor',
                'count' => $count,
                'formatted' => $count > 99 ? '99+' : (string)$count,
            ]);
        }

        // Student
        $count = LessonDiscussion::where('student_id', $user->id)
            ->whereHas('messages', function ($q) use ($user) {
                $q->where('user_id', '!=', $user->id)->where('is_read', false);
            })->count();

        return response()->json([
            'success' => true,
            'role' => 'student',
            'count' => $count,
            'formatted' => $count > 99 ? '99+' : (string)$count,
        ]);
    }

    /**
     * Update an existing message text.
     */
    public function updateMessage(Request $request, LessonDiscussion $discussion, LessonDiscussionMessage $message)
    {
        $user = Auth::user();

        abort_if($message->lesson_discussion_id !== $discussion->id, 404);
        abort_if($message->user_id !== $user->id, 403, 'غير مصرح لك بتعديل هذه الرسالة');

        $request->validate([
            'message' => 'required|string|min:1|max:5000',
        ], [
            'message.required' => 'يرجى كتابة نص الرسالة المعدلة',
        ]);

        $message->update([
            'message' => $request->message,
            'edited_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم تعديل الرسالة بنجاح',
            'data' => $this->formatMessageData($message, $user, $discussion),
        ]);
    }

    /**
     * Delete a message from the discussion.
     */
    public function destroyMessage(Request $request, LessonDiscussion $discussion, LessonDiscussionMessage $message)
    {
        $user = Auth::user();

        abort_if($message->lesson_discussion_id !== $discussion->id, 404);

        $canDelete = $message->user_id === $user->id 
            || $discussion->instructor_id === $user->id 
            || $user->isAdmin();

        abort_if(!$canDelete, 403, 'غير مصرح لك بحذف هذه الرسالة');

        if ($message->attachment_path && Storage::disk('public')->exists($message->attachment_path)) {
            Storage::disk('public')->delete($message->attachment_path);
        }

        $message->delete();

        // Update discussion last_reply_at
        $latestRemaining = $discussion->messages()->latest()->first();
        $discussion->update([
            'last_reply_at' => $latestRemaining?->created_at ?? $discussion->created_at,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم حذف الرسالة بنجاح',
            'remaining_count' => $discussion->messages()->count(),
        ]);
    }

    /**
     * Delete an entire discussion along with all its messages and attachments.
     */
    public function destroyDiscussion(Request $request, LessonDiscussion $discussion)
    {
        $user = Auth::user();

        $canDelete = $discussion->student_id === $user->id 
            || $discussion->instructor_id === $user->id 
            || $user->isAdmin();

        abort_if(!$canDelete, 403, 'غير مصرح لك بحذف هذه المحادثة');

        // Delete all attachment files from storage
        foreach ($discussion->messages as $msg) {
            if ($msg->attachment_path && Storage::disk('public')->exists($msg->attachment_path)) {
                Storage::disk('public')->delete($msg->attachment_path);
            }
        }

        // Delete messages (and discussion via cascade or explicit)
        $discussion->messages()->delete();
        $discussion->delete();

        $redirectUrl = $user->isStudent() 
            ? route('student.discussions.index') 
            : route('instructor.discussions.index');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'تم حذف المحادثة بالكامل بنجاح',
                'redirect_url' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)->with('success', 'تم حذف المحادثة بالكامل بنجاح');
    }

    /**
     * Handle attachment file upload for discussion messages.
     */
    protected function handleAttachmentUpload(Request $request, LessonDiscussion $discussion): array
    {
        if (!$request->hasFile('attachment')) {
            return [];
        }

        $file = $request->file('attachment');
        if (!$file->isValid()) {
            return [];
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType() ?: '';
        $originalName = $file->getClientOriginalName() ?: ('file_' . time() . '.' . $extension);
        $size = $file->getSize() ?: 0;

        // Determine type: audio, image, file
        $type = 'file';
        $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        $audioExts = ['mp3', 'wav', 'ogg', 'm4a', 'webm', 'aac', 'flac', 'oga', 'weba'];

        if (str_starts_with($mime, 'image/') || in_array($extension, $imageExts)) {
            $type = 'image';
        } elseif (
            str_starts_with($mime, 'audio/') || 
            in_array($extension, $audioExts) || 
            ($mime === 'video/webm' && str_contains($originalName, 'voice_'))
        ) {
            $type = 'audio';
        }

        $path = $file->store("discussions/{$discussion->id}", 'public');

        return [
            'attachment_type' => $type,
            'attachment_path' => $path,
            'attachment_name' => $originalName,
            'attachment_size' => $size,
        ];
    }

    /**
     * Format a message for JSON API response.
     */
    protected function formatMessageData(LessonDiscussionMessage $msg, $currentUser, LessonDiscussion $discussion): array
    {
        $isMe = $msg->user_id === $currentUser->id;
        $isMsgFromInstructor = $msg->user_id === $discussion->instructor_id || ($msg->user && $msg->user->isAdmin());

        return [
            'id' => $msg->id,
            'message' => $msg->message ?? '',
            'created_at' => $msg->created_at->format('h:i A - Y/m/d'),
            'time' => $msg->created_at->format('h:i A'),
            'time_ago' => $msg->created_at->diffForHumans(),
            'user_id' => $msg->user_id,
            'user_name' => $msg->user?->name ?? 'مستخدم',
            'is_me' => $isMe,
            'is_student' => !$isMsgFromInstructor,
            'is_instructor' => $isMsgFromInstructor,
            'role_label' => $isMe 
                ? 'أنت' 
                : ($isMsgFromInstructor ? 'المدرس (' . ($msg->user?->name ?? '') . ')' : 'الطالب: ' . ($msg->user?->name ?? '')),
            'has_attachment' => !empty($msg->attachment_path),
            'attachment_type' => $msg->attachment_type,
            'attachment_url' => $msg->attachment_url,
            'attachment_name' => $msg->attachment_name,
            'attachment_size' => $msg->formatted_size,
            'is_edited' => $msg->is_edited,
            'edited_at' => $msg->edited_at ? $msg->edited_at->format('h:i A - Y/m/d') : null,
            'can_edit' => $msg->user_id === $currentUser->id,
            'can_delete' => $msg->user_id === $currentUser->id || $discussion->instructor_id === $currentUser->id || $currentUser->isAdmin(),
        ];
    }
}
