<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonDiscussionMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'lesson_discussion_id',
        'user_id',
        'message',
        'is_read',
        'attachment_type',
        'attachment_path',
        'attachment_name',
        'attachment_size',
        'edited_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'edited_at' => 'datetime',
        'attachment_size' => 'integer',
    ];

    protected $appends = [
        'attachment_url',
        'formatted_size',
        'is_edited',
    ];

    public function getAttachmentUrlAttribute(): ?string
    {
        if (!$this->attachment_path) {
            return null;
        }

        return asset('storage/' . $this->attachment_path);
    }

    public function getFormattedSizeAttribute(): ?string
    {
        if (!$this->attachment_size) {
            return null;
        }

        $bytes = (int)$this->attachment_size;
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }

    public function getIsEditedAttribute(): bool
    {
        return !is_null($this->edited_at);
    }

    public function discussion(): BelongsTo
    {
        return $this->belongsTo(LessonDiscussion::class, 'lesson_discussion_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
