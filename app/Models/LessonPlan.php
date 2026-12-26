<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonPlan extends Model
{
    protected $fillable = [
        'teacher_id', 'class_id', 'subject_id', 'school_name', 'title', 'lesson_date', 'duration_minutes',
        'objectives', 'materials', 'teaching_activities', 'student_activities', 'assessment_methods',
        'homework', 'notes',
        'chapter_title', 'content_outline', 'objective_knowledge', 'objective_skills', 'objective_attitude',
        'teaching_methods', 'presentation_minutes', 'practice_minutes', 'steps',
    ];

    protected $casts = ['lesson_date' => 'date:Y-m-d', 'steps' => 'array'];

    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $user->isAdmin() ? $q : $q->where('teacher_id', optional($user->teacher)->id);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
