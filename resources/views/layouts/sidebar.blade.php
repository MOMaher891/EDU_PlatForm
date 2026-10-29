@php
    $appSettings = \App\Models\Setting::getCached();
    $user = auth()->user();
@endphp

<!-- Sidebar Overlay Backdrop for Mobile -->
<div class="sidebar-backdrop" onclick="document.querySelector('.app-container').classList.remove('mobile-sidebar-open')"></div>

<!-- Sidebar Container -->
<aside class="sidebar">
    <!-- Brand Section -->
    <div class="sidebar-header">
        <a href="{{ route('dashboard') }}" class="sidebar-brand">
            @if(!empty($appSettings->platform_logo))
                <img src="{{ $appSettings->platform_logo_url }}" alt="Logo" class="brand-logo" style="height: 35px; max-width: 45px; object-fit: contain;">
            @else
                <i class="fas fa-graduation-cap brand-logo fs-3 link-icon" aria-hidden="true"></i>
            @endif
            <span class="sidebar-brand-name">{{ $appSettings->platform_name ?? 'A+ Academy' }}</span>
        </a>
    </div>

    @if($user)
        <!-- User Profile Card -->
        <div class="sidebar-profile">
            <img src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=6366f1&color=fff" 
                 alt="{{ $user->name }}" class="sidebar-profile-avatar">
            <div class="sidebar-profile-info">
                <span class="sidebar-profile-name" title="{{ $user->name }}">{{ $user->name }}</span>
                <span class="sidebar-profile-role">
                    @if($user->isAdmin())
                        مدير النظام
                    @elseif($user->isInstructor())
                        مدرس
                    @else
                        طالب
                    @endif
                </span>
            </div>
        </div>
    @endif

    <!-- Menu Items List -->
    <nav class="sidebar-menu" x-data="{ 
        openGroups: { 
            users: {{ request()->is('admin/users*') ? 'true' : 'false' }}, 
            courses: {{ (request()->is('admin/courses*') || request()->is('admin/categories*') || request()->is('instructor/courses*')) ? 'true' : 'false' }}, 
            exams: {{ (request()->is('admin/exams*') || request()->is('admin/courses/*/exams*') || request()->is('instructor/courses/*/exams*')) ? 'true' : 'false' }}, 
            finance: {{ (request()->is('admin/transactions*') || request()->is('admin/payment-gateways*') || request()->is('admin/lesson-payments*') || request()->is('instructor/earnings*') || request()->is('instructor/lesson-payments*')) ? 'true' : 'false' }} 
        } 
    }">
        
        <!-- ADMIN MENU -->
        @if($user && $user->isAdmin())
            <div class="sidebar-group-title">الرئيسية والإحصائيات</div>
            
            <div class="sidebar-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <a href="{{ route('admin.dashboard') }}" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-tachometer-alt link-icon"></i>
                        <span class="link-text">لوحة التحكم</span>
                    </div>
                    <span class="link-tooltip">لوحة التحكم</span>
                </a>
            </div>

            <div class="sidebar-item {{ request()->routeIs('admin.reports.index') ? 'active' : '' }}">
                <a href="{{ route('admin.reports.index') }}" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-chart-bar link-icon"></i>
                        <span class="link-text">التقارير والإحصائيات</span>
                    </div>
                    <span class="link-tooltip">التقارير والإحصائيات</span>
                </a>
            </div>

            <div class="sidebar-group-title">إدارة النظام</div>

            <!-- Users Group -->
            <div class="sidebar-item" :class="{ 'open': openGroups.users }">
                <a @click.prevent="openGroups.users = !openGroups.users" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-users link-icon"></i>
                        <span class="link-text">المستخدمين</span>
                    </div>
                    <i class="fas fa-chevron-left arrow-icon"></i>
                    <span class="link-tooltip">المستخدمين</span>
                </a>
                <ul class="sidebar-submenu" x-show="openGroups.users" x-collapse style="display: none;">
                    <li class="sidebar-submenu-item {{ request()->routeIs('admin.users.index') ? 'active' : '' }}">
                        <a href="{{ route('admin.users.index') }}" class="sidebar-submenu-link">كل المستخدمين</a>
                    </li>
                    <li class="sidebar-submenu-item {{ request()->routeIs('admin.users.create') ? 'active' : '' }}">
                        <a href="{{ route('admin.users.create') }}" class="sidebar-submenu-link">إضافة مستخدم جديد</a>
                    </li>
                    <li class="sidebar-submenu-item">
                        <a href="#" class="sidebar-submenu-link">الأدوار والصلاحيات</a>
                    </li>
                </ul>
            </div>

            <!-- Courses Group -->
            <div class="sidebar-item" :class="{ 'open': openGroups.courses }">
                <a @click.prevent="openGroups.courses = !openGroups.courses" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-graduation-cap link-icon"></i>
                        <span class="link-text">الكورسات والمحتوى</span>
                    </div>
                    <i class="fas fa-chevron-left arrow-icon"></i>
                    <span class="link-tooltip">الكورسات والمحتوى</span>
                </a>
                <ul class="sidebar-submenu" x-show="openGroups.courses" x-collapse style="display: none;">
                    <li class="sidebar-submenu-item {{ request()->routeIs('admin.courses.index') ? 'active' : '' }}">
                        <a href="{{ route('admin.courses.index') }}" class="sidebar-submenu-link">جميع الكورسات</a>
                    </li>
                    <li class="sidebar-submenu-item {{ request()->routeIs('admin.courses.create') ? 'active' : '' }}">
                        <a href="{{ route('admin.courses.create') }}" class="sidebar-submenu-link">إضافة كورس جديد</a>
                    </li>
                    <li class="sidebar-submenu-item {{ request()->routeIs('admin.categories.index') ? 'active' : '' }}">
                        <a href="{{ route('admin.categories.index') }}" class="sidebar-submenu-link">التصنيفات والمجلدات</a>
                    </li>
                </ul>
            </div>

            <!-- Student Discussions for Admin -->
            <div class="sidebar-item {{ request()->routeIs('instructor.discussions.*') ? 'active' : '' }}">
                <a href="{{ route('instructor.discussions.index') }}" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-comments link-icon"></i>
                        <span class="link-text">استفسارات الطلاب</span>
                    </div>
                    @php
                        $adminPendingQuestions = \App\Models\LessonDiscussion::where('status', 'pending')->count();
                    @endphp
                    @if($adminPendingQuestions > 0)
                        <span class="badge bg-danger rounded-pill ms-auto">{{ $adminPendingQuestions }}</span>
                    @endif
                    <span class="link-tooltip">استفسارات الطلاب</span>
                </a>
            </div>

            <!-- Exams Group -->
            <div class="sidebar-item" :class="{ 'open': openGroups.exams }">
                <a @click.prevent="openGroups.exams = !openGroups.exams" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-file-signature link-icon"></i>
                        <span class="link-text">الامتحانات والتقييمات</span>
                    </div>
                    <i class="fas fa-chevron-left arrow-icon"></i>
                    <span class="link-tooltip">الامتحانات والتقييمات</span>
                </a>
                <ul class="sidebar-submenu" x-show="openGroups.exams" x-collapse style="display: none;">
                    <li class="sidebar-submenu-item {{ request()->routeIs('admin.exams.index') ? 'active' : '' }}">
                        <a href="{{ route('admin.exams.index') }}" class="sidebar-submenu-link">قائمة الامتحانات</a>
                    </li>
                    <li class="sidebar-submenu-item">
                        <a href="#" class="sidebar-submenu-link">بنك الأسئلة</a>
                    </li>
                    <li class="sidebar-submenu-item">
                        <a href="#" class="sidebar-submenu-link">رصد المحاولات والمخالفات</a>
                    </li>
                </ul>
            </div>

            <!-- Finance Group -->
            <div class="sidebar-item" :class="{ 'open': openGroups.finance }">
                <a @click.prevent="openGroups.finance = !openGroups.finance" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-wallet link-icon"></i>
                        <span class="link-text">المالية والمدفوعات</span>
                    </div>
                    <div class="d-flex align-items-center gap-1.5">
                        <span class="badge bg-danger rounded-pill sidebar-pending-payments-badge {{ ($sidebarPendingPaymentsCount ?? 0) > 0 ? '' : 'd-none' }}" style="font-size: 0.65rem; padding: 0.15rem 0.45rem;">
                            {{ ($sidebarPendingPaymentsCount ?? 0) > 99 ? '99+' : ($sidebarPendingPaymentsCount ?? 0) }}
                        </span>
                        <i class="fas fa-chevron-left arrow-icon"></i>
                    </div>
                    <span class="link-tooltip">المالية والمدفوعات</span>
                </a>
                <ul class="sidebar-submenu" x-show="openGroups.finance" x-collapse style="display: none;">
                    <li class="sidebar-submenu-item {{ request()->routeIs('admin.transactions.index') ? 'active' : '' }}">
                        <a href="{{ route('admin.transactions.index') }}" class="sidebar-submenu-link">الاشتراكات والمعاملات</a>
                    </li>
                    <li class="sidebar-submenu-item {{ request()->routeIs('admin.lesson-payments.index') ? 'active' : '' }}">
                        <a href="{{ route('admin.lesson-payments.index') }}" class="sidebar-submenu-link d-flex align-items-center justify-content-between">
                            <span>مبيعات الكورسات والدروس</span>
                            <span class="badge bg-danger rounded-pill sidebar-pending-payments-badge {{ ($sidebarPendingPaymentsCount ?? 0) > 0 ? '' : 'd-none' }}" style="font-size: 0.68rem; padding: 0.18rem 0.48rem;">
                                {{ ($sidebarPendingPaymentsCount ?? 0) > 99 ? '99+' : ($sidebarPendingPaymentsCount ?? 0) }}
                            </span>
                        </a>
                    </li>
                    <li class="sidebar-submenu-item {{ request()->routeIs('admin.payment-gateways.index') ? 'active' : '' }}">
                        <a href="{{ route('admin.payment-gateways.index') }}" class="sidebar-submenu-link">بوابات الدفع</a>
                    </li>
                </ul>
            </div>

            <div class="sidebar-group-title">المراقبة والتهيئة</div>

            <div class="sidebar-item {{ request()->routeIs('admin.activities.index') ? 'active' : '' }}">
                <a href="{{ route('admin.activities.index') }}" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-history link-icon"></i>
                        <span class="link-text">سجل الأنشطة</span>
                    </div>
                    <span class="link-tooltip">سجل الأنشطة</span>
                </a>
            </div>

            <div class="sidebar-item {{ request()->routeIs('admin.settings.index') ? 'active' : '' }}">
                <a href="{{ route('admin.settings.index') }}" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-cog link-icon"></i>
                        <span class="link-text">إعدادات النظام</span>
                    </div>
                    <span class="link-tooltip">إعدادات النظام</span>
                </a>
            </div>

            <div class="sidebar-item {{ request()->routeIs('admin.profile') ? 'active' : '' }}">
                <a href="{{ route('admin.profile') }}" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-user-cog link-icon"></i>
                        <span class="link-text">الملف الشخصي</span>
                    </div>
                    <span class="link-tooltip">الملف الشخصي</span>
                </a>
            </div>

        <!-- INSTRUCTOR MENU -->
        @elseif($user && $user->isInstructor())
            <div class="sidebar-group-title">بوابة المدرس</div>

            <div class="sidebar-item {{ request()->routeIs('instructor.dashboard') ? 'active' : '' }}">
                <a href="{{ route('instructor.dashboard') }}" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-tachometer-alt link-icon"></i>
                        <span class="link-text">لوحة التحكم</span>
                    </div>
                    <span class="link-tooltip">لوحة التحكم</span>
                </a>
            </div>

            <!-- Instructor Courses Group -->
            <div class="sidebar-item" :class="{ 'open': openGroups.courses }">
                <a @click.prevent="openGroups.courses = !openGroups.courses" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-graduation-cap link-icon"></i>
                        <span class="link-text">كورساتي التعليمية</span>
                    </div>
                    <i class="fas fa-chevron-left arrow-icon"></i>
                    <span class="link-tooltip">كورساتي التعليمية</span>
                </a>
                <ul class="sidebar-submenu" x-show="openGroups.courses" x-collapse style="display: none;">
                    <li class="sidebar-submenu-item {{ request()->routeIs('instructor.courses.index') ? 'active' : '' }}">
                        <a href="{{ route('instructor.courses.index') }}" class="sidebar-submenu-link">جميع الكورسات</a>
                    </li>
                    <li class="sidebar-submenu-item {{ request()->routeIs('instructor.courses.create') ? 'active' : '' }}">
                        <a href="{{ route('instructor.courses.create') }}" class="sidebar-submenu-link">إضافة كورس جديد</a>
                    </li>
                </ul>
            </div>

            <div class="sidebar-item {{ request()->routeIs('instructor.students.index') ? 'active' : '' }}">
                <a href="{{ route('instructor.students.index') }}" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-users link-icon"></i>
                        <span class="link-text">الطلاب والمشتركين</span>
                    </div>
                    <span class="link-tooltip">الطلاب والمشتركين</span>
                </a>
            </div>

            <div class="sidebar-item {{ request()->routeIs('instructor.discussions.*') ? 'active' : '' }}">
                <a href="{{ route('instructor.discussions.index') }}" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-question-circle link-icon"></i>
                        <span class="link-text">استفسارات الطلاب</span>
                    </div>
                    @php
                        $pendingQuestionsCount = \App\Models\LessonDiscussion::where('instructor_id', $user->id)->where('status', 'pending')->count();
                    @endphp
                    @if($pendingQuestionsCount > 0)
                        <span class="badge bg-danger rounded-pill ms-auto">{{ $pendingQuestionsCount }}</span>
                    @endif
                    <span class="link-tooltip">استفسارات الطلاب</span>
                </a>
            </div>

            <!-- Instructor Finance Group -->
            <div class="sidebar-item" :class="{ 'open': openGroups.finance }">
                <a @click.prevent="openGroups.finance = !openGroups.finance" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-wallet link-icon"></i>
                        <span class="link-text">الأرباح والمبيعات</span>
                    </div>
                    <i class="fas fa-chevron-left arrow-icon"></i>
                    <span class="link-tooltip">الأرباح والمبيعات</span>
                </a>
                <ul class="sidebar-submenu" x-show="openGroups.finance" x-collapse style="display: none;">
                    <li class="sidebar-submenu-item {{ request()->routeIs('instructor.earnings.index') ? 'active' : '' }}">
                        <a href="{{ route('instructor.earnings.index') }}" class="sidebar-submenu-link">تقرير الأرباح</a>
                    </li>
                    <li class="sidebar-submenu-item {{ request()->routeIs('instructor.lesson-payments.index') ? 'active' : '' }}">
                        <a href="{{ route('instructor.lesson-payments.index') }}" class="sidebar-submenu-link">مبيعات الكورسات والدروس</a>
                    </li>
                </ul>
            </div>

            <div class="sidebar-item {{ request()->routeIs('profile.edit') ? 'active' : '' }}">
                <a href="{{ route('profile.edit') }}" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-user-cog link-icon"></i>
                        <span class="link-text">الملف الشخصي</span>
                    </div>
                    <span class="link-tooltip">الملف الشخصي</span>
                </a>
            </div>

        <!-- STUDENT MENU -->
        @elseif($user && $user->isStudent())
            <div class="sidebar-group-title">بوابة الطالب</div>

            <div class="sidebar-item {{ request()->routeIs('student.dashboard') ? 'active' : '' }}">
                <a href="{{ route('student.dashboard') }}" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-tachometer-alt link-icon"></i>
                        <span class="link-text">لوحة التحكم</span>
                    </div>
                    <span class="link-tooltip">لوحة التحكم</span>
                </a>
            </div>

            <div class="sidebar-item {{ request()->routeIs('student.enrolled-courses.index') ? 'active' : '' }}">
                <a href="{{ route('student.enrolled-courses.index') }}" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-graduation-cap link-icon"></i>
                        <span class="link-text">كورساتي المسجلة</span>
                    </div>
                    <span class="link-tooltip">كورساتي المسجلة</span>
                </a>
            </div>

            <div class="sidebar-item {{ request()->routeIs('student.discussions.*') ? 'active' : '' }}">
                <a href="{{ route('student.discussions.index') }}" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-comments link-icon"></i>
                        <span class="link-text">استفساراتي ومحادثاتي</span>
                    </div>
                    @php
                        $answeredQuestionsCount = \App\Models\LessonDiscussion::where('student_id', $user->id)
                            ->whereHas('messages', function($q) use ($user) {
                                $q->where('user_id', '!=', $user->id)->where('is_read', false);
                            })->count();
                    @endphp
                    @if($answeredQuestionsCount > 0)
                        <span class="badge bg-success rounded-pill ms-auto">{{ $answeredQuestionsCount }}</span>
                    @endif
                    <span class="link-tooltip">استفساراتي ومحادثاتي</span>
                </a>
            </div>

            <div class="sidebar-item {{ request()->routeIs('student.courses.index') ? 'active' : '' }}">
                <a href="{{ route('student.courses.index') }}" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-book-open link-icon"></i>
                        <span class="link-text">استكشاف الكورسات</span>
                    </div>
                    <span class="link-tooltip">استكشاف الكورسات</span>
                </a>
            </div>

            <div class="sidebar-item {{ request()->routeIs('profile.edit') ? 'active' : '' }}">
                <a href="{{ route('profile.edit') }}" class="sidebar-link">
                    <div class="sidebar-link-content">
                        <i class="fas fa-user link-icon"></i>
                        <span class="link-text">الملف الشخصي</span>
                    </div>
                    <span class="link-tooltip">الملف الشخصي</span>
                </a>
            </div>
        @endif

    </nav>
</aside>
