<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\InstructorController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\LessonPaymentController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ComplianceController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\LessonDiscussionController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
})->name('home');

// Dynamic Storage Route: Serves files directly from storage/app/public even without symlink
Route::get('/storage/{path}', function ($path) {
    if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
        return \Illuminate\Support\Facades\Storage::disk('public')->response($path);
    }
    abort(404);
})->where('path', '.*');

// Dynamic Media Route: Serves files from permanent or public storage
Route::get('/media/{path}', function ($path) {
    if (\Illuminate\Support\Facades\Storage::disk('permanent')->exists($path)) {
        return \Illuminate\Support\Facades\Storage::disk('permanent')->response($path);
    }
    if (\Illuminate\Support\Facades\Storage::disk('public')->exists('media/' . $path)) {
        return \Illuminate\Support\Facades\Storage::disk('public')->response('media/' . $path);
    }
    if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
        return \Illuminate\Support\Facades\Storage::disk('public')->response($path);
    }
    abort(404);
})->where('path', '.*');

// General Public Pages
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'submitContact'])->name('contact.submit');

// Authentication Routes
Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('login', [AuthenticatedSessionController::class, 'store']);
Auth::routes();

// General dashboard route - redirects based on user role
Route::middleware(['auth'])->get('/dashboard', function () {
    $user = auth()->user();

    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    } elseif ($user->isInstructor()) {
        return redirect()->route('instructor.dashboard');
    } else {
        return redirect()->route('student.dashboard');
    }
})->name('dashboard');

// Profile routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', function () {
        return view('profile.edit');
    })->name('profile.edit');

    Route::patch('/profile', function () {
        // Handle profile update
        return redirect()->route('profile.edit')->with('status', 'profile-updated');
    })->name('profile.update');

    Route::delete('/profile', function () {
        // Handle profile deletion
        return redirect('/');
    })->name('profile.destroy');
});

