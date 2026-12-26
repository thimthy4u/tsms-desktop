<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'avatar_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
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

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function canImportStudents(): bool
    {
        return $this->isAdmin() || (bool) $this->teacher?->can_import_students;
    }

    public function canExportStudents(): bool
    {
        return $this->isAdmin() || (bool) $this->teacher?->can_export_students;
    }

    public function canEditStudents(): bool
    {
        return $this->isAdmin() || (bool) $this->teacher?->can_edit_students;
    }

    public function canManageClasses(): bool
    {
        return $this->isAdmin() || (bool) $this->teacher?->can_manage_classes;
    }

    public function canEditStudent(Student $student): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->canEditStudents()
            && Student::visibleTo($this)
                ->whereKey($student->getKey())
                ->exists();
    }

    public function ownsClass(SchoolClass $class): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->canManageClasses()
            && $class->created_by !== null
            && (int) $class->created_by === (int) $this->id;
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }
}
