<?php

namespace App\Http\Controllers;

use App\Models\LessonPlan;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Subject;
use App\Support\Html;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class LessonPlanController extends Controller
{
    private const RICH_FIELDS = [
        'content_outline',
        'objective_knowledge',
        'objective_skills',
        'objective_attitude',
        'teaching_methods',
        'materials',
    ];

    private const STEP_RICH_FIELDS = [
        'teacher_activity',
        'content',
        'student_activity',
    ];

    public function index(Request $request)
    {
        $plans = LessonPlan::visibleTo($request->user())
            ->with(
                'class:id,name',
                'subject:id,name',
                'teacher.user:id,name'
            )
            ->when(
                $request->q,
                fn ($q, $t) => $q->whereLike('title', "%{$t}%")
            )
            ->when(
                $request->class_id,
                fn ($q, $c) => $q->where('class_id', $c)
            )
            ->orderByDesc('lesson_date')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('LessonPlans/Index', [
            'plans' => $plans,

            'filters' => $request->only(
                'q',
                'class_id'
            ),

            'classes' => SchoolClass::visibleTo($request->user())
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function create(Request $request)
    {
        return Inertia::render(
            'LessonPlans/Form',
            $this->formData($request, null)
        );
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $plan = LessonPlan::create([
            ...$data,
            'teacher_id' => $this->teacherId(
                $request,
                $data
            ),
        ]);

        return redirect("/lesson-plans/{$plan->id}")
            ->with('success', 'Lesson plan saved.');
    }

    public function show(
        Request $request,
        LessonPlan $lessonPlan
    ) {
        Gate::authorize('manage', $lessonPlan);

        return Inertia::render('LessonPlans/Show', [
            'plan' => $lessonPlan->load(
                'class:id,name',
                'subject:id,name',
                'teacher.user:id,name'
            ),
        ]);
    }

    public function edit(
        Request $request,
        LessonPlan $lessonPlan
    ) {
        Gate::authorize('manage', $lessonPlan);

        return Inertia::render(
            'LessonPlans/Form',
            $this->formData($request, $lessonPlan)
        );
    }

    public function update(
        Request $request,
        LessonPlan $lessonPlan
    ) {
        Gate::authorize('manage', $lessonPlan);

        $data = $this->validated($request);

        // Preserve the existing teacher if still assigned.
        $assigned = DB::table('teacher_classes')
            ->where('teacher_id', $lessonPlan->teacher_id)
            ->where('class_id', $data['class_id'])
            ->where('subject_id', $data['subject_id'])
            ->exists();

        if (! $assigned) {
            $data['teacher_id'] = $this->teacherId(
                $request,
                $data
            );
        }

        $lessonPlan->update($data);

        return redirect("/lesson-plans/{$lessonPlan->id}")
            ->with('success', 'Lesson plan updated.');
    }

    public function destroy(LessonPlan $lessonPlan)
    {
        Gate::authorize('manage', $lessonPlan);

        $lessonPlan->delete();

        return redirect('/lesson-plans')
            ->with('success', 'Lesson plan deleted.');
    }

    public function duplicate(LessonPlan $lessonPlan)
    {
        Gate::authorize('manage', $lessonPlan);

        $copy = $lessonPlan->replicate();

        $copy->title = $lessonPlan->title.' (copy)';
        $copy->lesson_date = today();

        $copy->save();

        return redirect("/lesson-plans/{$copy->id}/edit")
            ->with(
                'success',
                'Lesson plan duplicated. Update the date and details.'
            );
    }

    /**
     * Download lesson plan using DomPDF.
     */
    public function pdf(LessonPlan $lessonPlan)
    {
        Gate::authorize('manage', $lessonPlan);

        $plan = $lessonPlan->load(
            'class',
            'subject',
            'teacher.user'
        );

        return Pdf::loadView(
            'pdf.lesson-plan',
            compact('plan')
        )
            ->setPaper('a4', 'landscape')
            ->download("lesson-plan-{$plan->id}.pdf");
    }

    /**
     * Browser print page with Khmer font support.
     */
    public function print(LessonPlan $lessonPlan)
    {
        Gate::authorize('manage', $lessonPlan);

        $plan = $lessonPlan->load(
            'class',
            'subject',
            'teacher.user'
        );

        return view(
            'print.lesson-plan',
            compact('plan')
        );
    }

    /**
     * Prepare create and edit form data.
     */
    private function formData(
        Request $request,
        ?LessonPlan $plan
    ): array {
        $user = $request->user();

        $pairs = DB::table('teacher_classes')
            ->when(
                ! $user->isAdmin(),
                fn ($query) => $query->where(
                    'teacher_id',
                    $user->teacher?->id
                )
            )
            ->get([
                'class_id',
                'subject_id',
                'teacher_id',
            ]);

        return [
            'plan' => $plan,

            'classes' => SchoolClass::visibleTo($user)
                ->orderBy('name')
                ->get(['id', 'name']),

            'subjects' => Subject::orderBy('name')
                ->get(['id', 'name']),

            'pairs' => $pairs,

            'schoolName' => Setting::schoolName(),
        ];
    }

    /**
     * Validate lesson plan data.
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            // General information
            'class_id' => 'required|exists:classes,id',
            'subject_id' => 'required|exists:subjects,id',

            'school_name' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'chapter_title' => 'nullable|string|max:255',
            'lesson_date' => 'required|date',

            // Duration
            'presentation_minutes' => 'required|integer|min:0|max:480',

            'practice_minutes' => 'required|integer|min:0|max:480',

            // Rich-text fields
            'content_outline' => 'nullable|string',
            'objective_knowledge' => 'nullable|string',
            'objective_skills' => 'nullable|string',
            'objective_attitude' => 'nullable|string',
            'teaching_methods' => 'nullable|string',
            'materials' => 'nullable|string',

            // Lesson procedure
            'steps' => 'nullable|array|max:20',

            'steps.*' => 'required|array',

            'steps.*.heading' => 'nullable|string|max:255',

            'steps.*.minutes' => 'nullable|integer|min:0|max:480',

            'steps.*.teacher_activity' => 'nullable|string',

            'steps.*.content' => 'nullable|string',

            'steps.*.student_activity' => 'nullable|string',

            'steps.*.highlight' => 'nullable|boolean',

            // Dynamic lesson sections
            'steps.*.content_sections' => 'nullable|array|max:30',

            'steps.*.content_sections.*' => 'required|array',

            'steps.*.content_sections.*.title' => 'required|string|max:255',

            'steps.*.content_sections.*.content' => 'nullable|string',
        ]);

        $user = $request->user();

        // Check class access.
        abort_unless(
            SchoolClass::visibleTo($user)
                ->whereKey($data['class_id'])
                ->exists(),
            403
        );

        // Check teacher profile.
        if (! $user->isAdmin() && ! $user->teacher?->id) {
            abort(403, 'Teacher profile not found.');
        }

        // Check assigned class and subject.
        $assigned = DB::table('teacher_classes')
            ->where('class_id', $data['class_id'])
            ->where('subject_id', $data['subject_id'])
            ->when(
                ! $user->isAdmin(),
                fn ($query) => $query->where(
                    'teacher_id',
                    $user->teacher?->id
                )
            )
            ->exists();

        if (! $assigned) {
            throw ValidationException::withMessages([
                'subject_id' => 'The selected class and subject are not assigned.',
            ]);
        }

        // Sanitize rich-text fields.
        foreach (self::RICH_FIELDS as $field) {
            $data[$field] = Html::clean(
                $data[$field] ?? null
            );
        }

        // Normalize and sanitize lesson steps.
        $data['steps'] = array_map(
            fn (array $step) => $this->cleanStep($step),
            array_values($data['steps'] ?? [])
        );

        // Calculate lesson duration.
        $data['duration_minutes'] =
            (int) $data['presentation_minutes']
            + (int) $data['practice_minutes'];

        return $data;
    }

    /**
     * Clean one lesson procedure step.
     */
    private function cleanStep(array $step): array
    {
        foreach (self::STEP_RICH_FIELDS as $field) {
            $step[$field] = Html::clean(
                $step[$field] ?? null
            );
        }

        return [
            'heading' => trim($step['heading'] ?? ''),

            'minutes' => (int) (
                $step['minutes'] ?? 0
            ),

            'highlight' => (bool) (
                $step['highlight'] ?? false
            ),

            'teacher_activity' => $step['teacher_activity'],

            'content' => $step['content'],

            'student_activity' => $step['student_activity'],

            'content_sections' => array_map(
                fn (array $section) => [
                    'title' => trim($section['title']),

                    'content' => Html::clean(
                        $section['content'] ?? null
                    ),
                ],
                array_values(
                    $step['content_sections'] ?? []
                )
            ),
        ];
    }

    /**
     * Resolve the teacher responsible for the lesson plan.
     */
    private function teacherId(
        Request $request,
        array $data
    ): int {
        $user = $request->user();

        if (! $user->isAdmin()) {
            $teacherId = $user->teacher?->id;

            abort_unless(
                $teacherId,
                422,
                'Teacher profile not found.'
            );

            return (int) $teacherId;
        }

        $teacherId = DB::table('teacher_classes')
            ->where('class_id', $data['class_id'])
            ->where('subject_id', $data['subject_id'])
            ->orderBy('teacher_id')
            ->value('teacher_id');

        if (! $teacherId) {
            throw ValidationException::withMessages([
                'subject_id' => 'Assign a teacher to this class and subject first.',
            ]);
        }

        return (int) $teacherId;
    }
}
