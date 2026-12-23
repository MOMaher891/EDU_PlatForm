<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Models\LessonPayment;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Events\StudentEnrolled;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LessonPaymentController extends Controller
{
    /**
     * Get real-time count of pending payments for badges.
     */
    public function pendingCount()
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['count' => 0, 'formatted' => '0']);
        }

        if ($user->role === 'admin' || $user->role === 'superadmin') {
            $lessonPending = LessonPayment::where('status', 0)->count();
            $paymentPending = Payment::where('status', 'pending')->count();
            $count = $lessonPending + $paymentPending;
        } elseif ($user->role === 'instructor') {
            $count = LessonPayment::where('status', 0)
                ->whereHas('course', function ($q) use ($user) {
                    $q->where('instructor_id', $user->id);
                })
                ->count();
        } else {
            $count = 0;
        }

        return response()->json([
            'count' => $count,
            'formatted' => $count > 99 ? '99+' : (string) $count,
        ]);
    }
    // Admin listing
    public function indexAdmin(Request $request)
    {
        $query = LessonPayment::with(['student', 'course'])->orderByDesc('created_at');

        // Filters
        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        if ($request->filled('student')) {
            $term = trim($request->input('student'));
            $query->whereHas('student', function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('email', 'like', "%{$term}%");
            });
        }

        if ($request->filled('course')) {
            $term = trim($request->input('course'));
            $query->whereHas('course', function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%");
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $payments = $query->paginate(20)->appends($request->query());

        return view('admin.lesson_payments.index', [
            'payments' => $payments,
            'filters' => [
                'status' => $request->input('status'),
                'student' => $request->input('student'),
                'course' => $request->input('course'),
                'date_from' => $request->input('date_from'),
                'date_to' => $request->input('date_to'),
            ],
        ]);
    }

    // Admin show
    public function showAdmin(LessonPayment $payment)
    {
        $payment->load(['student', 'course']);
        return view('admin.lesson_payments.show', compact('payment'));
    }

    // Instructor listing (only their courses)
    public function indexInstructor(Request $request)
    {
        $userId = Auth::id();
        $payments = LessonPayment::with(['student', 'course'])
            ->whereHas('course', function ($q) use ($userId) {
                $q->where('instructor_id', $userId);
            })
            ->orderByDesc('created_at')
            ->paginate(20);
        return view('instructor.lesson_payments.index', compact('payments'));
    }

    // Instructor show
    public function showInstructor(LessonPayment $payment)
    {
        if ($payment->course->instructor_id !== Auth::id()) {
            abort(403);
        }
        $payment->load(['student', 'course']);
        return view('instructor.lesson_payments.show', compact('payment'));
    }

    public function create(Course $course)
    {
        $user = Auth::user();
        $accessService = app(\App\Services\SectionAccessService::class);
        $paidLessonIds = $accessService->getAccessibleLessonIds($user, $course);

        // Fetch purchased folder IDs to exclude them from the purchase options
        $purchasedFolderIds = LessonPayment::where('student_id', $user->id)
            ->where('course_id', $course->id)
            ->where('status', 1)
            ->get()
            ->flatMap(function ($p) {
                return array_filter(array_map('trim', explode(',', (string) ($p->folders_ids ?? ''))));
            })
            ->map(fn($id) => (int)$id)
            ->unique()
            ->toArray();

        // Build hierarchical folder and lesson tree for student to choose lessons to buy
        $allFolders = \App\Models\CourseFolder::where('course_id', $course->id)
            ->get()
            ->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
        $folders = \App\Models\CourseFolder::filterPublished($allFolders);
        $publishedFolderIds = $folders->pluck('id')->all();

        // Only get active lessons that are not free and not inside draft folders
        $lessons = \App\Models\Lesson::where('course_id', $course->id)
            ->where('is_active', true)
            ->orderBy('order_index')
            ->get()
            ->filter(fn($l) => !$l->is_free && (!$l->folder_id || in_array($l->folder_id, $publishedFolderIds)));

        $foldersById = [];
        $treeData = [];

        foreach ($folders as $folder) {
            // Exclude already purchased folders
            if (in_array((int)$folder->id, $purchasedFolderIds)) {
                continue;
            }

            $foldersById[$folder->id] = [
                'id' => $folder->id,
                'type' => 'folder',
                'title' => $folder->title,
                'parent_id' => $folder->parent_id,
                'price' => $folder->price,
                'order_index' => $folder->order_index,
                'children' => []
            ];
        }

        foreach ($lessons as $lesson) {
            // Check if already paid/accessible
            $isPaid = in_array($lesson->id, $paidLessonIds);
            if ($isPaid) {
                continue;
            }

            $lessonData = [
                'id' => $lesson->id,
                'type' => 'file',
                'title' => $lesson->title,
                'file_type' => $lesson->file_type ?? 'file',
                'price' => $lesson->price ?? 0,
                'order_index' => $lesson->order_index,
                'folder_id' => $lesson->folder_id
            ];

            if ($lesson->folder_id && isset($foldersById[$lesson->folder_id])) {
                $foldersById[$lesson->folder_id]['children'][] = $lessonData;
            } else {
                $treeData[] = $lessonData;
            }
        }

        foreach ($foldersById as $folderId => $folderData) {
            $parentId = $folderData['parent_id'];
            if ($parentId && isset($foldersById[$parentId])) {
                $foldersById[$parentId]['children'][] = &$foldersById[$folderId];
            } else {
                $treeData[] = &$foldersById[$folderId];
            }
        }

        // Helper to prune empty subfolders (folders that contain no purchaseable lessons)
        $pruneEmpty = function (&$nodes) use (&$pruneEmpty) {
            foreach ($nodes as $key => &$node) {
                if ($node['type'] === 'folder') {
                    $pruneEmpty($node['children']);
                    if (count($node['children']) === 0) {
                        unset($nodes[$key]);
                    }
                }
            }
            $nodes = array_values($nodes);
        };
        $pruneEmpty($treeData);

        return view('student.payments.select-lessons', compact('course', 'paidLessonIds', 'treeData'));
    }

    public function store(Request $request, Course $course)
    {
        $paymentOption = $request->input('payment_option', 'manual');

        $rules = [
            'folders' => 'nullable|array',
            'folders.*' => 'integer|exists:course_folders,id',
            'lessons' => 'nullable|array',
            'lessons.*' => 'integer|exists:lessons,id',
        ];

        if ($paymentOption === 'manual') {
            $rules['attachment'] = 'required|file|max:10240';
        }

        $data = $request->validate($rules);

        $selectedFolderIds = $data['folders'] ?? [];
        $selectedLessonIds = $data['lessons'] ?? [];

        if (empty($selectedFolderIds) && empty($selectedLessonIds)) {
            return back()->withErrors(['lessons' => 'يجب اختيار درس واحد على الأقل أو مجلد للشراء.'])->withInput();
        }

        $folders = \App\Models\CourseFolder::whereIn('id', $selectedFolderIds)
            ->where('course_id', $course->id)
            ->get();

        $lessons = Lesson::whereIn('id', $selectedLessonIds)
            ->where('course_id', $course->id)
            ->get();

        $total = $folders->sum(fn($f) => (float)($f->price ?? 0)) + $lessons->sum(fn($l) => (float)($l->price ?? 0));

        $foldersStr = implode(',', $folders->pluck('id')->all());
        $lessonsStr = implode(',', $lessons->pluck('id')->all());

        if ($paymentOption === 'online') {
            $payment = LessonPayment::create([
                'student_id' => Auth::id(),
                'course_id' => $course->id,
                'lessons_ids' => $lessonsStr,
                'folders_ids' => $foldersStr,
                'total_cost' => $total,
                'attachment_path' => 'pending_online',
                'status' => 0,
            ]);

            return redirect()->route('payment.lessons.checkout', [$course, $payment]);
        }

        $path = $request->file('attachment')->store('lesson-payments', 'permanent');

        $payment = LessonPayment::create([
            'student_id' => Auth::id(),
            'course_id' => $course->id,
            'lessons_ids' => $lessonsStr,
            'folders_ids' => $foldersStr,
            'total_cost' => $total,
            'attachment_path' => $path,
            'status' => 0,
        ]);

        return redirect()->route('student.courses.show', $course)
            ->with('success', 'تم إرسال طلب الدفع بنجاح. بانتظار المراجعة.');
    }

    /**
     * Show page to purchase the full course (manual bank transfer / outside payment gateway)
     */
    public function createCoursePayment(Course $course)
    {
        $user = Auth::user();

        // Check if student is already enrolled
        $isEnrolled = $user ? $user->enrollments()->where('course_id', $course->id)->exists() : false;
        if ($isEnrolled) {
            return redirect()->route('student.courses.show', $course)
                ->with('info', 'أنت مسجل بالفعل في هذا الكورس.');
        }

        // If course is free, enroll or redirect
        if ($course->getEffectivePrice() == 0) {
            return redirect()->route('payment.checkout', $course);
        }

        // Check if student has a pending bank transfer request for this course
        $pendingPayment = $user ? LessonPayment::where('student_id', $user->id)
            ->where('course_id', $course->id)
            ->where('is_full_course', true)
            ->where('status', 0)
            ->latest()
            ->first() : null;

        $activeGateways = PaymentGateway::where('is_active', true)->orderBy('sort_order', 'asc')->get();

        return view('student.payments.course-payment', compact('course', 'activeGateways', 'pendingPayment'));
    }

    /**
     * Store course manual purchase request with receipt attachment
     */
    public function storeCoursePayment(Request $request, Course $course)
    {
        $user = Auth::user();

        // Check if student is already enrolled
        if ($user->enrollments()->where('course_id', $course->id)->exists()) {
            return redirect()->route('student.courses.show', $course)
                ->with('info', 'أنت مسجل بالفعل في هذا الكورس.');
        }

        // Check if student already has a pending payment request
        $existingPending = LessonPayment::where('student_id', $user->id)
            ->where('course_id', $course->id)
            ->where('is_full_course', true)
            ->where('status', 0)
            ->first();

        if ($existingPending) {
            return redirect()->route('student.courses.show', $course)
                ->with('warning', 'لديك بالفعل طلب شراء قيد المراجعة لهذا الكورس.');
        }

        $paymentOption = $request->input('payment_option', 'manual');

        if ($paymentOption === 'online') {
            return redirect()->route('payment.checkout', $course);
        }

        $request->validate([
            'attachment' => 'required|file|image|max:10240',
            'notes' => 'nullable|string|max:500',
        ], [
            'attachment.required' => 'يرجى إرفاق صورة إيصال التحويل البنكي.',
            'attachment.image' => 'يجب أن يكون المرفق صورة صالحة (PNG, JPG, JPEG, WEBP).',
            'attachment.max' => 'حجم الصورة لا يجب أن يتجاوز 10 ميجابايت.',
        ]);

        $path = $request->file('attachment')->store('lesson-payments', 'permanent');

        LessonPayment::create([
            'student_id' => $user->id,
            'course_id' => $course->id,
            'is_full_course' => true,
            'lessons_ids' => null,
            'folders_ids' => null,
            'total_cost' => $course->getEffectivePrice(),
            'attachment_path' => $path,
            'notes' => $request->input('notes'),
            'status' => 0,
        ]);

        return redirect()->route('student.courses.show', $course)
            ->with('success', 'تم إرسال طلب شراء الكورس بنجاح وبانتظار مراجعة وتأكيد المدرس.');
    }

    public function updateStatus(Request $request, LessonPayment $payment)
    {
        $request->validate([
            'status' => 'required|in:0,1,2',
        ]);

        $user = Auth::user();
        $isAdmin = method_exists($user, 'isAdmin') ? $user->isAdmin() : false;
        $isInstructorOwner = method_exists($user, 'isInstructor') && $user->isInstructor() && ($payment->course->instructor_id === $user->id);

        if (!$isAdmin && !$isInstructorOwner) {
            abort(403);
        }

        $oldStatus = (int) $payment->status;
        $newStatus = (int) $request->status;

        $payment->update(['status' => $newStatus]);

        // If this is a full-course purchase, handle CourseEnrollment
        if ($payment->is_full_course) {
            if ($newStatus === 1) {
                // Approved: Enroll student
                CourseEnrollment::firstOrCreate([
                    'user_id' => $payment->student_id,
                    'course_id' => $payment->course_id,
                ], [
                    'enrolled_at' => now(),
                    'progress' => 0,
                ]);

                if ($payment->student && $payment->course) {
                    event(new StudentEnrolled($payment->student, $payment->course));
                }
            } elseif ($newStatus === 2 || $newStatus === 0) {
                // Rejected or reset to pending: Remove enrollment if previously approved
                if ($oldStatus === 1) {
                    CourseEnrollment::where('user_id', $payment->student_id)
                        ->where('course_id', $payment->course_id)
                        ->delete();
                }
            }
        }

        return back()->with('success', 'تم تحديث حالة الدفع بنجاح.');
    }
}


