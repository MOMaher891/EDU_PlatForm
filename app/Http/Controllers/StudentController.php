<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Category;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use App\Models\Activity;
use App\Services\SectionAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class StudentController extends Controller
{
    protected $sectionAccessService;

    public function __construct(SectionAccessService $sectionAccessService)
    {
        $this->middleware('auth')->except(['courses', 'showCourse']);
        $this->sectionAccessService = $sectionAccessService;
    }

    public function dashboard()
    {
        try {
            $user = Auth::user();

            // Get student's enrolled courses
            $enrolledCourses = $user->enrollments()->with(['course.instructor', 'course.category'])->get();

            // Keep track of the course IDs the user is already enrolled in
            $enrolledCourseIds = $enrolledCourses->pluck('course_id')->toArray();

            // Get course IDs where student has lesson payments
            $paidCourseIds = \App\Models\LessonPayment::where('student_id', $user->id)
                ->where('status', 1)
                ->pluck('course_id')
                ->unique()
                ->toArray();

            // Get course IDs where student has section access
            $sectionCourseIds = \App\Models\StudentSectionAccess::where('user_id', $user->id)
                ->where('is_active', true)
                ->pluck('course_id')
                ->unique()
                ->toArray();

            // Merge partial access course IDs
            $partialCourseIds = array_unique(array_merge($paidCourseIds, $sectionCourseIds));
            // Only keep course IDs where the user is NOT already enrolled
            $partialCourseIds = array_diff($partialCourseIds, $enrolledCourseIds);

            if (!empty($partialCourseIds)) {
                $partialCourses = Course::whereIn('id', $partialCourseIds)
                    ->with(['instructor', 'category'])
                    ->get();

                foreach ($partialCourses as $course) {
                    // Compute progress for this partial course
                    $totalLessons = $course->getTotalLessons();
                    if ($totalLessons > 0) {
                        $completedLessons = $user->lessonProgress()
                            ->where('course_id', $course->id)
                            ->where('is_completed', true)
                            ->count();
                        $progress = round(($completedLessons / $totalLessons) * 100, 2);
                    } else {
                        $progress = 0;
                    }

                    // Get last activity date or fallback to now
                    $lastActivity = $user->lessonProgress()
                        ->where('course_id', $course->id)
                        ->orderBy('updated_at', 'desc')
                        ->first();
                    
                    $updatedAt = $lastActivity ? $lastActivity->updated_at : now();

                    // Construct a virtual enrollment object using standard Laravel Fluent class
                    $virtualEnrollment = new \Illuminate\Support\Fluent([
                        'id' => null,
                        'course_id' => $course->id,
                        'course' => $course,
                        'progress' => $progress,
                        'updated_at' => $updatedAt,
                        'enrolled_at' => $updatedAt,
                        'is_virtual' => true
                    ]);

                    $enrolledCourses->push($virtualEnrollment);
                }
            }

            // Get accessible sections
            $accessibleSections = $user->getAccessibleSections();

            // Calculate statistics
            $totalCourses = $enrolledCourses->count();
            $completedCourses = $enrolledCourses->where('progress', '>=', 100);
            $inProgressCourses = $enrolledCourses->where('progress', '>', 0)->where('progress', '<', 100);
            $totalHours = $enrolledCourses->sum(function($enrollment) {
                return $enrollment->course->duration_hours ?? 0;
            });

            // Get recent activities
            $recentActivities = $user->activities()
                ->with('course')
                ->orderBy('created_at', 'desc')
                ->take(10)
                ->get();

            // Get recommended courses
            $recommendedCourses = Course::where('is_published', true)
                ->whereNotIn('id', $enrolledCourses->pluck('course_id'))
                ->with(['instructor', 'category'])
                ->inRandomOrder()
                ->take(6)
                ->get();

            return view('student.dashboard', compact(
                'enrolledCourses',
                'accessibleSections',
                'totalCourses',
                'completedCourses',
                'inProgressCourses',
                'totalHours',
                'recentActivities',
                'recommendedCourses'
            ));
        } catch (\Exception $e) {
            Log::error('Error in student dashboard: ' , [
                'user_id' => Auth::id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل لوحة التحكم. يرجى المحاولة مرة أخرى.');
        }
    }

    public function courses()
    {
        try {
            $user = Auth::user();

            // Get all categories for filtering (cached for TTFB optimization)
            $categories = Cache::remember('public_all_categories', 86400, function () {
                return Category::all();
            });

            // Build query for courses
            $query = Course::where('is_published', true)
                ->with(['instructor', 'category'])
                ->withCount('enrollments');

            // Apply search filter
            if (request('search')) {
                $query->where(function($q) {
                    $q->where('title', 'like', '%' . request('search') . '%')
                      ->orWhere('description', 'like', '%' . request('search') . '%')
                      ->orWhere('short_description', 'like', '%' . request('search') . '%');
                });
            }

            // Apply category filter
            if (request('category')) {
                $query->where('category_id', request('category'));
            }

            // Apply level filter
            if (request('level')) {
                $query->where('level', request('level'));
            }

            // Apply price filter
            if (request('price')) {
                switch (request('price')) {
                    case 'free':
                        $query->where('price', 0);
                        break;
                    case '0-50':
                        $query->whereBetween('price', [0, 50]);
                        break;
                    case '50-100':
                        $query->whereBetween('price', [50, 100]);
                        break;
                    case '100+':
                        $query->where('price', '>', 100);
                        break;
                }
            }

            // Apply sorting
            switch (request('sort', 'created_at')) {
                case 'title':
                    $query->orderBy('title');
                    break;
                case 'price':
                    $query->orderBy('price');
                    break;
                case 'popular':
                    $query->orderBy('enrollments_count', 'desc');
                    break;
                default:
                    $query->orderBy('created_at', 'desc');
                    break;
            }

            // Get paginated courses
            $courses = $query->paginate(12);

            return view('student.courses.index', compact(
                'courses',
                'categories'
            ));
        } catch (\Exception $e) {
            Log::error('Error in student courses: ' , [
                'user_id' => Auth::id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل الكورسات. يرجى المحاولة مرة أخرى.');
        }
    }

    public function enrolledCourses()
    {
        try {
            $user = Auth::user();

            // Get all enrolled courses with relationships
            $enrolledEnrollments = $user->enrollments()
                ->with(['course.instructor', 'course.category'])
                ->get();

            // Keep track of the course IDs the user is already enrolled in
            $enrolledCourseIds = $enrolledEnrollments->pluck('course_id')->toArray();

            // Get course IDs where student has lesson payments
            $paidCourseIds = \App\Models\LessonPayment::where('student_id', $user->id)
                ->where('status', 1)
                ->pluck('course_id')
                ->unique()
                ->toArray();

            // Get course IDs where student has section access
            $sectionCourseIds = \App\Models\StudentSectionAccess::where('user_id', $user->id)
                ->where('is_active', true)
                ->pluck('course_id')
                ->unique()
                ->toArray();

            // Merge partial access course IDs
            $partialCourseIds = array_unique(array_merge($paidCourseIds, $sectionCourseIds));
            // Only keep course IDs where the user is NOT already enrolled
            $partialCourseIds = array_diff($partialCourseIds, $enrolledCourseIds);

            // Construct unified collection
            $allEnrollments = collect();
            
            // Push actual enrollments
            foreach ($enrolledEnrollments as $enrollment) {
                $allEnrollments->push($enrollment);
            }

            if (!empty($partialCourseIds)) {
                $partialCourses = Course::whereIn('id', $partialCourseIds)
                    ->with(['instructor', 'category'])
                    ->get();

                foreach ($partialCourses as $course) {
                    // Compute progress for this partial course
                    $totalLessons = $course->getTotalLessons();
                    if ($totalLessons > 0) {
                        $completedLessons = $user->lessonProgress()
                            ->where('course_id', $course->id)
                            ->where('is_completed', true)
                            ->count();
                        $progress = round(($completedLessons / $totalLessons) * 100, 2);
                    } else {
                        $progress = 0;
                    }

                    // Get last activity date or fallback to now
                    $lastActivity = $user->lessonProgress()
                        ->where('course_id', $course->id)
                        ->orderBy('updated_at', 'desc')
                        ->first();
                    
                    $updatedAt = $lastActivity ? $lastActivity->updated_at : now();

                    // Construct virtual enrollment
                    $virtualEnrollment = new \Illuminate\Support\Fluent([
                        'id' => null,
                        'user_id' => $user->id,
                        'course_id' => $course->id,
                        'course' => $course,
                        'progress' => $progress,
                        'updated_at' => $updatedAt,
                        'enrolled_at' => $updatedAt,
                        'created_at' => $updatedAt,
                        'is_virtual' => true
                    ]);

                    $allEnrollments->push($virtualEnrollment);
                }
            }

            // Apply status filter
            if (request('status')) {
                $status = request('status');
                $allEnrollments = $allEnrollments->filter(function ($enrollment) use ($status) {
                    if ($status === 'completed') {
                        return $enrollment->progress >= 100;
                    } elseif ($status === 'in_progress') {
                        return $enrollment->progress > 0 && $enrollment->progress < 100;
                    } elseif ($status === 'not_started') {
                        return $enrollment->progress == 0;
                    }
                    return true;
                });
            }

            // Apply search filter
            if (request('search')) {
                $search = request('search');
                $allEnrollments = $allEnrollments->filter(function ($enrollment) use ($search) {
                    return stripos($enrollment->course->title, $search) !== false ||
                           stripos($enrollment->course->description, $search) !== false;
                });
            }

            // Apply category filter
            if (request('category')) {
                $categoryId = request('category');
                $allEnrollments = $allEnrollments->filter(function ($enrollment) use ($categoryId) {
                    return $enrollment->course->category_id == $categoryId;
                });
            }

            // Apply sorting
            $sort = request('sort', 'recent');
            if ($sort === 'title') {
                $allEnrollments = $allEnrollments->sortBy(function ($enrollment) {
                    return $enrollment->course->title;
                });
            } elseif ($sort === 'progress') {
                $allEnrollments = $allEnrollments->sortByDesc('progress');
            } elseif ($sort === 'recent') {
                $allEnrollments = $allEnrollments->sortByDesc('updated_at');
            } elseif ($sort === 'oldest') {
                $allEnrollments = $allEnrollments->sortBy('created_at');
            }

            // Calculate statistics
            $totalEnrolled = $allEnrollments->count();
            $completedCourses = $allEnrollments->where('progress', '>=', 100)->count();
            $inProgressCourses = $allEnrollments->where('progress', '>', 0)->where('progress', '<', 100)->count();
            $notStartedCourses = $allEnrollments->where('progress', 0)->count();

            // Paginate manual collection
            $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
            $perPage = 12;
            $currentItems = $allEnrollments->slice(($currentPage - 1) * $perPage, $perPage)->values();
            $enrollments = new \Illuminate\Pagination\LengthAwarePaginator(
                $currentItems,
                $allEnrollments->count(),
                $perPage,
                $currentPage,
                ['path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath()]
            );

            // Get categories for filtering
            $categories = Category::all();

            return view('student.enrolled-courses.index', compact(
                'enrollments',
                'categories',
                'totalEnrolled',
                'completedCourses',
                'inProgressCourses',
                'notStartedCourses'
            ));
        } catch (\Exception $e) {
            Log::error('Error in enrolled courses: ' , [
                'user_id' => Auth::id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل الكورسات المسجلة. يرجى المحاولة مرة أخرى.');
        }
    }

    public function showCourse(Course $course)
    {
        try {
            $user = Auth::user();

            // Check enrollment status
            $enrollment = $user ? $user->enrollments()
                ->where('course_id', $course->id)
                ->first() : null;

            $isEnrolled = $enrollment !== null;

            // Check pending full course bank transfer payment
            $pendingCoursePayment = $user ? \App\Models\LessonPayment::where('student_id', $user->id)
                ->where('course_id', $course->id)
                ->where('is_full_course', true)
                ->where('status', 0)
                ->latest()
                ->first() : null;

            // Check section access
            $accessibleSections = $user ? $user->sectionAccess()
                ->active()
                ->where('course_id', $course->id)
                ->with('section')
                ->get() : collect();

            $hasSectionAccess = $accessibleSections->count() > 0;

            // Load course data
            $course->load(['instructor', 'category'])->loadCount('enrollments');

            // Calculate total distinct students enrolled in instructor's courses
            $instructorStudentsCount = CourseEnrollment::whereIn('course_id', $course->instructor->instructedCourses()->pluck('id'))
                ->distinct('user_id')
                ->count('user_id');

            // Calculate total lessons
            $totalLessons = $course->getTotalLessons();

            // Get course reviews/ratings
            $reviews = $course->reviews()->with('user')->latest()->take(10)->get();
            $averageRating = $course->reviews()->avg('rating') ?? 0;
            $totalReviews = $course->reviews()->count();

            // Compute paid lesson IDs for this student in this course
            $paidLessonIds = $user ? $this->sectionAccessService->getAccessibleLessonIds($user, $course) : [];

            // Get published exams for this course
            $exams = $course->exams()
                ->where('is_published', true)
                ->withCount('questions')
                ->get();

            $canAccessExams = $user && ($user->isAdmin() || $user->isInstructor() || $isEnrolled || $hasSectionAccess || count($paidLessonIds) > 0);

            if ($user && $exams->isNotEmpty()) {
                foreach ($exams as $exam) {
                    $exam->user_attempts_count = \App\Models\ExamAttempt::where('exam_id', $exam->id)
                        ->where('student_id', $user->id)
                        ->where('status', '!=', 'in_progress')
                        ->count();

                    $exam->active_attempt = \App\Models\ExamAttempt::where('exam_id', $exam->id)
                        ->where('student_id', $user->id)
                        ->where('status', 'in_progress')
                        ->first();

                    $exam->best_attempt = \App\Models\ExamAttempt::where('exam_id', $exam->id)
                        ->where('student_id', $user->id)
                        ->where('status', 'completed')
                        ->orderByDesc('percentage')
                        ->first();
                }
            }

            // Build hierarchical folder and lesson tree for student (published folders only, sorted naturally by title)
            $allFolders = \App\Models\CourseFolder::where('course_id', $course->id)
                ->get()
                ->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)
                ->values();
            $folders = \App\Models\CourseFolder::filterPublished($allFolders);
            $publishedFolderIds = $folders->pluck('id')->all();

            $lessons = \App\Models\Lesson::where('course_id', $course->id)
                ->where('is_active', true)
                ->orderBy('order_index')
                ->get()
                ->filter(fn($lesson) => !$lesson->folder_id || in_array($lesson->folder_id, $publishedFolderIds))
                ->values();

            $foldersById = [];
            $treeData = [];

            foreach ($folders as $folder) {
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
                $isPaid = in_array($lesson->id, $paidLessonIds);
                $hasAccess = $isEnrolled || $lesson->is_free || $isPaid;

                $lessonData = [
                    'id' => $lesson->id,
                    'type' => 'file',
                    'title' => $lesson->title,
                    'content' => $lesson->content,
                    'file_type' => $lesson->file_type ?? 'file',
                    'file_name' => $lesson->file_name,
                    'file_size' => $lesson->file_size_human ?? '0 B',
                    'file_url' => $lesson->file_url,
                    'video_url' => $lesson->playable_video_url,
                    'video_duration' => $lesson->video_duration,
                    'is_free' => (bool) $lesson->is_free,
                    'is_active' => (bool) $lesson->is_active,
                    'price' => $lesson->price,
                    'order_index' => $lesson->order_index,
                    'folder_id' => $lesson->folder_id,
                    'has_access' => $hasAccess,
                    'is_paid' => $isPaid,
                    'created_at_ts' => $lesson->created_at ? $lesson->created_at->timestamp : 0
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

            return view('student.courses.show', compact(
                'course',
                'isEnrolled',
                'enrollment',
                'accessibleSections',
                'hasSectionAccess',
                'totalLessons',
                'reviews',
                'averageRating',
                'totalReviews',
                'paidLessonIds',
                'instructorStudentsCount',
                'treeData',
                'pendingCoursePayment',
                'exams',
                'canAccessExams'
            ));
        } catch (\Exception $e) {
            Log::error('Error in show course: ' , [
                'user_id' => Auth::id(),
                'course_id' => $course->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل تفاصيل الكورس. يرجى المحاولة مرة أخرى.');
        }
    }

    public function learnCourse(Course $course)
    {
        try {
            $user = Auth::user();

            // Check if user is enrolled or has section access
            $enrollment = $user->enrollments()
                ->where('course_id', $course->id)
                ->first();

            $hasSectionAccess = $user->sectionAccess()
                ->active()
                ->where('course_id', $course->id)
                ->exists();

            // Compute paid lesson IDs for this student in this course (accepted payments only)
            $paidLessonIds = $this->sectionAccessService->getAccessibleLessonIds($user, $course);

            $isEnrolledOrAccess = $user->isAdmin() || $user->isInstructor() || $enrollment || $hasSectionAccess;

            // Check if course has any active free lessons
            $activeLessons = Lesson::where('course_id', $course->id)
                ->where('is_active', true)
                ->get();
            $hasFreeLessons = $activeLessons->contains(fn($l) => $l->is_free);

            if (!$isEnrolledOrAccess && count($paidLessonIds) === 0 && !$hasFreeLessons) {
                return redirect()->route('student.courses.show', $course)
                    ->with('error', 'يجب شراء الكورس أولاً أو اختيار دروس مدفوعة');
            }

            // Build folder tree and flat lessons list using our new optimized tree builder
            list($folderTree, $flatLessons) = $this->buildStudentFolderTree($course, $paidLessonIds, $isEnrolledOrAccess, $user);

            // Get current lesson or first accessible lesson
            $currentLesson = null;

            if (request('lesson')) {
                $currentLesson = Lesson::find(request('lesson'));

                if ($currentLesson) {
                    // Check if user has standard access AND prerequisite gatekeeping access
                    $hasLessonAccess = $user->isAdmin() || $user->isInstructor() || (
                        ($this->sectionAccessService->hasLessonAccess($user, $currentLesson->id) || in_array((int) $currentLesson->id, $paidLessonIds))
                        && $currentLesson->isAccessibleBy($user)
                    );
                    if (!$hasLessonAccess) {
                        return redirect()->route('student.courses.learn', $course)
                            ->with('error', 'هذا الدرس مغلق حالياً. يرجى إتمام المتطلبات المسبقة أولاً.');
                    }
                }
            }

            if (!$currentLesson) {
                // Default to first accessible and unlocked lesson
                foreach ($flatLessons as $lesson) {
                    if ($user->isAdmin() || $user->isInstructor() || (
                        ($this->sectionAccessService->hasLessonAccess($user, $lesson->id) || in_array((int) $lesson->id, $paidLessonIds))
                        && $lesson->isAccessibleBy($user)
                    )) {
                        $currentLesson = $lesson;
                        break;
                    }
                }
            }

            // If no lessons are available, redirect with a message
            if (!$currentLesson) {
                return redirect()->route('student.courses.show', $course)
                    ->with('error', 'لا توجد دروس متاحة في هذا الكورس حالياً');
            }

            // Get user's lesson progress
            $lessonProgress = $user->lessonProgress()
                ->where('course_id', $course->id)
                ->pluck('is_completed', 'lesson_id')
                ->toArray();

            // Ensure any quiz lessons where student passed the exam are marked completed
            foreach ($flatLessons as $fl) {
                if ($fl->file_type === 'quiz' && $fl->exam_id && empty($lessonProgress[$fl->id])) {
                    $hasPassed = \App\Models\ExamAttempt::where('exam_id', $fl->exam_id)
                        ->where('student_id', $user->id)
                        ->where('status', 'completed')
                        ->where('percentage', '>=', $fl->exam->pass_percentage ?? 50)
                        ->exists();
                    if ($hasPassed) {
                        $lessonProgress[$fl->id] = 1;
                        \App\Models\LessonProgress::updateOrCreate(
                            [
                                'user_id' => $user->id,
                                'course_id' => $course->id,
                                'lesson_id' => $fl->id
                            ],
                            [
                                'is_completed' => true,
                                'completed_at' => now()
                            ]
                        );
                    }
                }
            }

            // Get lesson watch times
            $lessonWatchTimes = $user->lessonProgress()
                ->where('course_id', $course->id)
                ->pluck('watch_time', 'lesson_id')
                ->toArray();

            // Get next and previous lessons from our flatLessons list
            $nextLesson = $this->getNextLesson($currentLesson, $flatLessons);
            $prevLesson = $this->getPreviousLesson($currentLesson, $flatLessons);

            return view('student.courses.learn', compact(
                'course',
                'currentLesson',
                'enrollment',
                'folderTree',
                'flatLessons',
                'lessonProgress',
                'lessonWatchTimes',
                'nextLesson',
                'prevLesson'
            ));
        } catch (\Exception $e) {
            Log::error('Error in learn course: ' , [
                'user_id' => Auth::id(),
                'course_id' => $course->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل صفحة التعلم. يرجى المحاولة مرة أخرى.');
        }
    }

    public function enrollCourse(Course $course)
    {
        try {
            $user = Auth::user();

            // Check if already enrolled
            if ($user->enrollments()->where('course_id', $course->id)->exists()) {
                return redirect()->route('student.courses.show', $course)
                    ->with('info', 'أنت مسجل في هذا الكورس بالفعل');
            }

            // Create enrollment
            $enrollment = CourseEnrollment::create([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'enrolled_at' => now(),
                'progress' => 0
            ]);

            // Log activity
            Activity::create([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'type' => 'enrollment',
                'description' => 'تم التسجيل في الكورس: ' . $course->title
            ]);

            return redirect()->route('student.courses.learn', $course)
                ->with('success', 'تم التسجيل في الكورس بنجاح');
        } catch (\Exception $e) {
            Log::error('Error in enroll course: ' , [
                'user_id' => Auth::id(),
                'course_id' => $course->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء التسجيل في الكورس. يرجى المحاولة مرة أخرى.');
        }
    }

    public function updateLessonProgress(Request $request, Lesson $lesson)
    {
        try {
            $user = Auth::user();

            // Check access to lesson
            if (!$user->isAdmin() && !$user->isInstructor() && !$this->sectionAccessService->hasLessonAccess($user, $lesson->id)) {
                return response()->json(['error' => 'No access to this lesson'], 403);
            }

            $data = $request->validate([
                'is_completed' => 'boolean',
                'watch_time' => 'integer|min:0',
                'completed_at' => 'nullable|date'
            ]);

            // Get or create lesson progress
            $progress = LessonProgress::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'course_id' => $lesson->course_id,
                    'lesson_id' => $lesson->id
                ],
                [
                    'is_completed' => $data['is_completed'] ?? false,
                    'watch_time' => $data['watch_time'] ?? 0,
                    'completed_at' => $data['is_completed'] ? now() : null
                ]
            );

            // Update course enrollment progress
            $this->updateCourseProgress($user, $lesson->course_id);

            // Log activity if lesson completed
            if ($data['is_completed'] ?? false) {
                Activity::create([
                    'user_id' => $user->id,
                    'course_id' => $lesson->course_id,
                    'type' => 'lesson_completed',
                    'description' => 'تم إكمال الدرس: ' . $lesson->title
                ]);
            }

            return response()->json([
                'success' => true,
                'progress' => $progress,
                'course_progress' => $user->enrollments()->where('course_id', $lesson->course_id)->first()->progress ?? 0
            ]);
        } catch (\Exception $e) {
            Log::error('Error in update lesson progress: ' , [
                'user_id' => Auth::id(),
                'lesson_id' => $lesson->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'حدث خطأ أثناء تحديث تقدم الدرس. يرجى المحاولة مرة أخرى.'
            ], 500);
        }
    }

    public function completeLesson(Request $request, Lesson $lesson)
    {
        try {
            $user = Auth::user();

            // Check access to lesson
            if (!$user->isAdmin() && !$user->isInstructor() && !$this->sectionAccessService->hasLessonAccess($user, $lesson->id)) {
                return response()->json(['error' => 'No access to this lesson'], 403);
            }

            // Mark lesson as completed
            $progress = LessonProgress::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'course_id' => $lesson->course_id,
                    'lesson_id' => $lesson->id
                ],
                [
                    'is_completed' => true,
                    'watch_time' => $request->input('watch_time', 0),
                    'completed_at' => now()
                ]
            );

            // Update course enrollment progress
            $this->updateCourseProgress($user, $lesson->course_id);

            // Log activity
            Activity::create([
                'user_id' => $user->id,
                'course_id' => $lesson->course_id,
                'type' => 'lesson_completed',
                'description' => 'تم إكمال الدرس: ' . $lesson->title
            ]);

            // Get next lesson information using student accessible flat list
            $course = $lesson->course;
            $enrollment = $user->enrollments()->where('course_id', $course->id)->first();
            $hasSectionAccess = $user->sectionAccess()->active()->where('course_id', $course->id)->exists();
            
            $paidLessonIds = $this->sectionAccessService->getAccessibleLessonIds($user, $course);

            $isEnrolledOrAccess = $user->isAdmin() || $user->isInstructor() || $enrollment || $hasSectionAccess;
            list($folderTree, $flatLessons) = $this->buildStudentFolderTree($course, $paidLessonIds, $isEnrolledOrAccess, $user);
            $nextLesson = $this->getNextLesson($lesson, $flatLessons);

            return response()->json([
                'success' => true,
                'progress' => $progress,
                'course_progress' => $user->enrollments()->where('course_id', $lesson->course_id)->first()->progress ?? 0,
                'next_lesson' => $nextLesson ? [
                    'id' => $nextLesson->id,
                    'title' => $nextLesson->title,
                    'url' => route('student.courses.learn', ['course' => $course->id, 'lesson' => $nextLesson->id])
                ] : null,
                'is_course_completed' => $this->isCourseCompleted($user, $course)
            ]);
        } catch (\Exception $e) {
            Log::error('Error in complete lesson: ' , [
                'user_id' => Auth::id(),
                'lesson_id' => $lesson->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'حدث خطأ أثناء إكمال الدرس. يرجى المحاولة مرة أخرى.'
            ], 500);
        }
    }

    public function moveToNextLesson(Request $request, Lesson $lesson)
    {
        try {
            $user = Auth::user();

            // Check access to lesson
            if (!$user->isAdmin() && !$user->isInstructor() && !$this->sectionAccessService->hasLessonAccess($user, $lesson->id)) {
                return response()->json(['error' => 'No access to this lesson'], 403);
            }

            $course = $lesson->course;
            $enrollment = $user->enrollments()->where('course_id', $course->id)->first();
            $hasSectionAccess = $user->sectionAccess()->active()->where('course_id', $course->id)->exists();
            
            $paidLessonIds = $this->sectionAccessService->getAccessibleLessonIds($user, $course);

            $isEnrolledOrAccess = $user->isAdmin() || $user->isInstructor() || $enrollment || $hasSectionAccess;
            list($folderTree, $flatLessons) = $this->buildStudentFolderTree($course, $paidLessonIds, $isEnrolledOrAccess, $user);
            $nextLesson = $this->getNextLesson($lesson, $flatLessons);

            if (!$nextLesson) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا توجد دروس أخرى متاحة',
                    'is_course_completed' => $this->isCourseCompleted($user, $course)
                ]);
            }

            return response()->json([
                'success' => true,
                'next_lesson' => [
                    'id' => $nextLesson->id,
                    'title' => $nextLesson->title,
                    'url' => route('student.courses.learn', ['course' => $course->id, 'lesson' => $nextLesson->id])
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error in move to next lesson: ' , [
                'user_id' => Auth::id(),
                'lesson_id' => $lesson->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'حدث خطأ أثناء الانتقال للدرس التالي. يرجى المحاولة مرة أخرى.'
            ], 500);
        }
    }

    public function getLessonProgress(Request $request, Lesson $lesson)
    {
        try {
            $user = Auth::user();

            $progress = LessonProgress::where([
                'user_id' => $user->id,
                'course_id' => $lesson->course_id,
                'lesson_id' => $lesson->id
            ])->first();

            return response()->json([
                'progress' => $progress ? [
                    'is_completed' => $progress->is_completed,
                    'watch_time' => $progress->watch_time,
                    'completed_at' => $progress->completed_at
                ] : null
            ]);
        } catch (\Exception $e) {
            Log::error('Error in get lesson progress: ' , [
                'user_id' => Auth::id(),
                'lesson_id' => $lesson->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'حدث خطأ أثناء جلب تقدم الدرس. يرجى المحاولة مرة أخرى.'
            ], 500);
        }
    }

    public function downloadLessonFile(Lesson $lesson)
    {
        try {
            $user = Auth::user();

            // Check access to lesson
            if (!$this->sectionAccessService->hasLessonAccess($user, $lesson->id)) {
                return redirect()->back()->with('error', 'You do not have access to this lesson.');
            }

            if (!$lesson->hasFile()) {
                return redirect()->back()->with('error', 'No file available for download.');
            }

            if (Storage::disk('permanent')->exists($lesson->file_path)) {
                $filePath = Storage::disk('permanent')->path($lesson->file_path);
            } else {
                $filePath = storage_path('app/public/' . $lesson->file_path);
            }

            if (!file_exists($filePath)) {
                return redirect()->back()->with('error', 'File not found.');
            }

            return response()->download($filePath, $lesson->file_name ?? basename($lesson->file_path));
        } catch (\Exception $e) {
            Log::error('Error in download lesson file: ' , [
                'user_id' => Auth::id(),
                'lesson_id' => $lesson->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل الملف. يرجى المحاولة مرة أخرى.');
        }
    }

    public function getNextLesson(?Lesson $lesson, $flatLessons)
    {
        try {
            if (!$lesson || !$flatLessons) {
                return null;
            }

            $currentIndex = $flatLessons->search(function($item) use ($lesson) {
                return $item->id === $lesson->id;
            });

            if ($currentIndex !== false && $currentIndex < $flatLessons->count() - 1) {
                return $flatLessons[$currentIndex + 1];
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Error in get next lesson: ' , [
                'lesson_id' => $lesson->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return null;
        }
    }

    public function getPreviousLesson(?Lesson $lesson, $flatLessons)
    {
        try {
            if (!$lesson || !$flatLessons) {
                return null;
            }

            $currentIndex = $flatLessons->search(function($item) use ($lesson) {
                return $item->id === $lesson->id;
            });

            if ($currentIndex !== false && $currentIndex > 0) {
                return $flatLessons[$currentIndex - 1];
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Error in get previous lesson: ' , [
                'lesson_id' => $lesson->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return null;
        }
    }

    public function updateCourseProgress(User $user, $courseId)
    {
        try {
            $enrollment = $user->enrollments()->where('course_id', $courseId)->first();

            if (!$enrollment) {
                return;
            }

            $course = Course::find($courseId);
            $totalLessons = $course->getTotalLessons();

            if ($totalLessons === 0) {
                return;
            }

            $completedLessons = $user->lessonProgress()
                ->where('course_id', $courseId)
                ->where('is_completed', true)
                ->count();

            $progress = ($completedLessons / $totalLessons) * 100;

            $enrollment->update([
                'progress' => $progress,
                'completed_at' => $progress >= 100 ? now() : null
            ]);

            // Log course completion
            if ($progress >= 100 && !$enrollment->completed_at) {
                Activity::create([
                    'user_id' => $user->id,
                    'course_id' => $courseId,
                    'type' => 'course_completed',
                    'description' => 'تم إكمال الكورس: ' . $course->title
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Error in update course progress: ' , [
                'user_id' => $user->id ?? null,
                'course_id' => $courseId,
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    private function isCourseCompleted(User $user, Course $course)
    {
        try {
            $enrollment = $user->enrollments()->where('course_id', $course->id)->first();
            return $enrollment && $enrollment->completed_at !== null;
        } catch (\Exception $e) {
            Log::error('Error in is course completed: ' , [
                'user_id' => $user->id ?? null,
                'course_id' => $course->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return false;
        }
    }

    /**
     * Build dynamic folder tree and flat lessons array for the student learning interface,
     * pruning empty subfolders recursively.
     */
    private function buildStudentFolderTree(Course $course, $accessibleLessonIds, $isAdminOrInstructorOrEnrolled, \App\Models\User $student)
    {
        $allFolders = \App\Models\CourseFolder::where('course_id', $course->id)
            ->get()
            ->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
        $folders = \App\Models\CourseFolder::filterPublished($allFolders);
        $publishedFolderIds = $folders->pluck('id')->all();

        $lessonsQuery = Lesson::where('course_id', $course->id)
            ->where('is_active', true)
            ->orderBy('order_index');

        $lessons = $lessonsQuery->get()
            ->filter(fn($lesson) => !$lesson->folder_id || in_array($lesson->folder_id, $publishedFolderIds))
            ->values();

        if (!$isAdminOrInstructorOrEnrolled) {
            $lessons = $lessons->filter(function ($lesson) use ($accessibleLessonIds) {
                return in_array($lesson->id, $accessibleLessonIds) || $lesson->is_free;
            });
        }

        $foldersById = [];
        $rootNodes = [];

        foreach ($folders as $folder) {
            $foldersById[$folder->id] = [
                'id' => $folder->id,
                'type' => 'folder',
                'title' => $folder->title,
                'parent_id' => $folder->parent_id,
                'order_index' => $folder->order_index,
                'children' => []
            ];
        }

        foreach ($lessons as $lesson) {
            $isLocked = !$lesson->isAccessibleBy($student);

            $lessonData = [
                'id' => $lesson->id,
                'type' => 'file',
                'title' => $lesson->title,
                'file_type' => $lesson->file_type ?? 'file',
                'order_index' => $lesson->order_index,
                'folder_id' => $lesson->folder_id,
                'is_locked' => $isLocked,
                'exam_id' => $lesson->exam_id,
                'prerequisite_exam_title' => $lesson->prerequisiteExam ? $lesson->prerequisiteExam->title : null,
                'required_pass_percentage' => $lesson->required_pass_percentage,
                'created_at_ts' => $lesson->created_at ? $lesson->created_at->timestamp : 0,
                'video_duration' => $lesson->video_duration
            ];

            if ($lesson->folder_id && isset($foldersById[$lesson->folder_id])) {
                $foldersById[$lesson->folder_id]['children'][] = $lessonData;
            } else {
                $rootNodes[] = $lessonData;
            }
        }

        foreach ($foldersById as $folderId => $folderData) {
            $parentId = $folderData['parent_id'];
            if ($parentId && isset($foldersById[$parentId])) {
                $foldersById[$parentId]['children'][] = &$foldersById[$folderId];
            } else {
                $rootNodes[] = &$foldersById[$folderId];
            }
        }

        $pruneEmptyFolders = function (&$nodes) use (&$pruneEmptyFolders) {
            foreach ($nodes as $key => &$node) {
                if ($node['type'] === 'folder') {
                    $pruneEmptyFolders($node['children']);
                    if (count($node['children']) === 0) {
                        unset($nodes[$key]);
                    }
                }
            }
            $nodes = array_values($nodes);
        };
        $pruneEmptyFolders($rootNodes);

        return [$rootNodes, $lessons];
    }
}
