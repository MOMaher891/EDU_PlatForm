<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CourseFolder extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'course_id',
        'parent_id',
        'title',
        'order_index',
        'price',
        'is_published'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_published' => 'boolean'
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        // Cascade soft delete recursively to children and contents
        static::deleting(function ($folder) {
            // 1. Delete child folders individually to trigger their deleting lifecycle events
            $folder->children->each(function ($child) use ($folder) {
                if ($folder->isForceDeleting()) {
                    $child->forceDelete();
                } else {
                    $child->delete();
                }
            });

            // 2. Delete lessons individually to trigger storage cleanups
            $folder->lessons->each(function ($lesson) use ($folder) {
                if ($folder->isForceDeleting()) {
                    $lesson->forceDelete();
                } else {
                    $lesson->delete();
                }
            });
        });
    }

    /**
     * Get the course that owns the folder.
     */
    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Get the parent folder.
     */
    public function parent()
    {
        return $this->belongsTo(CourseFolder::class, 'parent_id');
    }

    /**
     * Get the subfolders.
     */
    public function children()
    {
        return $this->hasMany(CourseFolder::class, 'parent_id')->orderBy('order_index');
    }

    /**
     * Get the lessons/contents directly in this folder.
     */
    public function lessons()
    {
        return $this->hasMany(Lesson::class, 'folder_id')->orderBy('order_index');
    }

    /**
     * Filter out unpublished (draft) folders and any descendants of unpublished folders.
     */
    public static function filterPublished($folders)
    {
        $byId = $folders->keyBy('id');

        return $folders->filter(function ($folder) use ($byId) {
            $current = $folder;
            while ($current) {
                if ($current->is_published === false) {
                    return false;
                }
                $current = $current->parent_id ? $byId->get($current->parent_id) : null;
            }
            return true;
        })->values();
    }
}
