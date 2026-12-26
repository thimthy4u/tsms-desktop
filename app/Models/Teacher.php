<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    protected $fillable = [
        'user_id',
        'staff_id',
        'phone',
        'can_import_students',
        'can_export_students',
        'can_edit_students',
        'can_manage_classes',
    ];

    protected function casts(): array
    {
        return [
            'can_import_students' => 'boolean',
            'can_export_students' => 'boolean',
            'can_edit_students' => 'boolean',
            'can_manage_classes' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'teacher_classes', 'teacher_id', 'class_id')
            ->withPivot('id', 'subject_id')->withTimestamps();
    }

    public function lessonPlans(): HasMany
    {
        return $this->hasMany(LessonPlan::class);
    }
}
