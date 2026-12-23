<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseFolder;
use App\Models\Exam;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ExamAttempt;
use App\Models\StudentAnswer;
use App\Models\Lesson;
use App\Models\LessonStudentException;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ExamController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function getRoutePrefix()
    {
        return request()->is('admin/*') ? 'admin' : 'instructor';
    }

    /**
     * Normalize question images to a JSON string or null.
     */
    protected function normalizeQuestionImages($qData): ?string
    {
        $raw = $qData['images'] ?? $qData['image_path'] ?? null;
        if (empty($raw)) {
            return null;
        }

        $paths = [];
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $paths = is_array($decoded) ? $decoded : [$raw];
        } elseif (is_array($raw)) {
            foreach ($raw as $item) {
                if (is_array($item) && !empty($item['path'])) {
                    $paths[] = $item['path'];
                } elseif (is_string($item) && !empty($item)) {
                    $paths[] = $item;
                }
            }
        }

        $paths = array_values(array_filter($paths));
        if (empty($paths)) {
            return null;
        }
        if (count($paths) === 1) {
            return $paths[0];
        }
        return json_encode($paths);
    }

    /**
     * Build an indented flat list of course folders for select dropdowns.
     */
    protected function getCourseFoldersHierarchy(int $courseId): array
    {
        $allFolders = CourseFolder::where('course_id', $courseId)
            ->get()
            ->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)
            ->groupBy('parent_id');

        $result = [];
        $traverse = function ($parentId, $depth) use (&$traverse, &$result, $allFolders) {
            foreach ($allFolders->get($parentId, collect()) as $folder) {
                $prefix = $depth > 0 ? str_repeat('── ', $depth) : '';
                $result[] = [
                    'id' => $folder->id,
                    'title' => $folder->title,
                    'label' => $prefix . $folder->title,
                ];
                $traverse($folder->id, $depth + 1);
            }
        };

        $traverse(null, 0);
        return $result;
    }

    /**
     * Ensure folder_id belongs to the given course, or return null.
     */
    protected function resolveTargetFolderId(?int $folderId, int $courseId): ?int
    {
        if (!$folderId) {
            return null;
        }

        $exists = CourseFolder::where('id', $folderId)
            ->where('course_id', $courseId)
            ->exists();

        return $exists ? $folderId : null;
    }

    /**
     * List all exams system-wide for the Admin panel.
     */
    public function adminIndex(Request $request)
    {
        $query = Exam::with(['course', 'quizLesson.folder'])->withCount('questions');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhereHas('course', fn($cq) => $cq->where('title', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('course_id')) {
            $query->where('course_id', $request->course_id);
        }

        if ($request->filled('status')) {
            $query->where('is_published', $request->status === 'published');
        }

        $exams = $query->latest()->paginate(15)->withQueryString();
        $courses = Course::orderBy('title')->get(['id', 'title']);
        $routePrefix = 'admin';

        return view('admin.exams.index', compact('exams', 'courses', 'routePrefix'));
    }

    /**
     * Check if user is authorized to manage exams for this course.
     */
    protected function authorizeInstructor(Course $course)
    {
        $user = Auth::user();
        if ($user->isAdmin()) {
            return;
        }

        if (!$user->isInstructor() || $course->instructor_id !== $user->id) {
            abort(403, 'غير مصرح لك بإدارة هذا الكورس.');
        }
    }

    /**
     * List all exams, manual grading queues, and exceptions.
     */
    public function index(Course $course)
    {
        $this->authorizeInstructor($course);

        $exams = $course->exams()->withCount('questions')->get();

        // Attempts with pending grading status
        $pendingAttempts = ExamAttempt::whereIn('exam_id', $exams->pluck('id'))
            ->where('grading_status', 'pending_teacher_grade')
            ->where('status', 'completed')
            ->with(['exam', 'student'])
            ->orderBy('submitted_at', 'asc')
            ->get();

        // Course lessons that can have prerequisites
        $lessons = Lesson::where('course_id', $course->id)
            ->where('is_active', true)
            ->with(['prerequisiteExam', 'exceptions.student', 'exceptions.granter'])
            ->get();

        // Enrolled students for exceptions dropdown
        $students = User::whereHas('enrollments', function($q) use ($course) {
            $q->where('course_id', $course->id);
        })->get();

        $routePrefix = $this->getRoutePrefix();
        return view('instructor.courses.exams_manager', compact('course', 'exams', 'pendingAttempts', 'lessons', 'students', 'routePrefix'));
    }

    /**
     * Show the exam builder for creating a new exam.
     */
    public function create(Course $course)
    {
        $this->authorizeInstructor($course);
        $routePrefix = $this->getRoutePrefix();
        
        $lessons = Lesson::where('course_id', $course->id)
            ->where('file_type', '!=', 'quiz')
            ->orderBy('order_index')
            ->get();

        return view('instructor.courses.exam_builder', [
            'course' => $course,
            'exam' => null,
            'questionsJson' => json_encode([]),
            'routePrefix' => $routePrefix,
            'lessons' => $lessons,
            'folders' => $this->getCourseFoldersHierarchy($course->id),
            'currentFolderId' => null,
            'currentDependentLessonId' => null,
        ]);
    }

    /**
     * Store a newly created exam and its questions.
     */
    public function store(Request $request, Course $course)
    {
        $this->authorizeInstructor($course);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_minutes' => 'required|integer|min:1',
            'pass_percentage' => 'required|integer|min:1|max:100',
            'max_attempts' => 'required|integer|min:1',
            'is_published' => 'boolean',
            'show_answers_mode' => 'required|in:immediately,after_exam_ends,specific_date,manual,never',
            'answers_visible_at' => 'nullable|date',
            'start_time' => 'nullable|date',
            'end_time' => 'nullable|date|after_or_equal:start_time',
            'questions' => 'required|array|min:1',
            'questions.*.question_text' => 'required|string',
            'questions.*.image_path' => 'nullable',
            'questions.*.images' => 'nullable|array',
            'questions.*.question_type' => 'required|in:mcq,true_false,essay',
            'questions.*.essay_submission_type' => 'nullable|required_if:questions.*.question_type,essay|in:text_only,file_only,both',
            'questions.*.marks' => 'required|numeric|min:0.1',
            'questions.*.explanation' => 'nullable|string',
            'questions.*.options' => 'nullable|required_if:questions.*.question_type,mcq|array',
            'questions.*.options.*.option_text' => 'nullable|string',
            'questions.*.options.*.is_correct' => 'boolean',
            'questions.*.tf_correct' => 'nullable|string|in:true,false',
            'dependent_lesson_id' => 'nullable|integer|exists:lessons,id',
            'folder_id' => 'nullable|integer|exists:course_folders,id',
        ]);

        try {
            DB::transaction(function() use ($validated, $course, $request) {
                // Compute total marks
                $totalMarks = collect($validated['questions'])->sum('marks');
                $selectedFolderId = $this->resolveTargetFolderId($validated['folder_id'] ?? null, $course->id);

                $exam = Exam::create([
                    'course_id' => $course->id,
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'duration_minutes' => $validated['duration_minutes'],
                    'pass_percentage' => $validated['pass_percentage'],
                    'total_marks' => $totalMarks,
                    'max_attempts' => $validated['max_attempts'],
                    'is_published' => $request->boolean('is_published'),
                    'show_answers_mode' => $validated['show_answers_mode'],
                    'answers_visible_at' => ($validated['answers_visible_at'] ?? null) ? \Carbon\Carbon::parse($validated['answers_visible_at']) : null,
                    'start_time' => ($validated['start_time'] ?? null) ? \Carbon\Carbon::parse($validated['start_time']) : null,
                    'end_time' => ($validated['end_time'] ?? null) ? \Carbon\Carbon::parse($validated['end_time']) : null,
                ]);

                // Auto-create/link Lesson
                $depLessonId = $request->input('dependent_lesson_id');
                if ($depLessonId) {
                    $depLesson = Lesson::where('id', $depLessonId)->where('course_id', $course->id)->first();
                    if ($depLesson) {
                        $targetFolderId = $selectedFolderId ?? $depLesson->folder_id;

                        // Shift order index of other lessons in target folder
                        Lesson::where('course_id', $course->id)
                            ->where('folder_id', $targetFolderId)
                            ->where('order_index', '>=', $depLesson->order_index)
                            ->increment('order_index');

                        // Create quiz lesson
                        Lesson::create([
                            'course_id' => $course->id,
                            'folder_id' => $targetFolderId,
                            'title' => $exam->title,
                            'file_type' => 'quiz',
                            'exam_id' => $exam->id,
                            'order_index' => $depLesson->order_index,
                            'is_free' => $depLesson->is_free,
                            'is_active' => true
                        ]);

                        // Set prerequisite
                        $depLesson->update([
                            'prerequisite_exam_id' => $exam->id,
                            'required_pass_percentage' => $exam->pass_percentage,
                            'is_prerequisite_mandatory' => true
                        ]);
                    }
                } else {
                    // Standalone exam placed in the selected folder (or root if null)
                    $maxOrder = Lesson::where('course_id', $course->id)
                        ->where('folder_id', $selectedFolderId)
                        ->max('order_index');
                    $nextOrder = $maxOrder !== null ? $maxOrder + 1 : 1;
                    Lesson::create([
                        'course_id' => $course->id,
                        'folder_id' => $selectedFolderId,
                        'title' => $exam->title,
                        'file_type' => 'quiz',
                        'exam_id' => $exam->id,
                        'order_index' => $nextOrder,
                        'is_free' => false,
                        'is_active' => true,
                        'prerequisite_exam_id' => null,
                        'is_prerequisite_mandatory' => false
                    ]);
                }

                foreach ($validated['questions'] as $qIndex => $qData) {
                    $question = Question::create([
                        'exam_id' => $exam->id,
                        'question_text' => $qData['question_text'],
                        'image_path' => $this->normalizeQuestionImages($qData),
                        'question_type' => $qData['question_type'],
                        'essay_submission_type' => $qData['question_type'] === 'essay' ? ($qData['essay_submission_type'] ?? 'text_only') : null,
                        'marks' => $qData['marks'],
                        'explanation' => $qData['explanation'] ?? null,
                        'sort_order' => $qIndex,
                    ]);

                    if ($qData['question_type'] === 'mcq' && !empty($qData['options'])) {
                        foreach ($qData['options'] as $oData) {
                            QuestionOption::create([
                                'question_id' => $question->id,
                                'option_text' => $oData['option_text'],
                                'is_correct' => isset($oData['is_correct']) ? (bool) $oData['is_correct'] : false,
                            ]);
                        }
                    } elseif ($qData['question_type'] === 'true_false') {
                        // True/False correct choice is boolean
                        $correctChoice = isset($qData['tf_correct']) ? $qData['tf_correct'] : 'true';
                        QuestionOption::create([
                            'question_id' => $question->id,
                            'option_text' => 'صح',
                            'is_correct' => $correctChoice === 'true',
                        ]);
                        QuestionOption::create([
                            'question_id' => $question->id,
                            'option_text' => 'خطأ',
                            'is_correct' => $correctChoice === 'false',
                        ]);
                    }
                }
            });

            return response()->json(['success' => true, 'redirect' => route($this->getRoutePrefix() . '.courses.exams.index', $course)]);

        } catch (\Exception $e) {
            Log::error('Error storing exam: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'message' => 'حدث خطأ أثناء حفظ الاختبار: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Show the exam builder for editing an exam.
     */
    public function edit(Exam $exam)
    {
        $this->authorizeInstructor($exam->course);

        // Load questions with options
        $questions = Question::where('exam_id', $exam->id)
            ->orderBy('sort_order')
            ->get()
            ->map(function($q) {
                $imagesList = [];
                foreach ($q->image_paths as $idx => $path) {
                    $imagesList[] = [
                        'path' => $path,
                        'url' => $q->image_urls[$idx] ?? asset('storage/' . ltrim($path, '/')),
                    ];
                }

                $qArr = [
                    'question_text' => $q->question_text,
                    'image_path' => $q->image_path,
                    'image_url' => $q->image_url,
                    'images' => $imagesList,
                    'question_type' => $q->question_type,
                    'essay_submission_type' => $q->essay_submission_type,
                    'marks' => (float) $q->marks,
                    'explanation' => $q->explanation,
                ];

                if ($q->question_type === 'mcq') {
                    $qArr['options'] = QuestionOption::where('question_id', $q->id)
                        ->get()
                        ->map(fn($o) => [
                            'option_text' => $o->option_text,
                            'is_correct' => (bool) $o->is_correct
                        ])->toArray();
                } elseif ($q->question_type === 'true_false') {
                    $trueOpt = QuestionOption::where('question_id', $q->id)->where('option_text', 'صح')->first();
                    $qArr['tf_correct'] = ($trueOpt && $trueOpt->is_correct) ? 'true' : 'false';
                }

                return $qArr;
            });

        $routePrefix = $this->getRoutePrefix();
        
        $lessons = Lesson::where('course_id', $exam->course_id)
            ->where('file_type', '!=', 'quiz')
            ->orderBy('order_index')
            ->get();
            
        $currentDependentLesson = Lesson::where('prerequisite_exam_id', $exam->id)->first();
        $quizLesson = Lesson::where('exam_id', $exam->id)->first();

        return view('instructor.courses.exam_builder', [
            'course' => $exam->course,
            'exam' => $exam,
            'questionsJson' => json_encode($questions, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'routePrefix' => $routePrefix,
            'lessons' => $lessons,
            'folders' => $this->getCourseFoldersHierarchy($exam->course_id),
            'currentFolderId' => $quizLesson ? $quizLesson->folder_id : null,
            'currentDependentLessonId' => $currentDependentLesson ? $currentDependentLesson->id : null,
        ]);
    }

    /**
     * Update exam and recreate questions.
     */
    public function update(Request $request, Exam $exam)
    {
        $this->authorizeInstructor($exam->course);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_minutes' => 'required|integer|min:1',
            'pass_percentage' => 'required|integer|min:1|max:100',
            'max_attempts' => 'required|integer|min:1',
            'is_published' => 'boolean',
            'show_answers_mode' => 'required|in:immediately,after_exam_ends,specific_date,manual,never',
            'answers_visible_at' => 'nullable|date',
            'start_time' => 'nullable|date',
            'end_time' => 'nullable|date|after_or_equal:start_time',
            'questions' => 'required|array|min:1',
            'questions.*.question_text' => 'required|string',
            'questions.*.image_path' => 'nullable',
            'questions.*.images' => 'nullable|array',
            'questions.*.question_type' => 'required|in:mcq,true_false,essay',
            'questions.*.essay_submission_type' => 'nullable|required_if:questions.*.question_type,essay|in:text_only,file_only,both',
            'questions.*.marks' => 'required|numeric|min:0.1',
            'questions.*.explanation' => 'nullable|string',
            'questions.*.options' => 'nullable|required_if:questions.*.question_type,mcq|array',
            'questions.*.options.*.option_text' => 'nullable|string',
            'questions.*.options.*.is_correct' => 'boolean',
            'questions.*.tf_correct' => 'nullable|string|in:true,false',
            'dependent_lesson_id' => 'nullable|integer|exists:lessons,id',
            'folder_id' => 'nullable|integer|exists:course_folders,id',
        ]);

        try {
            DB::transaction(function() use ($validated, $exam, $request) {
                // Compute total marks
                $totalMarks = collect($validated['questions'])->sum('marks');
                $selectedFolderId = $this->resolveTargetFolderId($validated['folder_id'] ?? null, $exam->course_id);

                $exam->update([
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'duration_minutes' => $validated['duration_minutes'],
                    'pass_percentage' => $validated['pass_percentage'],
                    'total_marks' => $totalMarks,
                    'max_attempts' => $validated['max_attempts'],
                    'is_published' => $request->boolean('is_published'),
                    'show_answers_mode' => $validated['show_answers_mode'],
                    'answers_visible_at' => ($validated['answers_visible_at'] ?? null) ? \Carbon\Carbon::parse($validated['answers_visible_at']) : null,
                    'start_time' => ($validated['start_time'] ?? null) ? \Carbon\Carbon::parse($validated['start_time']) : null,
                    'end_time' => ($validated['end_time'] ?? null) ? \Carbon\Carbon::parse($validated['end_time']) : null,
                ]);

                // Auto-create/link Lesson
                $depLessonId = $request->input('dependent_lesson_id');
                
                // Get the existing quiz lesson for this exam if any
                $quizLesson = Lesson::where('exam_id', $exam->id)->first();
                
                // Find who currently has this exam as a prerequisite and clear it
                Lesson::where('prerequisite_exam_id', $exam->id)
                    ->update([
                        'prerequisite_exam_id' => null,
                        'required_pass_percentage' => 50,
                        'is_prerequisite_mandatory' => false
                    ]);

                if ($depLessonId) {
                    $depLesson = Lesson::where('id', $depLessonId)->where('course_id', $exam->course_id)->first();
                    if ($depLesson) {
                        $targetFolderId = $selectedFolderId ?? $depLesson->folder_id;
                        if ($quizLesson) {
                            // If folder or order changed, reposition it
                            if ($quizLesson->folder_id !== $targetFolderId || $quizLesson->order_index >= $depLesson->order_index) {
                                // Shift other lessons in target folder
                                Lesson::where('course_id', $exam->course_id)
                                    ->where('folder_id', $targetFolderId)
                                    ->where('order_index', '>=', $depLesson->order_index)
                                    ->increment('order_index');

                                $quizLesson->update([
                                    'folder_id' => $targetFolderId,
                                    'title' => $validated['title'],
                                    'order_index' => $depLesson->order_index
                                ]);
                            } else {
                                $quizLesson->update([
                                    'title' => $validated['title']
                                ]);
                            }
                        } else {
                            // Create new quiz lesson
                            Lesson::where('course_id', $exam->course_id)
                                ->where('folder_id', $targetFolderId)
                                ->where('order_index', '>=', $depLesson->order_index)
                                ->increment('order_index');

                            Lesson::create([
                                'course_id' => $exam->course_id,
                                'folder_id' => $targetFolderId,
                                'title' => $validated['title'],
                                'file_type' => 'quiz',
                                'exam_id' => $exam->id,
                                'order_index' => $depLesson->order_index,
                                'is_free' => $depLesson->is_free,
                                'is_active' => true
                            ]);
                        }

                        // Set prerequisite
                        $depLesson->update([
                            'prerequisite_exam_id' => $exam->id,
                            'required_pass_percentage' => $validated['pass_percentage'],
                            'is_prerequisite_mandatory' => true
                        ]);
                    }
                } else {
                    if ($quizLesson) {
                        $updateData = [
                            'title' => $validated['title'],
                            'folder_id' => $selectedFolderId,
                            'prerequisite_exam_id' => null,
                            'is_prerequisite_mandatory' => false
                        ];
                        if ($quizLesson->folder_id !== $selectedFolderId) {
                            $maxOrder = Lesson::where('course_id', $exam->course_id)
                                ->where('folder_id', $selectedFolderId)
                                ->max('order_index');
                            $updateData['order_index'] = $maxOrder !== null ? $maxOrder + 1 : 1;
                        }
                        $quizLesson->update($updateData);
                    } else {
                        $maxOrder = Lesson::where('course_id', $exam->course_id)
                            ->where('folder_id', $selectedFolderId)
                            ->max('order_index');
                        $nextOrder = $maxOrder !== null ? $maxOrder + 1 : 1;
                        Lesson::create([
                            'course_id' => $exam->course_id,
                            'folder_id' => $selectedFolderId,
                            'title' => $validated['title'],
                            'file_type' => 'quiz',
                            'exam_id' => $exam->id,
                            'order_index' => $nextOrder,
                            'is_free' => false,
                            'is_active' => true,
                            'prerequisite_exam_id' => null,
                            'is_prerequisite_mandatory' => false
                        ]);
                    }
                }

                // Delete removed question images
                $allNewImagePaths = [];
                foreach ($validated['questions'] as $qData) {
                    $norm = $this->normalizeQuestionImages($qData);
                    if ($norm) {
                        $paths = json_decode($norm, true);
                        if (is_array($paths)) {
                            $allNewImagePaths = array_merge($allNewImagePaths, $paths);
                        }
                    }
                }
                $allNewImagePaths = array_unique($allNewImagePaths);

                foreach ($exam->questions as $oldQuestion) {
                    foreach ($oldQuestion->image_paths as $oldPath) {
                        if ($oldPath && !in_array($oldPath, $allNewImagePaths)) {
                            if (Storage::disk('public')->exists($oldPath)) {
                                Storage::disk('public')->delete($oldPath);
                            }
                        }
                    }
                }

                // Clear old questions
                $exam->questions()->delete();

                foreach ($validated['questions'] as $qIndex => $qData) {
                    $question = Question::create([
                        'exam_id' => $exam->id,
                        'question_text' => $qData['question_text'],
                        'image_path' => $this->normalizeQuestionImages($qData),
                        'question_type' => $qData['question_type'],
                        'essay_submission_type' => $qData['question_type'] === 'essay' ? ($qData['essay_submission_type'] ?? 'text_only') : null,
                        'marks' => $qData['marks'],
                        'explanation' => $qData['explanation'] ?? null,
                        'sort_order' => $qIndex,
                    ]);

                    if ($qData['question_type'] === 'mcq' && !empty($qData['options'])) {
                        foreach ($qData['options'] as $oData) {
                            QuestionOption::create([
                                'question_id' => $question->id,
                                'option_text' => $oData['option_text'],
                                'is_correct' => isset($oData['is_correct']) ? (bool) $oData['is_correct'] : false,
                            ]);
                        }
                    } elseif ($qData['question_type'] === 'true_false') {
                        $correctChoice = isset($qData['tf_correct']) ? $qData['tf_correct'] : 'true';
                        QuestionOption::create([
                            'question_id' => $question->id,
                            'option_text' => 'صح',
                            'is_correct' => $correctChoice === 'true',
                        ]);
                        QuestionOption::create([
                            'question_id' => $question->id,
                            'option_text' => 'خطأ',
                            'is_correct' => $correctChoice === 'false',
                        ]);
                    }
                }
            });

            return response()->json(['success' => true, 'redirect' => route($this->getRoutePrefix() . '.courses.exams.index', $exam->course)]);

        } catch (\Exception $e) {
            Log::error('Error updating exam: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'message' => 'حدث خطأ أثناء تحديث الاختبار: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Upload one or more images associated with a question.
     */
    public function uploadQuestionImage(Request $request)
    {
        $user = Auth::user();
        if (!$user->isAdmin() && !$user->isInstructor()) {
            return response()->json(['success' => false, 'message' => 'غير مصرح لك برفع الصور.'], 403);
        }

        $uploaded = [];

        if ($request->hasFile('images')) {
            $request->validate([
                'images' => 'required|array',
                'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp,svg|max:10240',
            ]);
            foreach ($request->file('images') as $file) {
                $fileName = 'q_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('question_images', $fileName, 'public');
                $uploaded[] = [
                    'path' => $path,
                    'url' => asset('storage/' . $path),
                ];
            }
        } elseif ($request->hasFile('image')) {
            $request->validate([
                'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp,svg|max:10240',
            ]);
            $file = $request->file('image');
            $fileName = 'q_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('question_images', $fileName, 'public');
            $uploaded[] = [
                'path' => $path,
                'url' => asset('storage/' . $path),
            ];
        } else {
            return response()->json(['success' => false, 'message' => 'يرجى تحديد صورة أو أكثر لرفعها.'], 422);
        }

        return response()->json([
            'success' => true,
            'images' => $uploaded,
            'image_path' => $uploaded[0]['path'] ?? null,
            'image_url' => $uploaded[0]['url'] ?? null,
        ]);
    }

    /**
     * Delete an exam.
     */
    public function destroy(Exam $exam)
    {
        $this->authorizeInstructor($exam->course);
        $course = $exam->course;

        foreach ($exam->questions as $q) {
            foreach ($q->image_paths as $path) {
                if ($path && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
        }

        $exam->delete();

        return redirect()->route($this->getRoutePrefix() . '.courses.exams.index', $course)
            ->with('success', 'تم حذف الاختبار بنجاح.');
    }

    /**
     * Manual answers visibility toggle action.
     */
    public function toggleAnswersVisibility(Request $request, Exam $exam)
    {
        $this->authorizeInstructor($exam->course);
        
        $exam->update([
            'is_answers_visible' => !$exam->is_answers_visible,
            'show_answers_mode' => 'manual'
        ]);

        $statusMessage = $exam->is_answers_visible ? 'تم إظهار الإجابات النموذجية للطلاب.' : 'تم إخفاء الإجابات النموذجية عن الطلاب.';
        return redirect()->back()->with('success', $statusMessage);
    }

    /**
     * View the manual grading page for an attempt.
     */
    public function gradeAttempt(ExamAttempt $attempt)
    {
        $this->authorizeInstructor($attempt->exam->course);

        if ($attempt->status !== 'completed') {
            return redirect()->back()->with('error', 'هذه المحاولة غير مكتملة بعد.');
        }

        // Fetch essay answers for manual review
        $essayAnswers = StudentAnswer::where('attempt_id', $attempt->id)
            ->whereHas('question', function($q) {
                $q->where('question_type', 'essay');
            })
            ->with('question')
            ->get();

        $routePrefix = $this->getRoutePrefix();
        return view('instructor.courses.grade_attempt', compact('attempt', 'essayAnswers', 'routePrefix'));
    }

    /**
     * Save manual scores and finalize the attempt.
     */
    public function saveGrade(Request $request, ExamAttempt $attempt)
    {
        $this->authorizeInstructor($attempt->exam->course);

        $validated = $request->validate([
            'grades' => 'required|array',
            'grades.*.answer_id' => 'required|exists:student_answers,id',
            'grades.*.score_obtained' => 'required|numeric|min:0',
            'grades.*.teacher_feedback' => 'nullable|string',
        ]);

        try {
            DB::transaction(function() use ($validated, $attempt) {
                foreach ($validated['grades'] as $gradeData) {
                    $answer = StudentAnswer::findOrFail($gradeData['answer_id']);
                    
                    // Verify grade does not exceed question limit
                    $maxMarks = $answer->question->marks;
                    $score = min((float) $gradeData['score_obtained'], (float) $maxMarks);

                    $answer->update([
                        'score_obtained' => $score,
                        'teacher_feedback' => $gradeData['teacher_feedback'] ?? null,
                        'is_graded' => true,
                    ]);
                }

                // Compute new final score
                $objectiveScore = StudentAnswer::where('attempt_id', $attempt->id)
                    ->whereHas('question', function($q) {
                        $q->where('question_type', '!=', 'essay');
                    })
                    ->sum('score_obtained');

                $essayScore = StudentAnswer::where('attempt_id', $attempt->id)
                    ->whereHas('question', function($q) {
                        $q->where('question_type', 'essay');
                    })
                    ->sum('score_obtained');

                $totalScore = (float) $objectiveScore + (float) $essayScore;
                $examMaxMarks = (float) $attempt->exam->total_marks;
                
                $percentage = $examMaxMarks > 0 ? ($totalScore / $examMaxMarks) * 100 : 0;

                $attempt->update([
                    'score' => $totalScore,
                    'percentage' => round($percentage, 2),
                    'grading_status' => 'fully_graded',
                ]);
            });

            return redirect()->route($this->getRoutePrefix() . '.courses.exams.index', $attempt->exam->course)
                ->with('success', 'تم تقييم محاولة الطالب بنجاح وتحديث درجته النهائية.');

        } catch (\Exception $e) {
            Log::error('Error saving manual grade: ' . $e->getMessage());
            return redirect()->back()->with('error', 'حدث خطأ أثناء حفظ درجات التقييم.');
        }
    }

    /**
     * Grant a manual bypass exemption for a student.
     */
    public function storeException(Request $request, Lesson $lesson)
    {
        $this->authorizeInstructor($lesson->course);

        $validated = $request->validate([
            'student_id' => 'required|exists:users,id',
        ]);

        // Verify if student is enrolled
        $isEnrolled = $lesson->course->enrollments()->where('user_id', $validated['student_id'])->exists();
        if (!$isEnrolled) {
            return redirect()->back()->with('error', 'هذا الطالب غير مسجل في الكورس.');
        }

        try {
            LessonStudentException::firstOrCreate([
                'lesson_id' => $lesson->id,
                'student_id' => $validated['student_id']
            ], [
                'granted_by' => Auth::id()
            ]);

            return redirect()->back()->with('success', 'تم منح استثناء للطالب بنجاح.');

        } catch (\Exception $e) {
            Log::error('Error granting prerequisite exception: ' . $e->getMessage());
            return redirect()->back()->with('error', 'حدث خطأ أثناء منح الاستثناء.');
        }
    }

    /**
     * Revoke a manual bypass exception.
     */
    public function destroyException(Lesson $lesson, LessonStudentException $exception)
    {
        $this->authorizeInstructor($lesson->course);
        $exception->delete();

        return redirect()->back()->with('success', 'تم إلغاء الاستثناء بنجاح.');
    }

    /**
     * List all student attempts for a specific exam.
     */
    public function examAttempts(Exam $exam)
    {
        $this->authorizeInstructor($exam->course);
        $routePrefix = $this->getRoutePrefix();

        // Get all attempts for this exam
        $attempts = ExamAttempt::where('exam_id', $exam->id)
            ->with('student')
            ->orderByDesc('started_at')
            ->get();

        return view('instructor.courses.exam_attempts', compact('exam', 'attempts', 'routePrefix'));
    }

    /**
     * Review detailed answers of a specific attempt for instructor/admin.
     */
    public function reviewAttempt(ExamAttempt $attempt)
    {
        $this->authorizeInstructor($attempt->exam->course);
        $routePrefix = $this->getRoutePrefix();
        $exam = $attempt->exam;
        $course = $exam->course;

        // Fetch questions
        $questions = Question::where('exam_id', $exam->id)
            ->orderBy('sort_order')
            ->with('options')
            ->get();

        // Fetch student answers
        $studentAnswers = StudentAnswer::where('attempt_id', $attempt->id)
            ->get()
            ->keyBy('question_id');

        return view('instructor.courses.review_attempt', compact('attempt', 'exam', 'course', 'questions', 'studentAnswers', 'routePrefix'));
    }
}
