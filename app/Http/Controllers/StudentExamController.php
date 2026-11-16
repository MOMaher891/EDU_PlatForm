<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Course;
use App\Models\User;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ExamAttempt;
use App\Models\StudentAnswer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class StudentExamController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Check if user is authorized to access exams for this course (enrolled / paid).
     */
    protected function hasCourseAccess(User $user, Course $course): bool
    {
        if ($user->isAdmin() || $user->isInstructor()) {
            return true;
        }

        // 1. Enrolled in course
        if ($user->enrollments()->where('course_id', $course->id)->exists()) {
            return true;
        }

        // 2. Active section access
        if ($user->sectionAccess()->active()->where('course_id', $course->id)->exists()) {
            return true;
        }

        // 3. Paid lessons for this course
        $paidLessonIds = app(\App\Services\SectionAccessService::class)->getAccessibleLessonIds($user, $course);
        if (count($paidLessonIds) > 0) {
            return true;
        }

        return false;
    }

    /**
     * Show the exam start details page or direct to taking it.
     */
    public function take(Exam $exam)
    {
        $user = Auth::user();

        // Verify that student has paid / enrolled in the course
        if (!$this->hasCourseAccess($user, $exam->course)) {
            return redirect()->route('student.courses.show', $exam->course)
                ->with('error', 'يجب الاشتراك في الكورس أولاً وسداد الرسوم لتتمكن من دخول هذا الاختبار.');
        }

        // Count previous completed attempts
        $attemptsCount = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $user->id)
            ->where('status', '!=', 'in_progress')
            ->count();

        // Check if there is an in-progress attempt to resume
        $activeAttempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $user->id)
            ->where('status', 'in_progress')
            ->first();

        // Verify if attempt limit is exceeded (and no active attempt to resume)
        if (!$activeAttempt && $attemptsCount >= $exam->max_attempts) {
            return redirect()->route('student.courses.learn', $exam->course)
                ->with('error', 'لقد تجاوزت الحد الأقصى للمحاولات المسموح بها لهذا الاختبار.');
        }

        // Verify time boundaries if set
        $now = now();
        if ($exam->start_time && $now->lessThan($exam->start_time)) {
            return redirect()->route('student.courses.learn', $exam->course)
                ->with('error', 'هذا الاختبار لم يبدأ بعد. موعد البدء: ' . $exam->start_time->format('Y-m-d H:i'));
        }
        if ($exam->end_time && $now->greaterThan($exam->end_time)) {
            return redirect()->route('student.courses.learn', $exam->course)
                ->with('error', 'لقد انتهى وقت إتاحة هذا الاختبار.');
        }

        return view('student.exams.take', compact('exam', 'activeAttempt', 'attemptsCount'));
    }

    /**
     * Start/Resume an exam attempt.
     */
    public function start(Exam $exam)
    {
        $user = Auth::user();

        // Verify that student has paid / enrolled in the course
        if (!$this->hasCourseAccess($user, $exam->course)) {
            return redirect()->route('student.courses.show', $exam->course)
                ->with('error', 'يجب الاشتراك في الكورس أولاً وسداد الرسوم لتتمكن من دخول هذا الاختبار.');
        }

        // Verify if there is an in-progress attempt to resume
        $activeAttempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $user->id)
            ->where('status', 'in_progress')
            ->first();

        if ($activeAttempt) {
            return redirect()->route('student.exams.runner', $activeAttempt);
        }

        // Check attempts limit
        $attemptsCount = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $user->id)
            ->where('status', '!=', 'in_progress')
            ->count();

        if ($attemptsCount >= $exam->max_attempts) {
            return redirect()->route('student.courses.learn', $exam->course)
                ->with('error', 'لقد تجاوزت الحد الأقصى للمحاولات المسموح بها لهذا الاختبار.');
        }

        // Verify time boundaries if set (if neither is set, exam is open forever)
        $now = now();
        if ($exam->start_time && $now->lessThan($exam->start_time)) {
            return redirect()->route('student.courses.learn', $exam->course)
                ->with('error', 'هذا الاختبار لم يبدأ بعد. موعد البدء: ' . $exam->start_time->format('Y-m-d H:i'));
        }
        if ($exam->end_time && $now->greaterThan($exam->end_time)) {
            return redirect()->route('student.courses.learn', $exam->course)
                ->with('error', 'لقد انتهى وقت إتاحة هذا الاختبار.');
        }

        // Create new attempt
        $attempt = ExamAttempt::create([
            'exam_id' => $exam->id,
            'student_id' => $user->id,
            'started_at' => now(),
            'status' => 'in_progress',
            'grading_status' => 'auto_graded',
            'score' => 0,
            'percentage' => 0,
            'violation_count' => 0
        ]);

        return redirect()->route('student.exams.runner', $attempt);
    }

    /**
     * Render the exam lockdown runner interface.
     */
    public function runner(ExamAttempt $attempt)
    {
        $user = Auth::user();

        if ($attempt->student_id !== $user->id) {
            abort(403, 'غير مصرح لك بالوصول لهذه المحاولة.');
        }

        if (!$this->hasCourseAccess($user, $attempt->exam->course)) {
            return redirect()->route('student.courses.show', $attempt->exam->course)
                ->with('error', 'يجب الاشتراك في الكورس أولاً وسداد الرسوم لتتمكن من الوصول للاختبار.');
        }

        if ($attempt->status !== 'in_progress') {
            return redirect()->route('student.exams.review', $attempt);
        }

        $exam = $attempt->exam;

        // Verify duration limit on server-side
        $elapsedSeconds = now()->diffInSeconds($attempt->started_at);
        $totalAllowedSeconds = $exam->duration_minutes * 60;

        if ($elapsedSeconds >= $totalAllowedSeconds) {
            // Auto submit attempt since time is expired
            return $this->submitAttempt($attempt, 'timed_out');
        }

        // Remaining seconds
        $remainingSeconds = $totalAllowedSeconds - $elapsedSeconds;

        // Get questions with options
        $questions = Question::where('exam_id', $exam->id)
            ->orderBy('sort_order')
            ->with('options')
            ->get();

        // Get student answers for this attempt mapped by question id
        $savedAnswers = StudentAnswer::where('attempt_id', $attempt->id)
            ->get()
            ->keyBy('question_id');

        return view('student.exams.runner', compact('attempt', 'exam', 'questions', 'savedAnswers', 'remainingSeconds'));
    }

    /**
     * Autosave response for a question.
     */
    public function autosave(Request $request, ExamAttempt $attempt)
    {
        if ($attempt->student_id !== Auth::id() || $attempt->status !== 'in_progress') {
            return response()->json(['success' => false, 'message' => 'محاولة غير صالحة أو منتهية.'], 403);
        }

        $request->validate([
            'question_id' => 'required|exists:questions,id',
            'selected_option_id' => 'nullable|exists:question_options,id',
            'student_text' => 'nullable|string',
            'student_file' => 'nullable|file|max:10240' // Max 10MB
        ]);

        try {
            $answer = StudentAnswer::firstOrNew([
                'attempt_id' => $attempt->id,
                'question_id' => $request->question_id
            ]);

            $answer->selected_option_id = $request->selected_option_id;
            $answer->student_text = $request->student_text;

            // Handle file upload if present
            if ($request->hasFile('student_file') && $request->file('student_file')->isValid()) {
                // Delete old file if exists
                if ($answer->student_file_path && Storage::disk('public')->exists($answer->student_file_path)) {
                    Storage::disk('public')->delete($answer->student_file_path);
                }

                $file = $request->file('student_file');
                $fileName = 'exam_' . $attempt->id . '_q_' . $request->question_id . '_' . time() . '.' . $file->getClientOriginalExtension();
                $filePath = $file->storeAs('student_exams', $fileName, 'public');
                $answer->student_file_path = $filePath;
            }

            $answer->save();

            return response()->json([
                'success' => true,
                'file_url' => $answer->student_file_path ? Storage::url($answer->student_file_path) : null,
                'file_name' => $answer->student_file_path ? basename($answer->student_file_path) : null
            ]);

        } catch (\Exception $e) {
            Log::error('Autosave error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'فشل حفظ الإجابة: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Increment security violation strike count.
     */
    public function logViolation(Request $request, ExamAttempt $attempt)
    {
        if ($attempt->student_id !== Auth::id() || $attempt->status !== 'in_progress') {
            return response()->json(['success' => false, 'message' => 'محاولة غير صالحة.'], 403);
        }

        $attempt->increment('violation_count');

        // Check if violations exceed 3 strikes
        if ($attempt->violation_count > 3) {
            // Force submit the exam
            $this->submitAttempt($attempt, 'completed');
            return response()->json([
                'success' => true,
                'force_submitted' => true,
                'message' => 'تم إلغاء الاختبار تلقائياً وتجاوزك لـ 3 مخالفات أمنية.'
            ]);
        }

        return response()->json([
            'success' => true,
            'force_submitted' => false,
            'violations' => $attempt->violation_count
        ]);
    }

    /**
     * Explicit student click submission.
     */
    public function submit(ExamAttempt $attempt)
    {
        if ($attempt->student_id !== Auth::id() || $attempt->status !== 'in_progress') {
            return redirect()->route('student.courses.learn', $attempt->exam->course)
                ->with('error', 'هذه المحاولة غير صالحة للتقديم.');
        }

        return $this->submitAttempt($attempt, 'completed');
    }

    /**
     * Helper to grade and submit attempt.
     */
    protected function submitAttempt(ExamAttempt $attempt, $status)
    {
        try {
            DB::transaction(function() use ($attempt, $status) {
                $exam = $attempt->exam;
                $questions = $exam->questions()->with('options')->get();
                $savedAnswers = StudentAnswer::where('attempt_id', $attempt->id)->get()->keyBy('question_id');

                $totalObjectiveScore = 0.00;
                $hasEssays = false;

                foreach ($questions as $question) {
                    $answer = $savedAnswers->get($question->id);

                    if ($question->question_type === 'mcq' || $question->question_type === 'true_false') {
                        $isCorrect = false;
                        $score = 0.00;

                        if ($answer && $answer->selected_option_id) {
                            $selectedOpt = $question->options->firstWhere('id', $answer->selected_option_id);
                            if ($selectedOpt && $selectedOpt->is_correct) {
                                $isCorrect = true;
                                $score = (float) $question->marks;
                            }
                        }

                        // Create answer record if student didn't respond (unanswered MCQ)
                        if (!$answer) {
                            $answer = new StudentAnswer([
                                'attempt_id' => $attempt->id,
                                'question_id' => $question->id
                            ]);
                        }

                        $answer->score_obtained = $score;
                        $answer->is_graded = true;
                        $answer->save();

                        $totalObjectiveScore += $score;
                    } elseif ($question->question_type === 'essay') {
                        $hasEssays = true;
                        // If answer does not exist, create empty template
                        if (!$answer) {
                            $answer = StudentAnswer::create([
                                'attempt_id' => $attempt->id,
                                'question_id' => $question->id,
                                'score_obtained' => 0.00,
                                'is_graded' => false
                            ]);
                        }
                    }
                }

                $examMaxMarks = (float) $exam->total_marks;
                $percentage = $examMaxMarks > 0 ? ($totalObjectiveScore / $examMaxMarks) * 100 : 0;

                $attempt->update([
                    'status' => $status,
                    'submitted_at' => now(),
                    'grading_status' => $hasEssays ? 'pending_teacher_grade' : 'auto_graded',
                    'score' => $totalObjectiveScore,
                    'percentage' => round($percentage, 2)
                ]);

                // If auto-graded and passed, mark associated quiz lesson as completed and update progress
                if (!$hasEssays && $percentage >= (float) $exam->pass_percentage) {
                    $quizLesson = \App\Models\Lesson::where('exam_id', $exam->id)->first();
                    if ($quizLesson) {
                        \App\Models\LessonProgress::updateOrCreate(
                            [
                                'user_id' => $attempt->student_id,
                                'course_id' => $quizLesson->course_id,
                                'lesson_id' => $quizLesson->id
                            ],
                            [
                                'is_completed' => true,
                                'completed_at' => now()
                            ]
                        );

                        $student = $attempt->student;
                        if ($student) {
                            try {
                                app(\App\Http\Controllers\StudentController::class)->updateCourseProgress($student, $quizLesson->course_id);
                            } catch (\Exception $progEx) {
                                Log::warning('Could not update course progress on exam submit: ' . $progEx->getMessage());
                            }
                        }
                    }
                }
            });

            return redirect()->route('student.exams.review', $attempt)
                ->with('success', 'تم تسليم الإجابات بنجاح.');

        } catch (\Exception $e) {
            Log::error('Error submitting exam attempt: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return redirect()->route('student.courses.learn', $attempt->exam->course)
                ->with('error', 'فشلت عملية حفظ التقديم النهائي: ' . $e->getMessage());
        }
    }

    /**
     * Render the student results review screen.
     */
    public function review(ExamAttempt $attempt)
    {
        $user = Auth::user();

        if ($attempt->student_id !== $user->id) {
            abort(403);
        }

        if ($attempt->status === 'in_progress') {
            return redirect()->route('student.exams.runner', $attempt);
        }

        $exam = $attempt->exam;
        $course = $exam->course;

        // Check if answers/explanations should be displayed
        $showAnswers = $exam->canShowAnswers();

        // Get questions with options
        $questions = Question::where('exam_id', $exam->id)
            ->orderBy('sort_order')
            ->with('options')
            ->get();

        // Get student answers for comparison
        $studentAnswers = StudentAnswer::where('attempt_id', $attempt->id)
            ->get()
            ->keyBy('question_id');

        // Find the quiz lesson and get the next lesson in the course
        $quizLesson = \App\Models\Lesson::where('exam_id', $exam->id)->first();
        $nextLesson = null;
        if ($quizLesson) {
            $lessons = \App\Models\Lesson::where('course_id', $course->id)
                ->where('is_active', true)
                ->orderBy('order_index')
                ->get();
            $currentIndex = $lessons->search(function($l) use ($quizLesson) {
                return $l->id === $quizLesson->id;
            });
            if ($currentIndex !== false && $currentIndex < $lessons->count() - 1) {
                $nextLesson = $lessons[$currentIndex + 1];
            }
        }

        return view('student.exams.review', compact('attempt', 'exam', 'course', 'showAnswers', 'questions', 'studentAnswers', 'nextLesson'));
    }
}
