<?php

namespace App\Services;

use App\Models\CodeSequence;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CodeGenerator
{
    public const ENTITIES = [
        'student' => [Student::class, 'student_id'],
        'teacher' => [Teacher::class, 'staff_id'],
    ];

    /**
     * Generate and consume the next available code.
     */
    public function next(string $entity): string
    {
        // Reuse the existing transaction when called
        // from a controller that already opened one.
        if (DB::transactionLevel() > 0) {
            return $this->build($entity, true);
        }

        // Start a transaction when called independently.
        return DB::transaction(
            fn () => $this->build($entity, true)
        );
    }

    /**
     * Preview the next code without updating the counter.
     */
    public function preview(string $entity): string
    {
        return $this->build($entity, false);
    }

    /**
     * Generate the next available unique code.
     */
    private function build(
        string $entity,
        bool $consume
    ): string {
        [$model, $column] = self::ENTITIES[$entity]
            ?? abort(404);

        $query = CodeSequence::where('entity', $entity);

        if ($consume) {
            $query->lockForUpdate();
        }

        $seq = $query->firstOrFail();

        if (! str_contains($seq->pattern, '{SEQ}')) {
            throw new RuntimeException(
                "Invalid code pattern for entity: {$entity}"
            );
        }

        $now = now();

        $period = self::period(
            $seq->reset_period,
            $now
        );

        $n = max(
            $seq->current_period === $period
                ? (int) $seq->last_number
                : 0,
            (int) $seq->start_number - 1
        );

        // Skip codes that already exist.
        do {
            $n++;

            $code = self::format(
                $seq->pattern,
                (int) $seq->padding,
                $n,
                $now
            );

        } while (
            $model::where($column, $code)->exists()
        );

        // Update the counter only when consuming a code.
        if ($consume) {
            $seq->update([
                'current_period' => $period,
                'last_number' => $n,
            ]);
        }

        return $code;
    }

    /**
     * Determine the current reset period.
     */
    public static function period(
        string $reset,
        \DateTimeInterface $at
    ): string {
        return match ($reset) {
            'yearly' => $at->format('Y'),
            'monthly' => $at->format('Y-m'),
            default => 'all',
        };
    }

    /**
     * Format a code using its configured pattern.
     */
    public static function format(
        string $pattern,
        int $padding,
        int $number,
        \DateTimeInterface $at
    ): string {
        return strtr($pattern, [
            '{YYYY}' => $at->format('Y'),
            '{YY}' => $at->format('y'),
            '{MM}' => $at->format('m'),
            '{SEQ}' => str_pad(
                (string) $number,
                $padding,
                '0',
                STR_PAD_LEFT
            ),
        ]);
    }
}
