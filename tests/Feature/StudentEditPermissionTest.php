<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class StudentEditPermissionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_teacher_with_student_edit_permission_can_edit_a_student_in_an_assigned_class(): void
    {
        ['user' => $user, 'schoolClass' => $class] = $this->createTeacherWithClass(
            'teacher@example.test',
            'STAFF-001',
            true
        );
        $student = $this->createStudentInClass('STUDENT-001', $class);

        $response = $this->actingAs($user)
            ->put("/students/{$student->id}", [
                'first_name_km' => 'Updated name',
                'gender' => 'female',
                'status' => 'active',
                'class_id' => $class->id,
            ]);

        $response->assertRedirect('/students');
        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'first_name_km' => 'Updated name',
        ]);
    }

    public function test_teacher_cannot_edit_a_student_outside_their_assigned_classes(): void
    {
        ['user' => $user, 'schoolClass' => $assignedClass] = $this->createTeacherWithClass(
            'teacher@example.test',
            'STAFF-002',
            true
        );
        $outsideClass = $this->createClass('Outside class', 'OUT-001');
        $student = $this->createStudentInClass('STUDENT-002', $outsideClass);

        $response = $this->actingAs($user)
            ->put("/students/{$student->id}", [
                'first_name_km' => 'Unauthorized change',
                'gender' => 'female',
                'status' => 'active',
                'class_id' => $assignedClass->id,
            ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'first_name_km' => 'Original name',
        ]);
    }

    public function test_teacher_without_student_edit_permission_cannot_edit_an_assigned_student(): void
    {
        ['user' => $user, 'schoolClass' => $class] = $this->createTeacherWithClass(
            'teacher@example.test',
            'STAFF-003',
            false
        );
        $student = $this->createStudentInClass('STUDENT-003', $class);

        $response = $this->actingAs($user)
            ->put("/students/{$student->id}", [
                'first_name_km' => 'Unauthorized change',
                'gender' => 'female',
                'status' => 'active',
                'class_id' => $class->id,
            ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'first_name_km' => 'Original name',
        ]);
    }

    public function test_teacher_cannot_assign_a_student_to_an_unassigned_class(): void
    {
        ['user' => $user, 'schoolClass' => $assignedClass] = $this->createTeacherWithClass(
            'teacher@example.test',
            'STAFF-004',
            true
        );
        $outsideClass = $this->createClass('Outside class', 'OUT-002');
        $student = $this->createStudentInClass('STUDENT-004', $assignedClass);

        $response = $this->actingAs($user)
            ->from("/students/{$student->id}/edit")
            ->put("/students/{$student->id}", [
                'first_name_km' => 'Updated name',
                'gender' => 'female',
                'status' => 'active',
                'class_id' => $outsideClass->id,
            ]);

        $response->assertInvalid(['class_id']);
        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'first_name_km' => 'Original name',
        ]);
        $this->assertDatabaseHas('class_students', [
            'student_id' => $student->id,
            'class_id' => $assignedClass->id,
        ]);
    }

    public function test_student_edit_permission_does_not_grant_delete_permission(): void
    {
        ['user' => $user, 'schoolClass' => $class] = $this->createTeacherWithClass(
            'teacher@example.test',
            'STAFF-005',
            true
        );
        $student = $this->createStudentInClass('STUDENT-005', $class);

        $response = $this->actingAs($user)
            ->delete("/students/{$student->id}");

        $response->assertForbidden();
        $this->assertModelExists($student);
    }

    public function test_teacher_with_edit_permission_cannot_create_students(): void
    {
        ['user' => $user] = $this->createTeacherWithClass(
            'teacher@example.test',
            'STAFF-006',
            true
        );

        $response = $this->actingAs($user)->post('/students', []);

        $response->assertForbidden();
    }

    /**
     * @return array{user: User, schoolClass: SchoolClass}
     */
    private function createTeacherWithClass(
        string $email,
        string $staffId,
        bool $canEditStudents
    ): array {
        $user = User::create([
            'name' => 'Teacher',
            'email' => $email,
            'password' => 'test-password',
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'staff_id' => $staffId,
            'can_edit_students' => $canEditStudents,
        ]);

        $class = $this->createClass("Class {$staffId}", "GRADE-{$staffId}");
        $subject = Subject::create([
            'code' => "SUBJECT-{$staffId}",
            'name' => 'Mathematics',
        ]);

        $teacher->classes()->attach($class->id, [
            'subject_id' => $subject->id,
        ]);

        return [
            'user' => $user,
            'schoolClass' => $class,
        ];
    }

    private function createClass(string $name, string $gradeLevel): SchoolClass
    {
        return SchoolClass::create([
            'name' => $name,
            'grade_level' => $gradeLevel,
            'academic_year' => '2026-2027',
        ]);
    }

    private function createStudentInClass(string $studentId, SchoolClass $class): Student
    {
        $student = Student::create([
            'student_id' => $studentId,
            'first_name_km' => 'Original name',
            'last_name_km' => 'Student',
            'gender' => 'male',
            'status' => 'active',
        ]);

        $student->classes()->attach($class->id);

        return $student;
    }
}
