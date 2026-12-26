<?php

use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassController;
use App\Http\Controllers\CodeSettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExamQuestionController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\LessonPlanController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\OmrController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SchoolSettingController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\Route;

// Home
Route::redirect('/', '/dashboard');

// Language
Route::post('/locale', [LocaleController::class, 'update']);

// Guest routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login']);
});

// Authenticated routes
Route::middleware(['auth', 'role:admin,teacher'])->group(function () {

    // Logout
    Route::post('/logout', [AuthController::class, 'logout']);

    // Dashboard
    Route::get('/dashboard', DashboardController::class);

    // Profile
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::put('/profile/password', [ProfileController::class, 'password']);
    Route::post('/profile/avatar', [ProfileController::class, 'avatar']);
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar']);

    // Locations
    Route::get('/locations/provinces', [LocationController::class, 'provinces']);
    Route::get('/locations/districts', [LocationController::class, 'districts']);
    Route::get('/locations/communes', [LocationController::class, 'communes']);
    Route::get('/locations/villages', [LocationController::class, 'villages']);

    /*
    |--------------------------------------------------------------------------
    | Students
    |--------------------------------------------------------------------------
    | Admin: Create, Edit, Delete, Import, Export
    | Teacher: View permitted students; edit with permission (Import/Export separately)
    */

    // Student list
    Route::get('/students', [StudentController::class, 'index'])
        ->name('students.index');

    // Import students (admins or teachers with can_import_students)
    Route::get('/students/import', [ImportController::class, 'index']);
    Route::get('/students/import/template', [ImportController::class, 'template']);
    Route::post('/students/import/preview', [ImportController::class, 'preview']);
    Route::post('/students/import/commit', [ImportController::class, 'commit']);

    // Create and delete students are administrator-only; teachers may edit with permission.
    Route::get('/students/create', [StudentController::class, 'create'])
        ->name('students.create');

    Route::get('/students/{student}/edit', [StudentController::class, 'edit'])
        ->whereNumber('student')
        ->name('students.edit');

    Route::post('/students', [StudentController::class, 'store'])
        ->name('students.store');

    Route::put('/students/{student}', [StudentController::class, 'update'])
        ->whereNumber('student')
        ->name('students.update');

    Route::delete('/students/{student}', [StudentController::class, 'destroy'])
        ->whereNumber('student')
        ->name('students.destroy');

    // Export students
    Route::get('/students/export', [StudentController::class, 'export'])
        ->name('students.export');

    // Student details — must come after static student URLs
    Route::get('/students/{student}', [StudentController::class, 'show'])
        ->whereNumber('student')
        ->name('students.show');

    /*
    |--------------------------------------------------------------------------
    | Classes
    |--------------------------------------------------------------------------
    */

    // Manage classes (admins or teachers with can_manage_classes; ownership enforced in controller)
    Route::post('/classes', [ClassController::class, 'store']);
    Route::put('/classes/{class}', [ClassController::class, 'update']);
    Route::delete('/classes/{class}', [ClassController::class, 'destroy']);

    Route::post('/classes/{class}/students', [ClassController::class, 'enroll']);
    Route::delete('/classes/{class}/students/{student}', [ClassController::class, 'unenroll']);

    Route::middleware('role:admin')->group(function () {
        Route::post('/classes/{class}/teachers', [ClassController::class, 'assign']);
        Route::delete('/classes/{class}/teachers/{assignment}', [ClassController::class, 'unassign']);
    });

    Route::get('/classes', [ClassController::class, 'index']);
    Route::get('/classes/{class}', [ClassController::class, 'show']);

    /*
    |--------------------------------------------------------------------------
    | Attendance
    |--------------------------------------------------------------------------
    */

    Route::get('/attendance', [AttendanceController::class, 'index']);
    Route::post('/attendance', [AttendanceController::class, 'store']);
    Route::get('/attendance/history', [AttendanceController::class, 'history']);
    Route::get('/attendance/export', [AttendanceController::class, 'export']);

    /*
    |--------------------------------------------------------------------------
    | Lesson Plans
    |--------------------------------------------------------------------------
    */

    Route::post('/lesson-plans/{lessonPlan}/duplicate', [LessonPlanController::class, 'duplicate']);

    Route::get('/lesson-plans/{lessonPlan}/pdf', [LessonPlanController::class, 'pdf']);

    Route::get('/lesson-plans/{lessonPlan}/print', [LessonPlanController::class, 'print']);

    Route::get('/lesson-plans/create', [LessonPlanController::class, 'create']);

    Route::resource('lesson-plans', LessonPlanController::class)
        ->parameters(['lesson-plans' => 'lessonPlan'])
        ->except('create');

    /*
    |--------------------------------------------------------------------------
    | Assessments and Grades
    |--------------------------------------------------------------------------
    */

    Route::get('/assessments', [AssessmentController::class, 'index']);
    Route::post('/assessments', [AssessmentController::class, 'store']);
    Route::get('/assessments/{assessment}', [AssessmentController::class, 'show']);
    Route::put('/assessments/{assessment}', [AssessmentController::class, 'update']);
    Route::delete('/assessments/{assessment}', [AssessmentController::class, 'destroy']);

    Route::post('/assessments/{assessment}/grades', [AssessmentController::class, 'saveGrades']);

    // OMR: questions and answer key, personalized sheets, scan processing
    Route::put('/assessments/{assessment}/questions', [ExamQuestionController::class, 'sync']);
    Route::post('/assessments/{assessment}/omr/generate', [OmrController::class, 'generate']);
    Route::get('/assessments/{assessment}/omr/sheets.pdf', [OmrController::class, 'pdf']);
    Route::post('/assessments/{assessment}/omr/scans', [OmrController::class, 'upload']);
    Route::post('/assessments/{assessment}/omr/apply', [OmrController::class, 'apply']);

    Route::get('/omr-sheets/{omrSheet}/image', [OmrController::class, 'image']);
    Route::put('/omr-sheets/{omrSheet}', [OmrController::class, 'review']);
    Route::delete('/omr-sheets/{omrSheet}', [OmrController::class, 'destroy']);

    /*
    |--------------------------------------------------------------------------
    | Reports
    |--------------------------------------------------------------------------
    */

    Route::get('/reports', [ReportController::class, 'index']);

    Route::get('/reports/export/{type}', [ReportController::class, 'export']);

    /*
    |--------------------------------------------------------------------------
    | Settings — Administrators Only
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin')
        ->prefix('settings')
        ->group(function () {

            // Teachers
            Route::get('/', [TeacherController::class, 'index']);

            Route::post('/teachers', [TeacherController::class, 'store']);
            Route::put('/teachers/{teacher}', [TeacherController::class, 'update']);
            Route::patch('/teachers/{teacher}/permissions', [TeacherController::class, 'updatePermissions']);
            Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy']);

            // Subjects
            Route::post('/subjects', [SubjectController::class, 'store']);
            Route::put('/subjects/{subject}', [SubjectController::class, 'update']);
            Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy']);

            // Student / Teacher ID format
            Route::get('/codes/{entity}/preview', [CodeSettingController::class, 'preview']);
            Route::put('/codes/{entity}', [CodeSettingController::class, 'update']);
            Route::post('/codes/{entity}/reset', [CodeSettingController::class, 'reset']);

            // School name
            Route::put('/school', [SchoolSettingController::class, 'update']);
            Route::delete('/school', [SchoolSettingController::class, 'destroy']);
        });
});
