<?php

namespace App\Http\Controllers\Buy;

use App\Http\Controllers\Controller;
use App\Models\CoffeeGrade;
use App\Models\CropVarietyMetadata;
use App\Models\Currency;
use App\Models\LotRequest;
use App\Models\ProcessingMetadata;
use App\Services\MarketService;
use App\Services\BuyerRequestWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BuyController extends Controller
{
    public function __construct(
        private readonly BuyerRequestWorkflowService $requests,
        private readonly MarketService $markets,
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
    public function show(Request $request, int $marketId): Response
    {
        $market = $this->markets->inspectionListing($marketId);
        abort_unless($market, 404);

        $summary = $this->markets->exchangeInspectionSummary($market);
        $lot = $market->lot;
        $available = $this->markets->availableListingQuantity($market);
        $minimum = (float) ($market->minimum_order_quantity ?? 0);
        $sellerId = (int) $market->user_id;
        $linkedPhysicalLot = $lot !== null && (int) $lot->user_id === $sellerId;
        $unitSupported = in_array(strtolower((string) ($market->unit ?: 'kg')), ['kg', 'mt', 'bag', 'bags'], true);
        $canSubmit = $linkedPhysicalLot
            && $sellerId !== (int) $request->user()->id
            && $available > 0
            && $available >= $minimum
            && $unitSupported;

        $cropTypes = CropVarietyMetadata::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name')->all();
        $grades = CoffeeGrade::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name')->all();
        $processingMethods = ProcessingMetadata::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name')->all();
        $currencies = Currency::query()->where('is_active', true)->orderBy('sort_order')->pluck('code')->all();
        $cropType = collect($cropTypes)->first(fn (string $type): bool => strcasecmp($type, (string) ($market->type ?? '')) === 0) ?? '';
        $grade = collect($grades)->first(fn (string $value): bool => strcasecmp($value, (string) ($lot?->grade ?? '')) === 0) ?? '';
        $processingMethod = collect($processingMethods)->first(fn (string $value): bool => strcasecmp($value, (string) ($market->process ?: $lot?->process ?? '')) === 0) ?? '';

        $unavailableReason = match (true) {
            ! $linkedPhysicalLot => 'This listing is not linked to a verified physical lot and cannot accept a purchase request.',
            $sellerId === (int) $request->user()->id => 'You cannot submit a purchase request to your own listing.',
            $available <= 0 => 'This listing currently has no available quantity.',
            $available < $minimum => 'The available quantity is below the listing minimum order.',
            ! $unitSupported => 'This listing uses a quantity unit that is not supported by the purchase request workflow.',
            default => null,
        };

        return Inertia::render('Buy/BuyerPage', [
            'listing' => [
                'id' => (int) $market->id,
                'title' => $market->title,
                'reference' => $summary['lot_code'] ?: 'Listing #'.$market->id,
                'status' => $market->status,
                'pricing_type' => $market->pricing_type,
                'type' => $market->type,
                'origin' => $market->origin ?: $lot?->origin,
                'region' => $lot?->region,
                'grade' => $lot?->grade,
                'screen' => $lot?->screen,
                'process' => $market->process ?: $lot?->process,
                'quantity' => (float) ($market->quantity ?? 0),
                'reserved_quantity' => (float) ($market->reserved_quantity ?? 0),
                'available_quantity' => $available,
                'unit' => $market->unit ?: 'kg',
                'minimum_order_quantity' => $minimum,
                'price_per_unit' => $market->price_per_unit !== null ? (float) $market->price_per_unit : null,
                'currency' => $market->currency,
                'delivery_location' => $market->delivery_location,
                'delivery_terms' => $market->delivery_terms,
                'delivery_method' => $market->delivery_method,
                'incoterm' => $market->incoterm,
                'payment_terms' => $market->payment_terms,
                'available_from' => $market->available_from,
                'created_at' => $market->created_at?->toDateString(),
            ],
            'lot' => $lot ? [
                'reference' => $lot->lot_number,
                'name' => $lot->lot_name,
                'variety' => $lot->variety,
                'grade' => $lot->grade,
                'screen' => $lot->screen,
                'process' => $lot->process,
                'origin' => $lot->origin,
                'region' => $lot->region,
                'harvest_year' => $lot->year_of_harvest,
                'moisture' => $lot->moisture,
                'defects_percentage' => $lot->defects_percentage,
                'quality_score' => $lot->quality_score,
                'packaging_type' => $lot->packaging_type,
            ] : null,
            'seller' => [
                'name' => $market->user?->name,
            ],
            'canSubmit' => $canSubmit,
            'unavailableReason' => $unavailableReason,
            'cropTypes' => $cropTypes,
            'grades' => $grades,
            'processingMethods' => $processingMethods,
            'currencies' => $currencies,
            'defaults' => [
                'crop_type' => $cropType,
                'variety' => $lot?->variety,
                'grade' => $grade,
                'screen_size' => $lot?->screen,
                'processing_method' => $processingMethod,
                'origin' => $market->origin ?: $lot?->origin,
                'incoterm' => $market->incoterm,
                'destination' => $market->delivery_location,
                'currency' => in_array($market->currency, $currencies, true) ? $market->currency : ($currencies[0] ?? ''),
            ],
        ]);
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
