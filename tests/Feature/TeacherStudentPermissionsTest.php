<?php

namespace Tests\Feature;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class TeacherStudentPermissionsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_grant_student_edit_permission_without_promoting_the_teacher(): void
    {
        $admin = $this->createUser('admin@example.test', 'admin');
        $teacherUser = $this->createUser('teacher@example.test', 'teacher');
        $teacher = $this->createTeacherProfile($teacherUser, 'STAFF-001');

        $response = $this->actingAs($admin)
            ->from('/settings')
            ->patch("/settings/teachers/{$teacher->id}/permissions", [
                'can_edit_students' => true,
            ]);

        $response->assertRedirect('/settings');
        $this->assertDatabaseHas('teachers', [
            'id' => $teacher->id,
            'can_edit_students' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $teacherUser->id,
            'role' => 'teacher',
        ]);
    }

    public function test_teacher_cannot_grant_student_edit_permission(): void
    {
        $teacherUser = $this->createUser('teacher@example.test', 'teacher');
        $targetUser = $this->createUser('target@example.test', 'teacher');
        $targetTeacher = $this->createTeacherProfile($targetUser, 'STAFF-002');

        $response = $this->actingAs($teacherUser)
            ->patch("/settings/teachers/{$targetTeacher->id}/permissions", [
                'can_edit_students' => true,
            ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('teachers', [
            'id' => $targetTeacher->id,
            'can_edit_students' => false,
        ]);
    }

    private function createUser(string $email, string $role): User
    {
        return User::create([
            'name' => ucfirst($role),
            'email' => $email,
            'password' => 'test-password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function createTeacherProfile(User $user, string $staffId): Teacher
    {
        return Teacher::create([
            'user_id' => $user->id,
            'staff_id' => $staffId,
        ]);
    }
}
