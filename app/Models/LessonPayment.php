<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LessonPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'course_id',
        'is_full_course',
        'lessons_ids',
        'folders_ids',
        'total_cost',
        'attachment_path',
        'notes',
        'status',
    ];

    protected $casts = [
        'total_cost' => 'decimal:2',
        'status' => 'integer',
        'is_full_course' => 'boolean',
    ];

    public function getEffectivePrice()
    {
        return (float) ($this->total_cost ?? 0);
    }

    public function getPriceAttribute()
    {
        return $this->total_cost ?? 0;
    }

    public function getAttachmentUrlAttribute()
    {
        if ($this->attachment_path) {
            if (str_starts_with($this->attachment_path, 'http://') || str_starts_with($this->attachment_path, 'https://')) {
                return $this->attachment_path;
            }
            $cleanPath = ltrim(str_replace(['/storage/', '/media/'], '', $this->attachment_path), '/');
            return url('media/' . $cleanPath);
        }
        return null;
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    protected $selectedLessonsCache = null;
    protected $selectedFoldersCache = null;

    public function getSelectedLessonsAttribute()
    {
        if ($this->selectedLessonsCache !== null) {
            return $this->selectedLessonsCache;
        }

        $ids = array_filter(array_map('trim', explode(',', (string) $this->lessons_ids)));
        if (empty($ids)) {
            return $this->selectedLessonsCache = collect();
        }

        return $this->selectedLessonsCache = Lesson::with('folder')->whereIn('id', $ids)->get();
    }

    public function getSelectedFoldersAttribute()
    {
        if ($this->selectedFoldersCache !== null) {
            return $this->selectedFoldersCache;
        }

        $ids = array_filter(array_map('trim', explode(',', (string) ($this->folders_ids ?? ''))));
        if (empty($ids)) {
            return $this->selectedFoldersCache = collect();
        }

        return $this->selectedFoldersCache = CourseFolder::whereIn('id', $ids)->get();
    }

    public function getSectionsNamesAttribute()
    {
        if ($this->is_full_course) {
            return 'الكورس كاملاً (وصول لجميع المجلدات)';
        }

        $lessons = $this->selected_lessons;
        $folders = $this->selected_folders;

        $names = collect();
        if ($lessons->isNotEmpty()) {
            $names = $names->merge($lessons->pluck('folder.title')->filter());
        }
        if ($folders->isNotEmpty()) {
            $names = $names->merge($folders->pluck('title'));
        }

        $names = $names->unique();
        return $names->isNotEmpty() ? $names->implode(', ') : '-';
    }

    public function getLessonsNamesAttribute()
    {
        if ($this->is_full_course) {
            return 'شراء الكورس كاملاً (جميع الدروس)';
        }

        $lessons = $this->selected_lessons;
        $folders = $this->selected_folders;

        $names = collect();
        if ($lessons->isNotEmpty()) {
            $names = $names->merge($lessons->pluck('title'));
        }
        if ($folders->isNotEmpty()) {
            $names = $names->merge($folders->map(fn($f) => "مجلد: " . $f->title));
        }

        return $names->isNotEmpty() ? $names->implode(', ') : '-';
    }
}


