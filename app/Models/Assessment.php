<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    public const TYPES = ['quiz', 'test', 'exam', 'homework', 'project'];

    public const OPTION_LETTERS = ['A', 'B', 'C', 'D', 'E'];

    protected $fillable = [
        'class_id',
        'subject_id',
        'teacher_id',
        'title',
        'type',
        'assessment_date',
        'max_score',
        'omr_enabled',
        'option_count',
        'duration_minutes',
        'instructions',
    ];

    protected $casts = [
        'assessment_date' => 'date:Y-m-d',
        'max_score' => 'float',
        'omr_enabled' => 'boolean',
        'option_count' => 'integer',
        'duration_minutes' => 'integer',
    ];

    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $user->isAdmin() ? $q : $q->where('teacher_id', optional($user->teacher)->id);
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class)->orderBy('number');
    }

    public function omrSheets(): HasMany
    {
        return $this->hasMany(OmrSheet::class);
    }

    /**
     * @return array<int, string>
     */
    public function optionLetters(): array
    {
        $count = max(2, min(count(self::OPTION_LETTERS), (int) ($this->option_count ?: 4)));

        return array_slice(self::OPTION_LETTERS, 0, $count);
    }
}
