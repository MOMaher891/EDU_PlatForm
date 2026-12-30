<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Course;
use App\Models\Category;
use App\Models\Role;
use App\Models\CourseEnrollment;
use App\Models\Payment;
use App\Models\CourseSection;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\Setting;
use App\Models\Order;
use App\Models\LessonPayment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\LessonProgress;
use App\Models\Transaction;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth']);
    }

    public function dashboard()
    {
        try {
            // Statistics
            $totalUsers = User::count();
            $totalCourses = Course::count();
            $totalEnrollments = CourseEnrollment::count();
            $totalRevenue = $this->calculateTotalRevenue();

            // Recent activities
            $recentUsers = User::latest()->take(5)->get();
            $recentActivities = \App\Models\Activity::with(['user','course','lesson'])
                ->orderBy('created_at','desc')
                ->take(5)
                ->get();
            $recentCourses = Course::with('instructor')->latest()->take(5)->get();
            $recentEnrollments = CourseEnrollment::with(['user', 'course'])
                ->latest()->take(10)->get();

            // Monthly statistics
            $monthlyStats = [
                'users' => User::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
                'courses' => Course::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
                'enrollments' => CourseEnrollment::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
                'revenue' => $this->calculateTotalRevenue(now()->month, now()->year)
            ];

            // Top courses
            $topCourses = Course::withCount('enrollments')
                ->orderBy('enrollments_count', 'desc')
                ->take(10)
                ->get();

            // Pending Payments
            $pendingPaymentsCount = \App\Models\LessonPayment::where('status', 0)->count()
                + \App\Models\Payment::where('status', 'pending')->count();

            return view('admin.dashboard', compact(
                'totalUsers',
                'totalCourses',
                'totalEnrollments',
                'totalRevenue',
                'recentUsers',
                'recentCourses',
                'recentEnrollments',
                'monthlyStats',
                'topCourses',
                'recentActivities',
                'pendingPaymentsCount'
            ));
        } catch (\Exception $e) {
            Log::error('Error in admin dashboard: ' , [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل لوحة التحكم. يرجى المحاولة مرة أخرى.');
        }
    }

    /**
     * Calculate total platform revenue (online + manual) in the default currency,
     * optionally filtered by month and year, avoiding double-counting.
     */
    private function calculateTotalRevenue(?int $month = null, ?int $year = null): float
    {
        $defaultCurrency = Setting::getCached()->default_currency ?? 'EGP';

        $applyDateFilter = function ($query) use ($month, $year) {
            if ($month !== null && $year !== null) {
                $query->whereMonth('created_at', $month)->whereYear('created_at', $year);
            }
            return $query;
        };

        // 1. Completed Payments (courses / manual / gateways, excluding online LessonPayment duplicates)
        $payments = $applyDateFilter(Payment::where('status', 'completed'))
            ->get(['amount', 'currency', 'transaction_data']);

        $paymentsRevenue = 0.0;
        foreach ($payments as $payment) {
            $payableType = $payment->transaction_data['payable_type'] ?? null;
            if ($payableType === LessonPayment::class || $payableType === 'App\Models\LessonPayment') {
                continue;
            }
            $paymentsRevenue += Setting::convert((float) $payment->amount, $payment->currency ?? $defaultCurrency, $defaultCurrency);
        }

        // 2. Paid Orders (online payment gateways)
        $orders = $applyDateFilter(Order::where('status', 'PAID'))
            ->get(['total_amount', 'currency']);

        $ordersRevenue = 0.0;
        foreach ($orders as $order) {
            $ordersRevenue += Setting::convert((float) $order->total_amount, $order->currency ?? $defaultCurrency, $defaultCurrency);
        }

        // 3. Approved LessonPayments (manual receipts + fallback online without PAID order)
        $lessonPayments = $applyDateFilter(LessonPayment::where('status', 1))
            ->get(['id', 'total_cost', 'attachment_path']);

        $lessonPaymentsRevenue = 0.0;
        foreach ($lessonPayments as $lp) {
            $attachmentPath = (string) $lp->attachment_path;
            $isOnline = str_starts_with($attachmentPath, 'gateway:') || str_contains($attachmentPath, 'pending_online');

            if ($isOnline) {
                $lpOrderExists = Order::where('status', 'PAID')
                    ->where(function ($q) {
                        $q->where('payable_type', LessonPayment::class)
                          ->orWhere('payable_type', 'App\Models\LessonPayment');
                    })
                    ->where('payable_id', $lp->id)
                    ->exists();

                if ($lpOrderExists) {
                    continue;
                }
            }

            $lessonPaymentsRevenue += (float) $lp->total_cost;
        }

        return $paymentsRevenue + $ordersRevenue + $lessonPaymentsRevenue;
    }

    // Users Management
    public function users(Request $request)
    {
        try {
            $query = User::query();
            $roles= Role::all();
            if ($request->filled('search')) {
                $query->where(function ($q) use ($request) {
                    $q->where('name', 'like', '%' . $request->search . '%')
                        ->orWhere('email', 'like', '%' . $request->search . '%');
                });
            }

            // Prefer filtering by role_id (roles table); keep legacy 'role' fallback
            if ($request->filled('role_id')) {
                $role = $roles->firstWhere('id', $request->role_id);
                if ($role) {
                    $query->where('role','like', '%' . $role->slug . '%');
                }
            } 
            if ($request->filled('sort')) {
                if ($request->filled('sort_type')) {
                    $query->orderBy($request->sort, $request->sort_type);
                } else {
                    $query->orderBy($request->sort, 'desc');
                }
            }

            if ($request->filled('is_active')) {
                if ($request->is_active == 1) {
                    $query->where('deleted_at', NULL);
                } else {
                    $query->where('deleted_at', '!=', NULL)->orWhere('is_active', 0);
                }
            }

            $users = $query->with(['role'])
                ->withCount(['enrollments', 'instructedCourses'])
                ->orderBy('created_at', 'desc')
                ->paginate(20);

            // Expose role slug/name derived from roles table (fallback to legacy column)
            $users->getCollection()->transform(function ($user) {
                $user->role_slug = optional($user->role)->slug ?? $user->getAttribute('role');
                $user->role_name = optional($user->role)->name ?? ucfirst((string) $user->getAttribute('role'));
                return $user;
            });

            $roles = Role::orderBy('id')->get();

            return view('admin.users.index', compact('users', 'roles'));
        } catch (\Exception $e) {
            Log::error('Error in admin users: ' , [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل قائمة المستخدمين. يرجى المحاولة مرة أخرى.');
        }
    }

    public function showUser(User $user)
    {
        try {
            $user->load(['enrollments.course', 'instructedCourses', 'activities']);
            return view('admin.users.show', compact('user'));
        } catch (\Exception $e) {
            Log::error('Error in show user: ' , [
                'user_id' => auth()->id(),
                'target_user_id' => $user->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء عرض بيانات المستخدم. يرجى المحاولة مرة أخرى.');
        }
    }

    public function updateUser(Request $request, User $user)
    {
        try {
            if ($request->filled('phone')) {
                $request->merge([
                    'phone' => preg_replace('/[^0-9]/', '', (string) $request->phone)
                ]);
            }

            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
                'phone' => 'nullable|string|min:6|max:15|regex:/^[0-9]{6,15}$/',
                'country_code' => 'nullable|string|max:10',
                'role' => 'required|in:student,instructor,admin',
                'is_active' => 'boolean'
            ]);

            $user->update($validated);

            return redirect()->route('admin.users.index')
                ->with('success', 'تم تحديث المستخدم بنجاح');
        } catch (\Exception $e) {
            Log::error('Error in update user: ' , [
                'user_id' => auth()->id(),
                'target_user_id' => $user->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحديث المستخدم. يرجى المحاولة مرة أخرى.');
        }
    }

    public function destroyUser(User $user)
    {
        try {
            if ($user->id === auth()->id()) {
                return redirect()->back()->with('error', 'لا يمكنك حذف حسابك الخاص');
            }

            $user->delete();

            return redirect()->route('admin.users.index')
                ->with('success', 'تم حذف المستخدم بنجاح');
        } catch (\Exception $e) {
            Log::error('Error in destroy user: ' , [
                'user_id' => auth()->id(),
                'target_user_id' => $user->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء حذف المستخدم. يرجى المحاولة مرة أخرى.');
        }
    }

    // Admin Profile
    public function profile()
    {
        try {
            $user = auth()->user();
            if (!$user->isAdmin()) {
                abort(403);
            }
            return view('admin.profile.index', compact('user'));
        } catch (\Exception $e) {
            Log::error('Error in admin profile: ', [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل صفحة الملف الشخصي.');
        }
    }

    public function updateProfile(Request $request)
    {
        try {
            $user = auth()->user();
            if (!$user->isAdmin()) {
                abort(403);
            }

            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255|unique:users,email,' . $user->id,
                'password' => 'nullable|string|min:8|confirmed',
            ]);

            $user->name = $validated['name'];
            $user->email = $validated['email'];
            if (!empty($validated['password'])) {
                $user->password = \Hash::make($validated['password']);
            }
            $user->save();

            return redirect()->route('admin.profile')->with('success', 'تم تحديث الملف الشخصي بنجاح');
        } catch (\Exception $e) {
            Log::error('Error in update admin profile: ', [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()->with('error', 'حدث خطأ أثناء تحديث الملف الشخصي.');
        }
    }

    public function createUser()
    {
        try {
            $roles = Role::orderBy('id')->get();
            return view('admin.users.create', compact('roles'));
        } catch (\Exception $e) {
            Log::error('Error in create user form: ' , [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل نموذج إنشاء المستخدم. يرجى المحاولة مرة أخرى.');
        }
    }

    public function storeUser(Request $request)
    {
        try {
            if ($request->filled('phone')) {
                $request->merge([
                    'phone' => preg_replace('/[^0-9]/', '', (string) $request->phone)
                ]);
            }

            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users',
                'phone' => 'nullable|string|min:6|max:15|regex:/^[0-9]{6,15}$/',
                'country_code' => 'nullable|string|max:10',
                'password' => 'required|string|min:8|confirmed',
                'role_id' => 'required|exists:roles,id',
                'is_active' => 'boolean'
            ]);

            $role = Role::find($validated['role_id']);

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?: null,
                'password' => Hash::make($validated['password']),
                // keep legacy role string for now
                'role' => $role?->slug,
                'role_id' => $validated['role_id'],
                'is_active' => $validated['is_active'] ?? true,
                'email_verified_at' => now()
            ]);

            return redirect()->route('admin.users.index')
                ->with('success', 'تم إنشاء المستخدم بنجاح');
        } catch (\Exception $e) {
            Log::error('Error in store user: ' , [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء إنشاء المستخدم. يرجى المحاولة مرة أخرى.');
        }
    }

    public function editUser(User $user)
    {
        try {
            return view('admin.users.edit', compact('user'));
        } catch (\Exception $e) {
            Log::error('Error in edit user form: ' , [
                'user_id' => auth()->id(),
                'target_user_id' => $user->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل نموذج تعديل المستخدم. يرجى المحاولة مرة أخرى.');
        }
    }

    // Courses Management
    public function courses(Request $request)
    {
        try {
            $query = Course::with(['instructor', 'category'])->withCount('enrollments');

            if ($request->filled('search')) {
                $query->where(function ($q) use ($request) {
                    $q->where('title', 'like', '%' . $request->search . '%')
                        ->orWhere('description', 'like', '%' . $request->search . '%');
                });
            }

            if ($request->filled('category')) {
                $query->where('category_id', $request->category);
            }

            if ($request->filled('status')) {
                $query->where('is_published', $request->status === 'published');
            }

            $courses = $query->orderBy('created_at', 'desc')->paginate(20);
            $categories = Category::all();

            return view('admin.courses.index', compact('courses', 'categories'));
        } catch (\Exception $e) {
            Log::error('Error in admin courses: ' , [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل قائمة الكورسات. يرجى المحاولة مرة أخرى.');
        }
    }

    public function showCourse(Course $course)
    {
        try {
            $course->load(['sections.lessons', 'instructor', 'category', 'enrollments.user']);
            return view('admin.courses.show', compact('course'));
        } catch (\Exception $e) {
            Log::error('Error in show course: ' , [
                'user_id' => auth()->id(),
                'course_id' => $course->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء عرض تفاصيل الكورس. يرجى المحاولة مرة أخرى.');
        }
    }

    public function createCourse()
    {
        try {
            $categories = Category::all();
            $instructors = User::where('role', 'instructor')->get();
            return view('admin.courses.create', compact('categories', 'instructors'));
        } catch (\Exception $e) {
            Log::error('Error in create course form: ' , [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل نموذج إنشاء الكورس. يرجى المحاولة مرة أخرى.');
        }
    }

    public function storeCourse(Request $request)
    {
        try {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'description' => 'required|string',
                'short_description' => 'required|string|max:500',
                'category_id' => 'required|exists:categories,id',
                'instructor_id' => 'required|exists:users,id',
                'price' => 'required|numeric|min:0',
                'discount_price' => 'nullable|numeric|min:0|lt:price',
                'level' => 'required|in:beginner,intermediate,advanced',
                'duration_hours' => 'required|integer|min:1',
                'is_published' => 'boolean',
                'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:' . Setting::getMaxFileSizeKB(),
                'preview_video' => 'nullable|file|mimes:mp4,mov,avi,webm,quicktime|max:' . Setting::getMaxFileSizeKB()
            ]);

            if ($request->hasFile('thumbnail')) {
                $thumbnailPath = $request->file('thumbnail')->store('courses/thumbnails', 'permanent');
                $validated['thumbnail'] = $thumbnailPath;
            }

            if ($request->hasFile('preview_video')) {
                $previewVideoPath = $request->file('preview_video')->store('courses/videos', 'permanent');
                $validated['preview_video'] = $previewVideoPath;
            }

            // Normalize booleans
            $validated['is_published'] = $request->has('is_published');
            $validated['is_featured'] = $request->has('is_featured');

            $course = Course::create($validated);

            return redirect()->route('admin.courses.index')
                ->with('success', 'تم إنشاء الكورس بنجاح');
        } catch (\Exception $e) {
            Log::error('Error in store course: ' , [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء إنشاء الكورس. يرجى المحاولة مرة أخرى.');
        }
    }

    public function editCourse(Course $course)
    {
        try {
            $categories = Category::all();
            $instructors = User::where('role', 'instructor')->get();
            return view('admin.courses.edit', compact('course', 'categories', 'instructors'));
        } catch (\Exception $e) {
            Log::error('Error in edit course form: ' , [
                'user_id' => auth()->id(),
                'course_id' => $course->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل نموذج تعديل الكورس. يرجى المحاولة مرة أخرى.');
        }
    }

public function updateCourse(Request $request, Course $course)
{
    try {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'short_description' => 'required|string|max:500',
            'category_id' => 'required|exists:categories,id',
            'instructor_id' => 'required|exists:users,id',
            'price' => 'required|numeric|min:0',
            'discount_price' => 'nullable|numeric|min:0|lt:price',
            'level' => 'required|in:beginner,intermediate,advanced',
            'duration_hours' => 'required|integer|min:1',
            'is_published' => 'boolean',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:' . Setting::getMaxFileSizeKB(),
            'preview_video' => 'nullable|file|mimes:mp4,mov,avi,webm,quicktime|max:' . Setting::getMaxFileSizeKB()
        ]);

        // 1. معالجة الصورة (Thumbnail)
        if ($request->hasFile('thumbnail')) {
            // مسح الصورة القديمة من الـ permanent disk
            if ($course->thumbnail) {
                Storage::disk('permanent')->delete($course->thumbnail);
            }
            // التعديل: استخدام thumbnail بدلاً من image واستخدام permanent disk
            $thumbnailPath = $request->file('thumbnail')->store('courses', 'permanent');
            $validated['thumbnail'] = $thumbnailPath;
        }

        // 2. معالجة الفيديو (Preview Video)
        if ($request->hasFile('preview_video')) {
            // مسح الفيديو القديم من الـ permanent disk
            if ($course->preview_video) {
                Storage::disk('permanent')->delete($course->preview_video);
            }
            // التعديل: استخدام permanent disk للرفع
            $previewVideoPath = $request->file('preview_video')->store('courses/videos', 'permanent');
            $validated['preview_video'] = $previewVideoPath;
        }

        // Normalize booleans
        $validated['is_published'] = $request->has('is_published');
        $validated['is_featured'] = $request->has('is_featured');

        $course->update($validated);

        return redirect()->route('admin.courses.index')
            ->with('success', 'تم تحديث الكورس بنجاح');
    } catch (\Exception $e) {
        Log::error('Error in update course: ' , [
            'user_id' => auth()->id(),
            'course_id' => $course->id ?? null,
            'trace' => $e->getTraceAsString()
        ]);

        return redirect()->back()->with('error', 'حدث خطأ أثناء تحديث الكورس. يرجى المحاولة مرة أخرى.');
    }
}

    public function destroyCourse(Course $course)
    {
        DB::beginTransaction();
        try {
            // All associated physical files and relationships are deleted inside the Course model's deleting hook.
            $course->delete();

            DB::commit();

            return redirect()->route('admin.courses.index')
                ->with('success', 'تم حذف الكورس بنجاح');
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error in destroy course: ' , [
                'user_id' => auth()->id(),
                'course_id' => $course->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء حذف الكورس. يرجى المحاولة مرة أخرى.');
        }
    }

    // Sections Management
    public function sections(Course $course)
    {
        try {
            $sections = $course->sections()->withCount('lessons')->orderBy('order_index')->get();
            return view('admin.sections.index', compact('course', 'sections'));
        } catch (\Exception $e) {
            Log::error('Error in admin sections: ' , [
                'user_id' => auth()->id(),
                'course_id' => $course->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل قسم الكورس. يرجى المحاولة مرة أخرى.');
        }
    }

    public function createSection(Course $course)
    {
        try {
            return view('admin.sections.create', compact('course'));
        } catch (\Exception $e) {
            Log::error('Error in create section form: ' , [
                'user_id' => auth()->id(),
                'course_id' => $course->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل نموذج إنشاء القسم. يرجى المحاولة مرة أخرى.');
        }
    }

    public function storeSection(Request $request, Course $course)
    {
        try {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'description' => 'nullable|string',
                'order_index' => 'nullable|integer|min:0',
                'is_active' => 'boolean',
                'price' => 'nullable|numeric|min:0',
                'discount_price' => 'nullable|numeric|min:0|lt:price',
                'is_purchasable_separately' => 'boolean'
            ]);

            $data = $request->all();
            $data['course_id'] = $course->id;
            $data['is_active'] = $request->has('is_active');
            $data['is_purchasable_separately'] = $request->has('is_purchasable_separately');

            // If no order_index provided, set it to the next available index
            if (!isset($data['order_index'])) {
                $data['order_index'] = $course->sections()->max('order_index') + 1;
            }

            CourseSection::create($data);

            return redirect()->route('admin.sections.index', $course)
                ->with('success', 'تم إنشاء القسم بنجاح');
        } catch (\Exception $e) {
            Log::error('Error in store section: ' , [
                'user_id' => auth()->id(),
                'course_id' => $course->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء إنشاء القسم. يرجى المحاولة مرة أخرى.');
        }
    }

    public function editSection(CourseSection $section)
    {
        try {
            return view('admin.sections.edit', compact('section'));
        } catch (\Exception $e) {
            Log::error('Error in edit section form: ' , [
                'user_id' => auth()->id(),
                'section_id' => $section->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل نموذج تعديل القسم. يرجى المحاولة مرة أخرى.');
        }
    }

    public function updateSection(Request $request, CourseSection $section)
    {
        try {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'description' => 'nullable|string',
                'order_index' => 'nullable|integer|min:0',
                'is_active' => 'boolean',
                'price' => 'nullable|numeric|min:0',
                'discount_price' => 'nullable|numeric|min:0|lt:price',
                'is_purchasable_separately' => 'boolean'
            ]);

            $data = $request->all();
            $data['is_active'] = $request->has('is_active');
            $data['is_purchasable_separately'] = $request->has('is_purchasable_separately');
            $section->update($data);

            return redirect()->route('admin.sections.index', $section->course)
                ->with('success', 'تم تحديث القسم بنجاح');
        } catch (\Exception $e) {
            Log::error('Error in update section: ' , [
                'user_id' => auth()->id(),
                'section_id' => $section->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحديث القسم. يرجى المحاولة مرة أخرى.');
        }
    }

    public function destroySection(CourseSection $section)
    {
        try {
            if ($section->lessons()->count() > 0) {
                return redirect()->back()->with('error', 'لا يمكن حذف القسم لوجود دروس مرتبطة به');
            }

            $course = $section->course;
            $section->delete();

            return redirect()->route('admin.sections.index', $course)
                ->with('success', 'تم حذف القسم بنجاح');
        } catch (\Exception $e) {
            Log::error('Error in destroy section: ' , [
                'user_id' => auth()->id(),
                'section_id' => $section->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء حذف القسم. يرجى المحاولة مرة أخرى.');
        }
    }

    // Lessons Management
    public function lessons(CourseSection $section)
    {
        try {
            $lessons = $section->lessons()->orderBy('order_index')->get();
            return view('admin.lessons.index', compact('section', 'lessons'));
        } catch (\Exception $e) {
            Log::error('Error in admin lessons: ' , [
                'user_id' => auth()->id(),
                'section_id' => $section->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل دروس القسم. يرجى المحاولة مرة أخرى.');
        }
    }

    public function createLesson(CourseSection $section)
    {
        try {
            return view('admin.lessons.create', compact('section'));
        } catch (\Exception $e) {
            Log::error('Error in create lesson form: ' , [
                'user_id' => auth()->id(),
                'section_id' => $section->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل نموذج إنشاء الدرس. يرجى المحاولة مرة أخرى.');
        }
    }

    public function storeLesson(Request $request, CourseSection $section)
    {
        try {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'content' => 'nullable|string',
                'video_url' => 'nullable|url|max:500',
                'video_duration' => 'nullable|integer|min:0',
                'file_path' => 'nullable|string|max:500',
                'file_type' => 'required|in:video,pdf,document,quiz,image',
                'order_index' => 'nullable|integer|min:0',
                'price' => 'nullable|numeric|min:0',
                'is_free' => 'boolean',
                'is_active' => 'boolean',
                'lesson_file' => 'nullable|file|max:' . Setting::getMaxFileSizeKB()
            ]);

            $data = $request->all();
            $data['section_id'] = $section->id;
            $data['is_free'] = $request->has('is_free');
            $data['is_active'] = $request->has('is_active');

            // Handle file upload
            if ($request->hasFile('lesson_file') && $request->file('lesson_file')->isValid()) {
                $file = $request->file('lesson_file');
                $fileName = time() . '_' . $file->getClientOriginalName();
                $filePath = $file->storeAs('lessons', $fileName, 'permanent');

                $data['file_path'] = $filePath;
                $data['file_name'] = $file->getClientOriginalName();
                $data['file_size'] = $file->getSize();
                $data['mime_type'] = $file->getMimeType();

                // Update file_type based on mime type if not explicitly set
                if (str_starts_with($data['mime_type'], 'video/')) {
                    $data['file_type'] = 'video';
                } elseif (str_starts_with($data['mime_type'], 'image/')) {
                    $data['file_type'] = 'image';
                } elseif ($data['mime_type'] === 'application/pdf') {
                    $data['file_type'] = 'pdf';
                } elseif (
                    in_array($data['mime_type'], [
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-powerpoint',
                        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                        'text/plain'
                    ])
                ) {
                    $data['file_type'] = 'document';
                }
            }

            // If no order_index provided, set it to the next available index
            if (!isset($data['order_index'])) {
                $data['order_index'] = $section->lessons()->max('order_index') + 1;
            }

            Lesson::create($data);

            return redirect()->route('admin.lessons.index', $section)
                ->with('success', 'تم إنشاء الدرس بنجاح');
        } catch (\Exception $e) {
            Log::error('Error in store lesson: ' , [
                'user_id' => auth()->id(),
                'section_id' => $section->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء إنشاء الدرس. يرجى المحاولة مرة أخرى.');
        }
    }

    public function editLesson(Lesson $lesson)
    {
        try {
            return view('admin.lessons.edit', compact('lesson'));
        } catch (\Exception $e) {
            Log::error('Error in edit lesson form: ' , [
                'user_id' => auth()->id(),
                'lesson_id' => $lesson->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل نموذج تعديل الدرس. يرجى المحاولة مرة أخرى.');
        }
    }

    public function updateLesson(Request $request, Lesson $lesson)
    {
        try {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'content' => 'nullable|string',
                'video_url' => 'nullable|url|max:500',
                'video_duration' => 'nullable|integer|min:0',
                'file_path' => 'nullable|string|max:500',
                'file_type' => 'required|in:video,pdf,document,quiz,image',
                'order_index' => 'nullable|integer|min:0',
                'price' => 'nullable|numeric|min:0',
                'is_free' => 'boolean',
                'is_active' => 'boolean',
                'lesson_file' => 'nullable|file|max:' . Setting::getMaxFileSizeKB()
            ]);

            $data = $request->all();
            $data['is_free'] = $request->has('is_free');
            $data['is_active'] = $request->has('is_active');

            // Handle file upload
            if ($request->hasFile('lesson_file') && $request->file('lesson_file')->isValid()) {
                // Delete old file if exists
                if ($lesson->file_path && Storage::disk('permanent')->exists($lesson->file_path)) {
                    Storage::disk('permanent')->delete($lesson->file_path);
                }

                $file = $request->file('lesson_file');
                $fileName = time() . '_' . $file->getClientOriginalName();
                $filePath = $file->storeAs('lessons', $fileName, 'permanent');

                $data['file_path'] = $filePath;
                $data['file_name'] = $file->getClientOriginalName();
                $data['file_size'] = $file->getSize();
                $data['mime_type'] = $file->getMimeType();

                // Update file_type based on mime type if not explicitly set
                if (str_starts_with($data['mime_type'], 'video/')) {
                    $data['file_type'] = 'video';
                } elseif (str_starts_with($data['mime_type'], 'image/')) {
                    $data['file_type'] = 'image';
                } elseif ($data['mime_type'] === 'application/pdf') {
                    $data['file_type'] = 'pdf';
                } elseif (
                    in_array($data['mime_type'], [
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-powerpoint',
                        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                        'text/plain'
                    ])
                ) {
                    $data['file_type'] = 'document';
                }
            }

            $lesson->update($data);

            return redirect()->route('admin.lessons.index', $lesson->section)
                ->with('success', 'تم تحديث الدرس بنجاح');
        } catch (\Exception $e) {
            Log::error('Error in update lesson: ' , [
                'user_id' => auth()->id(),
                'lesson_id' => $lesson->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحديث الدرس. يرجى المحاولة مرة أخرى.');
        }
    }

    public function destroyLesson(Lesson $lesson)
    {
        try {
            $section = $lesson->section;

            // Delete the associated file if it exists
            if ($lesson->file_path && Storage::disk('permanent')->exists($lesson->file_path)) {
                Storage::disk('permanent')->delete($lesson->file_path);
            }

            $lesson->delete();

            return redirect()->route('admin.lessons.index', $section)
                ->with('success', 'تم حذف الدرس بنجاح');
        } catch (\Exception $e) {
            Log::error('Error in destroy lesson: ' , [
                'user_id' => auth()->id(),
                'lesson_id' => $lesson->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء حذف الدرس. يرجى المحاولة مرة أخرى.');
        }
    }

    public function showLesson(Lesson $lesson)
    {
        try {
            $lesson->load(['section.course']);
            return view('admin.lessons.show', compact('lesson'));
        } catch (\Exception $e) {
            Log::error('Error in show lesson: ' , [
                'user_id' => auth()->id(),
                'lesson_id' => $lesson->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء عرض تفاصيل الدرس. يرجى المحاولة مرة أخرى.');
        }
    }

    /**
     * Download lesson file
     */
    public function downloadLessonFile(Lesson $lesson)
    {
        try {
            // Check if user is enrolled in the course or is admin/instructor
            $user = auth()->user();
            $course = $lesson->section->course;

            if (!$user->isAdmin() && !$user->isInstructor() && !$course->enrollments()->where('user_id', $user->id)->exists()) {
                abort(403, 'You must be enrolled in this course to download lesson files.');
            }

            if (!$lesson->hasFile()) {
                abort(404, 'File not found.');
            }

            if (Storage::disk('permanent')->exists($lesson->file_path)) {
                $filePath = Storage::disk('permanent')->path($lesson->file_path);
            } else {
                $filePath = storage_path('app/public/' . $lesson->file_path);
            }

            if (!file_exists($filePath)) {
                abort(404, 'File not found.');
            }

            return response()->download($filePath, $lesson->file_name ?? basename($lesson->file_path));
        } catch (\Exception $e) {
            Log::error('Error in download lesson file: ' , [
                'user_id' => auth()->id(),
                'lesson_id' => $lesson->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل ملف الدرس. يرجى المحاولة مرة أخرى.');
        }
    }

    // Categories Management
    public function categories()
    {
        try {
            $categories = Category::withCount('courses')->orderBy('created_at', 'desc')->paginate(20);
            return view('admin.categories.index', compact('categories'));
        } catch (\Exception $e) {
            Log::error('Error in admin categories: ' , [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل قائمة التصنيفات. يرجى المحاولة مرة أخرى.');
        }
    }

    public function storeCategory(Request $request)
    {
        // Handle AJAX and normal requests
        try {
            $validator = \Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:categories',
                'description' => 'nullable|string',
                'icon' => 'nullable|string|max:255',
            ]);

            if ($validator->fails()) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $validator->errors()->first(),
                        'errors' => $validator->errors(),
                    ], 422);
                }
                return redirect()->back()->withErrors($validator)->withInput();
            }

            $data = $validator->validated();
            $data['is_active'] = true;

            Category::create($data);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'تم إنشاء التصنيف بنجاح',
                ]);
            }

            return redirect()->route('admin.categories.index')
                ->with('success', 'تم إنشاء التصنيف بنجاح');
        } catch (\Exception $e) {
            Log::error('Error in store category: ' , [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'حدث خطأ أثناء إضافة التصنيف',
                ], 500);
            }

            return redirect()->back()->with('error', 'حدث خطأ أثناء إنشاء التصنيف. يرجى المحاولة مرة أخرى.');
        }
    }

    public function updateCategory(Request $request, Category $category)
    {
        try {
            $validator = \Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:categories,name,' . $category->id,
                'description' => 'nullable|string',
                'icon' => 'nullable|string|max:255',
                'color' => 'nullable|string|max:20',
            ]);

            if ($validator->fails()) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $validator->errors()->first(),
                        'errors' => $validator->errors(),
                    ], 422);
                }
                return redirect()->back()->withErrors($validator)->withInput();
            }

            $category->update($validator->validated());

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'تم تحديث التصنيف بنجاح',
                ]);
            }

            return redirect()->route('admin.categories.index')
                ->with('success', 'تم تحديث التصنيف بنجاح');
        } catch (\Exception $e) {
            Log::error('Error in update category: ' , [
                'user_id' => auth()->id(),
                'category_id' => $category->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'حدث خطأ أثناء تحديث التصنيف',
                    'error' => $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحديث التصنيف. يرجى المحاولة مرة أخرى.');
        }
    }

    public function destroyCategory(Request $request, Category $category)
    {
        try {
            if ($category->courses()->exists()) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'لا يمكن حذف التصنيف لوجود كورسات مرتبطة به',
                    ], 400);
                }
                return redirect()->back()->with('error', 'لا يمكن حذف التصنيف لوجود كورسات مرتبطة به');
            }

            $category->delete();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'تم حذف التصنيف بنجاح',
                ]);
            }

            return redirect()->route('admin.categories.index')
                ->with('success', 'تم حذف التصنيف بنجاح');
        } catch (\Exception $e) {
            Log::error('Error in destroy category: ' , [
                'user_id' => auth()->id(),
                'category_id' => $category->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'حدث خطأ أثناء حذف التصنيف',
                    'error' => $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'حدث خطأ أثناء حذف التصنيف. يرجى المحاولة مرة أخرى.');
        }
    }

    // Payments Management
    public function payments()
    {
        try {
            $payments = Payment::with(['user', 'course'])
                ->orderBy('created_at', 'desc')
                ->paginate(20);

            $totalRevenue = Payment::where('status', 'completed')->sum('amount');
            $pendingPayments = Payment::where('status', 'pending')->count();

            return view('admin.payments.index', compact('payments', 'totalRevenue', 'pendingPayments'));
        } catch (\Exception $e) {
            Log::error('Error in admin payments: ' , [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل قائمة المدفوعات. يرجى المحاولة مرة أخرى.');
        }
    }

    public function showPayment(Payment $payment)
    {
        try {
            $payment->load(['user', 'course']);
            return view('admin.payments.show', compact('payment'));
        } catch (\Exception $e) {
            Log::error('Error in show payment: ' , [
                'user_id' => auth()->id(),
                'payment_id' => $payment->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء عرض تفاصيل الدفع. يرجى المحاولة مرة أخرى.');
        }
    }

    // Reports
    public function reports(Request $request)
    {
        try {
            $defaultCurrency = Setting::getCached()->default_currency ?? 'USD';

            // 1. Timeframe Filtering
            $period = $request->input('period', 'this_month');
            $startDate = null;
            $endDate = now()->endOfDay();

            switch ($period) {
                case 'today':
                    $startDate = now()->startOfDay();
                    break;
                case 'yesterday':
                    $startDate = now()->subDay()->startOfDay();
                    $endDate = now()->subDay()->endOfDay();
                    break;
                case 'this_week':
                    $startDate = now()->startOfWeek();
                    break;
                case 'this_month':
                    $startDate = now()->startOfMonth();
                    break;
                case 'last_month':
                    $startDate = now()->subMonth()->startOfMonth();
                    $endDate = now()->subMonth()->endOfMonth();
                    break;
                case 'this_year':
                    $startDate = now()->startOfYear();
                    break;
                case 'custom':
                    if ($request->filled('start_date')) {
                        $startDate = \Carbon\Carbon::parse($request->input('start_date'))->startOfDay();
                    }
                    if ($request->filled('end_date')) {
                        $endDate = \Carbon\Carbon::parse($request->input('end_date'))->endOfDay();
                    }
                    break;
                case 'all_time':
                default:
                    $period = 'all_time';
                    $startDate = null;
                    break;
            }

            // 2. Financial Metrics (Filtered by period)
            // Course payments
            $paymentsQuery = Payment::where('status', 'completed');
            if ($startDate) $paymentsQuery->where('created_at', '>=', $startDate);
            if ($endDate) $paymentsQuery->where('created_at', '<=', $endDate);
            $payments = $paymentsQuery->get(['amount', 'currency', 'payment_method', 'transaction_data']);
            
            $paymentsRevenue = 0.0;
            $paymentMethodsBreakdown = [];
            foreach ($payments as $payment) {
                // Filter out online lesson payments to avoid double counting
                $payableType = $payment->transaction_data['payable_type'] ?? null;
                if ($payableType === \App\Models\LessonPayment::class || $payableType === 'App\Models\LessonPayment') {
                    continue;
                }

                $val = Setting::convert((float) $payment->amount, $payment->currency ?? $defaultCurrency, $defaultCurrency);
                $paymentsRevenue += $val;
                $method = $payment->payment_method ?: 'manual';
                $paymentMethodsBreakdown[$method] = ($paymentMethodsBreakdown[$method] ?? 0.0) + $val;
            }

            // Orders (e.g. Kashier/online subscriptions)
            $ordersQuery = Order::where('status', 'PAID');
            if ($startDate) $ordersQuery->where('created_at', '>=', $startDate);
            if ($endDate) $ordersQuery->where('created_at', '<=', $endDate);
            $orders = $ordersQuery->get(['id', 'total_amount', 'currency', 'payable_type']);
            
            $courseOrdersRevenue = 0.0;
            $onlineLessonPaymentsRevenue = 0.0;
            foreach ($orders as $order) {
                $val = Setting::convert((float) $order->total_amount, $order->currency ?? $defaultCurrency, $defaultCurrency);
                
                if ($order->payable_type === \App\Models\LessonPayment::class || $order->payable_type === 'App\Models\LessonPayment') {
                    $onlineLessonPaymentsRevenue += $val;
                } else {
                    $courseOrdersRevenue += $val;
                }
                
                // Determine payment gateway method
                $transaction = Transaction::where('order_id', $order->id)->where('status', 'SUCCESS')->first();
                $method = $transaction ? ($transaction->gateway_code ?: 'online_gateway') : 'online_gateway';
                
                $paymentMethodsBreakdown[$method] = ($paymentMethodsBreakdown[$method] ?? 0.0) + $val;
            }

            // Lesson Payments (dynamic exclusion of online orders to prevent double counting while allowing fallbacks)
            $lessonPaymentsQuery = LessonPayment::where('status', 1);
            if ($startDate) $lessonPaymentsQuery->where('created_at', '>=', $startDate);
            if ($endDate) $lessonPaymentsQuery->where('created_at', '<=', $endDate);
            $lessonPayments = $lessonPaymentsQuery->get(['id', 'total_cost', 'attachment_path']);
            
            $manualLessonPaymentsRevenue = 0.0;
            foreach ($lessonPayments as $lp) {
                $attachmentPath = (string)$lp->attachment_path;
                $isOnline = str_starts_with($attachmentPath, 'gateway:') || strpos($attachmentPath, 'pending_online') !== false;
                
                if ($isOnline) {
                    // Skip if there is an associated PAID order which is already counted in $onlineLessonPaymentsRevenue
                    $lpOrderExists = Order::where('status', 'PAID')
                        ->where(function($q) {
                            $q->where('payable_type', LessonPayment::class)
                              ->orWhere('payable_type', 'App\Models\LessonPayment');
                        })
                        ->where('payable_id', $lp->id)
                        ->exists();
                    
                    if ($lpOrderExists) {
                        continue;
                    }
                }
                
                $val = (float) $lp->total_cost;
                $manualLessonPaymentsRevenue += $val;
                
                $method = $isOnline ? 'online_gateway' : 'manual';
                $paymentMethodsBreakdown[$method] = ($paymentMethodsBreakdown[$method] ?? 0.0) + $val;
            }

            $courseRevenue = $paymentsRevenue + $courseOrdersRevenue;
            $lessonRevenue = $onlineLessonPaymentsRevenue + $manualLessonPaymentsRevenue;
            $totalRevenue = $courseRevenue + $lessonRevenue;

            // 3. User Statistics (Filter registrations by period, count totals)
            $userStats = [
                'total' => User::count(),
                'students' => User::where('role', 'student')->count(),
                'instructors' => User::where('role', 'instructor')->count(),
                'admins' => User::where('role', 'admin')->count()
            ];

            // Registrations in current period
            $newUsersQuery = User::query();
            if ($startDate) $newUsersQuery->where('created_at', '>=', $startDate);
            if ($endDate) $newUsersQuery->where('created_at', '<=', $endDate);
            
            $periodNewUsers = (clone $newUsersQuery)->count();
            $periodNewStudents = (clone $newUsersQuery)->where('role', 'student')->count();
            $periodNewInstructors = (clone $newUsersQuery)->where('role', 'instructor')->count();

            // Course creation in current period
            $coursesQuery = Course::query();
            if ($startDate) $coursesQuery->where('created_at', '>=', $startDate);
            if ($endDate) $coursesQuery->where('created_at', '<=', $endDate);
            $periodNewCourses = $coursesQuery->count();

            // Enrollments in current period
            $enrollmentsQuery = CourseEnrollment::query();
            if ($startDate) $enrollmentsQuery->where('created_at', '>=', $startDate);
            if ($endDate) $enrollmentsQuery->where('created_at', '<=', $endDate);
            $periodNewEnrollments = $enrollmentsQuery->count();

            // 4. Course stats (Filter top selling courses inside period)
            $courses = Course::with('instructor:id,name')->get();
            $topCoursesStats = collect();
            foreach ($courses as $course) {
                $cEnrollmentsQuery = CourseEnrollment::where('course_id', $course->id);
                if ($startDate) $cEnrollmentsQuery->where('created_at', '>=', $startDate);
                if ($endDate) $cEnrollmentsQuery->where('created_at', '<=', $endDate);
                $courseEnrollmentsCount = $cEnrollmentsQuery->count();

                $cPaymentsQuery = Payment::where('course_id', $course->id)->where('status', 'completed');
                if ($startDate) $cPaymentsQuery->where('created_at', '>=', $startDate);
                if ($endDate) $cPaymentsQuery->where('created_at', '<=', $endDate);
                $coursePayments = $cPaymentsQuery->get(['amount', 'currency', 'transaction_data']);
                
                $courseRevenue = 0.0;
                foreach ($coursePayments as $p) {
                    $payableType = $p->transaction_data['payable_type'] ?? null;
                    if ($payableType === \App\Models\LessonPayment::class || $payableType === 'App\Models\LessonPayment') {
                        continue;
                    }
                    $courseRevenue += Setting::convert((float) $p->amount, $p->currency ?? $defaultCurrency, $defaultCurrency);
                }

                // Add online course/section purchases from orders table
                $cOrdersQuery = Order::where('status', 'PAID')
                    ->where(function($q) use ($course) {
                        $q->where(function($q2) use ($course) {
                            $q2->where('payable_type', Course::class)
                               ->orWhere('payable_type', 'App\Models\Course')
                               ->where('payable_id', $course->id);
                        })->orWhere(function($q2) use ($course) {
                            $q2->where(function($q3) {
                                $q3->where('payable_type', CourseSection::class)
                                   ->orWhere('payable_type', 'App\Models\CourseSection');
                            })->whereIn('payable_id', $course->sections->pluck('id'));
                        });
                    });
                if ($startDate) $cOrdersQuery->where('created_at', '>=', $startDate);
                if ($endDate) $cOrdersQuery->where('created_at', '<=', $endDate);
                
                $courseOrders = $cOrdersQuery->get(['total_amount', 'currency']);
                foreach ($courseOrders as $order) {
                    $courseRevenue += Setting::convert((float) $order->total_amount, $order->currency ?? $defaultCurrency, $defaultCurrency);
                }

                // Calculate lesson payments correctly (both manual and online)
                $courseLessonPaymentsSum = 0.0;
                $courseLessonPurchasesCount = 0;

                // A. Manual approved lesson payments
                $cManualLessonPaymentsQuery = LessonPayment::where('course_id', $course->id)
                    ->where('status', 1)
                    ->where('attachment_path', 'not like', 'gateway:%')
                    ->where('attachment_path', '!=', 'pending_online');
                if ($startDate) $cManualLessonPaymentsQuery->where('created_at', '>=', $startDate);
                if ($endDate) $cManualLessonPaymentsQuery->where('created_at', '<=', $endDate);
                
                $manualLPs = $cManualLessonPaymentsQuery->get(['total_cost']);
                foreach ($manualLPs as $lp) {
                    $courseLessonPaymentsSum += (float) $lp->total_cost;
                    $courseLessonPurchasesCount++;
                }

                // B. Online lesson purchases (using Order table to fetch actual paid amount)
                $allCourseLPIds = LessonPayment::where('course_id', $course->id)->pluck('id');
                if ($allCourseLPIds->isNotEmpty()) {
                    $cOnlineOrdersQuery = Order::where('status', 'PAID')
                        ->where(function($q) {
                            $q->where('payable_type', LessonPayment::class)
                              ->orWhere('payable_type', 'App\Models\LessonPayment');
                        })
                        ->whereIn('payable_id', $allCourseLPIds);
                    if ($startDate) $cOnlineOrdersQuery->where('created_at', '>=', $startDate);
                    if ($endDate) $cOnlineOrdersQuery->where('created_at', '<=', $endDate);
                    
                    $onlineOrders = $cOnlineOrdersQuery->get(['total_amount', 'currency']);
                    foreach ($onlineOrders as $order) {
                        $courseLessonPaymentsSum += Setting::convert((float) $order->total_amount, $order->currency ?? $defaultCurrency, $defaultCurrency);
                        $courseLessonPurchasesCount++;
                    }
                }

                $totalCoursePeriodRevenue = $courseRevenue + $courseLessonPaymentsSum;

                if ($courseEnrollmentsCount > 0 || $courseLessonPurchasesCount > 0 || $totalCoursePeriodRevenue > 0) {
                    $topCoursesStats->push((object)[
                        'id' => $course->id,
                        'title' => $course->title,
                        'instructor_name' => $course->instructor->name ?? 'غير معروف',
                        'enrollments_count' => $courseEnrollmentsCount,
                        'lesson_purchases_count' => $courseLessonPurchasesCount,
                        'total_revenue' => $totalCoursePeriodRevenue
                    ]);
                }
            }
            $topCoursesStats = $topCoursesStats->sortByDesc('total_revenue')->take(10)->values();

            // Course Category distribution
            $categoryStats = Category::withCount(['courses' => function($q) use ($startDate, $endDate) {
                if ($startDate) $q->where('created_at', '>=', $startDate);
                if ($endDate) $q->where('created_at', '<=', $endDate);
            }])->get(['id', 'name']);

            // 5. Exam Performance Stats (Filter inside period)
            $attemptsQuery = ExamAttempt::with(['exam:id,title,pass_percentage,course_id']);
            if ($startDate) $attemptsQuery->where('created_at', '>=', $startDate);
            if ($endDate) $attemptsQuery->where('created_at', '<=', $endDate);
            $attempts = $attemptsQuery->get();

            $totalAttemptsCount = $attempts->count();
            $gradedAttempts = $attempts->where('grading_status', 'graded');
            $averageExamScore = $gradedAttempts->isNotEmpty() ? $gradedAttempts->avg('percentage') : 0.0;
            $totalViolationsCount = $attempts->sum('violation_count');

            $passedAttemptsCount = 0;
            $failedAttemptsCount = 0;
            foreach ($gradedAttempts as $att) {
                $passPct = $att->exam->pass_percentage ?? 50;
                if ($att->percentage >= $passPct) {
                    $passedAttemptsCount++;
                } else {
                    $failedAttemptsCount++;
                }
            }

            // Exam by exam breakdown
            $exams = Exam::with('course:id,title')->get();
            $examsStats = collect();
            foreach ($exams as $exam) {
                $examAttemptsQuery = ExamAttempt::where('exam_id', $exam->id);
                if ($startDate) $examAttemptsQuery->where('created_at', '>=', $startDate);
                if ($endDate) $examAttemptsQuery->where('created_at', '<=', $endDate);
                $examAttempts = $examAttemptsQuery->get(['percentage', 'violation_count', 'grading_status']);

                $totalExamAttempts = $examAttempts->count();
                $gradedExamAttempts = $examAttempts->where('grading_status', 'graded');
                $examAvgScore = $gradedExamAttempts->isNotEmpty() ? $gradedExamAttempts->avg('percentage') : 0.0;
                
                $examPassed = 0;
                $examFailed = 0;
                $passPct = $exam->pass_percentage ?? 50;
                foreach ($gradedExamAttempts as $att) {
                    if ($att->percentage >= $passPct) {
                        $examPassed++;
                    } else {
                        $examFailed++;
                    }
                }
                $examViolations = $examAttempts->sum('violation_count');

                if ($totalExamAttempts > 0) {
                    $examsStats->push((object)[
                        'id' => $exam->id,
                        'title' => $exam->title,
                        'course_title' => $exam->course->title ?? 'غير معروف',
                        'total_attempts' => $totalExamAttempts,
                        'avg_score' => $examAvgScore,
                        'passed_count' => $examPassed,
                        'failed_count' => $examFailed,
                        'violations_count' => $examViolations
                    ]);
                }
            }
            $examsStats = $examsStats->sortByDesc('total_attempts')->take(15)->values();

            // 6. Student Progress & Watch Time
            $studentsQuery = User::where('role', 'student')->withCount('enrollments');
            $students = $studentsQuery->get();
            $studentProgressStats = collect();
            foreach ($students as $student) {
                $completedLessonsQuery = LessonProgress::where('user_id', $student->id)->where('is_completed', true);
                if ($startDate) $completedLessonsQuery->where('completed_at', '>=', $startDate);
                if ($endDate) $completedLessonsQuery->where('completed_at', '<=', $endDate);
                $completedCount = $completedLessonsQuery->count();

                $totalWatchTimeQuery = LessonProgress::where('user_id', $student->id);
                if ($startDate) $totalWatchTimeQuery->where('created_at', '>=', $startDate);
                if ($endDate) $totalWatchTimeQuery->where('created_at', '<=', $endDate);
                $watchTimeSeconds = (int) $totalWatchTimeQuery->sum('watch_time');
                $watchTimeHours = round($watchTimeSeconds / 3600, 1);

                if ($student->enrollments_count > 0 || $completedCount > 0) {
                    $studentProgressStats->push((object)[
                        'id' => $student->id,
                        'name' => $student->name,
                        'email' => $student->email,
                        'enrollments_count' => $student->enrollments_count,
                        'completed_lessons_count' => $completedCount,
                        'watch_time_hours' => $watchTimeHours
                    ]);
                }
            }
            $studentProgressStats = $studentProgressStats->sortByDesc('completed_lessons_count')->take(15)->values();

            // 7. Dynamic Charts Data (Always monthly for the current year)
            $year = now()->year;
            $monthlyRevenueData = collect();
            for ($m = 1; $m <= 12; $m++) {
                $mPayments = Payment::where('status', 'completed')
                    ->whereYear('created_at', $year)
                    ->whereMonth('created_at', $m)
                    ->get(['amount', 'currency', 'transaction_data']);
                $mPaymentsSum = 0.0;
                foreach ($mPayments as $p) {
                    $payableType = $p->transaction_data['payable_type'] ?? null;
                    if ($payableType === \App\Models\LessonPayment::class || $payableType === 'App\Models\LessonPayment') {
                        continue;
                    }
                    $mPaymentsSum += Setting::convert((float) $p->amount, $p->currency ?? $defaultCurrency, $defaultCurrency);
                }

                $mOrders = Order::where('status', 'PAID')
                    ->whereYear('created_at', $year)
                    ->whereMonth('created_at', $m)
                    ->get(['total_amount', 'currency', 'payable_type']);
                $mOrdersSum = 0.0;
                $mOnlineLessonsSum = 0.0;
                foreach ($mOrders as $o) {
                    $val = Setting::convert((float) $o->total_amount, $o->currency ?? $defaultCurrency, $defaultCurrency);
                    if ($o->payable_type === \App\Models\LessonPayment::class || $o->payable_type === 'App\Models\LessonPayment') {
                        $mOnlineLessonsSum += $val;
                    } else {
                        $mOrdersSum += $val;
                    }
                }

                $m_manualLessonPaymentsSum = (float) LessonPayment::where('status', 1)
                    ->whereYear('created_at', $year)
                    ->whereMonth('created_at', $m)
                    ->where('attachment_path', 'not like', 'gateway:%')
                    ->where('attachment_path', '!=', 'pending_online')
                    ->sum('total_cost');

                $m_lessonPaymentsSum = $mOnlineLessonsSum + $m_manualLessonPaymentsSum;

                $totalMonthRevenue = $mPaymentsSum + $mOrdersSum + $m_lessonPaymentsSum;
                
                $monthlyRevenueData->push((object)[
                    'month' => $m,
                    'payments' => $mPaymentsSum,
                    'orders' => $mOrdersSum,
                    'lessons' => $m_lessonPaymentsSum,
                    'total' => $totalMonthRevenue
                ]);
            }

            $monthlyRegistrationsData = collect();
            for ($m = 1; $m <= 12; $m++) {
                $studentsCount = User::where('role', 'student')
                    ->whereYear('created_at', $year)
                    ->whereMonth('created_at', $m)
                    ->count();
                $instructorsCount = User::where('role', 'instructor')
                    ->whereYear('created_at', $year)
                    ->whereMonth('created_at', $m)
                    ->count();
                
                $monthlyRegistrationsData->push((object)[
                    'month' => $m,
                    'students' => $studentsCount,
                    'instructors' => $instructorsCount,
                    'total' => $studentsCount + $instructorsCount
                ]);
            }

            // Summary stats object passed to blade
            $stats = [
                'period' => $period,
                'start_date' => $startDate ? $startDate->format('Y-m-d') : null,
                'end_date' => $endDate ? $endDate->format('Y-m-d') : null,
                'total_users' => $userStats['total'],
                'new_users' => $periodNewUsers,
                'new_students' => $periodNewStudents,
                'new_instructors' => $periodNewInstructors,
                'total_courses' => Course::count(),
                'new_courses' => $periodNewCourses,
                'total_enrollments' => CourseEnrollment::count(),
                'new_enrollments' => $periodNewEnrollments,
                'total_revenue' => $totalRevenue,
                'course_revenue' => $courseRevenue,
                'lesson_revenue' => $lessonRevenue,
                'exams_attempts' => $totalAttemptsCount,
                'exams_average' => $averageExamScore,
                'exams_violations' => $totalViolationsCount,
                'exams_passed' => $passedAttemptsCount,
                'exams_failed' => $failedAttemptsCount,
            ];

            return view('admin.reports.index', compact(
                'monthlyRevenueData',
                'monthlyRegistrationsData',
                'topCoursesStats',
                'userStats',
                'stats',
                'categoryStats',
                'paymentMethodsBreakdown',
                'examsStats',
                'studentProgressStats'
            ));
        } catch (\Exception $e) {
            Log::error('Error in admin reports: ' , [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل التقارير: ' . $e->getMessage());
        }
    }

    // Activities list
    public function activities()
    {
        try {
            $activities = \App\Models\Activity::with(['user','course','lesson'])
                ->orderBy('created_at','desc')
                ->paginate(25);
            return view('admin.activities.index', compact('activities'));
        } catch (\Exception $e) {
            Log::error('Error in admin activities: ' , [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل الأنشطة. يرجى المحاولة مرة أخرى.');
        }
    }

    // Clear all activities
    public function clearActivities()
    {
        try {
            \App\Models\Activity::query()->delete();
            return redirect()->route('admin.activities.index')->with('success', 'تم مسح جميع سجلات الأنشطة بنجاح.');
        } catch (\Exception $e) {
            Log::error('Error clearing activities: ', [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء مسح سجلات الأنشطة: ' . $e->getMessage());
        }
    }

    // Settings
    public function settings()
    {
        try {
            try {
                $settings = Setting::getCached();
            } catch (\Throwable $e) {
                $settings = (object) [
                    'block_devtools' => false,
                    'platform_name' => 'A+ Academy',
                    'platform_logo' => null,
                    'support_email' => 'momaher1588@gmail.com',
                    'support_phone' => '+201113050566',
                    'platform_description' => 'منصة تعليمية متكاملة تقدم دورات تعليمية عالية الجودة',
                ];
            }
            return view('admin.settings.index', compact('settings'));
        } catch (\Exception $e) {
            Log::error('Error in admin settings: ' , [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل صفحة الإعدادات. يرجى المحاولة مرة أخرى.');
        }
    }

    public function updateSettings(Request $request)
    {
        try {
            $validated = $request->validate([
                'block_devtools' => 'nullable|boolean',
                'terms_and_conditions' => 'nullable|string',
                'privacy_policy' => 'nullable|string',
                'refund_and_cancellation_policy' => 'nullable|string',
                
                'platform_name' => 'nullable|string|max:255',
                'platform_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:' . Setting::getMaxFileSizeKB(),
                'support_email' => 'nullable|email|max:255',
                'support_phone' => 'nullable|string|max:255',
                'platform_description' => 'nullable|string',
                
                'max_courses_per_instructor' => 'nullable|integer|min:1',
                'max_lessons_per_course' => 'nullable|integer|min:1',
                'max_file_size' => 'nullable|integer|in:5,10,25,50,100,150,200',
                'allowed_file_types' => 'nullable|string|max:255',
                'default_currency' => 'nullable|string|max:10',
                'commission_rate' => 'nullable|numeric|min:0|max:100',
                'minimum_withdrawal' => 'nullable|numeric|min:0',
                'payment_processing_days' => 'nullable|integer|min:1',
                'mail_provider' => 'nullable|string|max:50',
                'from_email' => 'nullable|email|max:255',
                'from_name' => 'nullable|string|max:255',
                'email_notifications' => 'nullable|boolean',
            ]);

            $settings = Setting::query()->first() ?? new Setting();
            
            $settings->block_devtools = $request->has('block_devtools');
            $settings->terms_and_conditions = $request->input('terms_and_conditions');
            $settings->privacy_policy = $request->input('privacy_policy');
            $settings->refund_and_cancellation_policy = $request->input('refund_and_cancellation_policy');
            
            $settings->platform_name = $request->input('platform_name');
            $settings->support_email = $request->input('support_email');
            if ($request->filled('support_phone')) {
                $phone = trim($request->input('support_phone'));
                $countryCode = $request->input('country_code', '+20');
                if (!str_starts_with($phone, '+')) {
                    $phone = $countryCode . preg_replace('/^0+/', '', $phone);
                }
                $settings->support_phone = $phone;
            } else {
                $settings->support_phone = null;
            }
            $settings->platform_description = $request->input('platform_description');
            
            $settings->max_courses_per_instructor = (int) $request->input('max_courses_per_instructor', 10);
            $settings->max_lessons_per_course = (int) $request->input('max_lessons_per_course', 50);
            $settings->max_file_size = (int) $request->input('max_file_size', 10);
            $settings->allowed_file_types = $request->input('allowed_file_types', 'pdf,doc,docx,ppt,pptx,mp4,avi,mov');
            $settings->default_currency = $request->input('default_currency', 'USD');
            $settings->commission_rate = (float) $request->input('commission_rate', 10.00);
            $settings->minimum_withdrawal = (float) $request->input('minimum_withdrawal', 50.00);
            $settings->payment_processing_days = (int) $request->input('payment_processing_days', 7);
            $settings->mail_provider = $request->input('mail_provider', 'smtp');
            $settings->from_email = $request->input('from_email', 'noreply@example.com');
            $settings->from_name = $request->input('from_name', 'منصة التعلم');
            $settings->email_notifications = $request->has('email_notifications');

            if ($request->hasFile('platform_logo')) {
                if ($settings->platform_logo && Storage::disk('permanent')->exists($settings->platform_logo)) {
                    Storage::disk('permanent')->delete($settings->platform_logo);
                }
                $settings->platform_logo = $request->file('platform_logo')->store('settings', 'permanent');
            }

            $settings->save();
            \Illuminate\Support\Facades\Cache::forget('app_settings_singleton');

            cache()->forget('app_settings_singleton');

            return back()->with('success', 'تم تحديث الإعدادات بنجاح');
        } catch (\Exception $e) {
            Log::error('Error in update settings: ' , [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحديث الإعدادات. يرجى المحاولة مرة أخرى.');
        }
    }

    public function clearCache()
    {
        try {
            \Illuminate\Support\Facades\Artisan::call('optimize:clear');
            return response()->json([
                'success' => true,
                'message' => 'تم مسح الكاش وتحديث المنصة بنجاح.'
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error clearing cache: ', [
                'user_id' => auth()->id(),
                'message' => $e->getMessage()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء مسح الكاش: ' . $e->getMessage()
            ], 500);
        }
    }
}
