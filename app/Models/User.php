<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role', // kept for backward compatibility in forms/validation
        'role_id',
        'avatar',
        'bio',
        'phone',
        'date_of_birth',
        'email_verified_at',
        'deleted_at',
        'is_active'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'date_of_birth' => 'date'
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    // Role checking methods
    public function isAdmin()
    {
        return optional($this->role)->slug === 'admin' || $this->attributes['role'] === 'admin';
    }

    public function isInstructor()
    {
        return optional($this->role)->slug === 'instructor' || $this->attributes['role'] === 'instructor';
    }

    public function isStudent()
    {
        return optional($this->role)->slug === 'student' || $this->attributes['role'] === 'student';
    }

    // Relationships
    public function enrollments()
    {
        return $this->hasMany(CourseEnrollment::class,'user_id');
    }

    public function enrolledCourses()
    {
        return $this->belongsToMany(Course::class, 'course_enrollments', 'user_id', 'course_id')
                    ->withTimestamps();
    }

    public function examAttempts()
    {
        return $this->hasMany(ExamAttempt::class, 'student_id');
    }

    public function lessonExceptions()
    {
        return $this->hasMany(LessonStudentException::class, 'student_id');
    }

    public function instructedCourses()
    {
        return $this->hasMany(Course::class, 'instructor_id');
    }

    public function activities()
    {
        return $this->hasMany(Activity::class);
    }

    public function lessonProgress()
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function favorites()
    {
        return $this->belongsToMany(Course::class, 'course_favorites');
    }

    public function sectionAccess()
    {
        return $this->hasMany(StudentSectionAccess::class);
    }

    public function hasSectionAccess($sectionId)
    {
        return $this->sectionAccess()
                    ->active()
                    ->forSection($sectionId)
                    ->exists();
    }

    public function getAccessibleSections()
    {
        return $this->sectionAccess()
                    ->active()
                    ->with(['section', 'course'])
                    ->get()
                    ->pluck('section');
    }

    public function getLearningStreakAttribute()
    {
        $activityDates = $this->activities()
            ->selectRaw('DATE(created_at) as activity_date')
            ->pluck('activity_date');

        $progressDates = $this->lessonProgress()
            ->selectRaw('DATE(updated_at) as activity_date')
            ->pluck('activity_date');

        $allDates = $activityDates->concat($progressDates)
            ->push(now()->toDateString())
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $streak = 0;
        $current = \Carbon\Carbon::today();

        foreach ($allDates as $dateStr) {
            $date = \Carbon\Carbon::parse($dateStr);
            if ($date->isSameDay($current)) {
                $streak++;
                $current->subDay();
            } elseif ($date->isBefore($current)) {
                break;
            }
        }

        return max(1, $streak);
    }
}
