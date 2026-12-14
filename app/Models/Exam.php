<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    use HasFactory;

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($exam) {
            // Delete quiz lessons associated with this exam
            \App\Models\Lesson::where('exam_id', $exam->id)->delete();

            // Clear prerequisite settings on lessons
            \App\Models\Lesson::where('prerequisite_exam_id', $exam->id)->update([
                'prerequisite_exam_id' => null,
                'required_pass_percentage' => 50,
                'is_prerequisite_mandatory' => false
            ]);

            // Delete all question images from storage
            foreach ($exam->questions as $question) {
                foreach ($question->image_paths as $path) {
                    if ($path && \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                        \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
                    }
                    if ($path && \Illuminate\Support\Facades\Storage::disk('permanent')->exists($path)) {
                        \Illuminate\Support\Facades\Storage::disk('permanent')->delete($path);
                    }
                }
            }
        });
    }

    protected $fillable = [
        'course_id',
        'title',
        'description',
        'duration_minutes',
        'pass_percentage',
        'total_marks',
        'max_attempts',
        'is_published',
        'show_answers_mode',
        'answers_visible_at',
        'is_answers_visible',
        'start_time',
        'end_time'
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'is_answers_visible' => 'boolean',
        'answers_visible_at' => 'datetime',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'pass_percentage' => 'integer',
        'max_attempts' => 'integer',
        'total_marks' => 'decimal:2'
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function quizLesson()
    {
        return $this->hasOne(Lesson::class, 'exam_id');
    }

    public function questions()
    {
        return $this->hasMany(Question::class)->orderBy('sort_order');
    }

    public function attempts()
    {
        return $this->hasMany(ExamAttempt::class);
    }

    /**
     * Check if exam has no start/end time restrictions and is available forever.
     */
    public function isAlwaysAvailable(): bool
    {
        return is_null($this->start_time) && is_null($this->end_time);
    }

    /**
     * Check if exam is currently open/available based on time boundaries.
     */
    public function isAvailable(): bool
    {
        $now = now();
        if ($this->start_time && $now->lessThan($this->start_time)) {
            return false;
        }
        if ($this->end_time && $now->greaterThan($this->end_time)) {
            return false;
        }
        return true;
    }

    /**
     * Check if exam results/model answers can be displayed to the student.
     */
    public function canShowAnswers(): bool
    {
        switch ($this->show_answers_mode) {
            case 'immediately':
                return true;
            case 'after_exam_ends':
                return $this->end_time ? now()->greaterThanOrEqualTo($this->end_time) : true;
            case 'specific_date':
                return $this->answers_visible_at ? now()->greaterThanOrEqualTo($this->answers_visible_at) : false;
            case 'manual':
                return (bool) $this->is_answers_visible;
            case 'never':
            default:
                return false;
        }
    }
}
