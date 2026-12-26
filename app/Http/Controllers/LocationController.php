<?php

namespace App\Http\Controllers;

use App\Models\Commune;
use App\Models\District;
use App\Models\Province;
use App\Models\Village;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** JSON lists for the cascading Province > District > Commune > Village dropdowns. */
class LocationController extends Controller
{
    public function provinces(): JsonResponse
    {
        return response()->json(Province::orderBy('code')->get(['code', 'name_km', 'name_en']));
    }

    public function districts(Request $request): JsonResponse
    {
        $request->validate(['province' => 'required|string|size:2']);

        return response()->json(District::where('province_code', $request->province)->orderBy('code')->get(['code', 'name_km', 'name_en']));
    }

    public function communes(Request $request): JsonResponse
    {
        $request->validate(['district' => 'required|string|size:4']);

        return response()->json(Commune::where('district_code', $request->district)->orderBy('code')->get(['code', 'name_km', 'name_en']));
    }

    public function villages(Request $request): JsonResponse
    {
        $request->validate(['commune' => 'required|string|size:6']);

        return response()->json(Village::where('commune_code', $request->commune)->orderBy('code')->get(['code', 'name_km', 'name_en']));
    }
}
