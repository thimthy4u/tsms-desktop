<?php

namespace Tests\Unit;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    public function test_role_helpers(): void
    {
        $admin = new User(['role' => 'admin']);
        $teacher = new User(['role' => 'teacher']);

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isTeacher());
        $this->assertTrue($teacher->isTeacher());
        $this->assertFalse($teacher->isAdmin());
    }

    public function test_student_data_permission_helpers(): void
    {
        $admin = new User(['role' => 'admin']);
        $this->assertTrue($admin->canImportStudents());
        $this->assertTrue($admin->canExportStudents());

        $teacherWithoutPermissions = new User(['role' => 'teacher']);
        $teacherWithoutPermissions->setRelation('teacher', new Teacher([
            'can_import_students' => false,
            'can_export_students' => false,
        ]));
        $this->assertFalse($teacherWithoutPermissions->canImportStudents());
        $this->assertFalse($teacherWithoutPermissions->canExportStudents());

        $teacherWithPermissions = new User(['role' => 'teacher']);
        $teacherWithPermissions->setRelation('teacher', new Teacher([
            'can_import_students' => true,
            'can_export_students' => true,
        ]));
        $this->assertTrue($teacherWithPermissions->canImportStudents());
        $this->assertTrue($teacherWithPermissions->canExportStudents());
    }

    public function test_student_and_class_crud_permission_and_ownership_helpers(): void
    {
        $admin = new User(['role' => 'admin']);
        $admin->id = 1;

        $otherClass = new SchoolClass(['created_by' => 99]);

        $this->assertTrue($admin->canEditStudents());
        $this->assertTrue($admin->canManageClasses());
        $this->assertTrue($admin->ownsClass($otherClass));
        $this->assertTrue($admin->canEditStudent(new Student(['created_by' => 99])));

        $teacherDenied = new User(['role' => 'teacher']);
        $teacherDenied->id = 2;
        $teacherDenied->setRelation('teacher', new Teacher([
            'can_edit_students' => false,
            'can_manage_classes' => false,
        ]));

        $ownClassByDenied = new SchoolClass(['created_by' => 2]);

        $this->assertFalse($teacherDenied->canEditStudents());
        $this->assertFalse($teacherDenied->canManageClasses());
        $this->assertFalse($teacherDenied->ownsClass($ownClassByDenied));
        $this->assertFalse($teacherDenied->canEditStudent(new Student(['created_by' => 2])));

        $teacherAllowed = new User(['role' => 'teacher']);
        $teacherAllowed->id = 3;
        $teacherAllowed->setRelation('teacher', new Teacher([
            'can_edit_students' => true,
            'can_manage_classes' => true,
        ]));

        $ownClass = new SchoolClass(['created_by' => 3]);
        $adminClass = new SchoolClass(['created_by' => null]);

        $this->assertTrue($teacherAllowed->canEditStudents());
        $this->assertTrue($teacherAllowed->canManageClasses());
        $this->assertTrue($teacherAllowed->ownsClass($ownClass));
        $this->assertFalse($teacherAllowed->ownsClass($otherClass));
        $this->assertFalse($teacherAllowed->ownsClass($adminClass));
    }

    public function test_sensitive_attributes_are_hidden(): void
    {
        $user = new User([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'secret',
        ]);
        $user->setRememberToken('token-123');

        $array = $user->toArray();

        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);
    }

    public function test_avatar_url_returns_url_only_when_file_exists_on_disk(): void
    {
        Storage::fake('public');
        config(['filesystems.avatar_disk' => 'public']);

        $user = new User(['avatar_path' => null]);
        $this->assertNull($user->avatar_url);

        $user->avatar_path = 'avatars/user.png';
        $this->assertNull($user->avatar_url);

        Storage::disk('public')->put('avatars/user.png', 'fake-image-bytes');

        $this->assertNotNull($user->avatar_url);
        $this->assertStringContainsString('avatars/user.png', $user->avatar_url);
    }
}
