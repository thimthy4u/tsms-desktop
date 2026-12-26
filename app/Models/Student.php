<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Student extends Model
{
    protected $fillable = [
        'student_id',

        'first_name_en',
        'last_name_en',
        'first_name_km',
        'last_name_km',

        'gender',
        'avatar_path',
        'date_of_birth',
        'phone',
        'address',

        'province_code',
        'district_code',
        'commune_code',
        'village_code',

        'guardian_name',
        'guardian_phone',
        'enrollment_date',
        'status',
        'created_by',
    ];

    protected $appends = [
        'full_name',
        'full_name_en',
        'full_name_km',
        'avatar_url',
    ];

    protected $casts = [
        'date_of_birth' => 'date:Y-m-d',
        'enrollment_date' => 'date:Y-m-d',
    ];

    public function getFullNameAttribute(): string
    {
        return $this->full_name_km ?: $this->full_name_en;
    }

    public function getFullNameEnAttribute(): string
    {
        return collect([
            $this->first_name_en,
            $this->last_name_en,
        ])
            ->filter()
            ->implode(' ');
    }

    public function getFullNameKmAttribute(): string
    {
        return collect([
            $this->last_name_km,
            $this->first_name_km,
        ])
            ->filter()
            ->implode(' ');
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        $disk = config('filesystems.avatar_disk', 'public');

        try {
            $storage = Storage::disk($disk);

            if (! $storage->exists($this->avatar_path)) {
                return null;
            }

            if ($disk === 'r2') {
                return $storage->temporaryUrl(
                    $this->avatar_path,
                    now()->addHours(2)
                );
            }

            return $storage->url($this->avatar_path);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($user) {
            $sub->where('students.created_by', $user->id)
                ->orWhereHas(
                    'classes',
                    fn ($class) => $class->visibleTo($user)
                );
        });
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function ($where) use ($term) {
            $where
                ->whereLike('first_name_en', "%{$term}%")
                ->orWhereLike('last_name_en', "%{$term}%")
                ->orWhereLike('first_name_km', "%{$term}%")
                ->orWhereLike('last_name_km', "%{$term}%")
                ->orWhereLike('student_id', "%{$term}%")
                ->orWhereLike('guardian_name', "%{$term}%");
        });
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(
            SchoolClass::class,
            'class_students',
            'student_id',
            'class_id'
        )->withTimestamps();
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(
            Province::class,
            'province_code',
            'code'
        );
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(
            District::class,
            'district_code',
            'code'
        );
    }

    public function commune(): BelongsTo
    {
        return $this->belongsTo(
            Commune::class,
            'commune_code',
            'code'
        );
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(
            Village::class,
            'village_code',
            'code'
        );
    }

    public function addressText(): string
    {
        return collect([
            $this->address,
            $this->village?->localName(),
            $this->commune?->localName(),
            $this->district?->localName(),
            $this->province?->localName(),
        ])
            ->filter()
            ->implode(', ');
    }
}
