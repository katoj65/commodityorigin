<?php

namespace App\Http\Controllers\Farm;

use App\Http\Controllers\Controller;
use App\Models\Farm;
use App\Services\FarmActivityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class FarmActivityController extends Controller
{
    public function __invoke(Request $request, Farm $farm, FarmActivityService $activity): JsonResponse
    {
        Gate::authorize('view', $farm);

        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'cursor' => [Rule::requiredIf((int) $request->input('page', 1) > 1), 'nullable', 'string', 'max:512'],
        ]);

        return response()->json($activity->forFarm(
            $farm,
            (int) ($validated['page'] ?? 1),
            (int) ($validated['per_page'] ?? 20),
            $validated['cursor'] ?? null,
        ));
    }
}
