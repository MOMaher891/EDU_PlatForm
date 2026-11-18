<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_id',
        'question_text',
        'image_path',
        'question_type',
        'essay_submission_type',
        'marks',
        'explanation',
        'sort_order'
    ];

    protected $casts = [
        'marks' => 'decimal:2',
        'sort_order' => 'integer'
    ];

    protected $appends = [
        'image_url',
        'image_paths',
        'image_urls',
    ];

    /**
     * Get all image paths as an array.
     */
    public function getImagePathsAttribute(): array
    {
        if (empty($this->image_path)) {
            return [];
        }

        if (is_array($this->image_path)) {
            return array_values(array_filter($this->image_path));
        }

        if (is_string($this->image_path)) {
            $decoded = json_decode($this->image_path, true);
            if (is_array($decoded)) {
                return array_values(array_filter($decoded));
            }
            return [$this->image_path];
        }

        return [];
    }

    /**
     * Get all image URLs as an array.
     */
    public function getImageUrlsAttribute(): array
    {
        return array_map(function ($path) {
            if (filter_var($path, FILTER_VALIDATE_URL)) {
                return $path;
            }
            return asset('storage/' . ltrim($path, '/'));
        }, $this->image_paths);
    }

    /**
     * Single image URL for backward compatibility (returns first image).
     */
    public function getImageUrlAttribute(): ?string
    {
        $urls = $this->image_urls;
        return !empty($urls) ? $urls[0] : null;
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function options()
    {
        return $this->hasMany(QuestionOption::class);
    }

    public function studentAnswers()
    {
        return $this->hasMany(StudentAnswer::class);
    }
}
