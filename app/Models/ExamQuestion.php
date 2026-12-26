<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamQuestion extends Model
{
    protected $fillable = ['assessment_id', 'number', 'question_text', 'choices', 'correct_option', 'points'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'choices' => 'array',
            'points' => 'float',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }
}
