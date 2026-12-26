<?php

namespace App\Http\Controllers;

use App\Models\CodeSequence;
use App\Models\Setting;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\CodeGenerator;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;

class TeacherController extends Controller
{
    /**
     * Settings page: teacher accounts, subjects and ID formats.
     */
    public function index(CodeGenerator $codes)
    {
        return Inertia::render('Settings/Index', [
            'teachers' => Teacher::with('user:id,name,email,is_active,role')
                ->get()
                ->map(fn ($teacher) => [
                    'id' => $teacher->id,
                    'name' => $teacher->user?->name,
                    'email' => $teacher->user?->email,
                    'is_active' => $teacher->user?->is_active,
                    'role' => $teacher->user?->role,
                    'staff_id' => $teacher->staff_id,
                    'phone' => $teacher->phone,
                    'can_import_students' => (bool) $teacher->can_import_students,
                    'can_export_students' => (bool) $teacher->can_export_students,
                    'can_edit_students' => (bool) $teacher->can_edit_students,
                    'can_manage_classes' => (bool) $teacher->can_manage_classes,
                ]),

            'subjects' => Subject::orderBy('name')->get(),

            'school' => [
                'name' => Setting::schoolName(),
                'default' => (string) config('app.school_name'),
                'custom' => Setting::get(Setting::SCHOOL_NAME) !== null,
            ],

            'codes' => CodeSequence::orderBy('entity')
                ->get()
                ->map(fn ($code) => [
                    'entity' => $code->entity,
                    'pattern' => $code->pattern,
                    'padding' => $code->padding,
                    'start_number' => $code->start_number,
                    'reset_period' => $code->reset_period,
                    'last_number' => $code->last_number,
                    'preview' => $codes->preview($code->entity),
                ]),
        ]);
    }

