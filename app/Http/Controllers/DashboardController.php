<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\Attendance;
use App\Models\ImportHistory;
use App\Models\LessonPlan;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $classIds = SchoolClass::visibleTo($user)->pluck('classes.id');
        $students = Student::visibleTo($user);

        $today = Attendance::whereIn('class_id', $classIds)->where('date', today())->get()->countBy('status');
        $plans = LessonPlan::visibleTo($user);

        $activities = collect()
            ->merge(LessonPlan::visibleTo($user)->latest()->limit(5)->get()->map(fn ($p) => ['type' => 'Lesson plan', 'text' => $p->title, 'at' => $p->created_at]))
            ->merge(Assessment::visibleTo($user)->latest()->limit(5)->get()->map(fn ($a) => ['type' => 'Assessment', 'text' => $a->title, 'at' => $a->created_at]))
            ->when($user->isAdmin(), fn ($c) => $c->merge(ImportHistory::latest()->limit(3)->get()->map(
                fn ($i) => ['type' => 'Import', 'text' => "{$i->filename} ({$i->imported_rows} imported)", 'at' => $i->created_at])))
            ->sortByDesc('at')->take(8)->values()
            ->map(fn ($a) => [...$a, 'at' => $a['at']->diffForHumans()]);

        return Inertia::render('Dashboard/Index', [
            'totals' => [
                'teachers' => $user->isAdmin() ? Teacher::count() : null,
                'students' => (clone $students)->count(),
                'classes' => $classIds->count(),
            ],
            'attendanceToday' => collect(Attendance::STATUSES)->mapWithKeys(fn ($s) => [$s => $today[$s] ?? 0]),
            'upcomingPlans' => (clone $plans)->with('class:id,name', 'subject:id,name')->where('lesson_date', '>=', today())
                ->orderBy('lesson_date')->limit(5)->get(['id', 'title', 'lesson_date', 'class_id', 'subject_id']),
            'activities' => $activities,
            'studentStats' => [
                'gender' => (clone $students)->selectRaw('gender, count(*) as total')->groupBy('gender')->pluck('total', 'gender'),
                'status' => (clone $students)->selectRaw('students.status, count(*) as total')->groupBy('students.status')->pluck('total', 'status'),
                'perClass' => SchoolClass::visibleTo($user)->withCount('students')->orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }
}
