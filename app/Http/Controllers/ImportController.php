<?php

namespace App\Http\Controllers;

use App\Models\ImportHistory;
use App\Services\ExportService;
use App\Services\StudentImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ImportController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->canImportStudents(), 403);

        return Inertia::render('Students/Import', [
            'history' => ImportHistory::with('user:id,name')->latest()->limit(20)->get(),
        ]);
    }

    public function template(Request $request)
    {
        abort_unless($request->user()->canImportStudents(), 403);

        return ExportService::download($request->get('format') === 'csv' ? 'csv' : 'xlsx', 'student-import-template',
            'Student import template', StudentImportService::HEADINGS, StudentImportService::templateRows());
    }

    public function preview(Request $request, StudentImportService $service)
    {
        abort_unless($request->user()->canImportStudents(), 403);

        $request->validate(['file' => 'required|file|mimes:csv,txt,xlsx,xls|max:5120']);
        $result = $service->preview($request->file('file'));
        $token = (string) Str::uuid();
        Cache::put("student-import:{$token}", $result, now()->addHour());

        return back()->with('preview', [
            'token' => $token,
            'filename' => $result['filename'],
            'valid' => $result['valid'],
            'invalid' => $result['invalid'],
        ]);
    }

    public function commit(Request $request, StudentImportService $service)
    {
        abort_unless($request->user()->canImportStudents(), 403);

        $data = $request->validate(['token' => 'required|string']);
        $preview = Cache::pull("student-import:{$data['token']}");
        if (! $preview) {
            return back()->with('error', 'The preview expired. Upload the file again.');
        }
        $history = $service->commit($preview, $request->user()->id);

        return redirect('/students/import')->with('success', "{$history->imported_rows} students imported, {$history->failed_rows} rows skipped.");
    }
}
