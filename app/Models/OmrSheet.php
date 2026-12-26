<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OmrSheet extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSED = 'processed';

    public const STATUS_NEEDS_REVIEW = 'needs_review';

    public const STATUS_REVIEWED = 'reviewed';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PROCESSED,
        self::STATUS_NEEDS_REVIEW,
        self::STATUS_REVIEWED,
    ];

    protected $fillable = [
        'assessment_id',
        'student_id',
        'sheet_code',
        'status',
        'image_path',
        'answers',
        'raw',
        'score',
        'confidence',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'raw' => 'array',
            'score' => 'float',
            'confidence' => 'float',
            'processed_at' => 'datetime',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function isScanned(): bool
    {
        return $this->image_path !== null;
    }
}
