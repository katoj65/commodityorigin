<?php

namespace App\Http\Controllers\BuyerRequests;

use App\Http\Controllers\Controller;
use App\Http\Resources\LotRequestQuoteResource;
use App\Http\Resources\LotRequestResource;
use App\Models\CoffeeGrade;
use App\Models\CommodityOriginMetadata;
use App\Models\CropVarietyMetadata;
use App\Models\Currency;
use App\Models\LotRequest;
use App\Models\LotRequestQuote;
use App\Models\Order;
use App\Models\MarketMetadata;
use App\Models\ProcessingMetadata;
use App\Services\BuyerRequestWorkflowService;
use App\Services\PurchaseAgreementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BuyerRequestsController extends Controller
{
    private const PACKAGING_OPTIONS = ['GrainPro', 'Jute Only', 'Vacuum'];

    public function __construct(
        private readonly BuyerRequestWorkflowService $requests,
        private readonly PurchaseAgreementService $agreements,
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
                if ($request->filled('min_quantity') && (float) $value < (float) $request->input('min_quantity')) $fail('The maximum quantity must be at least the minimum quantity.');
            }],
            'origin' => ['nullable', 'string', 'max:120'],
            'destination' => ['nullable', 'string', 'max:120'],
            'grade' => ['nullable', 'string', 'max:100'],
            'variety' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                if ($request->filled('date_from') && strtotime((string) $value) < strtotime((string) $request->input('date_from'))) $fail('The end date must be on or after the start date.');
            }],
            'status' => ['nullable', Rule::in([
                'published', 'pending', 'negotiating', 'agreement_preparation', 'pending_signatures', 'fully_signed',
                'pending_due_diligence', 'awaiting_information', 'due_diligence_approved', 'acknowledged',
                'rejected', 'cancelled', 'closed', 'fulfilled', 'approved',
            ])],
            'view' => ['nullable', Rule::in(['all', 'mine', 'open', 'responses', 'closed'])],
        ]);

        $user = $request->user();
        $requests = $this->requests->publishedRequests($user, $filters);

        return Inertia::render('BuyerRequests/Index', [
            'requests' => LotRequestResource::collection($requests),
            'myActivityRequests' => LotRequestResource::collection($this->requests->userActivityRequests($user)),
            'requestStats' => $this->requests->requestStats(),
            'filters' => $filters,
            'coffeeTypes' => $this->coffeeTypes(),
            'grades' => $this->options(CoffeeGrade::class),
            'processingMethods' => $this->options(ProcessingMetadata::class),
            'origins' => CommodityOriginMetadata::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name'),
            'destinations' => MarketMetadata::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name'),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('sort_order')->pluck('code'),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', LotRequest::class);
        $validated = $request->validate([
            'submission_token' => ['required', 'uuid'],
            'market_id' => ['nullable', 'integer', Rule::exists('markets', 'id')],
            'crop_type' => ['required', 'string', 'max:100', Rule::exists('crop_variety_metadata', 'name')->where('is_active', true)],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'unit' => ['required', Rule::in(['kg', 'KG', 'MT', 'mt', 'bag', 'bags', 'BAG', 'BAGS'])],
            'variety' => ['nullable', 'string', 'max:100'],
            'grade' => ['nullable', 'string', 'max:100', Rule::exists('coffee_grades', 'name')->where('is_active', true)],
            'screen_size' => ['nullable', 'string', 'max:100'],
            'quality_specifications' => ['nullable', 'string', 'max:2000'],
            'processing_method' => ['nullable', 'string', 'max:100', Rule::exists('processing_metadata', 'name')->where('is_active', true)],
            'origin' => ['nullable', 'string', 'max:120'],
            'incoterm' => ['nullable', 'string', 'max:40'],
            'destination' => ['nullable', 'string', 'max:120'],
            'preferred_delivery_date' => ['nullable', 'date', 'after_or_equal:today'],
            'target_price' => ['nullable', 'numeric', 'gt:0', 'max:999999999'],
            'currency' => [Rule::requiredIf(fn () => $request->filled('target_price')), 'nullable', 'string', 'size:3', Rule::exists('currencies', 'code')->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $lotRequest = $this->requests->publish($validated, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Purchase request published. Matching sellers will be notified.',
                'request' => [
                    'id' => $lotRequest->id,
                    'reference' => $lotRequest->request_number,
                    'url' => route('buyer-requests.show', $lotRequest),
                ],
            ], 201);
        }

        return redirect()->route('buyer-requests.show', $lotRequest)->with('success', 'Purchase request published. Matching sellers will be notified.');
    }

    public function show(Request $request, LotRequest $lotRequest): Response
    {
        Gate::authorize('view', $lotRequest);
        $user = $request->user();
        $hasActiveInventory = $user->hasActiveInventory();
        $lotRequest->load(['user', 'createdBy', 'market'])->loadCount([
            'quotes as active_quotes_count' => fn ($query) => $query->where('status', '<>', 'withdrawn'),
        ]);
        $creatorId = (int) ($lotRequest->user_id ?? $lotRequest->created_by_user_id);
        $isRequestCreator = $creatorId === (int) $user->id;

        // Keep buyer visibility tied to this request's foreign key. Sellers get
        // only their own quotation records; the buyer receives the complete
        // request-scoped history, including withdrawn quotations.
        $requestQuotes = LotRequestQuote::query()
            ->where('lot_request_id', $lotRequest->getKey())
            ->with(['seller', 'submittedBy', 'createdBy', 'versions.submittedBy'])
            ->latest('created_at')->latest('id');
        $buyerQuotes = $isRequestCreator ? (clone $requestQuotes)->get() : collect();
        $quotes = $isRequestCreator
            ? collect()
            : (clone $requestQuotes)->where(function ($query) use ($user): void {
                $query->where('seller_user_id', $user->id)
                    ->orWhere('submitted_by_user_id', $user->id)
                    ->orWhere('created_by_user_id', $user->id);
            })->get();
        $sellerParticipations = $lotRequest->participations()->where(function ($query) use ($user): void {
            $query->where('seller_user_id', $user->id)->orWhere('accepted_by_user_id', $user->id);
        })->whereIn('status', ['interested', 'quoted'])->get();
        $isTransactionParty = $isRequestCreator || $quotes->isNotEmpty() || $sellerParticipations->isNotEmpty();

        $activity = $isTransactionParty
            ? $lotRequest->activity()->with('actor:id,first_name,last_name')->latest()->limit(100)->get()->map(fn ($event): array => [
                'id' => $event->id,
                'type' => $event->event_type,
                'message' => $event->message,
                'from_status' => $event->from_status,
                'to_status' => $event->to_status,
                'actor' => $event->actor?->name,
                'created_at' => $event->created_at?->toIso8601String(),
            ])->values()
            : collect();

        $agreement = $lotRequest->currentPurchaseAgreement()
            ->with(['quote.seller', 'quote.submittedBy', 'signatures.signer'])
            ->first();
        $agreementData = null;
        if ($agreement && Gate::allows('view', $agreement)) {
            $transactionData = $agreement->agreement_data ?? [];
            $transactionData['buyer']['name'] = data_get($transactionData, 'buyer.name')
                ?: ($lotRequest->user ?? $lotRequest->createdBy)?->name;
            $transactionData['seller']['name'] = data_get($transactionData, 'seller.name')
                ?: ($agreement->quote?->seller ?? $agreement->quote?->submittedBy)?->name;
            $agreementData = [
                'id' => $agreement->id,
                'reference' => $agreement->agreement_reference,
                'version' => $agreement->version,
                'status' => $agreement->status,
                'data' => $transactionData,
                'agreement_hash' => $agreement->agreement_hash,
                'signed_document_hash' => $agreement->signed_document_hash,
                'missing_fields' => $this->agreements->missingRequiredFields($agreement),
                'signatures' => $agreement->signatures->map(fn ($signature): array => [
                    'party_role' => $signature->party_role,
                    'signer_name' => $signature->signer_name,
                    'signer_title' => $signature->signer_title,
                    'signed_at' => $signature->signed_at?->toIso8601String(),
                ])->values(),
                'can_sign_buyer' => $isRequestCreator && $agreement->status === 'awaiting_buyer_signature',
                'can_sign_seller' => ! $isRequestCreator
                    && $agreement->status === 'awaiting_seller_signature'
                    && (int) ($agreement->quote?->seller_user_id ?? $agreement->quote?->submitted_by_user_id ?? $agreement->quote?->created_by_user_id) === (int) $user->id,
                'can_edit_terms' => $isTransactionParty
                    && ! $agreement->signatures->isNotEmpty()
                    && in_array($agreement->status, ['draft', 'awaiting_buyer_signature'], true),
                'can_request_changes' => $isTransactionParty,
            ];
        }

        return Inertia::render('BuyerRequests/Show', [
            'buyerRequest' => LotRequestResource::make($lotRequest)->resolve(),
            'quotes' => LotRequestQuoteResource::collection($quotes)->resolve(),
            'buyerQuotes' => LotRequestQuoteResource::collection($buyerQuotes)->resolve(),
            'activity' => $activity,
            'agreement' => $agreementData,
            'tradeOrder' => $agreement ? Order::query()->where('purchase_agreement_id', $agreement->id)->first(['id', 'order_number', 'status']) : null,
            'currentUserName' => trim(($user->first_name ?? '').' '.($user->last_name ?? '')) ?: $user->name,
            'currentUserId' => (int) $user->id,
            'isRequestCreator' => $isRequestCreator,
            'hasActiveInventory' => $hasActiveInventory,
            'canRespond' => ! $isRequestCreator && $quotes->contains(fn ($quote): bool => (int) ($quote->seller_user_id ?? $quote->submitted_by_user_id ?? $quote->created_by_user_id) === (int) $user->id),
            'canRecordOffer' => $hasActiveInventory && ! $isRequestCreator
                && in_array($lotRequest->status, ['published', 'pending', 'negotiating'], true),
            'canConfirmTerms' => ! $isRequestCreator && $quotes->contains(fn ($quote): bool => (int) ($quote->seller_user_id ?? $quote->submitted_by_user_id ?? $quote->created_by_user_id) === (int) $user->id),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('sort_order')->pluck('code'),
            'processingMethods' => $this->options(ProcessingMetadata::class),
            'incoterms' => $this->options(\App\Models\IncotermMetadata::class),
            'packagingOptions' => self::PACKAGING_OPTIONS,
        ]);
    }

    public function quote(Request $request, LotRequest $lotRequest): RedirectResponse
    {
        Gate::authorize('view', $lotRequest);
        $validated = $this->validateQuote($request);
        Gate::authorize('createQuote', $lotRequest);
        $this->requests->submitQuote($lotRequest, $request->user(), $validated);
        return back()->with('success', 'Your quotation was submitted.');
    }

    public function updateQuote(Request $request, LotRequest $lotRequest, LotRequestQuote $quote): RedirectResponse
    {
        abort_unless((int) $quote->lot_request_id === (int) $lotRequest->id, 404);
        Gate::authorize('updateQuote', [$lotRequest, $quote]);
        $this->requests->updateQuote($quote, $this->validateQuote($request), $request->user());
        return back()->with('success', 'Revised quotation submitted.');
    }

    public function requestQuoteChanges(Request $request, LotRequest $lotRequest, LotRequestQuote $quote): RedirectResponse
    {
        abort_unless((int) $quote->lot_request_id === (int) $lotRequest->id, 404);
        Gate::authorize('reviewQuote', $lotRequest);
        $data = $request->validate(['message' => ['required', 'string', 'min:5', 'max:3000']]);
        $this->requests->requestQuoteChanges($lotRequest, $quote, $request->user(), $data['message']);
        return back()->with('success', 'Change request sent to the seller.');
    }

    public function approveQuote(Request $request, LotRequest $lotRequest, LotRequestQuote $quote): RedirectResponse
    {
        abort_unless((int) $quote->lot_request_id === (int) $lotRequest->id, 404);
        Gate::authorize('reviewQuote', $lotRequest);
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        $this->requests->approveQuote($lotRequest, $quote, $request->user(), (int) $data['version']);
        return back()->with('success', 'Quotation accepted in principle. The seller must confirm these terms before an agreement is activated for signing.');
    }

    public function confirmQuoteTerms(Request $request, LotRequest $lotRequest, LotRequestQuote $quote): RedirectResponse
    {
        abort_unless((int) $quote->lot_request_id === (int) $lotRequest->id, 404);
        Gate::authorize('confirmQuoteTerms', [$lotRequest, $quote]);
        $confirmed = $this->requests->confirmQuoteTerms($lotRequest, $quote, $request->user());
        $agreement = $this->agreements->createFromApprovedQuote($lotRequest, $confirmed, $request->user());
        return back()->with('success', 'Both parties agreed to the quotation. Agreement '.$agreement->agreement_reference.' is ready for signatures.');
    }

    public function withdrawQuote(Request $request, LotRequest $lotRequest, LotRequestQuote $quote): RedirectResponse
    {
        abort_unless((int) $quote->lot_request_id === (int) $lotRequest->id, 404);
        Gate::authorize('withdrawQuote', [$lotRequest, $quote]);
        $this->requests->withdrawQuote($lotRequest, $quote, $request->user());
        return back()->with('success', 'Quotation withdrawn.');
    }

    public function reviewQuote(Request $request, LotRequest $lotRequest, LotRequestQuote $quote): RedirectResponse
    {
        abort_unless((int) $quote->lot_request_id === (int) $lotRequest->id, 404);
        Gate::authorize('reviewQuote', $lotRequest);
        $data = $request->validate(['status' => ['required', Rule::in(['accepted', 'declined'])], 'version' => ['nullable', 'integer', 'min:1'], 'message' => ['nullable', 'string', 'max:3000']]);
        if ($data['status'] === 'accepted') {
            $this->requests->approveQuote($lotRequest, $quote, $request->user(), (int) ($data['version'] ?? $quote->current_version));
            return back()->with('success', 'Quotation accepted in principle. The seller must confirm these terms before an agreement is activated for signing.');
        }
        $this->requests->declineQuote($lotRequest, $quote, $request->user(), $data['message'] ?? null);
        return back()->with('success', 'Quotation declined.');
    }

    public function close(Request $request, LotRequest $lotRequest): RedirectResponse
    {
        Gate::authorize('close', $lotRequest);
        $data = $request->validate(['status' => ['required', Rule::in(['closed', 'cancelled'])]]);
        $this->requests->close($lotRequest, $data['status'], $request->user());
        return back()->with('success', 'Purchase request '.$data['status'].'.');
    }

    /** @return array<string, mixed> */
    private function validateQuote(Request $request): array
    {
        return $request->validate([
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'unit' => ['required', Rule::in(['kg', 'KG', 'MT', 'mt', 'bag', 'bags', 'BAG', 'BAGS'])],
            'unit_price' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'currency' => ['required', 'string', 'size:3', Rule::exists('currencies', 'code')->where('is_active', true)],
            'origin' => ['nullable', 'string', 'max:120'],
            'available_from' => ['nullable', 'date', 'after_or_equal:today'],
            'delivery_terms' => ['nullable', 'string', 'max:1000'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'quality_specifications' => ['nullable', 'string', 'max:3000'],
            'processing_method' => ['nullable', 'string', 'max:100'],
            'destination' => ['nullable', 'string', 'max:120'],
            'incoterm' => ['nullable', 'string', 'max:40'],
            'expected_delivery_date' => ['nullable', 'date', 'after_or_equal:today'],
            'payment_terms' => ['nullable', 'string', 'max:3000'],
            'packaging' => ['nullable', 'string', 'max:2000'],
            'quality_conditions' => ['nullable', 'string', 'max:3000'],
            'inspection_conditions' => ['nullable', 'string', 'max:3000'],
            'additional_conditions' => ['nullable', 'string', 'max:3000'],
        ]);
    }

    /** @return array<int, string> */
    private function coffeeTypes(): array
    {
        return CropVarietyMetadata::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name')->all();
    }

    /** @param class-string $model @return array<int, string> */
    private function options(string $model): array
    {
        return $model::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name')->all();
    }
}
