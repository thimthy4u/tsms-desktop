<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class SchoolSettingController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate([
            'school_name' => ['required', 'string', 'max:120'],
        ]);

        Setting::put(Setting::SCHOOL_NAME, $data['school_name']);

        return back()->with('success', 'School name updated.');
    }

    public function destroy()
    {
        Setting::put(Setting::SCHOOL_NAME, null);

        return back()->with('success', 'School name reset to default.');
    }
}
