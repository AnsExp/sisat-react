<?php

namespace App\Http\Controllers;

use App\Http\Resources\CieResource;
use App\Models\Cie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Search of the ICD-10 (CIE-10) catalog, for the diagnosis fields of the
 * FEMO evaluation, the absences and the dispensary.
 */
class CieController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $term = Str::limit(trim($request->string('q')->value()), 100, '');

        return response()->json(CieResource::collection(Cie::search($term))->resolve());
    }
}
