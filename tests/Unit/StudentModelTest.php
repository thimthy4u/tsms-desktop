<?php

namespace Tests\Unit;

use App\Models\Student;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentModelTest extends TestCase
{
    public function test_full_name_prefers_khmer_and_falls_back_to_english(): void
    {
        $student = new Student([
            'first_name_en' => 'Sok',
            'last_name_en' => 'Dara',
            'first_name_km' => 'ដារ៉ា',
            'last_name_km' => 'សុខ',
        ]);

        $this->assertSame('Sok Dara', $student->full_name_en);
        $this->assertSame('សុខ ដារ៉ា', $student->full_name_km);
        $this->assertSame('សុខ ដារ៉ា', $student->full_name);

        $englishOnly = new Student([
            'first_name_en' => 'Sok',
            'last_name_en' => 'Dara',
        ]);

        $this->assertSame('Sok Dara', $englishOnly->full_name);
    }

    public function test_avatar_url_is_null_when_avatar_path_is_empty(): void
    {
        $student = new Student([
            'gender' => 'male',
            'avatar_path' => null,
        ]);

        $this->assertNull($student->avatar_url);
    }

    public function test_avatar_url_returns_url_only_when_file_exists_on_disk(): void
    {
        Storage::fake('public');
        config(['filesystems.avatar_disk' => 'public']);

        $student = new Student([
            'gender' => 'female',
            'avatar_path' => 'student-avatars/photo.png',
        ]);

        $this->assertNull($student->avatar_url);

        Storage::disk('public')->put('student-avatars/photo.png', 'fake-image-bytes');

        $this->assertNotNull($student->avatar_url);
        $this->assertStringContainsString('student-avatars/photo.png', $student->avatar_url);
    }
}
