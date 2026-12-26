<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ClassController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $classes = SchoolClass::visibleTo($user)
            ->withCount('students')
            ->with('teachers.user:id,name')
            ->when(
                $request->year,
                fn ($q, $year) => $q->where('academic_year', $year)
            )
            ->orderByDesc('academic_year')
            ->orderBy('name')
            ->get()
            ->map(function (SchoolClass $class) use ($user) {
                $class->setAttribute('can_edit', $user->ownsClass($class));

                return $class;
            });

        return Inertia::render('Classes/Index', [
            'classes' => $classes,
            'years' => SchoolClass::visibleTo($user)
                ->distinct()
                ->orderByDesc('academic_year')
                ->pluck('academic_year'),
            'filters' => $request->only('year'),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        abort_unless(
            $user?->canManageClasses(),
            403,
            'You do not have permission to create classes.'
        );

        SchoolClass::create([
            ...$this->rules($request),
            'created_by' => $user->id,
        ]);

        return back()->with('success', 'Class created.');
    }

    public function update(Request $request, SchoolClass $class)
    {
        abort_unless(
            $request->user()?->ownsClass($class),
            403,
            'You can only edit classes you created.'
        );

        $class->update($this->rules($request, $class));

        return back()->with('success', 'Class updated.');
    }

    public function destroy(Request $request, SchoolClass $class)
    {
        abort_unless(
            $request->user()?->ownsClass($class),
            403,
            'You can only delete classes you created.'
        );

        $class->delete();

        return redirect('/classes')
            ->with('success', 'Class deleted.');
    }

    public function show(Request $request, SchoolClass $class)
    {
        abort_unless(
            SchoolClass::visibleTo($request->user())
                ->whereKey($class->id)
                ->exists(),
            403
        );

        $class->load('teachers.user:id,name');

        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $canEdit = $user->ownsClass($class);
        $canEnroll = $isAdmin || $user->canManageClasses();

        $students = $class->students()
            ->orderBy('students.last_name_km')
            ->orderBy('students.first_name_km')
            ->get([
                'students.id',
                'students.student_id',
                'students.first_name_en',
                'students.last_name_en',
                'students.first_name_km',
                'students.last_name_km',
                'students.gender',
                'students.avatar_path',
                'students.status',
            ]);

        $availableStudents = $canEnroll
            ? Student::visibleTo($user)
                ->whereDoesntHave(
                    'classes',
                    fn ($q) => $q->where('classes.id', $class->id)
                )
                ->where('status', 'active')
                ->orderBy('last_name_km')
                ->orderBy('first_name_km')
                ->get([
                    'id',
                    'student_id',
                    'first_name_en',
                    'last_name_en',
                    'first_name_km',
                    'last_name_km',
                ])
            : [];

        $assignments = DB::table('teacher_classes as tc')
            ->join(
                'teachers as t',
                't.id',
                '=',
                'tc.teacher_id'
            )
            ->join(
                'users as u',
                'u.id',
                '=',
                't.user_id'
            )
            ->join(
                'subjects as s',
                's.id',
                '=',
                'tc.subject_id'
            )
            ->where('tc.class_id', $class->id)
            ->get([
                'tc.id',
                'u.name as teacher',
                's.name as subject',
            ]);

        $teachers = $isAdmin
            ? Teacher::with('user:id,name')
                ->get()
                ->map(fn ($teacher) => [
                    'id' => $teacher->id,
                    'name' => $teacher->user?->name,
                ])
                ->values()
            : [];

        $subjects = $isAdmin
            ? Subject::orderBy('name')
                ->get(['id', 'name'])
            : [];

        return Inertia::render('Classes/Show', [
            'class' => $class,
            'students' => $students,
            'assignments' => $assignments,
            'availableStudents' => $availableStudents,
            'teachers' => $teachers,
            'subjects' => $subjects,
            'canEdit' => $canEdit,
            'canEnroll' => $canEnroll,
        ]);
    }

    public function enroll(Request $request, SchoolClass $class)
    {
        $user = $request->user();

        abort_unless(
            $user?->canManageClasses() &&
                SchoolClass::visibleTo($user)->whereKey($class->id)->exists(),
            403,
            'You do not have permission to enroll students in this class.'
        );

        $data = $request->validate([
            'student_ids' => [
                'required',
                'array',
                'min:1',
            ],
            'student_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('students', 'id')
                    ->where('status', 'active'),
            ],
        ]);

        if (! $user->isAdmin()) {
            $visibleCount = Student::visibleTo($user)
                ->whereIn('students.id', $data['student_ids'])
                ->count();

            abort_unless(
                $visibleCount === count($data['student_ids']),
                403,
                'You can only enroll students you created or students in your classes.'
            );
        }

        $class->students()->syncWithoutDetaching(
            $data['student_ids']
        );

        return back()->with(
            'success',
            'Students enrolled.'
        );
    }

    public function unenroll(
        Request $request,
        SchoolClass $class,
        Student $student
    ) {
        $user = $request->user();

        abort_unless(
            $user?->canManageClasses() &&
                SchoolClass::visibleTo($user)->whereKey($class->id)->exists(),
            403,
            'You do not have permission to remove students from this class.'
        );

        $class->students()->detach($student->id);

        return back()->with(
            'success',
            'Student removed from class.'
        );
    }

    public function assign(Request $request, SchoolClass $class)
    {
        $this->ensureAdmin($request);

        $data = $request->validate([
            'teacher_id' => [
                'required',
                'integer',
                'exists:teachers,id',
            ],
            'subject_id' => [
                'required',
                'integer',
                'exists:subjects,id',
            ],
        ]);

        DB::table('teacher_classes')->updateOrInsert(
            [
                'teacher_id' => $data['teacher_id'],
                'class_id' => $class->id,
                'subject_id' => $data['subject_id'],
            ],
            [
                'updated_at' => now(),
            ]
        );

        return back()->with(
            'success',
            'Teacher assigned.'
        );
    }

    public function unassign(
        Request $request,
        SchoolClass $class,
        int $assignment
    ) {
        $this->ensureAdmin($request);

        DB::table('teacher_classes')
            ->where('id', $assignment)
            ->where('class_id', $class->id)
            ->delete();

        return back()->with(
            'success',
            'Assignment removed.'
        );
    }

    private function rules(
        Request $request,
        ?SchoolClass $class = null
    ): array {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('classes', 'name')
                    ->where(
                        'academic_year',
                        $request->input('academic_year')
                    )
                    ->ignore($class?->id),
            ],
            'grade_level' => [
                'required',
                'string',
                'max:20',
            ],
            'academic_year' => [
                'required',
                'regex:/^\d{4}-\d{4}$/',
            ],
            'room' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->isAdmin(),
            403,
            'Only administrators can perform this action.'
        );
    }
}
