<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => ['user' => $request->user() ? [
                'id' => $request->user()->id,
                'name' => $request->user()->name,
                'email' => $request->user()->email,
                'role' => $request->user()->role,
                'avatar_url' => $request->user()->avatar_url,
                'can_import_students' => $request->user()->canImportStudents(),
                'can_export_students' => $request->user()->canExportStudents(),
                'can_edit_students' => $request->user()->canEditStudents(),
                'can_manage_classes' => $request->user()->canManageClasses(),
            ] : null],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'preview' => fn () => $request->session()->get('preview'),
            ],
            'locale' => app()->getLocale(),
        ];
    }
}
