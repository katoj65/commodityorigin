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
use App\Models\MarketMetadata;
use App\Models\ProcessingMetadata;
use App\Services\BusinessAccessService;
use App\Services\BuyerRequestWorkflowService;
use App\Services\BuyerRequestNotificationService;
use App\Services\PurchaseAgreementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BuyerRequestsController extends Controller
{
    public function __construct(
        private readonly BuyerRequestWorkflowService $requests,
        private readonly BuyerRequestNotificationService $notifications,
        private readonly BusinessAccessService $businessAccess,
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
        ]);

        $user = $request->user();
        $requests = $user->isAdmin()
            ? $this->requests->requestsForAdmin($filters)
            : $this->requests->publishedRequests($user, $filters);

        return Inertia::render('BuyerRequests/Index', [
            'requests' => LotRequestResource::collection($requests),
            'filters' => $filters,
            'isAdmin' => $user->isAdmin(),
            'hasAuthorizedBusiness' => $user->isAdmin() || $this->businessAccess->profilesFor($user)->isNotEmpty(),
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
            'incoterm' => ['nullable', 'string', 'max:40'],
            'destination' => ['nullable', 'string', 'max:120'],
            'preferred_delivery_date' => ['nullable', 'date', 'after_or_equal:today'],
            'target_price' => ['nullable', 'numeric', 'gt:0', 'max:999999999'],
            'currency' => [Rule::requiredIf(fn () => $request->filled('target_price')), 'nullable', 'string', 'size:3', Rule::exists('currencies', 'code')->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $user = $request->user();
        if (! $user->isAdmin()) {
            $profiles = $this->businessAccess->profilesFor($user);
            $selectedId = $request->integer('business_profile_id');
            $business = $selectedId
                ? $profiles->firstWhere('id', $selectedId)
                : ($profiles->first(fn (BusinessProfile $profile) => (int) $profile->user_id === (int) $user->id) ?? ($profiles->count() === 1 ? $profiles->first() : null));
            if (! $business) {
                throw ValidationException::withMessages(['business_profile_id' => 'An authorised business is required. Ask an administrator to link or identify your business.']);
            }
            $validated['business_profile_id'] = $business->id;
        } elseif (! empty($validated['business_profile_id'])) {
            BusinessProfile::query()->findOrFail($validated['business_profile_id']);
        }

        $lotRequest = $this->requests->publish($validated, $user);
        return redirect()->route('buyer-requests.show', $lotRequest)->with('success', 'Purchase request published. Matching sellers will be notified.');
    }

    public function show(Request $request, LotRequest $lotRequest): Response
    {
        Gate::authorize('view', $lotRequest);
        $user = $request->user();
        $participantBusinesses = $user->isAdmin()
            ? BusinessProfile::query()->orderBy('business_name')->get()
            : $this->businessAccess->profilesFor($user);
        $businessIds = $participantBusinesses->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $lotRequest->load('businessProfile')->loadCount('quotes');
        $creatorId = (int) ($lotRequest->user_id ?? $lotRequest->created_by_user_id);
        $isRequestCreator = $creatorId === (int) $user->id;
        $isRequestingPartyParticipant = $isRequestCreator || (! $user->isAdmin() && $lotRequest->businessProfile
            && $this->businessAccess->canManage($user, $lotRequest->businessProfile));
        $quoteQuery = $lotRequest->quotes()->with(['businessProfile', 'versions.submittedBy']);
        if (! $user->isAdmin() && ! $isRequestingPartyParticipant) $quoteQuery->whereIn('business_profile_id', $businessIds);
        $quotes = $quoteQuery->get();

        $activityQuery = $lotRequest->activity()->with(['actor:id,first_name,last_name', 'businessProfile:id,business_name', 'quote:id,business_profile_id,status,current_version']);
        if (! $user->isAdmin() && ! $isRequestingPartyParticipant) {
            $activityQuery->where(fn ($query) => $query->whereNull('business_profile_id')->orWhereIn('business_profile_id', $businessIds));
        }
        $activity = $activityQuery->latest()->limit(100)->get()->map(fn ($event): array => [
            'id' => $event->id,
            'type' => $event->event_type,
            'message' => $event->message,
            'from_status' => $event->from_status,
            'to_status' => $event->to_status,
            'actor' => $event->actor?->name,
            'business_name' => $event->businessProfile?->business_name,
            'created_at' => $event->created_at?->toIso8601String(),
        ])->values();

        $participations = $lotRequest->participations()->whereIn('business_profile_id', $businessIds)->whereIn('status', ['interested', 'quoted'])->get();
        $agreement = $lotRequest->currentPurchaseAgreement()
            ->with(['quote.businessProfile', 'signatures.businessProfile', 'dueDiligenceReview'])
            ->first();
        $agreementData = null;
        if ($agreement) {
            $canViewAgreement = Gate::allows('view', $agreement);
            if ($canViewAgreement) {
                $agreementData = [
                    'id' => $agreement->id,
                    'seller_business_profile_id' => $agreement->quote?->business_profile_id,
                    'reference' => $agreement->agreement_reference,
                    'version' => $agreement->version,
                    'status' => $agreement->status,
                    'data' => $agreement->agreement_data,
                    'agreement_hash' => $agreement->agreement_hash,
                    'signed_document_hash' => $agreement->signed_document_hash,
                    'missing_fields' => app(PurchaseAgreementService::class)->missingRequiredFields($agreement),
                    'signatures' => $agreement->signatures->map(fn ($signature): array => [
                        'party_role' => $signature->party_role,
                        'business_name' => $signature->businessProfile?->business_name,
                        'signer_name' => $signature->signer_name,
                        'signer_title' => $signature->signer_title,
                        'signed_at' => $signature->signed_at?->toIso8601String(),
                    ])->values(),
                    'can_sign_buyer' => $isRequestingPartyParticipant && (int) $lotRequest->business_profile_id > 0,
                    'can_sign_seller' => ! $user->isAdmin() && $participantBusinesses->contains(fn (BusinessProfile $business): bool => (int) $business->id === (int) $agreement->quote?->business_profile_id)
                        && $participations->contains(fn ($participation): bool => (int) $participation->business_profile_id === (int) $agreement->quote?->business_profile_id),
                    'can_edit_terms' => $user->isAdmin() && ! $agreement->signatures->isNotEmpty(),
                    'can_request_changes' => $isRequestCreator || (! $user->isAdmin()
                        && $participantBusinesses->contains(fn (BusinessProfile $business): bool => (int) $business->id === (int) $agreement->quote?->business_profile_id)
                        && $participations->contains(fn ($participation): bool => (int) $participation->business_profile_id === (int) $agreement->quote?->business_profile_id)),
                    'review' => $agreement->dueDiligenceReview ? [
                        'status' => $agreement->dueDiligenceReview->status,
                        'message' => $agreement->dueDiligenceReview->request_message,
                        'requested_from_role' => $agreement->dueDiligenceReview->requested_from_role,
                    ] : null,
                ];
            }
        }

        return Inertia::render('BuyerRequests/Show', [
            'buyerRequest' => LotRequestResource::make($lotRequest)->resolve(),
            'quotes' => LotRequestQuoteResource::collection($quotes)->resolve(),
            'activity' => $activity,
            'agreement' => $agreementData,
            'participation' => $participations->first() ? ['status' => $participations->first()->status] : null,
            'participatingBusinessIds' => $participations->pluck('business_profile_id')->map(fn ($id): int => (int) $id)->values(),
            'failedNotifications' => $user->isAdmin()
                ? BuyerRequestNotificationDelivery::query()->where('lot_request_id', $lotRequest->id)->where('status', 'failed')->count()
                : 0,
            'isAdmin' => $user->isAdmin(),
            'currentUserName' => trim(($user->first_name ?? '').' '.($user->last_name ?? '')) ?: $user->name,
            'isRequestCreator' => $isRequestCreator,
            'isRequestingPartyParticipant' => $isRequestingPartyParticipant,
            'canRespond' => ! $user->isAdmin() && ! $isRequestCreator && $participations->isNotEmpty(),
            'canAcceptInterest' => ! $user->isAdmin() && ! $isRequestCreator
                && (! $lotRequest->business_profile_id || ! in_array((int) $lotRequest->business_profile_id, $businessIds, true))
                && collect($businessIds)->diff($participations->pluck('business_profile_id')->map(fn ($id): int => (int) $id)->all())->isNotEmpty()
                && in_array($lotRequest->status, ['published', 'pending', 'negotiating'], true),
            'canRecordOffer' => ! $user->isAdmin() && ! $isRequestCreator && $participations->isNotEmpty()
                && in_array($lotRequest->status, ['published', 'pending', 'negotiating'], true),
            'participantBusinesses' => $participantBusinesses->map(fn (BusinessProfile $business): array => ['id' => $business->id, 'business_name' => $business->business_name])->values()->all(),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('sort_order')->pluck('code'),
            'processingMethods' => $this->options(ProcessingMetadata::class),
            'incoterms' => $this->options(\App\Models\IncotermMetadata::class),
        ]);
    }

    public function acceptInterest(Request $request, LotRequest $lotRequest): RedirectResponse
    {
        Gate::authorize('view', $lotRequest);
        $business = $this->businessForActor($request, $request->validate(['business_profile_id' => ['nullable', 'integer', 'exists:business_profiles,id']])['business_profile_id'] ?? null);
        Gate::authorize('participate', [$lotRequest, $business]);
        $this->requests->acceptInterest($lotRequest, $business, $request->user());
        return back()->with('success', 'Your business accepted interest in this purchase request.');
    }

    public function quote(Request $request, LotRequest $lotRequest): RedirectResponse
    {
        Gate::authorize('view', $lotRequest);
        $validated = $this->validateQuote($request);
        $business = $this->businessForActor($request, $validated['business_profile_id'] ?? null);
        Gate::authorize('createQuote', [$lotRequest, $business]);
        $this->requests->submitQuote($lotRequest, $business, $request->user(), $validated);
        return back()->with('success', 'Your quotation was submitted.');
    }

    public function updateQuote(Request $request, LotRequest $lotRequest, LotRequestQuote $quote): RedirectResponse
    {
        abort_unless((int) $quote->lot_request_id === (int) $lotRequest->id, 404);
        Gate::authorize('updateQuote', [$lotRequest, $quote]);
        $this->requests->updateQuote($quote, $this->validateQuote($request, false), $request->user());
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
        $approved = $this->requests->approveQuote($lotRequest, $quote, $request->user(), (int) $data['version']);
        $agreement = $this->agreements->createFromApprovedQuote($lotRequest, $approved, $request->user());
        return back()->with('success', 'Quotation approved and agreement '.$agreement->agreement_reference.' prepared for review.');
    }

    public function withdrawQuote(Request $request, LotRequest $lotRequest, LotRequestQuote $quote): RedirectResponse
    {
        abort_unless((int) $quote->lot_request_id === (int) $lotRequest->id, 404);
        Gate::authorize('updateQuote', [$lotRequest, $quote]);
        $this->requests->withdrawQuote($lotRequest, $quote, $request->user());
        return back()->with('success', 'Quotation withdrawn.');
    }

    public function reviewQuote(Request $request, LotRequest $lotRequest, LotRequestQuote $quote): RedirectResponse
    {
        abort_unless((int) $quote->lot_request_id === (int) $lotRequest->id, 404);
        Gate::authorize('reviewQuote', $lotRequest);
        $data = $request->validate(['status' => ['required', Rule::in(['accepted', 'declined'])], 'version' => ['nullable', 'integer', 'min:1'], 'message' => ['nullable', 'string', 'max:3000']]);
        if ($data['status'] === 'accepted') {
            $approved = $this->requests->approveQuote($lotRequest, $quote, $request->user(), (int) ($data['version'] ?? $quote->current_version));
            $agreement = $this->agreements->createFromApprovedQuote($lotRequest, $approved, $request->user());
            return back()->with('success', 'Quotation approved and agreement '.$agreement->agreement_reference.' prepared.');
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

    public function retryNotifications(Request $request, LotRequest $lotRequest): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        Gate::authorize('view', $lotRequest);
        $count = $this->notifications->retryFailedNotifications($lotRequest);
        return back()->with('success', $count ? "Queued {$count} seller notification retries." : 'No failed notifications currently match inventory.');
    }

    /** @return array<string, mixed> */
    private function validateQuote(Request $request, bool $requireBusiness = true): array
    {
        return $request->validate([
            'business_profile_id' => [$requireBusiness ? 'required' : 'nullable', 'integer', 'exists:business_profiles,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'unit' => ['required', Rule::in(['kg', 'KG', 'MT', 'mt'])],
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

    private function businessForActor(Request $request, ?int $businessId): BusinessProfile
    {
        $actor = $request->user();
        if ($actor->isAdmin()) {
            if (! $businessId) throw ValidationException::withMessages(['business_profile_id' => 'Choose the seller business for this administrator-recorded offer.']);
            return BusinessProfile::query()->findOrFail($businessId);
        }

        $profiles = $this->businessAccess->profilesFor($actor);
        $business = $businessId
            ? $profiles->firstWhere('id', $businessId)
            : ($profiles->first(fn (BusinessProfile $profile) => (int) $profile->user_id === (int) $actor->id) ?? ($profiles->count() === 1 ? $profiles->first() : null));
        if (! $business) throw ValidationException::withMessages(['business_profile_id' => 'Select a business account you own or actively represent.']);
        return $business;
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
