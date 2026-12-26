<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $classes = SchoolClass::visibleTo($user)
            ->orderBy('name')
            ->get(['id', 'name']);

        $summary = $classes->map(function ($class) {
            $attendance = Attendance::where(
                'class_id',
                $class->id
            )
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status');

            $total = $attendance->sum();

            $present = (int) ($attendance['present'] ?? 0);
            $late = (int) ($attendance['late'] ?? 0);

            $averageGrade = Grade::whereNotNull('score')
                ->whereHas(
                    'assessment',
                    fn ($query) => $query->where(
                        'class_id',
                        $class->id
                    )
                )
                ->with('assessment:id,max_score')
                ->get()
                ->avg(function ($grade) {
                    $maxScore = $grade->assessment?->max_score;

                    if (! $maxScore || $maxScore <= 0) {
                        return null;
                    }

                    return $grade->score / $maxScore * 100;
                });

            return [
                'id' => $class->id,
                'name' => $class->name,

                'attendanceRate' => $total
                    ? round(
                        ($present + $late) / $total * 100,
                        1
                    )
                    : null,

                'averageGrade' => $averageGrade === null
                    ? null
                    : round($averageGrade, 1),
            ];
        });

        return Inertia::render('Reports/Index', [
            'classes' => $classes,
            'summary' => $summary,
        ]);
    }

    public function export(Request $request, string $type)
    {
        $data = $request->validate([
            'class_id' => [
                'nullable',
                'integer',
            ],
            'format' => [
                'nullable',
                Rule::in(['xlsx', 'csv', 'pdf']),
            ],
        ]);

        $classIds = SchoolClass::visibleTo($request->user())
            ->when(
                $data['class_id'] ?? null,
                fn ($query, $classId) => $query->where('classes.id', $classId)
            )
            ->pluck('classes.id');

        $format = $data['format'] ?? 'xlsx';

        return match ($type) {
            'grades' => $this->grades($classIds, $format),
            'progress' => $this->progress($classIds, $format),
            default => abort(404),
        };
    }

    private function grades($classIds, string $format)
    {
        $rows = Grade::whereHas(
            'assessment',
            fn ($query) => $query->whereIn(
                'class_id',
                $classIds
            )
        )
            ->with([
                'student:id,student_id,first_name_en,last_name_en,first_name_km,last_name_km',
                'assessment.class:id,name',
                'assessment.subject:id,name',
            ])
            ->get()
            ->map(function ($grade) {
                $student = $grade->student;
                $assessment = $grade->assessment;

                return [
                    $assessment?->class?->name ?? '',
                    $assessment?->subject?->name ?? '',
                    $assessment?->title ?? '',
                    $assessment?->assessment_date
                        ?->toDateString() ?? '',

                    $student?->student_id ?? '',

                    $this->studentName($student, 'en'),
                    $this->studentName($student, 'km'),

                    $grade->score,
                    $assessment?->max_score ?? '',
                    $grade->feedback ?? '',
                ];
            })
            ->all();

        return ExportService::download(
            $format,
            'grades',
            'Grade report',
            [
                'Class',
                'Subject',
                'Assessment',
                'Date',
                'Student ID',
                'Student Name (English)',
                'Student Name (Khmer)',
                'Score',
                'Max',
                'Feedback',
            ],
            $rows
        );
    }

    private function progress($classIds, string $format)
    {
        $rows = [];

        $classes = SchoolClass::whereIn('id', $classIds)
            ->with([
                'students' => function ($query) {
                    $query->orderBy('students.last_name_km')
                        ->orderBy('students.first_name_km');
                },
            ])
            ->orderBy('name')
            ->get();

        foreach ($classes as $class) {
            foreach ($class->students as $student) {
                $attendance = Attendance::where(
                    'class_id',
                    $class->id
                )
                    ->where('student_id', $student->id)
                    ->select(
                        'status',
                        DB::raw('COUNT(*) as total')
                    )
                    ->groupBy('status')
                    ->pluck('total', 'status');

                $days = $attendance->sum();

                $present = (int) (
                    $attendance['present'] ?? 0
                );

                $absent = (int) (
                    $attendance['absent'] ?? 0
                );

                $late = (int) (
                    $attendance['late'] ?? 0
                );

                $excused = (int) (
                    $attendance['excused'] ?? 0
                );

                $averageGrade = Grade::where(
                    'student_id',
                    $student->id
                )
                    ->whereNotNull('score')
                    ->whereHas(
                        'assessment',
                        fn ($query) => $query->where(
                            'class_id',
                            $class->id
                        )
                    )
                    ->with('assessment:id,max_score')
                    ->get()
                    ->avg(function ($grade) {
                        $maxScore = $grade->assessment?->max_score;

                        if (! $maxScore || $maxScore <= 0) {
                            return null;
                        }

                        return $grade->score / $maxScore * 100;
                    });

                $attendanceRate = $days
                    ? round(
                        ($present + $late) / $days * 100,
                        1
                    )
                    : '';

                $rows[] = [
                    $class->name,
                    $student->student_id,

                    $this->studentName($student, 'en'),
                    $this->studentName($student, 'km'),

                    $averageGrade === null
                        ? ''
                        : round($averageGrade, 1),

                    $present,
                    $absent,
                    $late,
                    $excused,
                    $attendanceRate,
                ];
            }
        }

        return ExportService::download(
            $format,
            'student-progress',
            'Student progress report',
            [
                'Class',
                'Student ID',
                'Student Name (English)',
                'Student Name (Khmer)',
                'Average %',
                'Present',
                'Absent',
                'Late',
                'Excused',
                'Attendance %',
            ],
            $rows
        );
    }

    private function studentName(
        ?Student $student,
        string $locale = 'km'
    ): string {
        if (! $student) {
            return '';
        }

        if ($locale === 'en') {
            return trim(implode(' ', array_filter([
                $student->last_name_en,
                $student->first_name_en,
            ], fn ($value) => filled($value))));
        }

        return trim(implode(' ', array_filter([
            $student->last_name_km,
            $student->first_name_km,
        ], fn ($value) => filled($value))));
    }
}
