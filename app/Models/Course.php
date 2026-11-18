<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Course extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'short_description',
        'description',
        'thumbnail',
        'preview_video',
        'price',
        'discount_price',
        'level',
        'duration_hours',
        'category_id',
        'instructor_id',
        'is_published',
        'is_featured',
        'requirements',
        'what_you_learn',
        'meta_title',
        'meta_description'
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'is_featured' => 'boolean',
        'price' => 'decimal:2',
        'discount_price' => 'decimal:2',
        'requirements' => 'array',
        'what_you_learn' => 'array'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function (Course $course) {
            if (empty($course->slug) && !empty($course->title)) {
                $base = Str::slug($course->title);
                $slug = $base;
                $counter = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base . '-' . $counter++;
                }
                $course->slug = $slug;
            }
        });

        static::updating(function (Course $course) {
            if ($course->isDirty('title') && empty($course->slug)) {
                $course->slug = Str::slug($course->title);
            }
        });

        static::saved(function () {
            \Illuminate\Support\Facades\Cache::forget('public_all_categories');
        });

        static::deleted(function () {
            \Illuminate\Support\Facades\Cache::forget('public_all_categories');
        });

        static::deleting(function (Course $course) {
            // 1. Delete course physical files from disk
            if ($course->thumbnail && \Illuminate\Support\Facades\Storage::disk('permanent')->exists($course->thumbnail)) {
                \Illuminate\Support\Facades\Storage::disk('permanent')->delete($course->thumbnail);
            }
            if ($course->thumbnail && \Illuminate\Support\Facades\Storage::disk('public')->exists($course->thumbnail)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($course->thumbnail);
            }
            if ($course->preview_video && \Illuminate\Support\Facades\Storage::disk('permanent')->exists($course->preview_video)) {
                \Illuminate\Support\Facades\Storage::disk('permanent')->delete($course->preview_video);
            }
            if ($course->preview_video && \Illuminate\Support\Facades\Storage::disk('public')->exists($course->preview_video)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($course->preview_video);
            }

            // 2. Detach favorites pivot relation
            $course->favoritedBy()->detach();

            // 3. Delete general course relations
            $course->enrollments()->delete();
            $course->reviews()->delete();
            $course->payments()->delete();
            $course->activities()->delete();
            StudentSectionAccess::where('course_id', $course->id)->delete();
            Session::where('course_id', $course->id)->delete();

            // 4. Delete LessonPayments and their physical attachments
            LessonPayment::where('course_id', $course->id)->get()->each(function ($payment) {
                if ($payment->attachment_path && \Illuminate\Support\Facades\Storage::disk('permanent')->exists($payment->attachment_path)) {
                    \Illuminate\Support\Facades\Storage::disk('permanent')->delete($payment->attachment_path);
                }
                if ($payment->attachment_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($payment->attachment_path)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($payment->attachment_path);
                }
                $payment->delete();
            });

            // 5. Delete lessons to trigger their file cleanup
            Lesson::where('course_id', $course->id)->get()->each(function ($lesson) use ($course) {
                $lesson->progress()->delete();
                $lesson->activities()->delete();
                $lesson->exceptions()->delete();
                if ($course->isForceDeleting()) {
                    $lesson->forceDelete();
                } else {
                    $lesson->delete();
                }
            });

            // 6. Delete folders to trigger folder deleting lifecycle
            $course->folders()->get()->each(function ($folder) use ($course) {
                if ($course->isForceDeleting()) {
                    $folder->forceDelete();
                } else {
                    $folder->delete();
                }
            });

            // 7. Delete sections
            $course->sections()->get()->each(function ($section) {
                $section->studentAccess()->delete();
                $section->delete();
            });

            // 8. Delete exams (along with questions, question options, attempts, answers, and student files)
            $course->exams()->get()->each(function ($exam) {
                $exam->questions()->get()->each(function ($question) {
                    foreach ($question->image_paths as $path) {
                        if ($path && \Illuminate\Support\Facades\Storage::disk('permanent')->exists($path)) {
                            \Illuminate\Support\Facades\Storage::disk('permanent')->delete($path);
                        }
                        if ($path && \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                            \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
                        }
                    }
                    $question->options()->delete();
                    $question->studentAnswers()->delete();
                    $question->delete();
                });
                
                $exam->attempts()->get()->each(function ($attempt) {
                    $attempt->answers()->get()->each(function ($answer) {
                        if ($answer->student_file_path && \Illuminate\Support\Facades\Storage::disk('permanent')->exists($answer->student_file_path)) {
                            \Illuminate\Support\Facades\Storage::disk('permanent')->delete($answer->student_file_path);
                        }
                        if ($answer->student_file_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($answer->student_file_path)) {
                            \Illuminate\Support\Facades\Storage::disk('public')->delete($answer->student_file_path);
                        }
                        $answer->delete();
                    });
                    $attempt->delete();
                });

                $exam->delete();
            });
        });
    }

    /**
     * Get the route key for the model to enable SEO-friendly slugs in URLs.
     *
     * @return string
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Retrieve the model for a bound value.
     * Allows resolving by numeric ID or slug.
     *
     * @param  mixed  $value
     * @param  string|null  $field
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function resolveRouteBinding($value, $field = null)
    {
        $field = $field ?? $this->getRouteKeyName();

        if (is_numeric($value)) {
            $course = static::where('id', $value)->first();
            if ($course) {
                return $course;
            }
        }

        return static::where($field, $value)->firstOrFail();
    }

    // Relationships
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function sections()
    {
        return $this->hasMany(CourseSection::class)->orderBy('order_index');
    }

    public function exams()
    {
        return $this->hasMany(Exam::class);
    }

    public function folders()
    {
        return $this->hasMany(CourseFolder::class);
    }

    public function rootFolders()
    {
        return $this->hasMany(CourseFolder::class)->whereNull('parent_id')->orderBy('order_index');
    }

    public function rootLessons()
    {
        return $this->hasMany(Lesson::class, 'course_id')->whereNull('folder_id')->orderBy('order_index');
    }

    public function enrollments()
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function activities()
    {
        return $this->hasMany(Activity::class);
    }

    public function favoritedBy()
    {
        return $this->belongsToMany(User::class, 'course_favorites');
    }

    // Helper methods
    public function getEffectivePrice()
    {
        return $this->discount_price ?? $this->price;
    }

    public function getDiscountPercentage()
    {
        if (!$this->discount_price || $this->price <= 0) {
            return 0;
        }

        return round((($this->price - $this->discount_price) / $this->price) * 100);
    }

    public function getTotalLessons()
    {
        return \App\Models\Lesson::where('course_id', $this->id)->count();
    }

    public function getFormattedDurationHours()
    {
        if ($this->duration_hours && $this->duration_hours > 0) {
            return $this->duration_hours;
        }

        $totalSeconds = \App\Models\Lesson::where('course_id', $this->id)->sum('video_duration');
        if ($totalSeconds > 0) {
            $hours = round($totalSeconds / 3600, 1);
            return $hours > 0 ? $hours : 1;
        }

        return 0;
    }

    public function getThumbnailUrlAttribute()
    {
        if ($this->thumbnail) {
            if (str_starts_with($this->thumbnail, 'http://') || str_starts_with($this->thumbnail, 'https://')) {
                return $this->thumbnail;
            }
            $cleanPath = ltrim(str_replace(['/storage/', '/media/'], '', $this->thumbnail), '/');

            if (file_exists(public_path('media/' . $cleanPath))) {
                // Automatic WebP fallback detection for optimized image delivery
                $webpPath = preg_replace('/\.(jpg|jpeg|png)$/i', '.webp', $cleanPath);
                if ($webpPath !== $cleanPath && file_exists(public_path('media/' . $webpPath))) {
                    return url('media/' . $webpPath);
                }

                return url('media/' . $cleanPath);
            }
        }
        return asset('images/default.png');
    }

    public function getPreviewVideoUrlAttribute()
    {
        if ($this->preview_video) {
            if (str_starts_with($this->preview_video, 'http://') || str_starts_with($this->preview_video, 'https://')) {
                return $this->preview_video;
            }
            $cleanPath = ltrim(str_replace(['/storage/', '/media/'], '', $this->preview_video), '/');
            return url('media/' . $cleanPath);
        }
        return null;
    }

    public function getAverageRating()
    {
        return $this->reviews()->avg('rating') ?? 0;
    }

    public function getTotalReviews()
    {
        return $this->reviews()->count();
    }
}
