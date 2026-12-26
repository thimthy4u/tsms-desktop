<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Omr\OmrSheetService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SchoolSettingTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_update_the_school_name(): void
    {
        $admin = $this->createUser('admin@example.test', 'admin');

        $this->actingAs($admin)
            ->from('/settings')
            ->put('/settings/school', ['school_name' => '  វិទ្យាល័យ ព្រះស៊ីសុវត្ថិ '])
            ->assertRedirect('/settings')
            ->assertSessionHas('success', 'School name updated.');

        $this->assertDatabaseHas('settings', [
            'key' => Setting::SCHOOL_NAME,
            'value' => 'វិទ្យាល័យ ព្រះស៊ីសុវត្ថិ',
        ]);
        $this->assertSame('វិទ្យាល័យ ព្រះស៊ីសុវត្ថិ', Setting::schoolName());

        $this->actingAs($admin)
            ->get('/settings')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Index', false)
                ->where('school.name', 'វិទ្យាល័យ ព្រះស៊ីសុវត្ថិ')
                ->where('school.custom', true));
    }

    public function test_the_school_name_is_required(): void
    {
        $admin = $this->createUser('admin@example.test', 'admin');

        $this->actingAs($admin)
            ->from('/settings')
            ->put('/settings/school', ['school_name' => ''])
            ->assertSessionHasErrors('school_name');

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_admin_can_reset_the_school_name_to_the_default(): void
    {
        $admin = $this->createUser('admin@example.test', 'admin');
        Setting::put(Setting::SCHOOL_NAME, 'Custom School');

        $this->actingAs($admin)
            ->from('/settings')
            ->delete('/settings/school')
            ->assertRedirect('/settings')
            ->assertSessionHas('success', 'School name reset to default.');

        $this->assertDatabaseCount('settings', 0);
        $this->assertSame((string) config('app.school_name'), Setting::schoolName());
    }

    public function test_teachers_cannot_change_the_school_name(): void
    {
        $teacher = $this->createUser('teacher@example.test', 'teacher');

        $this->actingAs($teacher)
            ->put('/settings/school', ['school_name' => 'Teacher School'])
            ->assertForbidden();

        $this->actingAs($teacher)->delete('/settings/school')->assertForbidden();
        $this->assertDatabaseCount('settings', 0);
    }

    public function test_saved_school_name_is_used_on_omr_answer_sheets(): void
    {
        $admin = $this->createUser('admin@example.test', 'admin');
        $teacherUser = $this->createUser('teacher@example.test', 'teacher');
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'staff_id' => 'STAFF-001']);
        $subject = Subject::create(['code' => 'ENG', 'name' => 'English']);
        $class = SchoolClass::create([
            'name' => 'Grade 5A',
            'grade_level' => '5',
            'academic_year' => '2026-2027',
        ]);
        $student = Student::create([
            'student_id' => 'S001',
            'first_name_en' => 'Sokha',
            'last_name_en' => 'Chan',
            'first_name_km' => 'សុខា',
            'last_name_km' => 'ចន្ទ',
            'gender' => 'male',
            'status' => 'active',
        ]);
        $class->students()->attach($student->id);

        $assessment = Assessment::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'title' => 'Monthly Test',
            'type' => 'exam',
            'assessment_date' => '2026-12-26',
            'max_score' => 1,
        ]);

        $assessment->questions()->create([
            'number' => 1,
            'question_text' => '2 + 2?',
            'correct_option' => 'A',
            'points' => 1,
        ]);

        $this->actingAs($admin)->put('/settings/school', ['school_name' => 'សាលាថ្មី']);

        $data = app(OmrSheetService::class)->pdfData($assessment->fresh());

        $this->assertSame('សាលាថ្មី', $data['school']);
        $this->assertSame('00001', implode('', $data['pages'][0]['code_digits']));
    }

    private function createUser(string $email, string $role): User
    {
        return User::create([
            'name' => $role === 'admin' ? 'Admin' : 'Teacher',
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
