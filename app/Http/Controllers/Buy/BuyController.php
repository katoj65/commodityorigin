<?php

namespace App\Http\Controllers\Buy;

use App\Http\Controllers\Controller;
use App\Models\LotRequest;
use App\Services\BuyerRequestWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BuyController extends Controller
{
    public function __construct(
        private readonly BuyerRequestWorkflowService $requests,
    )
    {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): RedirectResponse
    {
        return redirect()->route('buyer-requests.index');
    }

    /**
     * Legacy endpoint retained for admin-operated request creation.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', LotRequest::class);
        $validated = $request->validate([
            'crop_type' => ['required', 'string', 'max:100', Rule::exists('crop_variety_metadata', 'name')->where('is_active', true)],
            'variety' => ['nullable', 'string', 'max:255'],
            'grade' => ['nullable', 'string', 'max:100', Rule::exists('coffee_grades', 'name')->where('is_active', true)],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'unit' => ['nullable', Rule::in(['kg', 'KG', 'MT', 'mt'])],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $lotRequest = $this->requests->publish([
            ...$validated,
            'submission_token' => (string) Str::uuid(),
            'unit' => $validated['unit'] ?? 'kg',
        ], $request->user());

        return redirect()->route('buyer-requests.show', $lotRequest)
            ->with('success', 'The buyer request has been published.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    /**
     * Redirect the legacy buyer workspace to the administrator request desk.
     */
    public function buyer(Request $request): RedirectResponse
    {
        return redirect()->route('buyer-requests.index');
    }

    public function respond(LotRequest $lotRequest): RedirectResponse
    {
        Gate::authorize('view', $lotRequest);

        return redirect()->route('buyer-requests.show', $lotRequest)
            ->with('info', 'Record the seller offer from the request details page.');
    }

}