    /**
     * Create a teacher account.
     */
    public function store(Request $request, CodeGenerator $codes)
    {
        $logger = Log::channel('stderr');

        $stage = 'request_received';

        $logger->info('[TEACHER_CREATE] Request received');

        try {
            $stage = 'validation';

            $data = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],

                'staff_id' => [
                    'nullable',
                    'string',
                    'max:30',
                    'unique:teachers,staff_id',
                ],

                'phone' => ['nullable', 'string', 'max:30'],
                'can_import_students' => ['sometimes', 'boolean'],
                'can_export_students' => ['sometimes', 'boolean'],
                'can_edit_students' => ['sometimes', 'boolean'],
                'can_manage_classes' => ['sometimes', 'boolean'],
            ]);

            $logger->info('[TEACHER_CREATE] Validation passed', [
                'manual_staff_id' => filled($data['staff_id'] ?? null),
            ]);

            $stage = 'transaction_start';

            DB::transaction(function () use (
                $data,
                $codes,
                $logger,
                &$stage
            ) {
                $stage = 'creating_user';

                $logger->info('[TEACHER_CREATE] Creating user');

                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'role' => 'teacher',
                ]);

                $logger->info('[TEACHER_CREATE] User created', [
                    'user_id' => $user->id,
                ]);

                $stage = 'generating_staff_id';

                $staffId = filled($data['staff_id'] ?? null)
                    ? $data['staff_id']
                    : $codes->next('teacher');

                $logger->info('[TEACHER_CREATE] Staff ID prepared', [
                    'automatic' => ! filled($data['staff_id'] ?? null),
                ]);

                $stage = 'creating_teacher';

                $logger->info('[TEACHER_CREATE] Creating teacher profile');

                $teacher = $user->teacher()->create([
                    'staff_id' => $staffId,
                    'phone' => $data['phone'] ?? null,
                    'can_import_students' => (bool) ($data['can_import_students'] ?? false),
                    'can_export_students' => (bool) ($data['can_export_students'] ?? true),
                    'can_edit_students' => (bool) ($data['can_edit_students'] ?? false),
                    'can_manage_classes' => (bool) ($data['can_manage_classes'] ?? false),
                ]);

                $logger->info('[TEACHER_CREATE] Teacher profile created', [
                    'teacher_id' => $teacher->id,
                    'user_id' => $user->id,
                ]);

                $stage = 'committing_transaction';
            });

            $stage = 'transaction_committed';

            $logger->info('[TEACHER_CREATE] Transaction committed');

            return back()->with(
                'success',
                'Teacher account created.'
            );

        } catch (ValidationException $e) {
            throw $e;
        } catch (QueryException $e) {
            $logger->error('[TEACHER_CREATE] Database error', [
                'stage' => $stage,
                'exception' => get_class($e),
                'sqlstate' => $e->errorInfo[0] ?? $e->getCode(),
                'driver_code' => $e->errorInfo[1] ?? null,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return back()->with(
                'error',
                'Unable to create teacher. Please contact the administrator.'
            );

        } catch (Throwable $e) {
            $logger->error('[TEACHER_CREATE] Application error', [
                'stage' => $stage,
                'exception' => get_class($e),
                'code' => $e->getCode(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'pdo_error' => $e instanceof \PDOException
                    ? ($e->errorInfo[0] ?? null)
                    : null,
                'previous_exception' => $e->getPrevious()
                    ? get_class($e->getPrevious())
                    : null,
                'previous_code' => $e->getPrevious()?->getCode(),
            ]);

            return back()->with(
                'error',
                'Unable to create teacher. Please contact the administrator.'
            );
        }
    }

    /**
     * Update a teacher account.
     */
    public function update(Request $request, Teacher $teacher)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')
                    ->ignore($teacher->user_id),
            ],

            'password' => ['nullable', 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],

            'staff_id' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('teachers', 'staff_id')
                    ->ignore($teacher->id),
            ],

            'phone' => ['nullable', 'string', 'max:30'],
            'can_import_students' => ['sometimes', 'boolean'],
            'can_export_students' => ['sometimes', 'boolean'],
            'can_edit_students' => ['sometimes', 'boolean'],
            'can_manage_classes' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $teacher) {

            $userData = [
                'name' => $data['name'],
                'email' => $data['email'],
            ];

            if (filled($data['password'] ?? null)) {
                $userData['password'] = $data['password'];
            }

            if (array_key_exists('is_active', $data)) {
                $userData['is_active'] = $data['is_active'];
            }

            $teacher->user->update($userData);

            $teacherData = [
                'phone' => $data['phone'] ?? null,
            ];

            if (array_key_exists('can_import_students', $data)) {
                $teacherData['can_import_students'] = (bool) $data['can_import_students'];
            }

            if (array_key_exists('can_export_students', $data)) {
                $teacherData['can_export_students'] = (bool) $data['can_export_students'];
            }

            if (array_key_exists('can_edit_students', $data)) {
                $teacherData['can_edit_students'] = (bool) $data['can_edit_students'];
            }

            if (array_key_exists('can_manage_classes', $data)) {
                $teacherData['can_manage_classes'] = (bool) $data['can_manage_classes'];
            }

            if (filled($data['staff_id'] ?? null)) {
                $teacherData['staff_id'] = $data['staff_id'];
            }

            $teacher->update($teacherData);
        });

        return back()->with(
            'success',
            'Teacher updated.'
        );
    }

    /**
     * Update action permissions for a teacher.
     */
    public function updatePermissions(Request $request, Teacher $teacher)
    {
        $data = $request->validate([
            'can_import_students' => ['sometimes', 'boolean'],
            'can_export_students' => ['sometimes', 'boolean'],
            'can_edit_students' => ['sometimes', 'boolean'],
            'can_manage_classes' => ['sometimes', 'boolean'],
        ]);

        $teacher->update($data);

        return back()->with(
            'success',
            'Teacher permissions updated.'
        );
    }

    /**
     * Delete a teacher account.
     */
    public function destroy(Teacher $teacher)
    {
        $teacher->user->delete();

        return back()->with(
            'success',
            'Teacher deleted.'
        );
    }
}
