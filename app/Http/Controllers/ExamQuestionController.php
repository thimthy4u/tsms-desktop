<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\ExamQuestion;
use App\Services\Omr\OmrLayout;
use App\Services\Omr\OmrSheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamQuestionController extends Controller
{
    public function __construct(private readonly OmrSheetService $omrSheets) {}

    public function sync(Request $request, Assessment $assessment)
    {
        $this->authorizeAssessment($request, $assessment);

        $data = $request->validate([
            'option_count' => 'required|integer|between:2,5',
            'duration_minutes' => 'nullable|integer|between:1,600',
            'instructions' => 'nullable|string|max:300',
            'questions' => 'present|array|max:200',
            'questions.*.question_text' => 'nullable|string|max:5000',
            'questions.*.choices' => 'nullable|array|max:5',
            'questions.*.choices.*' => 'nullable|string|max:500',
            'questions.*.correct_option' => 'nullable|in:A,B,C,D,E',
            'questions.*.points' => 'nullable|numeric|min:0.01|max:100',
        ]);

        $letters = array_slice(Assessment::OPTION_LETTERS, 0, (int) $data['option_count']);

        $questions = collect($data['questions'])
            ->filter(fn (array $question): bool => $this->plainText($question['question_text'] ?? null) !== ''
                || filled($question['correct_option'] ?? null)
                || collect($question['choices'] ?? [])->contains(fn ($choice): bool => filled($choice)))
            ->values();

        if ($questions->count() > OmrLayout::MAX_QUESTIONS) {
            throw ValidationException::withMessages([
                'questions' => 'OMR sheets support at most '.OmrLayout::MAX_QUESTIONS.' questions.',
            ]);
        }

        foreach ($questions as $question) {
            $correct = $question['correct_option'] ?? null;

            if (filled($correct) && ! in_array($correct, $letters, true)) {
                throw ValidationException::withMessages([
                    'questions' => "The answer key uses option {$correct}, but only options ".implode(', ', $letters).' are enabled.',
                ]);
            }
        }

        DB::transaction(function () use ($assessment, $data, $questions): void {
            $assessment->questions()->delete();

            $totalPoints = 0.0;

            foreach ($questions as $index => $question) {
                $points = isset($question['points']) && $question['points'] !== null
                    ? (float) $question['points']
                    : 1.0;

                $choices = collect($question['choices'] ?? [])
                    ->map(fn ($choice): string => is_string($choice) ? trim($choice) : '')
                    ->filter(fn (string $choice): bool => $choice !== '')
                    ->values()
                    ->all();

                ExamQuestion::create([
                    'assessment_id' => $assessment->id,
                    'number' => $index + 1,
                    'question_text' => $this->plainText($question['question_text'] ?? null) === ''
                        ? null
                        : trim((string) $question['question_text']),
                    'choices' => $choices === [] ? null : $choices,
                    'correct_option' => filled($question['correct_option'] ?? null) ? $question['correct_option'] : null,
                    'points' => $points,
                ]);

                $totalPoints += $points;
            }

            $assessment->update([
                'option_count' => (int) $data['option_count'],
                'duration_minutes' => $data['duration_minutes'] ?? null,
                'instructions' => filled($data['instructions'] ?? null) ? trim($data['instructions']) : null,
                'omr_enabled' => $questions->isNotEmpty(),
                'max_score' => $questions->isNotEmpty() ? round($totalPoints, 2) : $assessment->max_score,
            ]);
        });

        $assessment->refresh();
        $this->omrSheets->rescoreAll($assessment);

        return back()->with('success', 'Questions and answer key saved.');
    }

    /** Rich-text question markup only counts as text when it has visible characters. */
    private function plainText(?string $html): string
    {
        if ($html === null) {
            return '';
        }

        $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $plain) ?? '');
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
}
