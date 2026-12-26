<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\OmrSheet;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\SyntheticSheet;
use Tests\TestCase;

class OmrWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_save_questions_and_answer_key(): void
    {
        $fixture = $this->fixture();
        $assessment = $fixture['assessment'];

        $this->actingAs($fixture['admin'])
            ->from('/assessments/'.$assessment->id)
            ->put('/assessments/'.$assessment->id.'/questions', [
                'option_count' => 4,
                'duration_minutes' => 45,
                'instructions' => ' Read carefully. ',
                'questions' => [
                    ['question_text' => ' 2 + 2? ', 'correct_option' => 'A', 'points' => 2],
                    ['question_text' => 'Capital of Cambodia?', 'correct_option' => 'C', 'points' => 3],
                    ['question_text' => '', 'correct_option' => null, 'points' => 1],
                ],
            ])
            ->assertRedirect('/assessments/'.$assessment->id)
            ->assertSessionHas('success', 'Questions and answer key saved.');

        $this->assertDatabaseCount('exam_questions', 2);
        $this->assertDatabaseHas('exam_questions', [
            'assessment_id' => $assessment->id,
            'number' => 1,
            'question_text' => '2 + 2?',
            'correct_option' => 'A',
        ]);
        $this->assertDatabaseHas('exam_questions', [
            'assessment_id' => $assessment->id,
            'number' => 2,
            'correct_option' => 'C',
        ]);

        $assessment->refresh();
        $this->assertTrue($assessment->omr_enabled);
        $this->assertSame(5.0, $assessment->max_score);
        $this->assertSame(45, $assessment->duration_minutes);
        $this->assertSame('Read carefully.', $assessment->instructions);
        $this->assertSame(4, $assessment->option_count);
    }

    public function test_question_text_accepts_rich_html_and_ignores_empty_markup(): void
    {
        $fixture = $this->fixture();
        $assessment = $fixture['assessment'];
        $html = '<p><strong>What is</strong> <em>two plus two</em>?</p><ul><li>Write the number</li></ul>';

        $this->actingAs($fixture['admin'])
            ->from('/assessments/'.$assessment->id)
            ->put('/assessments/'.$assessment->id.'/questions', [
                'option_count' => 4,
                'questions' => [
                    ['question_text' => $html, 'correct_option' => 'A', 'points' => 2],
                    ['question_text' => '<p><br></p>', 'correct_option' => null, 'points' => 1],
                    ['question_text' => '<p>&nbsp;</p>', 'correct_option' => null, 'points' => 1],
                ],
            ])
            ->assertRedirect('/assessments/'.$assessment->id)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('exam_questions', 1);
        $this->assertDatabaseHas('exam_questions', [
            'assessment_id' => $assessment->id,
            'number' => 1,
            'question_text' => $html,
            'correct_option' => 'A',
        ]);
    }

    public function test_teacher_can_save_questions_for_own_assessment(): void
    {
        $fixture = $this->fixture();

        $this->saveQuestions($fixture['teacherUser'], $fixture['assessment'], 5, 3);

        $this->assertDatabaseCount('exam_questions', 5);
        $this->assertSame(3, $fixture['assessment']->refresh()->option_count);
    }

    public function test_other_teacher_cannot_manage_assessment_omr(): void
    {
        $fixture = $this->fixture();
        $assessment = $fixture['assessment'];
        $outsider = $this->createUser('outsider@example.test', 'teacher');
        $this->createTeacherProfile($outsider, 'STAFF-002');

        $this->saveQuestions($fixture['admin'], $assessment, 4);
        $this->generate($fixture['admin'], $assessment);
        $sheet = OmrSheet::firstOrFail();

        $this->actingAs($outsider)
            ->from('/assessments/'.$assessment->id)
            ->put('/assessments/'.$assessment->id.'/questions', [
                'option_count' => 4,
                'questions' => [['question_text' => 'x', 'correct_option' => 'A', 'points' => 1]],
            ])
            ->assertForbidden();

        $this->actingAs($outsider)->post('/assessments/'.$assessment->id.'/omr/generate')->assertForbidden();
        $this->actingAs($outsider)->get('/assessments/'.$assessment->id.'/omr/sheets.pdf')->assertForbidden();
        $this->actingAs($outsider)->post('/assessments/'.$assessment->id.'/omr/apply')->assertForbidden();
        $this->actingAs($outsider)
            ->post('/assessments/'.$assessment->id.'/omr/scans', [
                'file' => UploadedFile::fake()->createWithContent('scan.png', SyntheticSheet::png('00001', [], 4, 4)),
            ])
            ->assertForbidden();

        $this->actingAs($outsider)->get("/omr-sheets/{$sheet->id}/image")->assertForbidden();
        $this->actingAs($outsider)
            ->put("/omr-sheets/{$sheet->id}", ['student_id' => null, 'answers' => []])
            ->assertForbidden();
        $this->actingAs($outsider)->delete("/omr-sheets/{$sheet->id}")->assertForbidden();
    }

    public function test_generate_sheets_assigns_unique_codes_and_is_idempotent(): void
    {
        $fixture = $this->fixture();
        $assessment = $fixture['assessment'];

        $this->saveQuestions($fixture['admin'], $assessment, 5);
        $this->generate($fixture['admin'], $assessment);

        $this->assertDatabaseCount('omr_sheets', 2);

        $sheets = OmrSheet::orderBy('sheet_code')->get();
        $this->assertSame(['00001', '00002'], $sheets->pluck('sheet_code')->all());
        $this->assertEqualsCanonicalizing(
            [$fixture['students'][0]->id, $fixture['students'][1]->id],
            $sheets->pluck('student_id')->all()
        );
        $this->assertSame('pending', $sheets[0]->status);

        $this->generate($fixture['admin'], $assessment);

        $this->assertDatabaseCount('omr_sheets', 2);
    }

    public function test_generate_without_questions_reports_an_error(): void
    {
        $fixture = $this->fixture();
        $assessment = $fixture['assessment'];

        $this->actingAs($fixture['admin'])
            ->from('/assessments/'.$assessment->id)
            ->post('/assessments/'.$assessment->id.'/omr/generate')
            ->assertRedirect('/assessments/'.$assessment->id)
            ->assertSessionHas('error', 'Add questions and the answer key before generating sheets.');

        $this->assertDatabaseCount('omr_sheets', 0);
    }

    public function test_sheet_pdf_is_generated_for_each_student(): void
    {
        $fixture = $this->fixture();
        $assessment = $fixture['assessment'];

        $this->saveQuestions($fixture['admin'], $assessment, 10);

        $response = $this->actingAs($fixture['admin'])->get('/assessments/'.$assessment->id.'/omr/sheets.pdf');

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
        $this->assertDatabaseCount('omr_sheets', 2);
    }

    public function test_upload_scan_matches_student_by_code_and_scores(): void
    {
        Storage::fake('local');
        $fixture = $this->fixture();
        $assessment = $fixture['assessment'];

        $this->saveQuestions($fixture['admin'], $assessment, 20);
        $this->generate($fixture['admin'], $assessment);

        $answers = $this->key(20);
        $answers[5] = 'D';
        $answers[10] = null;

        $this->upload($fixture['admin'], $assessment, SyntheticSheet::png('00001', $answers))
            ->assertRedirect('/assessments/'.$assessment->id)
            ->assertSessionHas('success', 'Scan processed.');

        $sheet = OmrSheet::where('sheet_code', '00001')->firstOrFail();

        $this->assertSame($fixture['students'][0]->id, $sheet->student_id);
        $this->assertSame('processed', $sheet->status);
        $this->assertSame(18.0, $sheet->score);
        $this->assertSame('D', $sheet->answers[5]);
        $this->assertNull($sheet->answers[10]);
        $this->assertSame([], $sheet->raw['flags']);
        $this->assertGreaterThan(0.8, $sheet->confidence);
        $this->assertNotNull($sheet->processed_at);
        Storage::disk('local')->assertExists($sheet->image_path);

        $image = $this->actingAs($fixture['admin'])->get("/omr-sheets/{$sheet->id}/image");
        $image->assertOk();
        $this->assertStringContainsString('image/png', $image->headers->get('content-type'));
    }

    public function test_double_marked_answer_flags_the_sheet_for_review(): void
    {
        Storage::fake('local');
        $fixture = $this->fixture();
        $assessment = $fixture['assessment'];

        $this->saveQuestions($fixture['admin'], $assessment, 10);
        $this->generate($fixture['admin'], $assessment);

        $answers = $this->key(10);
        $answers[3] = [$answers[3], $answers[3] === 'C' ? 'D' : 'C'];

        $this->upload($fixture['admin'], $assessment, SyntheticSheet::png('00002', $answers, 10))
            ->assertRedirect('/assessments/'.$assessment->id)
            ->assertSessionHas('success', 'Scan needs review.');

        $sheet = OmrSheet::where('sheet_code', '00002')->firstOrFail();

        $this->assertSame('needs_review', $sheet->status);
        $this->assertSame('multiple', $sheet->raw['flags']['3'] ?? null);
        $this->assertNotNull($sheet->answers[3]);

        $this->actingAs($fixture['admin'])
            ->from('/assessments/'.$assessment->id)
            ->post('/assessments/'.$assessment->id.'/omr/apply')
            ->assertRedirect('/assessments/'.$assessment->id)
            ->assertSessionHas('success', 'No reviewed sheets to apply.');

        $this->assertDatabaseCount('grades', 0);
    }

    public function test_apply_copies_scores_to_grades_and_review_controls_it(): void
    {
        Storage::fake('local');
        $fixture = $this->fixture();
        $assessment = $fixture['assessment'];

        $this->saveQuestions($fixture['admin'], $assessment, 20);
        $this->generate($fixture['admin'], $assessment);

        $key = $this->key(20);

        $firstAnswers = $key;
        $firstAnswers[5] = 'D';
        $firstAnswers[10] = null;
        $this->upload($fixture['admin'], $assessment, SyntheticSheet::png('00001', $firstAnswers))
            ->assertSessionHas('success', 'Scan processed.');

        $secondAnswers = $key;
        $secondAnswers[2] = [$key[2], 'D'];
        $this->upload($fixture['admin'], $assessment, SyntheticSheet::png('00002', $secondAnswers))
            ->assertSessionHas('success', 'Scan needs review.');

        $firstSheet = OmrSheet::where('sheet_code', '00001')->firstOrFail();
        $secondSheet = OmrSheet::where('sheet_code', '00002')->firstOrFail();
        $this->assertSame('needs_review', $secondSheet->status);

        $this->actingAs($fixture['admin'])
            ->from('/assessments/'.$assessment->id)
            ->post('/assessments/'.$assessment->id.'/omr/apply')
            ->assertRedirect('/assessments/'.$assessment->id)
            ->assertSessionHas('success', 'OMR scores applied to grades.');

        $this->assertDatabaseCount('grades', 1);
        $this->assertDatabaseHas('grades', [
            'assessment_id' => $assessment->id,
            'student_id' => $fixture['students'][0]->id,
            'omr_sheet_id' => $firstSheet->id,
            'score' => 18,
        ]);

        $this->actingAs($fixture['admin'])
            ->from('/assessments/'.$assessment->id)
            ->put("/omr-sheets/{$secondSheet->id}", [
                'student_id' => $fixture['students'][1]->id,
                'answers' => $key,
            ])
            ->assertRedirect('/assessments/'.$assessment->id)
            ->assertSessionHas('success', 'Review saved.');

        $secondSheet->refresh();
        $this->assertSame('reviewed', $secondSheet->status);
        $this->assertSame(20.0, $secondSheet->score);

        $this->actingAs($fixture['admin'])
            ->from('/assessments/'.$assessment->id)
            ->post('/assessments/'.$assessment->id.'/omr/apply')
            ->assertRedirect('/assessments/'.$assessment->id);

        $this->assertDatabaseCount('grades', 2);
        $this->assertDatabaseHas('grades', [
            'student_id' => $fixture['students'][1]->id,
            'omr_sheet_id' => $secondSheet->id,
            'score' => 20,
        ]);
    }

    public function test_unknown_code_creates_a_review_entry_that_can_be_assigned(): void
    {
        Storage::fake('local');
        $fixture = $this->fixture();
        $assessment = $fixture['assessment'];

        $this->saveQuestions($fixture['admin'], $assessment, 5);
        $key = $this->key(5);

        $this->upload($fixture['admin'], $assessment, SyntheticSheet::png('00077', $key, 5))
            ->assertRedirect('/assessments/'.$assessment->id)
            ->assertSessionHas('success', 'Scan needs review.');

        $sheet = OmrSheet::where('sheet_code', '00077')->firstOrFail();

        $this->assertNull($sheet->student_id);
        $this->assertSame('needs_review', $sheet->status);

        $this->actingAs($fixture['admin'])
            ->from('/assessments/'.$assessment->id)
            ->put("/omr-sheets/{$sheet->id}", [
                'student_id' => $fixture['students'][1]->id,
                'answers' => $key,
            ])
            ->assertRedirect('/assessments/'.$assessment->id)
            ->assertSessionHasNoErrors();

        $sheet->refresh();
        $this->assertSame($fixture['students'][1]->id, $sheet->student_id);
        $this->assertSame('reviewed', $sheet->status);
        $this->assertSame(5.0, $sheet->score);

        $other = OmrSheet::create([
            'assessment_id' => $assessment->id,
            'sheet_code' => '00088',
            'status' => 'needs_review',
        ]);

        $this->actingAs($fixture['admin'])
            ->from('/assessments/'.$assessment->id)
            ->put("/omr-sheets/{$other->id}", [
                'student_id' => $fixture['students'][1]->id,
                'answers' => $key,
            ])
            ->assertRedirect('/assessments/'.$assessment->id)
            ->assertSessionHasErrors('student_id');

        $this->assertSame('needs_review', $other->refresh()->status);
    }

    public function test_review_ignores_answers_outside_the_enabled_options(): void
    {
        $fixture = $this->fixture();
        $assessment = $fixture['assessment'];

        $this->saveQuestions($fixture['admin'], $assessment, 2, 3);

        $sheet = OmrSheet::create([
            'assessment_id' => $assessment->id,
            'student_id' => $fixture['students'][0]->id,
            'sheet_code' => '00001',
            'status' => 'needs_review',
        ]);

        $this->actingAs($fixture['admin'])
            ->from('/assessments/'.$assessment->id)
            ->put("/omr-sheets/{$sheet->id}", [
                'student_id' => $fixture['students'][0]->id,
                'answers' => [1 => 'E', 2 => 'B'],
            ])
            ->assertRedirect('/assessments/'.$assessment->id)
            ->assertSessionHasNoErrors();

        $sheet->refresh();
        $this->assertNull($sheet->answers[1]);
        $this->assertSame('B', $sheet->answers[2]);
        $this->assertSame(1.0, $sheet->score);
    }

    public function test_changing_the_answer_key_rescores_saved_sheets(): void
    {
        Storage::fake('local');
        $fixture = $this->fixture();
        $assessment = $fixture['assessment'];

        $this->saveQuestions($fixture['admin'], $assessment, 4);
        $this->generate($fixture['admin'], $assessment);

        $this->upload($fixture['admin'], $assessment, SyntheticSheet::png('00001', $this->key(4), 4))
            ->assertSessionHas('success', 'Scan processed.');

        $sheet = OmrSheet::where('sheet_code', '00001')->firstOrFail();
        $this->assertSame(4.0, $sheet->score);

        $this->saveQuestions($fixture['admin'], $assessment, 4, 4, [1 => 'B']);

        $this->assertSame(3.0, $sheet->refresh()->score);
    }

    public function test_uploading_an_unreadable_image_is_rejected(): void
    {
        Storage::fake('local');
        $fixture = $this->fixture();
        $assessment = $fixture['assessment'];

        $this->saveQuestions($fixture['admin'], $assessment, 5);

        $image = imagecreatetruecolor(300, 300);
        $white = imagecolorallocate($image, 255, 255, 255);
        imagefilledrectangle($image, 0, 0, 299, 299, $white);
        ob_start();
        imagepng($image);
        $bytes = (string) ob_get_clean();

        $this->upload($fixture['admin'], $assessment, $bytes)
            ->assertRedirect('/assessments/'.$assessment->id)
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('omr_sheets', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_deleting_a_sheet_removes_the_file_and_grade_link(): void
    {
        Storage::fake('local');
        $fixture = $this->fixture();
        $assessment = $fixture['assessment'];

        $this->saveQuestions($fixture['admin'], $assessment, 4);
        $this->generate($fixture['admin'], $assessment);

        $this->upload($fixture['admin'], $assessment, SyntheticSheet::png('00001', $this->key(4), 4))
            ->assertSessionHas('success', 'Scan processed.');

        $sheet = OmrSheet::where('sheet_code', '00001')->firstOrFail();
        $path = $sheet->image_path;

        $this->actingAs($fixture['admin'])
            ->from('/assessments/'.$assessment->id)
            ->post('/assessments/'.$assessment->id.'/omr/apply')
            ->assertRedirect('/assessments/'.$assessment->id);

        $this->assertDatabaseHas('grades', [
            'student_id' => $fixture['students'][0]->id,
            'omr_sheet_id' => $sheet->id,
        ]);

        $this->actingAs($fixture['admin'])
            ->from('/assessments/'.$assessment->id)
            ->delete("/omr-sheets/{$sheet->id}")
            ->assertRedirect('/assessments/'.$assessment->id)
            ->assertSessionHas('success', 'OMR sheet deleted.');

        $this->assertDatabaseMissing('omr_sheets', ['id' => $sheet->id]);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('grades', [
            'student_id' => $fixture['students'][0]->id,
            'omr_sheet_id' => null,
            'score' => 4,
        ]);
    }

    public function test_show_page_exposes_omr_props(): void
    {
        $fixture = $this->fixture();

        $response = $this->actingAs($fixture['admin'])->get('/assessments/'.$fixture['assessment']->id);

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Assessments/Show', false)
            ->where('omr.enabled', false)
            ->where('omr.option_count', 4)
            ->where('omr.max_questions', 100)
            ->has('omr.questions', 0)
            ->has('omr.sheets', 0));
    }

    /**
     * @return array{admin: User, teacherUser: User, teacher: Teacher, subject: Subject, class: SchoolClass, students: array<int, Student>, assessment: Assessment}
     */
    private function fixture(): array
    {
        $admin = $this->createUser('admin@example.test', 'admin');
        $teacherUser = $this->createUser('teacher@example.test', 'teacher');
        $teacher = $this->createTeacherProfile($teacherUser, 'STAFF-001');
        $subject = Subject::create(['code' => 'ENG', 'name' => 'English']);
        $class = SchoolClass::create([
            'name' => 'Grade 5A',
            'grade_level' => '5',
            'academic_year' => '2026-2027',
        ]);

        $students = [];

        foreach ([['S001', 'Sokha', 'Chan'], ['S002', 'Dara', 'Lim']] as [$studentId, $firstName, $lastName]) {
            $student = Student::create([
                'student_id' => $studentId,
                'first_name_en' => $firstName,
                'last_name_en' => $lastName,
                'first_name_km' => $firstName,
                'last_name_km' => $lastName,
                'gender' => 'male',
                'status' => 'active',
            ]);
            $class->students()->attach($student->id);
            $students[] = $student;
        }

        $assessment = Assessment::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'title' => 'Monthly Test',
            'type' => 'exam',
            'assessment_date' => '2026-12-26',
            'max_score' => 20,
        ]);

        return compact('admin', 'teacherUser', 'teacher', 'subject', 'class', 'students', 'assessment');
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

    /**
     * @param  array<int, string>  $keyOverrides  question number => correct option
     */
    private function saveQuestions(User $actor, Assessment $assessment, int $count = 20, int $optionCount = 4, array $keyOverrides = []): void
    {
        $questions = [];

        for ($number = 1; $number <= $count; $number++) {
            $questions[] = [
                'question_text' => 'Question '.$number,
                'correct_option' => $keyOverrides[$number] ?? Assessment::OPTION_LETTERS[($number - 1) % $optionCount],
                'points' => 1,
            ];
        }

        $this->actingAs($actor)
            ->from('/assessments/'.$assessment->id)
            ->put('/assessments/'.$assessment->id.'/questions', [
                'option_count' => $optionCount,
                'duration_minutes' => 60,
                'instructions' => 'Fill one bubble per question.',
                'questions' => $questions,
            ])
            ->assertRedirect('/assessments/'.$assessment->id)
            ->assertSessionHasNoErrors();
    }

    private function generate(User $actor, Assessment $assessment): void
    {
        $this->actingAs($actor)
            ->from('/assessments/'.$assessment->id)
            ->post('/assessments/'.$assessment->id.'/omr/generate')
            ->assertRedirect('/assessments/'.$assessment->id);
    }

    private function upload(User $actor, Assessment $assessment, string $bytes, string $name = 'scan.png'): TestResponse
    {
        return $this->actingAs($actor)
            ->from('/assessments/'.$assessment->id)
            ->post('/assessments/'.$assessment->id.'/omr/scans', [
                'file' => UploadedFile::fake()->createWithContent($name, $bytes),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private function key(int $count = 20, int $optionCount = 4): array
    {
        $key = [];

        for ($number = 1; $number <= $count; $number++) {
            $key[$number] = Assessment::OPTION_LETTERS[($number - 1) % $optionCount];
        }

        return $key;
    }
}
