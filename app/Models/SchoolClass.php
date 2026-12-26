<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    protected $table = 'classes';

    protected $fillable = ['name', 'grade_level', 'academic_year', 'room', 'created_by'];

    /** Admins see every class; teachers see classes assigned to them or created by them. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $q;
        }

        return $q->where(function (Builder $query) use ($user) {
            $query->where('classes.created_by', $user->id)
                ->orWhereIn('classes.id', function ($sub) use ($user) {
                    $sub->select('class_id')->from('teacher_classes')
                        ->whereIn('teacher_id', Teacher::where('user_id', $user->id)->select('id'));
                });
        });
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'class_students', 'class_id', 'student_id')->withTimestamps();
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(Teacher::class, 'teacher_classes', 'class_id', 'teacher_id')
            ->withPivot('id', 'subject_id')->withTimestamps();
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(Attendance::class, 'class_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'class_id');
    }
}
