<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\OmrSheet;
use App\Services\Omr\OmrSheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OmrController extends Controller
{
    public function __construct(private readonly OmrSheetService $omrSheets) {}

    public function generate(Request $request, Assessment $assessment)
    {
        $this->authorizeAssessment($request, $assessment);

        if (! $assessment->questions()->exists()) {
            return back()->with('error', 'Add questions and the answer key before generating sheets.');
        }

        $result = $this->omrSheets->generateSheets($assessment);

        return back()->with(
            'success',
            $result['created'] > 0 ? 'OMR sheets generated.' : 'OMR sheets are up to date.'
        );
    }

    public function pdf(Request $request, Assessment $assessment)
    {
        $this->authorizeAssessment($request, $assessment);

        try {
            $pdf = $this->omrSheets->pdfOutput($assessment);
        } catch (ValidationException $exception) {
            return back()->with('error', collect($exception->errors())->flatten()->first());
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="omr-sheets-'.$assessment->id.'.pdf"',
        ]);
    }

    public function upload(Request $request, Assessment $assessment)
    {
        $this->authorizeAssessment($request, $assessment);

        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,webp|max:20480',
        ]);

        $sheet = $this->omrSheets->processScan($assessment, $request->file('file'));

        return back()->with(
            'success',
            $sheet->status === OmrSheet::STATUS_PROCESSED ? 'Scan processed.' : 'Scan needs review.'
        );
    }

    public function review(Request $request, OmrSheet $omrSheet)
    {
        $this->authorizeSheet($request, $omrSheet);

        $data = $request->validate([
            'student_id' => 'nullable|integer|exists:students,id',
            'answers' => 'present|array',
            'answers.*' => 'nullable|string|max:1',
        ]);

        $this->omrSheets->review($omrSheet, $data['student_id'] ?? null, $data['answers'] ?? []);

        return back()->with('success', 'Review saved.');
    }

    public function apply(Request $request, Assessment $assessment)
    {
        $this->authorizeAssessment($request, $assessment);

        $applied = $this->omrSheets->applyToGrades($assessment);

        return back()->with(
            'success',
            $applied > 0 ? 'OMR scores applied to grades.' : 'No reviewed sheets to apply.'
        );
    }

    public function image(Request $request, OmrSheet $omrSheet)
    {
        $this->authorizeSheet($request, $omrSheet);

        abort_unless(
            $omrSheet->image_path && Storage::disk('local')->exists($omrSheet->image_path),
            404
        );

        return response()->file(Storage::disk('local')->path($omrSheet->image_path));
    }

    public function destroy(Request $request, OmrSheet $omrSheet)
    {
        $this->authorizeSheet($request, $omrSheet);

        $this->omrSheets->deleteSheet($omrSheet);

        return back()->with('success', 'OMR sheet deleted.');
    }

    private function authorizeAssessment(Request $request, Assessment $assessment): void
    {
        abort_unless(
            Assessment::visibleTo($request->user())
                ->whereKey($assessment->id)
                ->exists(),
            403
        );
    }

    private function authorizeSheet(Request $request, OmrSheet $omrSheet): void
    {
        abort_unless(
            Assessment::visibleTo($request->user())
                ->whereKey($omrSheet->assessment_id)
                ->exists(),
            403
        );
    }
}
