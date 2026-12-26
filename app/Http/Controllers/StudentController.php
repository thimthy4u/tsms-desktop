<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentRequest;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\CodeGenerator;
use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $students = Student::visibleTo($user)
            ->with('classes:id,name')
            ->search($request->q)
            ->when(
                $request->class_id,
                fn ($query, $id) => $query->whereHas(
                    'classes',
                    fn ($class) => $class->where('classes.id', $id)
                )
            )
            ->when(
                $request->status,
                fn ($query, $status) => $query->where(
                    'status',
                    $status
                )
            )
            ->orderBy('first_name_km')
            ->orderBy('last_name_km')
            ->paginate(15)
            ->withQueryString();

        $students->getCollection()->transform(function (Student $student) use ($user) {
            $student->setAttribute('can_edit', $user->canEditStudents());
            $student->setAttribute('can_delete', $user->isAdmin());

            return $student;
        });

        return Inertia::render('Students/Index', [
            'students' => $students,
            'classes' => SchoolClass::visibleTo($user)
                ->orderBy('name')
                ->get(['id', 'name']),
            'filters' => $request->only(
                'q',
                'class_id',
                'status'
            ),
        ]);
    }

    public function store(
        StudentRequest $request,
        CodeGenerator $codes
    ) {
        $disk = config('filesystems.avatar_disk', 'public');
        $newAvatarPath = null;

        try {
            if ($request->hasFile('avatar')) {
                $newAvatarPath = $request
                    ->file('avatar')
                    ->store('student-avatars', $disk);
            }

            DB::transaction(function () use ($request, $codes, $newAvatarPath) {
                $data = $request->safe()->except(['class_id', 'avatar', 'remove_avatar']);

                // Generate Student ID when empty.
                if (blank($data['student_id'] ?? null)) {
                    $data['student_id'] = $codes->next('student');
                }

                if ($newAvatarPath) {
                    $data['avatar_path'] = $newAvatarPath;
                }

                $data['created_by'] = $request->user()->id;

                $student = Student::create($data);

                if ($request->filled('class_id')) {
                    $student->classes()->sync([
                        $request->class_id,
                    ]);
                }
            });
        } catch (\Throwable $e) {
            if ($newAvatarPath) {
                try {
                    Storage::disk($disk)->delete($newAvatarPath);
                } catch (\Throwable $cleanupError) {
                    report($cleanupError);
                }
            }

            throw $e;
        }

        return redirect('/students')->with(
            'success',
            'Student created.'
        );
    }

    public function update(
        StudentRequest $request,
        Student $student
    ) {
        $disk = config('filesystems.avatar_disk', 'public');
        $oldAvatarPath = $student->avatar_path;
        $newAvatarPath = null;
        $removeAvatar = $request->boolean('remove_avatar');

        try {
            if ($request->hasFile('avatar')) {
                $newAvatarPath = $request
                    ->file('avatar')
                    ->store('student-avatars', $disk);
            }

            DB::transaction(function () use ($request, $student, $newAvatarPath, $removeAvatar) {
                $data = $request->safe()->except(['class_id', 'avatar', 'remove_avatar']);

                // Preserve Student ID when empty.
                if (blank($data['student_id'] ?? null)) {
                    unset($data['student_id']);
                }

                if ($newAvatarPath) {
                    $data['avatar_path'] = $newAvatarPath;
                } elseif ($removeAvatar) {
                    $data['avatar_path'] = null;
                }

                $student->update($data);

                if ($request->user()->isAdmin()) {
                    $student->classes()->sync(
                        $request->filled('class_id')
                            ? [$request->class_id]
                            : []
                    );
                } else {
                    $visibleClassIds = SchoolClass::visibleTo($request->user())
                        ->pluck('classes.id')
                        ->all();
                    $student->classes()->detach($visibleClassIds);

                    if ($request->filled('class_id')) {
                        $student->classes()->syncWithoutDetaching([$request->class_id]);
                    }
                }
            });
        } catch (\Throwable $e) {
            if ($newAvatarPath) {
                try {
                    Storage::disk($disk)->delete($newAvatarPath);
                } catch (\Throwable $cleanupError) {
                    report($cleanupError);
                }
            }

            throw $e;
        }

        if ($oldAvatarPath && ($newAvatarPath || $removeAvatar) && $oldAvatarPath !== $newAvatarPath) {
            try {
                Storage::disk($disk)->delete($oldAvatarPath);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect('/students')->with(
            'success',
            'Student updated.'
        );
    }

    public function destroy(
        Request $request,
        Student $student
    ) {
        abort_unless(
            $request->user()->isAdmin(),
            403
        );

        $oldAvatarPath = $student->avatar_path;

        $student->delete();

        if ($oldAvatarPath) {
            try {
                Storage::disk(config('filesystems.avatar_disk', 'public'))->delete($oldAvatarPath);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect('/students')->with(
            'success',
            'Student deleted.'
        );
    }

    public function show(
        Request $request,
        Student $student
    ) {
        abort_unless(
            Student::visibleTo($request->user())
                ->whereKey($student->id)
                ->exists(),
            403
        );

        $student->load(
            'classes:id,name,academic_year',
            'province',
            'district',
            'commune',
            'village'
        );

        $classIds = $request->user()->isAdmin()
            ? null
            : SchoolClass::visibleTo($request->user())
                ->pluck('classes.id');

        $attendance = Attendance::where(
            'student_id',
            $student->id
        )
            ->when(
                $classIds,
                fn ($query) => $query->whereIn(
                    'class_id',
                    $classIds
                )
            )
            ->orderByDesc('date')
            ->limit(60)
            ->get([
                'id',
                'date',
                'status',
                'note',
                'class_id',
            ]);

        $grades = Grade::where(
            'student_id',
            $student->id
        )
            ->whereNotNull('score')
            ->with(
                'assessment:id,title,type,max_score,subject_id,class_id,assessment_date',
                'assessment.subject:id,name'
            )
            ->when(
                $classIds,
                fn ($query) => $query->whereHas(
                    'assessment',
                    fn ($assessment) => $assessment->whereIn(
                        'class_id',
                        $classIds
                    )
                )
            )
            ->get();

        $rows = $grades
            ->map(fn ($grade) => [
                'id' => $grade->id,
                'title' => $grade->assessment->title,
                'type' => $grade->assessment->type,
                'subject' => $grade->assessment->subject->name,
                'date' => $grade
                    ->assessment
                    ->assessment_date
                    ->toDateString(),
                'score' => $grade->score,
                'max' => $grade->assessment->max_score,
                'percent' => round(
                    $grade->score
                        / $grade->assessment->max_score
                        * 100,
                    1
                ),
                'feedback' => $grade->feedback,
            ])
            ->sortByDesc('date')
            ->values();

        $counts = $attendance->countBy('status');

        return Inertia::render('Students/Show', [
            'student' => $student,
            'canEdit' => $request->user()->canEditStudent($student),

            'addressText' => $student->addressText(),

            'attendance' => $attendance,

            'attendanceSummary' => collect(
                Attendance::STATUSES
            )->mapWithKeys(
                fn ($status) => [
                    $status => $counts[$status] ?? 0,
                ]
            ),

            'grades' => $rows,

            'average' => $rows->isEmpty()
                ? null
                : round($rows->avg('percent'), 1),

            'bySubject' => $rows
                ->groupBy('subject')
                ->map(
                    fn ($subjectGrades, $name) => [
                        'subject' => $name,
                        'average' => round(
                            $subjectGrades->avg('percent'),
                            1
                        ),
                    ]
                )
                ->values(),
        ]);
    }

    public function export(Request $request)
    {
        abort_unless($request->user()->canExportStudents(), 403);

        $students = Student::visibleTo($request->user())
            ->with(
                'classes:id,name',
                'province',
                'district',
                'commune',
                'village'
            )
            ->search($request->q)
            ->when(
                $request->class_id,
                fn ($query, $id) => $query->whereHas(
                    'classes',
                    fn ($class) => $class->where(
                        'classes.id',
                        $id
                    )
                )
            )
            ->orderBy('first_name_km')
            ->orderBy('last_name_km')
            ->get();

        return ExportService::download(
            $request->get('format', 'xlsx'),
            'students',
            'Student list',
            [
                'Student ID',
                'Full name',
                'Gender',
                'Date of birth',
                'Phone',
                'Guardian',
                'Guardian phone',
                'Class',
                'Province',
                'District',
                'Commune',
                'Village',
                'House / street',
                'Enrolled',
                'Status',
            ],
            $students->map(fn ($student) => [
                $student->student_id,
                $student->full_name,
                $student->gender,
                $student->date_of_birth?->toDateString(),
                $student->phone,
                $student->guardian_name,
                $student->guardian_phone,
                $student->classes
                    ->pluck('name')
                    ->join(', '),
                $student->province?->localName(),
                $student->district?->localName(),
                $student->commune?->localName(),
                $student->village?->localName(),
                $student->address,
                $student->enrollment_date?->toDateString(),
                $student->status,
            ])->all()
        );
    }

    public function create(Request $request)
    {
        $user = $request->user();

        abort_unless($user->isAdmin(), 403);

        return Inertia::render('Students/Create', [
            'classes' => SchoolClass::visibleTo($user)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function edit(Request $request, Student $student)
    {
        $user = $request->user();

        abort_unless($user->canEditStudent($student), 403);

        $student->load([
            'classes',
            'province',
            'district',
            'commune',
            'village',
        ]);

        return Inertia::render('Students/Edit', [
            'student' => $student,

            'classes' => SchoolClass::visibleTo($user)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }
}