// Admin Routes
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    // Users Management
    Route::get('/users', [AdminController::class, 'users'])->name('users.index');
    Route::get('/users/create', [AdminController::class, 'createUser'])->name('users.create');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
    Route::get('/users/{user}', [AdminController::class, 'showUser'])->name('users.show');
    Route::get('/users/edit/{user}', [AdminController::class, 'editUser'])->name('users.edit');
    Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
    Route::get('/users/delete/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');

    // Courses Management
    Route::get('/courses', [AdminController::class, 'courses'])->name('courses.index');
    Route::get('/courses/create', [AdminController::class, 'createCourse'])->name('courses.create');
    Route::post('/courses', [AdminController::class, 'storeCourse'])->name('courses.store');
    Route::get('/courses/{course}', [AdminController::class, 'showCourse'])->name('courses.show');
    Route::get('/courses/{course}/edit', [AdminController::class, 'editCourse'])->name('courses.edit');
    Route::put('/courses/{course}', [AdminController::class, 'updateCourse'])->name('courses.update');
    Route::delete('/courses/{course}', [AdminController::class, 'destroyCourse'])->name('courses.destroy');

    // Sections Management
    Route::get('/courses/{course}/sections', [AdminController::class, 'sections'])->name('sections.index');
    Route::get('/courses/{course}/sections/create', [AdminController::class, 'createSection'])->name('sections.create');
    Route::post('/courses/{course}/sections', [AdminController::class, 'storeSection'])->name('sections.store');
    Route::get('/sections/{section}/edit', [AdminController::class, 'editSection'])->name('sections.edit');
    Route::put('/sections/{section}', [AdminController::class, 'updateSection'])->name('sections.update');
    Route::delete('/sections/{section}', [AdminController::class, 'destroySection'])->name('sections.destroy');

    // Lessons Management
    Route::get('/sections/{section}/lessons', [AdminController::class, 'lessons'])->name('lessons.index');
    Route::get('/sections/{section}/lessons/create', [AdminController::class, 'createLesson'])->name('lessons.create');
    Route::post('/sections/{section}/lessons', [AdminController::class, 'storeLesson'])->name('lessons.store');
    Route::get('/lessons/{lesson}', [AdminController::class, 'showLesson'])->name('lessons.show');
    Route::get('/lessons/{lesson}/edit', [AdminController::class, 'editLesson'])->name('lessons.edit');
    Route::put('/lessons/{lesson}', [AdminController::class, 'updateLesson'])->name('lessons.update');
    Route::delete('/lessons/{lesson}', [AdminController::class, 'destroyLesson'])->name('lessons.destroy');
    Route::get('/lessons/{lesson}/download', [AdminController::class, 'downloadLessonFile'])->name('lessons.download');

    // Categories Management
    Route::get('/categories', [AdminController::class, 'categories'])->name('categories.index');
    Route::post('/categories', [AdminController::class, 'storeCategory'])->name('categories.store');
    Route::put('/categories/{category}', [AdminController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminController::class, 'destroyCategory'])->name('categories.destroy');

    // Payments Management
    Route::get('/payments', [AdminController::class, 'payments'])->name('payments.index');
    Route::get('/payments/{payment}', [AdminController::class, 'showPayment'])->name('payments.show');

    // Admin Exams Management
    Route::get('/exams', [\App\Http\Controllers\ExamController::class, 'adminIndex'])->name('exams.index');
    Route::get('/courses/{course}/exams', [\App\Http\Controllers\ExamController::class, 'index'])->name('courses.exams.index');
    Route::get('/courses/{course}/exams/create', [\App\Http\Controllers\ExamController::class, 'create'])->name('courses.exams.create');
    Route::post('/courses/{course}/exams', [\App\Http\Controllers\ExamController::class, 'store'])->name('courses.exams.store');
    Route::get('/exams/{exam}/edit', [\App\Http\Controllers\ExamController::class, 'edit'])->name('exams.edit');
    Route::put('/exams/{exam}', [\App\Http\Controllers\ExamController::class, 'update'])->name('exams.update');
    Route::delete('/exams/{exam}', [\App\Http\Controllers\ExamController::class, 'destroy'])->name('exams.destroy');
    Route::post('/exams/{exam}/toggle-answers', [\App\Http\Controllers\ExamController::class, 'toggleAnswersVisibility'])->name('exams.toggle-answers');
    Route::get('/exams/{exam}/attempts', [\App\Http\Controllers\ExamController::class, 'examAttempts'])->name('exams.attempts');
    Route::get('/exam-attempts/{attempt}/review', [\App\Http\Controllers\ExamController::class, 'reviewAttempt'])->name('exam-attempts.review');
    Route::get('/exam-attempts/{attempt}/grade', [\App\Http\Controllers\ExamController::class, 'gradeAttempt'])->name('exam-attempts.grade');
    Route::post('/exam-attempts/{attempt}/grade', [\App\Http\Controllers\ExamController::class, 'saveGrade'])->name('exam-attempts.save-grade');
    Route::post('/exams/upload-question-image', [\App\Http\Controllers\ExamController::class, 'uploadQuestionImage'])->name('exams.upload-question-image');
    
    // Prerequisite Exceptions
    Route::post('/lessons/{lesson}/exceptions', [\App\Http\Controllers\ExamController::class, 'storeException'])->name('lessons.exceptions.store');
    Route::delete('/lessons/{lesson}/exceptions/{exception}', [\App\Http\Controllers\ExamController::class, 'destroyException'])->name('lessons.exceptions.destroy');

    // Payment Gateways Management
    Route::get('/payment-gateways', [\App\Http\Controllers\PaymentGatewayAdminController::class, 'index'])->name('payment-gateways.index');
    Route::put('/payment-gateways/{gateway}', [\App\Http\Controllers\PaymentGatewayAdminController::class, 'update'])->name('payment-gateways.update');
    Route::post('/payment-gateways/{gateway}/toggle', [\App\Http\Controllers\PaymentGatewayAdminController::class, 'toggleStatus'])->name('payment-gateways.toggle');
    Route::post('/payment-gateways/{gateway}/mode', [\App\Http\Controllers\PaymentGatewayAdminController::class, 'toggleMode'])->name('payment-gateways.mode');
    Route::post('/payment-gateways/update-order', [\App\Http\Controllers\PaymentGatewayAdminController::class, 'updateOrder'])->name('payment-gateways.update-order');

    // Payment Transactions Ledger Management
    Route::get('/transactions', [\App\Http\Controllers\TransactionAdminController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/export', [\App\Http\Controllers\TransactionAdminController::class, 'export'])->name('transactions.export');
    Route::get('/transactions/{transaction}', [\App\Http\Controllers\TransactionAdminController::class, 'show'])->name('transactions.show');
    Route::post('/transactions/{transaction}/sync', [\App\Http\Controllers\TransactionAdminController::class, 'syncStatus'])->name('transactions.sync');

    // Lesson payments status update (accept/reject)
    Route::post('/lesson-payments/{payment}/status', [LessonPaymentController::class, 'updateStatus'])->name('lesson-payments.status');
    // Lesson payments pending count (real-time badge)
    Route::get('/lesson-payments/pending-count', [LessonPaymentController::class, 'pendingCount'])->name('lesson-payments.pending-count');
    // Lesson payments listing/show for admin
    Route::get('/lesson-payments', [LessonPaymentController::class, 'indexAdmin'])->name('lesson-payments.index');
    Route::get('/lesson-payments/{payment}', [LessonPaymentController::class, 'showAdmin'])->name('lesson-payments.show');

    // Reports
    Route::get('/reports', [AdminController::class, 'reports'])->name('reports.index');

    // Activities
    Route::get('/activities', [AdminController::class, 'activities'])->name('activities.index');
    Route::delete('/activities/clear', [AdminController::class, 'clearActivities'])->name('activities.clear');

    // Settings
    Route::get('/settings', [AdminController::class, 'settings'])->name('settings.index');
    Route::put('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
    Route::post('/settings/clear-cache', [AdminController::class, 'clearCache'])->name('settings.clearCache');

    // Admin Profile
    Route::get('/profile', [AdminController::class, 'profile'])->name('profile');
    Route::put('/profile', [AdminController::class, 'updateProfile'])->name('profile.update');
});

// Student Routes
Route::middleware(['auth', 'student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/dashboard', [StudentController::class, 'dashboard'])->name('dashboard');
    Route::get('/courses/{course}/learn', [StudentController::class, 'learnCourse'])->name('courses.learn');
    // Select lessons and create manual payment
    Route::get('/courses/{course}/lessons/pay', [LessonPaymentController::class, 'create'])->name('courses.lessons.pay.create');
    Route::post('/courses/{course}/lessons/pay', [LessonPaymentController::class, 'store'])->name('courses.lessons.pay.store');
    // Purchase full course (bank transfer / manual payment)
    Route::get('/courses/{course}/pay', [LessonPaymentController::class, 'createCoursePayment'])->name('courses.pay.create');
    Route::post('/courses/{course}/pay', [LessonPaymentController::class, 'storeCoursePayment'])->name('courses.pay.store');
    Route::post('/courses/{course}/enroll', [StudentController::class, 'enrollCourse'])->name('courses.enroll');
    Route::get('/enrolled-courses', [StudentController::class, 'enrolledCourses'])->name('enrolled-courses.index');
    Route::get('/lessons/{lesson}/download', [StudentController::class, 'downloadLessonFile'])->name('lessons.download');

    // Lesson progress routes
    Route::get('/lessons/{lesson}/progress', [StudentController::class, 'getLessonProgress'])->name('lessons.progress');
    Route::post('/lessons/{lesson}/progress', [StudentController::class, 'updateLessonProgress'])->name('lessons.progress.update');
    Route::post('/lessons/{lesson}/complete', [StudentController::class, 'completeLesson'])->name('lessons.complete');
    Route::post('/lessons/{lesson}/next', [StudentController::class, 'moveToNextLesson'])->name('lessons.next');

    // Lesson discussions & Chat with instructor
    Route::post('/lessons/{lesson}/discussions', [LessonDiscussionController::class, 'sendFromLesson'])->name('lessons.discussions.send');
    Route::get('/lessons/{lesson}/discussions', [LessonDiscussionController::class, 'getLessonDiscussion'])->name('lessons.discussions.get');
    Route::get('/discussions', [LessonDiscussionController::class, 'indexStudent'])->name('discussions.index');
    Route::get('/discussions/{discussion}', [LessonDiscussionController::class, 'showStudent'])->name('discussions.show');
    Route::delete('/discussions/{discussion}', [LessonDiscussionController::class, 'destroyDiscussion'])->name('discussions.destroy');
    Route::get('/discussions/{discussion}/messages', [LessonDiscussionController::class, 'getMessages'])->name('discussions.messages');
    Route::post('/discussions/{discussion}/reply', [LessonDiscussionController::class, 'replyStudent'])->name('discussions.reply');
    Route::put('/discussions/{discussion}/messages/{message}', [LessonDiscussionController::class, 'updateMessage'])->name('discussions.messages.update');
    Route::delete('/discussions/{discussion}/messages/{message}', [LessonDiscussionController::class, 'destroyMessage'])->name('discussions.messages.destroy');

    // Student Exam routes
    Route::get('/exams/{exam}/take', [\App\Http\Controllers\StudentExamController::class, 'take'])->name('exams.take');
    Route::post('/exams/{exam}/start', [\App\Http\Controllers\StudentExamController::class, 'start'])->name('exams.start');
    Route::get('/attempts/{attempt}/runner', [\App\Http\Controllers\StudentExamController::class, 'runner'])->name('exams.runner');
    Route::post('/attempts/{attempt}/autosave', [\App\Http\Controllers\StudentExamController::class, 'autosave'])->name('attempts.autosave');
    Route::post('/attempts/{attempt}/violation', [\App\Http\Controllers\StudentExamController::class, 'logViolation'])->name('attempts.violation');
    Route::post('/attempts/{attempt}/submit', [\App\Http\Controllers\StudentExamController::class, 'submit'])->name('attempts.submit');
    Route::get('/attempts/{attempt}/review', [\App\Http\Controllers\StudentExamController::class, 'review'])->name('exams.review');

    // Secure video streaming route
    Route::get('/secure-video/{lesson}', function(App\Models\Lesson $lesson) {
        // Check if user has access to this lesson
        $user = auth()->user();
        if (!$user) {
            abort(403, 'Unauthorized');
        }

        $hasAccess = app(App\Services\SectionAccessService::class)->hasLessonAccess($user, $lesson->id);

        if (!$hasAccess) {
            abort(403, 'Access denied');
        }

        // Check if lesson has video file
        if (!$lesson->file_path) {
            abort(404, 'Video not found');
        }

        $filePath = null;
        if (Storage::disk('permanent')->exists($lesson->file_path)) {
            $filePath = Storage::disk('permanent')->path($lesson->file_path);
        } elseif (Storage::disk('public')->exists($lesson->file_path)) {
            $filePath = Storage::disk('public')->path($lesson->file_path);
        } else {
            $cleanPath = ltrim(str_replace(['/storage/', '/media/'], '', $lesson->file_path), '/');
            if (Storage::disk('permanent')->exists($cleanPath)) {
                $filePath = Storage::disk('permanent')->path($cleanPath);
            } elseif (Storage::disk('public')->exists($cleanPath)) {
                $filePath = Storage::disk('public')->path($cleanPath);
            } elseif (file_exists(public_path('media/' . $cleanPath))) {
                $filePath = public_path('media/' . $cleanPath);
            } elseif (file_exists(public_path($lesson->file_path))) {
                $filePath = public_path($lesson->file_path);
            }
        }

        if (!$filePath || !file_exists($filePath)) {
            abort(404, 'Video not found');
        }
        $mimeType = $lesson->mime_type ?? 'video/mp4';

        // Set security headers
        $headers = [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . basename($lesson->file_path) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'X-XSS-Protection' => '1; mode=block',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Cache-Control' => 'no-cache, no-store, must-revalidate, private',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ];

        // Stream video with security headers
        return response()->file($filePath, $headers);
    })->name('secure.video')->middleware('throttle:60,1'); // Rate limiting
});

// Danger page route for security violations (public)
Route::get('/danger-page', function() {
    $user = auth()->user();

    // Log security violation if user is authenticated
    if ($user) {
        \Log::warning('Security violation detected', [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'timestamp' => now(),
            'violation_type' => 'developer_tools_opened',
            'page' => request()->headers->get('referer')
        ]);
    }

    return view('security.danger-page', compact('user'));
})->name('danger.page');

// Instructor Routes
Route::middleware(['auth', 'instructor'])->prefix('instructor')->name('instructor.')->group(function () {
    Route::get('/dashboard', [InstructorController::class, 'dashboard'])->name('dashboard');
    Route::get('/courses', [InstructorController::class, 'courses'])->name('courses.index');
    Route::get('/courses/create', [InstructorController::class, 'createCourse'])->name('courses.create');
    Route::post('/courses', [InstructorController::class, 'storeCourse'])->name('courses.store');
    Route::get('/courses/{course}', [InstructorController::class, 'showCourse'])->name('courses.show');
    Route::get('/courses/{course}/edit', [InstructorController::class, 'editCourse'])->name('courses.edit');
    Route::put('/courses/{course}', [InstructorController::class, 'updateCourse'])->name('courses.update');
    Route::delete('/courses/{course}', [InstructorController::class, 'deleteCourse'])->name('courses.destroy');

    // Students Management
    Route::get('/students', [InstructorController::class, 'students'])->name('students.index');
    Route::get('/students/{student}', [InstructorController::class, 'showStudent'])->name('students.show');

    // Earnings
    Route::get('/earnings', [InstructorController::class, 'earnings'])->name('earnings.index');

    // Lesson payments listing/show/status for instructor (only own courses)
    Route::get('/lesson-payments', [LessonPaymentController::class, 'indexInstructor'])->name('lesson-payments.index');
    Route::get('/lesson-payments/{payment}', [LessonPaymentController::class, 'showInstructor'])->name('lesson-payments.show');
    Route::post('/lesson-payments/{payment}/status', [LessonPaymentController::class, 'updateStatus'])->name('lesson-payments.status');

    // Instructor lesson discussions / Q&A
    Route::get('/discussions', [LessonDiscussionController::class, 'indexInstructor'])->name('discussions.index');
    Route::get('/discussions/{discussion}', [LessonDiscussionController::class, 'showInstructor'])->name('discussions.show');
    Route::delete('/discussions/{discussion}', [LessonDiscussionController::class, 'destroyDiscussion'])->name('discussions.destroy');
    Route::get('/discussions/{discussion}/messages', [LessonDiscussionController::class, 'getMessages'])->name('discussions.messages');
    Route::post('/discussions/{discussion}/reply', [LessonDiscussionController::class, 'replyInstructor'])->name('discussions.reply');
    Route::put('/discussions/{discussion}/messages/{message}', [LessonDiscussionController::class, 'updateMessage'])->name('discussions.messages.update');
    Route::delete('/discussions/{discussion}/messages/{message}', [LessonDiscussionController::class, 'destroyMessage'])->name('discussions.messages.destroy');

    // Instructor Exam routes
    Route::get('/courses/{course}/exams', [\App\Http\Controllers\ExamController::class, 'index'])->name('courses.exams.index');
    Route::get('/courses/{course}/exams/create', [\App\Http\Controllers\ExamController::class, 'create'])->name('courses.exams.create');
    Route::post('/courses/{course}/exams', [\App\Http\Controllers\ExamController::class, 'store'])->name('courses.exams.store');
    Route::get('/exams/{exam}/edit', [\App\Http\Controllers\ExamController::class, 'edit'])->name('exams.edit');
    Route::put('/exams/{exam}', [\App\Http\Controllers\ExamController::class, 'update'])->name('exams.update');
    Route::delete('/exams/{exam}', [\App\Http\Controllers\ExamController::class, 'destroy'])->name('exams.destroy');
    Route::post('/exams/{exam}/toggle-answers', [\App\Http\Controllers\ExamController::class, 'toggleAnswersVisibility'])->name('exams.toggle-answers');
    Route::get('/exam-attempts/{attempt}/grade', [\App\Http\Controllers\ExamController::class, 'gradeAttempt'])->name('exam-attempts.grade');
    Route::post('/exam-attempts/{attempt}/grade', [\App\Http\Controllers\ExamController::class, 'saveGrade'])->name('exam-attempts.save-grade');
    Route::post('/exams/upload-question-image', [\App\Http\Controllers\ExamController::class, 'uploadQuestionImage'])->name('exams.upload-question-image');
    Route::get('/exams/{exam}/attempts', [\App\Http\Controllers\ExamController::class, 'examAttempts'])->name('exams.attempts');
    Route::get('/exam-attempts/{attempt}/review', [\App\Http\Controllers\ExamController::class, 'reviewAttempt'])->name('exam-attempts.review');
    
    // Prerequisite Exceptions
    Route::post('/lessons/{lesson}/exceptions', [\App\Http\Controllers\ExamController::class, 'storeException'])->name('lessons.exceptions.store');
    Route::delete('/lessons/{lesson}/exceptions/{exception}', [\App\Http\Controllers\ExamController::class, 'destroyException'])->name('lessons.exceptions.destroy');
});

// Public Course Routes
Route::get('/courses', [StudentController::class, 'courses'])->name('student.courses.index');
Route::get('/courses/{course}', [StudentController::class, 'showCourse'])->name('student.courses.show');

// Public Compliance Routes
Route::get('/terms', [ComplianceController::class, 'terms'])->name('terms');
Route::get('/terms-and-conditions', [ComplianceController::class, 'terms'])->name('compliance.terms');
Route::get('/privacy-policy', [ComplianceController::class, 'privacy'])->name('privacy');
Route::get('/privacy', [ComplianceController::class, 'privacy'])->name('compliance.privacy');
Route::get('/refund-policy', [ComplianceController::class, 'refund'])->name('compliance.refund');

// Payment Routes
Route::middleware('auth')->group(function () {
    Route::get('/payment/{course}/checkout', [PaymentController::class, 'checkout'])->name('payment.checkout');
    Route::get('/payment/{course}/section/{section}/checkout', [PaymentController::class, 'checkout'])->name('payment.section.checkout');
    Route::get('/payment/{course}/lessons/{lessonPayment}/checkout', [PaymentController::class, 'checkoutLessons'])->name('payment.lessons.checkout');
    Route::post('/payment/{course}/process', [PaymentController::class, 'process'])->name('payment.process');
    Route::post('/payment/{course}/section/{section}/process', [PaymentController::class, 'process'])->name('payment.section.process');
    Route::post('/payment/{course}/lessons/{lessonPayment}/process', [PaymentController::class, 'processLessons'])->name('payment.lessons.process');
    Route::post('/payment/confirm-stripe', [PaymentController::class, 'confirmStripePayment'])->name('payment.confirm.stripe');
    Route::get('/payment/success/{order?}', [PaymentController::class, 'paymentSuccess'])->name('payment.success.order');
    Route::get('/payment/failed', [PaymentController::class, 'paymentFailed'])->name('payment.failed');
    Route::get('/payment/success', [PaymentController::class, 'paymentSuccess'])->name('payment.success');
    Route::get('/payment/cancel', [PaymentController::class, 'paymentFailed'])->name('payment.cancel');
    Route::get('/payment/callback/{gateway}', [PaymentController::class, 'callback'])->name('payment.callback');
});

// Payment Webhooks (no auth required)
Route::post('/payment/webhook/{gateway}', [PaymentController::class, 'webhook'])->name('payment.webhook');

// Test payment route (remove in production)
Route::get('/test-payment', function() {
    return view('payment.test');
})->name('payment.test');

// Debug payment table structure (remove in production)
Route::get('/debug-payment-table', function() {
    try {
        $columns = \DB::select('DESCRIBE payments');
        $fillable = (new \App\Models\Payment())->getFillable();

        return response()->json([
            'success' => true,
            'table_columns' => $columns,
            'model_fillable' => $fillable,
            'migration_file' => file_get_contents(database_path('migrations/2025_07_23_185800_create_payments_table.php'))
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    }
})->name('debug.payment.table');

// API routes for Folder Tree system (Admin & Instructor authorized)
Route::middleware(['auth'])->prefix('api')->name('api.')->group(function () {
    Route::get('/courses/{course}/tree', [App\Http\Controllers\Api\CourseFolderController::class, 'tree'])->name('courses.tree');
    Route::post('/courses/{course}/folders', [App\Http\Controllers\Api\CourseFolderController::class, 'store'])->name('folders.store');
    Route::put('/folders/{folder}', [App\Http\Controllers\Api\CourseFolderController::class, 'update'])->name('folders.update');
    Route::put('/folders/{folder}/move', [App\Http\Controllers\Api\CourseFolderController::class, 'move'])->name('folders.move');
    Route::delete('/folders/{folder}', [App\Http\Controllers\Api\CourseFolderController::class, 'destroy'])->name('folders.destroy');

    Route::post('/courses/{course}/lessons', [App\Http\Controllers\Api\LessonApiController::class, 'store'])->name('lessons.store');
    Route::post('/courses/{course}/lessons/bulk', [App\Http\Controllers\Api\LessonApiController::class, 'bulkUpload'])->name('lessons.bulk-upload');
    Route::put('/lessons/{lesson}', [App\Http\Controllers\Api\LessonApiController::class, 'update'])->name('lessons.update');
    Route::put('/lessons/{lesson}/move', [App\Http\Controllers\Api\LessonApiController::class, 'move'])->name('lessons.move');
    Route::delete('/lessons/{lesson}', [App\Http\Controllers\Api\LessonApiController::class, 'destroy'])->name('lessons.destroy');
});

// Section Access Routes (with middleware)
Route::middleware(['auth', 'section.access'])->group(function () {
    Route::get('/sections/{section}', function ($section) {
        return redirect()->route('student.courses.show', $section->course_id);
    })->name('sections.show');

    Route::get('/lessons/{lesson}', function (\App\Models\Lesson $lesson) {
        return redirect()->route('student.courses.learn', [
            'course' => $lesson->course_id,
            'lesson' => $lesson->id,
        ]);
    })->name('lessons.show');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/discussions/unread-count', [LessonDiscussionController::class, 'unreadCount'])->name('discussions.unread-count');
    Route::get('/payments/pending-count', [LessonPaymentController::class, 'pendingCount'])->name('payments.pending-count');
});
