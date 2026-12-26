<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    public function store(Request $request)
    {
        Subject::create($this->rules($request));

        return back()->with('success', 'Subject created.');
    }

    public function update(Request $request, Subject $subject)
    {
        $subject->update($this->rules($request, $subject));

        return back()->with('success', 'Subject updated.');
    }

    public function destroy(Subject $subject)
    {
        $subject->delete();

        return back()->with('success', 'Subject deleted.');
    }

    private function rules(Request $request, ?Subject $subject = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('subjects', 'code')->ignore($subject?->id)],
            'name' => 'required|string|max:255', 'name_km' => 'nullable|string|max:255',
        ]);
    }
}
