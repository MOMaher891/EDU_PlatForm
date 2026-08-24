<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LessonStudentException extends Model
{
    use HasFactory;

    protected $table = 'lesson_student_exceptions';

    protected $fillable = [
        'lesson_id',
        'student_id',
        'granted_by'
    ];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function granter()
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
