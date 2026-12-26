<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\ExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AttendanceController extends Controller
{
    private const TEACHER_EDIT_DAYS = 7;

    public function index(Request $request)
    {
        $user = $request->user();

        $filters = $request->validate([
            'class_id' => ['nullable', 'integer'],
            'date' => [
                'nullable',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],
        ]);

        $classes = SchoolClass::visibleTo($user)
            ->orderBy('name')
            ->get(['id', 'name']);

        $date = $filters['date'] ?? today()->toDateString();
        $classId = $filters['class_id'] ?? null;

        $students = [];

        if ($classId) {
            $class = $this->authorizedClass($request, $classId);

            $existing = Attendance::where('class_id', $class->id)
                ->whereDate('date', $date)
                ->get()
                ->keyBy('student_id');

            $students = $class->students()
                ->where('students.status', 'active')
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
                ->map(function ($student) use ($existing) {
                    $attendance = $existing->get($student->id);

                    return [
                        'id' => $student->id,
                        'student_id' => $student->student_id,
                        'first_name_en' => $student->first_name_en,
                        'last_name_en' => $student->last_name_en,
                        'first_name_km' => $student->first_name_km,
                        'last_name_km' => $student->last_name_km,
                        'full_name_en' => $this->studentName($student, 'en'),
                        'full_name_km' => $this->studentName($student, 'km'),
                        'status' => $attendance?->status ?? 'present',
                        'note' => $attendance?->note ?? '',
                        'recorded' => $attendance !== null,
                    ];
                });
        }

        return Inertia::render('Attendance/Index', [
            'classes' => $classes,
            'students' => $students,
            'date' => $date,
            'classId' => $classId,
            'canEdit' => $this->canEditDate($user, $date),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'class_id' => [
                'required',
                'integer',
                'exists:classes,id',
            ],
            'date' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],
            'records' => [
                'required',
                'array',
                'min:1',
            ],
            'records.*.student_id' => [
                'required',
                'integer',
                'distinct',
                'exists:students,id',
            ],
            'records.*.status' => [
                'required',
                Rule::in([
                    'present',
                    'absent',
                    'late',
                    'excused',
                ]),
            ],
            'records.*.note' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $class = $this->authorizedClass(
            $request,
            $data['class_id']
        );

        abort_unless(
            $this->canEditDate($request->user(), $data['date']),
            403,
            'This date can no longer be edited by teachers.'
        );

        $enrolled = $class->students()
            ->where('students.status', 'active')
            ->pluck('students.id')
            ->flip();

        foreach ($data['records'] as $index => $record) {
            if (! isset($enrolled[$record['student_id']])) {
                throw ValidationException::withMessages([
                    "records.$index.student_id" => 'Student is not active or enrolled in this class.',
                ]);
            }
        }

        DB::transaction(function () use ($data, $class, $request) {
            foreach ($data['records'] as $record) {
                Attendance::updateOrCreate(
                    [
                        'class_id' => $class->id,
                        'student_id' => $record['student_id'],
                        'date' => $data['date'],
                    ],
                    [
                        'status' => $record['status'],
                        'note' => $record['note'] ?? null,
                        'recorded_by' => $request->user()->id,
                    ]
                );
            }
        });

        return back()->with(
            'success',
            'Attendance saved successfully.'
        );
    }

    public function history(Request $request)
    {
        $user = $request->user();
        $filters = $this->historyFilters($request);

        $records = $this->historyQuery($request, $filters)
            ->paginate(20)
            ->withQueryString();

        $records->getCollection()->transform(
            fn ($attendance) => $this->formatAttendance($attendance)
        );

        return Inertia::render('Attendance/History', [
            'records' => $records,
            'classes' => SchoolClass::visibleTo($user)
                ->orderBy('name')
                ->get(['id', 'name']),
            'filters' => $request->only(
                'class_id',
                'from',
                'to'
            ),
        ]);
    }

    public function export(Request $request)
    {
        $filters = $this->historyFilters($request);

        $format = $request->validate([
            'format' => [
                'nullable',
                Rule::in(['xlsx', 'csv', 'pdf']),
            ],
        ])['format'] ?? 'xlsx';

        $rows = $this->historyQuery($request, $filters)
            ->get()
            ->map(function ($attendance) {
                return [
                    $attendance->date->toDateString(),
                    $attendance->class?->name ?? '',
                    $attendance->student?->student_id ?? '',
                    $this->studentName($attendance->student, 'en'),
                    $this->studentName($attendance->student, 'km'),
                    $attendance->status,
                    $attendance->note ?? '',
                ];
            })
            ->all();

        return ExportService::download(
            $format,
            'attendance',
            'Attendance report',
            [
                'Date',
                'Class',
                'Student ID',
                'Student Name (English)',
                'Student Name (Khmer)',
                'Status',
                'Note',
            ],
            $rows
        );
    }

    private function historyFilters(Request $request): array
    {
        $filters = $request->validate([
            'class_id' => [
                'nullable',
                'integer',
            ],
            'from' => [
                'nullable',
                'date_format:Y-m-d',
            ],
            'to' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:from',
            ],
        ]);

        if (! empty($filters['class_id'])) {
            $this->authorizedClass(
                $request,
                $filters['class_id']
            );
        }

        return $filters;
    }

    private function historyQuery(
        Request $request,
        array $filters
    ) {
        $visible = SchoolClass::visibleTo(
            $request->user()
        )->select('classes.id');

        return Attendance::with([
            'student:id,student_id,first_name_en,last_name_en,first_name_km,last_name_km',
            'class:id,name',
        ])
            ->whereIn('class_id', $visible)
            ->when(
                $filters['class_id'] ?? null,
                fn ($query, $classId) => $query->where('class_id', $classId)
            )
            ->when(
                $filters['from'] ?? null,
                fn ($query, $from) => $query->whereDate('date', '>=', $from)
            )
            ->when(
                $filters['to'] ?? null,
                fn ($query, $to) => $query->whereDate('date', '<=', $to)
            )
            ->orderByDesc('date')
            ->orderBy('class_id')
            ->orderBy('student_id');
    }

    private function formatAttendance(Attendance $attendance): array
    {
        $student = $attendance->student;

        return [
            'id' => $attendance->id,
            'class_id' => $attendance->class_id,
            'student_id' => $attendance->student_id,
            'date' => $attendance->date->toDateString(),
            'status' => $attendance->status,
            'note' => $attendance->note,
            'recorded_by' => $attendance->recorded_by,

            'student' => $student ? [
                'id' => $student->id,
                'student_id' => $student->student_id,
                'first_name_en' => $student->first_name_en,
                'last_name_en' => $student->last_name_en,
                'first_name_km' => $student->first_name_km,
                'last_name_km' => $student->last_name_km,
                'full_name_en' => $this->studentName($student, 'en'),
                'full_name_km' => $this->studentName($student, 'km'),
            ] : null,

            'class' => $attendance->class ? [
                'id' => $attendance->class->id,
                'name' => $attendance->class->name,
            ] : null,
        ];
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

    private function authorizedClass(
        Request $request,
        $id
    ): SchoolClass {
        return SchoolClass::visibleTo(
            $request->user()
        )->findOrFail($id);
    }

    private function canEditDate(
        $user,
        string $date
    ): bool {
        $attendanceDate = Carbon::parse($date)->startOfDay();

        if ($attendanceDate->isFuture()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $attendanceDate->gte(
            today()->subDays(self::TEACHER_EDIT_DAYS)
        );
    }
}
