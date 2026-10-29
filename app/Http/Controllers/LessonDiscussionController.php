<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonDiscussion;
use App\Models\LessonDiscussionMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LessonDiscussionController extends Controller
{
    /**
     * Send a message from within the lesson page (Student).
     */
    public function sendFromLesson(Request $request, Lesson $lesson)
    {
        $request->validate([
            'message' => 'required|string|min:2|max:5000',
        ], [
            'message.required' => 'يرجى كتابة رسالتك أو استفسارك أولاً',
            'message.min' => 'يجب أن تحتوي الرسالة على حرفين على الأقل',
        ]);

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

        $message = $discussion->messages()->create([
            'user_id' => $user->id,
            'message' => $request->message,
            'is_read' => false,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'تم إرسال استفسارك للمدرس بنجاح',
                'data' => [
                    'id' => $message->id,
                    'message' => $message->message,
                    'created_at' => $message->created_at->diffForHumans(),
                    'user_name' => $user->name,
                    'is_student' => true,
                ],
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
            'messages' => $discussion ? $discussion->messages->map(function ($msg) use ($user) {
                return [
                    'id' => $msg->id,
                    'message' => $msg->message,
                    'created_at' => $msg->created_at->diffForHumans(),
                    'time' => $msg->created_at->format('h:i A'),
                    'user_name' => $msg->user->name,
                    'is_me' => $msg->user_id === $user->id,
                    'role_label' => $msg->user_id === $user->id ? 'أنت' : 'المدرس (' . $msg->user->name . ')',
                ];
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
            'message' => 'required|string|min:2|max:5000',
        ], [
            'message.required' => 'يرجى كتابة رسالتك أولاً',
        ]);

        $msg = $discussion->messages()->create([
            'user_id' => $user->id,
            'message' => $request->message,
            'is_read' => false,
        ]);

        $discussion->update([
            'status' => 'pending',
            'last_reply_at' => now(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'تم إرسال ردك للمدرس بنجاح',
                'data' => [
                    'id' => $msg->id,
                    'message' => $msg->message,
                    'created_at' => $msg->created_at->format('h:i A - Y/m/d'),
                    'user_name' => $user->name,
                    'is_me' => true,
                ],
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
            'message' => 'required|string|min:2|max:5000',
        ], [
            'message.required' => 'يرجى كتابة نص الرد أولاً',
        ]);

        $msg = $discussion->messages()->create([
            'user_id' => $user->id,
            'message' => $request->message,
            'is_read' => false,
        ]);

        $discussion->update([
            'status' => 'answered',
            'last_reply_at' => now(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'تم إرسال الرد للطالب بنجاح',
                'data' => [
                    'id' => $msg->id,
                    'message' => $msg->message,
                    'created_at' => $msg->created_at->format('h:i A - Y/m/d'),
                    'user_name' => $user->name,
                    'is_me' => true,
                ],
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
                $isMe = $msg->user_id === $user->id;
                $isMsgFromInstructor = $msg->user_id === $discussion->instructor_id || ($msg->user && $msg->user->isAdmin());
                return [
                    'id' => $msg->id,
                    'message' => $msg->message,
                    'created_at' => $msg->created_at->format('h:i A - Y/m/d'),
                    'time_ago' => $msg->created_at->diffForHumans(),
                    'user_id' => $msg->user_id,
                    'user_name' => $msg->user?->name ?? 'مستخدم',
                    'is_me' => $isMe,
                    'is_instructor' => $isMsgFromInstructor,
                    'role_label' => $isMe 
                        ? 'أنت' 
                        : ($isMsgFromInstructor ? 'المدرس (' . ($msg->user?->name ?? '') . ')' : 'الطالب: ' . ($msg->user?->name ?? '')),
                ];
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
}
