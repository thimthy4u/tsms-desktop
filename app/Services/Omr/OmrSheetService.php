<?php

namespace App\Services\Omr;

use App\Models\Assessment;
use App\Models\Grade;
use App\Models\OmrSheet;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class OmrSheetService
{
    public function __construct(private readonly OmrParser $parser) {}

    public function optionCount(Assessment $assessment): int
    {
        return max(2, min(count(OmrLayout::OPTION_LETTERS), (int) ($assessment->option_count ?: 4)));
    }

    /**
     * Create a personalized sheet (unique code) for every student in the class who has none yet.
     *
     * @return array{created: int, total: int}
     */
    public function generateSheets(Assessment $assessment): array
    {
        $assessment->loadMissing('class');

        $studentIds = $assessment->class
            ? $assessment->class->students()->orderBy('students.last_name_km')->orderBy('students.first_name_km')->pluck('students.id')
            : collect();

        $existing = $assessment->omrSheets()
            ->whereNotNull('student_id')
            ->pluck('student_id')
            ->flip();

        $next = $this->nextCodeNumber($assessment);
        $created = 0;

        foreach ($studentIds as $studentId) {
            if ($existing->has($studentId)) {
                continue;
            }

            if ($next > 99999) {
                throw ValidationException::withMessages([
                    'omr' => 'The sheet code limit (99999) has been reached.',
                ]);
            }

            OmrSheet::create([
                'assessment_id' => $assessment->id,
                'student_id' => $studentId,
                'sheet_code' => str_pad((string) $next, OmrLayout::CODE_DIGITS, '0', STR_PAD_LEFT),
                'status' => OmrSheet::STATUS_PENDING,
            ]);

            $next++;
            $created++;
        }

        return [
            'created' => $created,
            'total' => $assessment->omrSheets()->count(),
        ];
    }

    private function nextCodeNumber(Assessment $assessment): int
    {
        $max = $assessment->omrSheets()->whereNotNull('sheet_code')->max('sheet_code');

        return $max === null ? 1 : ((int) $max) + 1;
    }

    /**
     * Build the printable geometry shared by the PDF template.
     *
     * @return array<string, mixed>
     */
    public function sheetLayout(int $questionCount, int $optionCount): array
    {
        $bubbleHalf = OmrLayout::BUBBLE_RADIUS;
        $codeHalf = OmrLayout::CODE_RADIUS;

        $frame = OmrLayout::FRAME_OUTER;
        $thickness = OmrLayout::FRAME_THICKNESS;

        $codeBubbles = OmrLayout::codeBubbles();
        $codeColumns = [];
        $codeLabelTop = round(OmrLayout::CODE_Y0 - 4.3, 2);

        foreach ($codeBubbles as $position => $digits) {
            $first = reset($digits);
            $bubbles = [];

            foreach ($digits as $digit => $centre) {
                $bubbles[] = [
                    'digit' => $digit,
                    'left' => round($centre['x'] - $codeHalf, 2),
                    'top' => round($centre['y'] - $codeHalf, 2),
                ];
            }

            $codeColumns[] = [
                'label' => (string) ($position + 1),
                'label_left' => round($first['x'] - 2.5, 2),
                'label_top' => $codeLabelTop,
                'bubbles' => $bubbles,
            ];
        }

        $codeRows = [];

        foreach (reset($codeBubbles) as $digit => $centre) {
            $codeRows[] = [
                'digit' => (string) $digit,
                'top' => round($centre['y'] - OmrLayout::CODE_RADIUS, 2),
            ];
        }

        $questions = [];

        foreach (OmrLayout::questions($questionCount, $optionCount) as $question) {
            $bubbles = [];
            $first = reset($question['options']);

            foreach ($question['options'] as $letter => $centre) {
                $bubbles[] = [
                    'letter' => $letter,
                    'left' => round($centre['x'] - $bubbleHalf, 2),
                    'top' => round($centre['y'] - $bubbleHalf, 2),
                ];
            }

            $questions[] = [
                'number' => $question['number'],
                'number_left' => round($first['x'] - OmrLayout::QUESTION_NUMBER_WIDTH, 2),
                'number_top' => round($first['y'] - $bubbleHalf, 2),
                'bubbles' => $bubbles,
            ];
        }

        return [
            'frame' => [
                'top' => ['left' => $frame['x0'], 'top' => $frame['y0'], 'width' => $frame['x1'] - $frame['x0'], 'height' => $thickness],
                'bottom' => ['left' => $frame['x0'], 'top' => $frame['y1'] - $thickness, 'width' => $frame['x1'] - $frame['x0'], 'height' => $thickness],
                'left' => ['left' => $frame['x0'], 'top' => $frame['y0'], 'width' => $thickness, 'height' => $frame['y1'] - $frame['y0']],
                'right' => ['left' => $frame['x1'] - $thickness, 'top' => $frame['y0'], 'width' => $thickness, 'height' => $frame['y1'] - $frame['y0']],
            ],
            'code_box' => OmrLayout::CODE_BOX,
            'code_columns' => $codeColumns,
            'code_rows' => $codeRows,
            'option_labels' => $this->optionLabels($questions),
            'questions' => $questions,
            'separator' => ['left' => 20.0, 'top' => 96.0, 'width' => 170.0],
        ];
    }

    /**
     * Option letter header printed above every bubble column.
     *
     * @param  array<int, array<string, mixed>>  $questions
     * @return array<int, array{letter: string, left: float, top: float}>
     */
    private function optionLabels(array $questions): array
    {
        if ($questions === []) {
            return [];
        }

        $rowsPerColumn = (int) ceil(count($questions) / OmrLayout::QUESTION_COLUMNS);
        $labels = [];
        $top = round(OmrLayout::QUESTION_Y0 - OmrLayout::BUBBLE_RADIUS - 3.0, 2);

        for ($column = 0; $column < OmrLayout::QUESTION_COLUMNS; $column++) {
            $index = $column * $rowsPerColumn;

            if (! isset($questions[$index])) {
                break;
            }

            foreach ($questions[$index]['bubbles'] as $bubble) {
                $labels[] = [
                    'letter' => $bubble['letter'],
                    'left' => $bubble['left'],
                    'top' => $top,
                ];
            }
        }

        return $labels;
    }

    /**
     * @return array<string, mixed>
     */
    public function pdfData(Assessment $assessment): array
    {
        $assessment->loadMissing('class', 'subject', 'questions');

        $questionCount = $assessment->questions->count();

        if ($questionCount === 0) {
            throw ValidationException::withMessages([
                'omr' => 'Add questions and the answer key before printing sheets.',
            ]);
        }

        $this->generateSheets($assessment);

        $sheets = $assessment->omrSheets()
            ->with('student')
            ->whereNotNull('student_id')
            ->orderBy('sheet_code')
            ->get();

        if ($sheets->isEmpty()) {
            throw ValidationException::withMessages([
                'omr' => 'There are no students in this class yet.',
            ]);
        }

        $optionCount = $this->optionCount($assessment);

        $meta = collect([
            'Class: '.($assessment->class?->name ?? '—'),
            'Subject: '.($assessment->subject?->name ?? '—'),
            'Date: '.($assessment->assessment_date?->format('d M Y') ?? '—'),
            $assessment->duration_minutes ? 'Time: '.$assessment->duration_minutes.' min' : null,
        ])->filter()->implode('  |  ');

        $total = $sheets->count();
        $index = 0;

        $pages = $sheets->map(function (OmrSheet $sheet) use (&$index, $total): array {
            $index++;
            $student = $sheet->student;
            $code = (string) ($sheet->sheet_code ?? '');

            return [
                'student_name' => $student?->full_name ?: '—',
                'student_meta' => 'ID: '.($student?->student_id ?? '—').'   ·   Code: '.($code ?: '—'),
                'code_digits' => array_pad(str_split($code), OmrLayout::CODE_DIGITS, ''),
                'footer' => 'TSMS answer sheet  ·  code '.($code ?: '—').'  ·  '.$index.' / '.$total,
            ];
        })->all();

        $instructions = trim((string) ($assessment->instructions ?? ''));

        return [
            'school' => Setting::schoolName(),
            'title' => 'សន្លឹកចម្លើយប្រឡង  ·  '.$assessment->title,
            'meta' => $meta,
            'instructions' => $instructions !== '' ? mb_substr($instructions, 0, 200) : 'បំពេញរង្វង់មួយសម្រាប់សំណួរនីមួយៗ ដោយប្រើខ្មៅដៃពណ៌ខ្មៅ ឬប៊ិចពណ៌ខ្មៅ។',
            'pages' => $pages,
            'layout' => $this->sheetLayout($questionCount, $optionCount),
        ];
    }

    public function pdfOutput(Assessment $assessment): string
    {
        return Pdf::loadView('pdf.omr-sheets', $this->pdfData($assessment))
            ->setPaper('a4', 'portrait')
            ->output();
    }

    /**
     * Parse an uploaded scan, match it to a sheet and store the result.
     */
    public function processScan(Assessment $assessment, UploadedFile $file): OmrSheet
    {
        $assessment->loadMissing('questions');

        $questionCount = $assessment->questions->count();

        if ($questionCount === 0) {
            throw ValidationException::withMessages([
                'file' => 'Add questions and the answer key before uploading scans.',
            ]);
        }

        $disk = Storage::disk('local');
        $path = $file->store('omr-scans/'.$assessment->id, 'local');

        if ($path === false) {
            throw ValidationException::withMessages([
                'file' => 'The scan could not be stored.',
            ]);
        }

        try {
            $result = $this->parser->parse($disk->path($path), $questionCount, $this->optionCount($assessment));
        } catch (RuntimeException $exception) {
            $disk->delete($path);

            throw ValidationException::withMessages([
                'file' => 'This image could not be read as an answer sheet: '.$exception->getMessage(),
            ]);
        }

        $code = $result['code'];
        $sheet = $code !== null
            ? $assessment->omrSheets()->where('sheet_code', $code)->first()
            : null;

        $matchedStudent = $sheet !== null && $sheet->student_id !== null;

        if ($sheet === null) {
            $sheet = new OmrSheet([
                'assessment_id' => $assessment->id,
                'sheet_code' => $code,
                'student_id' => null,
            ]);
        } elseif ($sheet->image_path && $sheet->image_path !== $path) {
            $disk->delete($sheet->image_path);
        }

        $flags = $result['flags'];
        $answers = $result['answers'];

        $needsReview = $flags !== [] || ! $matchedStudent;

        $sheet->fill([
            'status' => $needsReview ? OmrSheet::STATUS_NEEDS_REVIEW : OmrSheet::STATUS_PROCESSED,
            'image_path' => $path,
            'answers' => $answers,
            'raw' => [
                'flags' => $flags,
                'orientation' => $result['orientation'],
            ],
            'score' => $this->scoreAnswers($assessment, $answers)['score'],
            'confidence' => $result['confidence'],
            'processed_at' => now(),
        ]);

        $sheet->save();

        return $sheet;
    }

    /**
     * Recalculate the score of a sheet from its stored answers and the current key.
     *
     * @param  array<int|string, ?string>  $answers
     * @return array{score: float, correct: int, answered: int}
     */
    public function scoreAnswers(Assessment $assessment, array $answers): array
    {
        $assessment->loadMissing('questions');

        $score = 0.0;
        $correct = 0;
        $answered = 0;

        foreach ($assessment->questions as $question) {
            $answer = $answers[$question->number] ?? null;
            $answer = is_string($answer) && $answer !== '' ? strtoupper($answer) : null;

            if ($answer !== null) {
                $answered++;
            }

            if ($answer !== null && $question->correct_option !== null && $answer === strtoupper($question->correct_option)) {
                $score += (float) $question->points;
                $correct++;
            }
        }

        return [
            'score' => round($score, 2),
            'correct' => $correct,
            'answered' => $answered,
        ];
    }

    /**
     * Copy review corrections into the sheet and mark it reviewed.
     *
     * @param  array<int|string, ?string>  $answers
     */
    public function review(OmrSheet $sheet, ?int $studentId, array $answers): OmrSheet
    {
        $assessment = $sheet->assessment;
        $assessment->loadMissing('questions');

        $letters = $assessment->optionLetters();
        $clean = [];

        for ($number = 1; $number <= $assessment->questions->count(); $number++) {
            $value = $answers[$number] ?? null;
            $value = is_string($value) ? strtoupper($value) : null;

            $clean[$number] = in_array($value, $letters, true) ? $value : null;
        }

        if ($studentId !== null) {
            $other = $assessment->omrSheets()
                ->where('student_id', $studentId)
                ->whereKeyNot($sheet->id)
                ->first();

            if ($other) {
                if ($other->image_path) {
                    throw ValidationException::withMessages([
                        'student_id' => 'That student already has another scanned sheet.',
                    ]);
                }

                // Unused placeholder: take its code and remove it.
                $sheet->sheet_code = $other->sheet_code;
                $other->delete();
            }
        }

        $sheet->student_id = $studentId;
        $sheet->answers = $clean;
        $sheet->score = $this->scoreAnswers($assessment, $clean)['score'];
        $sheet->status = OmrSheet::STATUS_REVIEWED;
        $sheet->save();

        return $sheet;
    }

    /**
     * Write every processed or reviewed sheet score into the grades table.
     */
    public function applyToGrades(Assessment $assessment): int
    {
        $sheets = $assessment->omrSheets()
            ->whereNotNull('student_id')
            ->whereNotNull('score')
            ->whereIn('status', [OmrSheet::STATUS_PROCESSED, OmrSheet::STATUS_REVIEWED])
            ->get();

        $applied = 0;

        DB::transaction(function () use ($assessment, $sheets, &$applied): void {
            foreach ($sheets as $sheet) {
                $grade = Grade::firstOrNew([
                    'assessment_id' => $assessment->id,
                    'student_id' => $sheet->student_id,
                ]);

                $grade->score = $sheet->score;
                $grade->omr_sheet_id = $sheet->id;
                $grade->save();

                $applied++;
            }
        });

        return $applied;
    }

    /**
     * Recalculate scores of every scanned sheet after the answer key changed.
     */
    public function rescoreAll(Assessment $assessment): void
    {
        $assessment->load('questions');

        foreach ($assessment->omrSheets()->whereNotNull('answers')->get() as $sheet) {
            $answers = is_array($sheet->answers) ? $sheet->answers : [];
            $score = $this->scoreAnswers($assessment, $answers)['score'];

            if ((float) $sheet->score !== (float) $score) {
                $sheet->score = $score;
                $sheet->save();
            }
        }
    }

    public function deleteSheet(OmrSheet $sheet): void
    {
        if ($sheet->image_path) {
            Storage::disk('local')->delete($sheet->image_path);
        }

        Grade::where('omr_sheet_id', $sheet->id)->update(['omr_sheet_id' => null]);

        $sheet->delete();
    }

    /**
     * @return Collection<int, OmrSheet>
     */
    public function sheets(Assessment $assessment): Collection
    {
        return $assessment->omrSheets()->with('student')->orderBy('sheet_code')->get();
    }
}
