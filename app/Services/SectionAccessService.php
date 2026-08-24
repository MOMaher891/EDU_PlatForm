<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseSection;
use App\Models\StudentSectionAccess;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SectionAccessService
{
    /**
     * Grant access to a section for a user
     */
    public function grantAccess(User $user, CourseSection $section, $paymentId = null, $pricePaid = null)
    {
        return DB::transaction(function () use ($user, $section, $paymentId, $pricePaid) {
            // Check if user already has access
            $existingAccess = StudentSectionAccess::where('user_id', $user->id)
                ->where('section_id', $section->id)
                ->first();

            if ($existingAccess) {
                // Update existing access
                $existingAccess->update([
                    'is_active' => true,
                    'access_granted_at' => now(),
                    'payment_id' => $paymentId,
                    'price_paid' => $pricePaid ?? $section->getEffectivePrice() ?? 0
                ]);
                return $existingAccess;
            }

            // Create new access record
            return StudentSectionAccess::create([
                'user_id' => $user->id,
                'course_id' => $section->course_id,
                'section_id' => $section->id,
                'payment_id' => $paymentId,
                'price_paid' => $pricePaid ?? $section->getEffectivePrice() ?? 0,
                'access_granted_at' => now(),
                'is_active' => true
            ]);
        });
    }

    /**
     * Check if user has access to a specific section
     */
    public function hasAccess(User $user, CourseSection $section): bool
    {
        // Check if user is enrolled in the full course
        $hasFullCourseAccess = $user->enrollments()
            ->where('course_id', $section->course_id)
            ->exists();

        if ($hasFullCourseAccess) {
            return true;
        }

        // Check for section-specific access
        return $user->hasSectionAccess($section->id);
    }

    /**
     * Check if user has access to a specific lesson
     */
    public function hasLessonAccess(User $user, $lessonId): bool
    {
        $lesson = \App\Models\Lesson::find($lessonId);

        if (!$lesson) {
            return false;
        }

        // Admins and Instructors always bypass prerequisites and payments
        if ($user->isAdmin() || $user->isInstructor()) {
            return true;
        }

        // Content Gatekeeping check: verify student has satisfied prerequisite requirements
        if (!$lesson->isAccessibleBy($user)) {
            return false;
        }

        // Check if the lesson is free
        if ($lesson->is_free) {
            return true;
        }

        // 1. Check if user is enrolled in the full course
        $hasFullCourseAccess = $user->enrollments()
            ->where('course_id', $lesson->course_id)
            ->exists();

        if ($hasFullCourseAccess) {
            return true;
        }

        // 2. Check direct lesson purchase
        $hasDirectLessonPurchase = \App\Models\LessonPayment::where('student_id', $user->id)
            ->where('course_id', $lesson->course_id)
            ->where('status', 1)
            ->get()
            ->flatMap(function ($p) {
                return array_filter(array_map('trim', explode(',', (string) $p->lessons_ids)));
            })
            ->map(fn($id) => (int)$id)
            ->contains((int)$lesson->id);

        if ($hasDirectLessonPurchase) {
            return true;
        }

        // 3. Check folder purchase (direct parent or any ancestor)
        if ($lesson->folder_id) {
            // Find all folders purchased by the user for this course
            $purchasedFolderIds = \App\Models\LessonPayment::where('student_id', $user->id)
                ->where('course_id', $lesson->course_id)
                ->where('status', 1)
                ->get()
                ->flatMap(function ($p) {
                    return array_filter(array_map('trim', explode(',', (string) ($p->folders_ids ?? ''))));
                })
                ->map(fn($id) => (int)$id)
                ->unique()
                ->toArray();

            if (!empty($purchasedFolderIds)) {
                // Walk up the folder parent chain starting from the lesson's folder
                $currentFolderId = $lesson->folder_id;
                while ($currentFolderId) {
                    if (in_array((int)$currentFolderId, $purchasedFolderIds)) {
                        return true;
                    }

                    // Get parent folder
                    $folder = \App\Models\CourseFolder::find($currentFolderId);
                    $currentFolderId = $folder ? $folder->parent_id : null;
                }
            }
        }

        // 4. Backward compatibility with CourseSection
        if ($lesson->section_id && $lesson->section) {
            if ($this->hasAccess($user, $lesson->section)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has access to a specific lesson (alias for backward compatibility / policy method)
     */
    public function canAccessLesson(User $user, $lessonId): bool
    {
        return $this->hasLessonAccess($user, $lessonId);
    }

    /**
     * Get all accessible lesson IDs for a user in a course
     */
    public function getAccessibleLessonIds(User $user, Course $course): array
    {
        // 1. If enrolled in full course, they have access to all lessons in the course
        $hasFullCourseAccess = $user->enrollments()
            ->where('course_id', $course->id)
            ->exists();

        if ($hasFullCourseAccess) {
            return \App\Models\Lesson::where('course_id', $course->id)->pluck('id')->all();
        }

        // 2. Fetch all approved payments for this course
        $payments = \App\Models\LessonPayment::where('student_id', $user->id)
            ->where('course_id', $course->id)
            ->where('status', 1)
            ->get();

        // 3. Extract direct lesson IDs purchased
        $lessonIds = $payments->flatMap(function ($p) {
            return array_filter(array_map('trim', explode(',', (string) $p->lessons_ids)));
        })->map(fn($id) => (int) $id)->unique()->toArray();

        // 4. Extract folder IDs purchased
        $folderIds = $payments->flatMap(function ($p) {
            return array_filter(array_map('trim', explode(',', (string) ($p->folders_ids ?? ''))));
        })->map(fn($id) => (int) $id)->unique()->toArray();

        if (!empty($folderIds)) {
            // If they purchased folders, we need to find all subfolders and lessons in those folders recursively!
            $allAccessibleFolderIds = $this->getAllDescendantFolderIds($folderIds);

            $folderLessonIds = \App\Models\Lesson::where('course_id', $course->id)
                ->whereIn('folder_id', $allAccessibleFolderIds)
                ->pluck('id')
                ->all();

            $lessonIds = array_unique(array_merge($lessonIds, $folderLessonIds));
        }

        return $lessonIds;
    }

    /**
     * Helper to get all descendant folder IDs recursively
     */
    private function getAllDescendantFolderIds(array $folderIds): array
    {
        $allIds = $folderIds;
        $currentIds = $folderIds;

        while (!empty($currentIds)) {
            $nextIds = \App\Models\CourseFolder::whereIn('parent_id', $currentIds)
                ->pluck('id')
                ->all();

            // Filter out any IDs we've already collected to prevent infinite loops
            $nextIds = array_diff($nextIds, $allIds);
            if (empty($nextIds)) {
                break;
            }
            $allIds = array_merge($allIds, $nextIds);
            $currentIds = $nextIds;
        }

        return $allIds;
    }

    /**
     * Get all accessible sections for a user in a course
     */
    public function getAccessibleSections(User $user, Course $course)
    {
        // Get sections from full course enrollment
        $enrolledSections = $user->enrollments()
            ->where('course_id', $course->id)
            ->exists() ? $course->sections()->with(['lessons' => function($query) {
                $query->orderBy('order_index');
            }])->get() : collect();

        // Get sections from individual access
        $individualSections = $user->sectionAccess()
            ->active()
            ->where('course_id', $course->id)
            ->with(['section.lessons' => function($query) {
                $query->orderBy('order_index');
            }])
            ->get()
            ->pluck('section');

        // Merge and return unique sections
        return $enrolledSections->merge($individualSections)->unique('id');
    }

    /**
     * Revoke access to a section for a user
     */
    public function revokeAccess(User $user, CourseSection $section)
    {
        return StudentSectionAccess::where('user_id', $user->id)
            ->where('section_id', $section->id)
            ->update(['is_active' => false]);
    }

    /**
     * Get section access statistics
     */
    public function getAccessStatistics(CourseSection $section)
    {
        return [
            'total_access' => $section->studentAccess()->count(),
            'active_access' => $section->studentAccess()->active()->count(),
            'total_revenue' => $section->studentAccess()->sum('price_paid'),
        ];
    }
}
