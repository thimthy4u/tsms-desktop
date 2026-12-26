<?php

namespace App\Http\Controllers;

use App\Models\CodeSequence;
use App\Services\CodeGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CodeSettingController extends Controller
{
    public function preview(string $entity, CodeGenerator $codes): JsonResponse
    {
        abort_unless(array_key_exists($entity, CodeGenerator::ENTITIES), 404);

        return response()->json(['code' => $codes->preview($entity)]);
    }

    public function update(Request $request, string $entity)
    {
        abort_unless(array_key_exists($entity, CodeGenerator::ENTITIES), 404);

        $data = $request->validate([
            'pattern' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-_\/.{}]+$/',
                fn ($attr, $value, $fail) => str_contains($value, '{SEQ}') || $fail('The format must contain {SEQ}.')],
            'padding' => 'required|integer|min:1|max:10',
            'start_number' => 'required|integer|min:0|max:999999999',
            'reset_period' => 'required|in:never,yearly,monthly',
        ]);

        // The ID columns hold 30 characters.
        $longest = CodeGenerator::format($data['pattern'], (int) $data['padding'], max(1, (int) $data['start_number']), now());
        if (mb_strlen($longest) > 30) {
            return back()->withErrors(['pattern' => 'The generated ID is longer than 30 characters.']);
        }

        CodeSequence::where('entity', $entity)->firstOrFail()->update($data);

        return back()->with('success', 'ID format saved.');
    }

    public function reset(string $entity)
    {
        abort_unless(array_key_exists($entity, CodeGenerator::ENTITIES), 404);
        CodeSequence::where('entity', $entity)->update(['last_number' => 0, 'current_period' => null]);

        return back()->with('success', 'Counter reset.');
    }
}
