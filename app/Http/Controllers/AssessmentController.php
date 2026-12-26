<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\ExamQuestion;
use App\Models\Grade;
use App\Models\OmrSheet;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\Omr\OmrLayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class AssessmentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $assessments = Assessment::visibleTo($user)
            ->with('class:id,name', 'subject:id,name')
            ->withCount('grades')
            ->when($request->class_id, fn ($q, $c) => $q->where('class_id', $c))
            ->orderByDesc('assessment_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Assessments/Index', [
            'assessments' => $assessments,
            'filters' => $request->only('class_id'),
            'classes' => SchoolClass::visibleTo($user)
                ->orderBy('name')
                ->get(['id', 'name']),
            'subjects' => Subject::orderBy('name')->get(['id', 'name']),
            'pairs' => ($user->isAdmin()
                ? DB::table('teacher_classes')
                : DB::table('teacher_classes')
                    ->where('teacher_id', $user->teacher?->id))
                ->get(['class_id', 'subject_id']),
            'types' => Assessment::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'title' => 'required|string|max:255',
            'type' => 'required|in:'.implode(',', Assessment::TYPES),
            'assessment_date' => 'required|date',
            'max_score' => 'required|numeric|min:1|max:1000',
        ]);

        $user = $request->user();

        $teacherId = DB::table('teacher_classes')
            ->where('class_id', $data['class_id'])
            ->where('subject_id', $data['subject_id'])
            ->when(
                $user->isTeacher(),
                fn ($q) => $q->where('teacher_id', $user->teacher?->id)
            )
            ->value('teacher_id');

        abort_unless(
            $teacherId,
            403,
            'You are not assigned to this class and subject.'
        );

        $assessment = Assessment::create([
            ...$data,
            'teacher_id' => $teacherId,
        ]);

        return redirect("/assessments/{$assessment->id}")
            ->with('success', 'Assessment created. Enter scores below.');
    }

    public function show(Request $request, Assessment $assessment)
    {
        $this->authorizeAssessment($request, $assessment);

        $assessment->load('class:id,name', 'subject:id,name', 'questions');

        $grades = $assessment->grades()
            ->get()
            ->keyBy('student_id');

        $students = $assessment->class->students()
            ->orderBy('students.last_name_km')
            ->orderBy('students.first_name_km')
            ->get([
                'students.id',
                'students.student_id',
                'students.first_name_en',
                'students.last_name_en',
                'students.first_name_km',
                'students.last_name_km',
            ])
            ->map(fn ($student) => [
                ...$student->only(
                    'id',
                    'student_id',
                    'first_name_en',
                    'last_name_en',
                    'first_name_km',
                    'last_name_km'
                ),
                'full_name' => $student->full_name,
                'score' => $grades[$student->id]->score ?? null,
                'feedback' => $grades[$student->id]->feedback ?? '',
            ]);

        $scored = $students->whereNotNull('score');

        $sheets = $assessment->omrSheets()
            ->with('student')
            ->orderBy('sheet_code')
            ->get();

        $omr = [
            'enabled' => (bool) $assessment->omr_enabled,
            'option_count' => (int) ($assessment->option_count ?: 4),
            'duration_minutes' => $assessment->duration_minutes,
            'instructions' => $assessment->instructions ?? '',
            'max_questions' => OmrLayout::MAX_QUESTIONS,
            'total_points' => round((float) $assessment->questions->sum('points'), 2),
            'questions' => $assessment->questions->map(fn (ExamQuestion $question): array => [
                'number' => $question->number,
                'question_text' => $question->question_text ?? '',
                'correct_option' => $question->correct_option,
                'points' => (float) $question->points,
            ])->values()->all(),
            'sheets' => $sheets->map(fn (OmrSheet $sheet): array => [
                'id' => $sheet->id,
                'student' => $sheet->student ? [
                    'id' => $sheet->student->id,
                    'student_id' => $sheet->student->student_id,
                    'full_name' => $sheet->student->full_name,
                ] : null,
                'sheet_code' => $sheet->sheet_code,
                'status' => $sheet->status,
                'score' => $sheet->score,
                'confidence' => $sheet->confidence,
                'answers' => $sheet->answers ?? [],
                'flags' => $sheet->raw['flags'] ?? [],
                'has_image' => $sheet->image_path !== null,
                'processed_at' => $sheet->processed_at?->toDateTimeString(),
            ])->values()->all(),
            'pdf_url' => "/assessments/{$assessment->id}/omr/sheets.pdf",
        ];

        return Inertia::render('Assessments/Show', [
            'assessment' => $assessment,
            'students' => $students,
            'stats' => [
                'count' => $scored->count(),
                'average' => $scored->isEmpty()
                    ? null
                    : round($scored->avg('score'), 2),
                'highest' => $scored->max('score'),
                'lowest' => $scored->min('score'),
            ],
            'omr' => $omr,
        ]);
    }

    public function update(Request $request, Assessment $assessment)
    {
        $this->authorizeAssessment($request, $assessment);

        $assessment->update($request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:'.implode(',', Assessment::TYPES),
            'assessment_date' => 'required|date',
            'max_score' => 'required|numeric|min:1|max:1000',
        ]));

        return back()->with('success', 'Assessment updated.');
    }

    public function saveGrades(Request $request, Assessment $assessment)
    {
        $this->authorizeAssessment($request, $assessment);

        $data = $request->validate([
            'grades' => 'required|array',
            'grades.*.student_id' => 'required|exists:students,id',
            'grades.*.score' => "nullable|numeric|min:0|max:{$assessment->max_score}",
            'grades.*.feedback' => 'nullable|string|max:1000',
        ]);

        $enrolled = $assessment->class->students()
            ->pluck('students.id')
            ->flip();

        DB::transaction(function () use ($data, $assessment, $enrolled) {
            foreach ($data['grades'] as $grade) {
                if (isset($enrolled[$grade['student_id']])) {
                    Grade::updateOrCreate(
                        [
                            'assessment_id' => $assessment->id,
                            'student_id' => $grade['student_id'],
                        ],
                        [
                            'score' => $grade['score'] ?? null,
                            'feedback' => $grade['feedback'] ?? null,
                        ]
                    );
                }
            }
        });

        return back()->with('success', 'Grades saved.');
    }

    public function destroy(Request $request, Assessment $assessment)
    {
        $this->authorizeAssessment($request, $assessment);

        foreach ($assessment->omrSheets()->whereNotNull('image_path')->pluck('image_path') as $path) {
            Storage::disk('local')->delete($path);
        }

        $assessment->delete();

        return redirect('/assessments')
            ->with('success', 'Assessment deleted.');
    }

    private function authorizeAssessment(Request $request, Assessment $assessment): void
    {
        abort_unless(
            Assessment::visibleTo($request->user())
                ->whereKey($assessment->id)
                ->exists(),
            403
        );
    }
}
