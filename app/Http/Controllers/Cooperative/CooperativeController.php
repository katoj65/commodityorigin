<?php

namespace App\Http\Controllers\Cooperative;

use App\Http\Controllers\Controller;
use App\Http\Resources\CooperativeResource;
use App\Models\Cooperative;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CooperativeController extends Controller
{
    /**
     * Display the cooperative directory.
     */
    public function index(): Response
    {
        $cooperatives = Cooperative::query()
            ->withCount('farmers')
            ->latest()
            ->get();

        return Inertia::render('Cooperative/CooperativesPage', [
            'cooperatives' => CooperativeResource::collection($cooperatives)->resolve(),
        ]);
    }

    /**
     * Show the cooperative registration form.
     */
    public function create(): Response
    {
        return Inertia::render('Cooperative/Create');
    }

    /**
     * Display the cooperative profile page.
     */
    public function show(Cooperative $cooperative): Response
    {
        return Inertia::render('Cooperative/CooperativeProfile', [
            'cooperative' => CooperativeResource::make($cooperative)->resolve(),
        ]);
    }

    /**
     * Store a newly created cooperative.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'registration_number' => ['required', 'string', 'max:100', 'unique:cooperatives,registration_number'],
            'contact_person' => ['required', 'string', 'max:255'],
            'telephone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'district' => ['required', 'string', 'max:255'],
            'sub_county' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'logo' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $cooperative = DB::transaction(function () use ($validated): Cooperative {
            $cooperative = Cooperative::query()->create([
                ...$validated,
                'code' => null,
                'status' => $validated['status'] ?? 'active',
            ]);

            $code = sprintf('COOP-UG-%06d', $cooperative->id);
            if (Cooperative::query()->where('code', $code)->exists()) {
                $code = sprintf('COOP-UG-%06d-%s', $cooperative->id, Str::upper(Str::random(6)));
            }

            $cooperative->forceFill(['code' => $code])->save();

            return $cooperative;
        });

        return redirect()
            ->route('cooperative.show', $cooperative)
            ->with('success', 'Cooperative registered successfully.');
    }
}
