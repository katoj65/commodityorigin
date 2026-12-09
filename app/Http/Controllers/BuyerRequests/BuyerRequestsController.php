<?php

namespace App\Http\Controllers\BuyerRequests;

use App\Http\Controllers\Controller;
use App\Http\Resources\LotRequestQuoteResource;
use App\Http\Resources\LotRequestResource;
use App\Models\BusinessProfile;
use App\Models\BuyerRequestNotificationDelivery;
use App\Models\CoffeeGrade;
use App\Models\CommodityOriginMetadata;
use App\Models\CropVarietyMetadata;
use App\Models\Currency;
use App\Models\LotRequest;
use App\Models\LotRequestQuote;
use App\Models\Market;
use App\Models\MarketMetadata;
use App\Models\ProcessingMetadata;
use App\Services\BuyerRequestWorkflowService;
use App\Services\BuyerRequestNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BuyerRequestsController extends Controller
{
    public function __construct(
        private readonly BuyerRequestWorkflowService $requests,
        private readonly BuyerRequestNotificationService $notifications,
    ) {
    }

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', LotRequest::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'coffee_type' => ['nullable', 'string', 'max:100'],
            'min_quantity' => ['nullable', 'numeric', 'min:0'],
            'max_quantity' => ['nullable', 'numeric', 'min:0', function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                if ($request->filled('min_quantity') && (float) $value < (float) $request->input('min_quantity')) {
                    $fail('The maximum quantity must be at least the minimum quantity.');
                }
            }],
            'origin' => ['nullable', 'string', 'max:120'],
            'destination' => ['nullable', 'string', 'max:120'],
            'grade' => ['nullable', 'string', 'max:100'],
            'variety' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                if ($request->filled('date_from') && strtotime((string) $value) < strtotime((string) $request->input('date_from'))) {
                    $fail('The end date must be on or after the start date.');
                }
            }],
            'status' => ['nullable', Rule::in(['published', 'pending', 'closed', 'cancelled', 'fulfilled', 'approved', 'rejected'])],
        ]);

        $user = $request->user();
        return Inertia::render('BuyerRequests/Index', [
            'requests' => LotRequestResource::collection(
                $this->requests->requestsForAdmin($filters),
            ),
            'filters' => $filters,
            'isAdmin' => true,
            'coffeeTypes' => $this->coffeeTypes(),
            'grades' => $this->options(CoffeeGrade::class),
            'processingMethods' => $this->options(ProcessingMetadata::class),
            'origins' => CommodityOriginMetadata::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name'),
            'destinations' => MarketMetadata::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name'),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('sort_order')->pluck('code'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', LotRequest::class);

        $validated = $request->validate([
            'submission_token' => ['required', 'uuid'],
            'business_profile_id' => ['nullable', 'integer', 'exists:business_profiles,id'],
            'crop_type' => ['required', 'string', 'max:100', Rule::exists('crop_variety_metadata', 'name')->where('is_active', true)],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'unit' => ['required', Rule::in(['kg', 'KG', 'MT', 'mt'])],
            'variety' => ['nullable', 'string', 'max:100'],
            'grade' => ['nullable', 'string', 'max:100', Rule::exists('coffee_grades', 'name')->where('is_active', true)],
            'screen_size' => ['nullable', 'string', 'max:100'],
            'quality_specifications' => ['nullable', 'string', 'max:2000'],
            'processing_method' => ['nullable', 'string', 'max:100', Rule::exists('processing_metadata', 'name')->where('is_active', true)],
            'origin' => ['nullable', 'string', 'max:120'],
            'destination' => ['nullable', 'string', 'max:120'],
            'preferred_delivery_date' => ['nullable', 'date', 'after_or_equal:today'],
            'target_price' => ['nullable', 'numeric', 'gt:0', 'max:999999999'],
            'currency' => [Rule::requiredIf(fn () => $request->filled('target_price')), 'nullable', 'string', 'size:3', Rule::exists('currencies', 'code')->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $lotRequest = $this->requests->publish($validated, $request->user());

        return redirect()
            ->route('buyer-requests.show', $lotRequest)
            ->with('success', 'Buyer request published. Matching seller businesses will be notified when eligible inventory is found.');
    }

    public function show(Request $request, LotRequest $lotRequest): Response
    {
        Gate::authorize('view', $lotRequest);
        $user = $request->user();
        $businesses = BusinessProfile::query()
            ->with(['user:id,email', 'members:id,business_profile_id,user_id,status'])
            ->orderBy('business_name')
            ->get();
        $quotes = $lotRequest->quotes()->with(['businessProfile', 'market'])->get();
        $lotRequest->setRelation('quotes', $quotes);

        $businessUserIds = $businesses->flatMap(function (BusinessProfile $business): array {
            return [$business->user_id, ...$business->members->where('status', 'active')->pluck('user_id')->filter()->all()];
        })->filter()->unique()->values();

        $marketListings = $businessUserIds->isEmpty()
            ? collect()
            : Market::query()
                ->with('lot:id,lot_number,grade,variety,origin,process')
                ->whereIn('user_id', $businessUserIds)
                ->where('status', 'live')
                ->where('is_public', true)
                ->whereRaw('CASE WHEN available_quantity IS NOT NULL THEN available_quantity > 0 ELSE (COALESCE(quantity, 0) - COALESCE(reserved_quantity, 0)) > 0 END')
                ->whereNotNull('lot_id')
                ->whereHas('lot', function ($lot) use ($lotRequest): void {
                    $lot->whereColumn('lots.user_id', 'markets.user_id')
                        ->whereRaw("LOWER(lots.status) NOT IN ('draft', 'sold', 'depleted', 'reserved', 'archived', 'cancelled', 'deleted')")
                        ->whereRaw('LOWER(lots.variety) = ?', [mb_strtolower($lotRequest->crop_type)]);

                    if ($lotRequest->grade) {
                        $lot->whereRaw('LOWER(lots.grade) = ?', [mb_strtolower($lotRequest->grade)]);
                    }
                    if ($lotRequest->screen_size) {
                        $lot->where('lots.screen', 'like', '%'.$lotRequest->screen_size.'%');
                    }
                    if ($lotRequest->processing_method) {
                        $lot->whereRaw('LOWER(lots.process) = ?', [mb_strtolower($lotRequest->processing_method)]);
                    }
                    if ($lotRequest->origin) {
                        $lot->where('lots.origin', 'like', '%'.$lotRequest->origin.'%');
                    }
                })
                ->orderByDesc('created_at')
                ->get(['id', 'user_id', 'lot_id', 'title', 'available_quantity', 'reserved_quantity', 'quantity', 'unit', 'currency']);

        return Inertia::render('BuyerRequests/Show', [
            'buyerRequest' => LotRequestResource::make($lotRequest)->resolve(),
            'quotes' => LotRequestQuoteResource::collection($quotes)->resolve(),
            'failedNotifications' => BuyerRequestNotificationDelivery::query()
                ->where('lot_request_id', $lotRequest->id)
                ->where('status', 'failed')
                ->count(),
            'isAdmin' => true,
            'canRecordOffer' => $user->isAdmin() && $businesses->isNotEmpty()
                && in_array($lotRequest->status, ['published', 'pending'], true),
            'sellerBusinesses' => $businesses->map(fn (BusinessProfile $business): array => [
                'id' => $business->id,
                'business_name' => $business->business_name,
            ])->values()->all(),
            'marketListings' => $marketListings->map(fn (Market $market): array => [
                'id' => $market->id,
                'title' => $market->title,
                'lot_number' => $market->lot?->lot_number,
                'available_quantity' => $market->available_quantity ?? max((float) $market->quantity - (float) ($market->reserved_quantity ?? 0), 0),
                'unit' => $market->unit,
                'currency' => $market->currency,
            ])->values()->all(),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('sort_order')->pluck('code'),
        ]);
    }

    public function quote(Request $request, LotRequest $lotRequest): RedirectResponse
    {
        Gate::authorize('view', $lotRequest);
        abort_unless(in_array($lotRequest->status, ['published', 'pending'], true), 409);

        $validated = $request->validate([
            'business_profile_id' => ['required', 'integer', 'exists:business_profiles,id'],
            'market_id' => ['nullable', 'integer', 'exists:markets,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'unit' => ['required', Rule::in(['kg', 'KG', 'MT', 'mt'])],
            'unit_price' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'currency' => ['required', 'string', 'size:3', Rule::exists('currencies', 'code')->where('is_active', true)],
            'origin' => ['nullable', 'string', 'max:120'],
            'available_from' => ['nullable', 'date', 'after_or_equal:today'],
            'delivery_terms' => ['nullable', 'string', 'max:255'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $business = BusinessProfile::query()->findOrFail($validated['business_profile_id']);
        Gate::authorize('createQuote', [$lotRequest, $business]);

        $this->requests->submitQuote($lotRequest, $business, $request->user(), $validated);

        return back()->with('success', 'Seller offer recorded for this buyer request.');
    }

    public function updateQuote(Request $request, LotRequest $lotRequest, LotRequestQuote $quote): RedirectResponse
    {
        abort_unless((int) $quote->lot_request_id === (int) $lotRequest->id, 404);
        Gate::authorize('updateQuote', $lotRequest);

        $validated = $request->validate([
            'market_id' => ['nullable', 'integer', 'exists:markets,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'unit' => ['required', Rule::in(['kg', 'KG', 'MT', 'mt'])],
            'unit_price' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'currency' => ['required', 'string', 'size:3', Rule::exists('currencies', 'code')->where('is_active', true)],
            'origin' => ['nullable', 'string', 'max:120'],
            'available_from' => ['nullable', 'date', 'after_or_equal:today'],
            'delivery_terms' => ['nullable', 'string', 'max:255'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->requests->updateQuote($quote, $validated);

        return back()->with('success', 'Recorded seller offer updated.');
    }

    public function reviewQuote(Request $request, LotRequest $lotRequest, LotRequestQuote $quote): RedirectResponse
    {
        abort_unless((int) $quote->lot_request_id === (int) $lotRequest->id, 404);
        Gate::authorize('reviewQuote', $lotRequest);
        $validated = $request->validate(['status' => ['required', Rule::in(['accepted', 'declined'])]]);

        $this->requests->reviewQuote($lotRequest, $quote, $validated['status']);

        return back()->with('success', $validated['status'] === 'accepted'
            ? 'Quotation selected. No order or inventory reservation was created.'
            : 'Quotation declined.');
    }

    public function close(Request $request, LotRequest $lotRequest): RedirectResponse
    {
        Gate::authorize('close', $lotRequest);
        $validated = $request->validate(['status' => ['required', Rule::in(['closed', 'cancelled'])]]);

        $this->requests->close($lotRequest, $validated['status']);

        return back()->with('success', $validated['status'] === 'closed' ? 'Request closed.' : 'Request cancelled.');
    }

    public function retryNotifications(Request $request, LotRequest $lotRequest): RedirectResponse
    {
        Gate::authorize('view', $lotRequest);
        abort_unless(in_array($lotRequest->status, ['published', 'pending'], true), 409);

        $count = $this->notifications->retryFailedNotifications($lotRequest);

        return back()->with('success', $count > 0
            ? "Queued {$count} seller notification retry.".($count === 1 ? '' : 's').'.'
            : 'No failed seller notifications currently match available inventory.');
    }

    /** @return array<int, string> */
    private function coffeeTypes(): array
    {
        return CropVarietyMetadata::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name')->all();
    }

    /** @param class-string $model
     *  @return array<int, string>
     */
    private function options(string $model): array
    {
        return $model::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name')->all();
    }
}
