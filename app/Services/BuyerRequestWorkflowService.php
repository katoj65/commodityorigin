<?php

namespace App\Services;

use App\Models\LotRequest;
use App\Models\LotRequestParticipation;
use App\Models\LotRequestQuote;
use App\Models\LotRequestQuoteVersion;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BuyerRequestWorkflowService
{
    public function __construct(
        private readonly BuyerRequestNotificationService $notifications,
        private readonly LotRequestActivityService $activity,
    ) {
    }

    /** @param array<string, mixed> $data */
    public function publish(array $data, User $buyer): LotRequest
    {
        $existing = LotRequest::query()->where('submission_token', $data['submission_token'])->first();
        if ($existing) {
            if ($this->requestCreatorId($existing) !== (int) $buyer->id) {
                throw ValidationException::withMessages(['submission_token' => 'This submission token is already associated with another purchase request.']);
            }
            return $existing;
        }

        try {
            $request = DB::transaction(function () use ($data, $buyer): LotRequest {
                $existing = LotRequest::query()->where('submission_token', $data['submission_token'])->first();
                if ($existing) {
                    if ($this->requestCreatorId($existing) !== (int) $buyer->id) {
                        throw ValidationException::withMessages(['submission_token' => 'This submission token is already associated with another purchase request.']);
                    }
                    return $existing;
                }

                return LotRequest::query()->create([
                    'user_id' => $buyer->id,
                    'created_by_user_id' => $buyer->id,
                    'request_number' => $this->newReference(),
                    'submission_token' => $data['submission_token'],
                    'crop_type' => $data['crop_type'],
                    'variety' => $data['variety'] ?? null,
                    'grade' => $data['grade'] ?? null,
                    'screen_size' => $data['screen_size'] ?? null,
                    'quality_specifications' => $data['quality_specifications'] ?? null,
                    'processing_method' => $data['processing_method'] ?? null,
                    'origin' => $data['origin'] ?? null,
                    'incoterm' => $data['incoterm'] ?? null,
                    'destination' => $data['destination'] ?? null,
                    'port' => $data['destination'] ?? null,
                    'preferred_delivery_date' => $data['preferred_delivery_date'] ?? null,
                    'target_price' => $data['target_price'] ?? null,
                    'currency' => $data['currency'] ?? null,
                    'amount' => $data['amount'] ?? null,
                    'quantity' => $data['quantity'],
                    'unit' => strtolower($data['unit']),
                    'notes' => $data['notes'] ?? null,
                    'status' => 'published',
                    'published_at' => now(),
                ]);
            });
        } catch (QueryException $exception) {
            $request = LotRequest::query()->where('submission_token', $data['submission_token'])->first();
            if (! $request) throw $exception;
            if ($this->requestCreatorId($request) !== (int) $buyer->id) {
                throw ValidationException::withMessages(['submission_token' => 'This submission token is already associated with another purchase request.']);
            }
        }

        if ((int) $request->created_by_user_id === (int) $buyer->id) {
            $this->activity->record($request, $buyer, 'request_published', 'Purchase request published.', null, 'published', eventKey: 'request-published-'.$request->id);
            $this->notifications->queueMatchingSellerNotifications($request);
        }

        return $request->refresh();
    }

    /** @param array<string, mixed> $filters */
    public function publishedRequests(User $participant, array $filters): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)->where(function (Builder $query) use ($participant): void {
            $query->where('user_id', $participant->id)
                ->orWhere(fn (Builder $legacy): Builder => $legacy->whereNull('user_id')->where('created_by_user_id', $participant->id))
                ->orWhere(function (Builder $open): void {
                    $open->whereIn('status', ['published', 'pending', 'negotiating']);
                })
                ->orWhereHas('participations', fn (Builder $participation): Builder => $participation
                    ->where('seller_user_id', $participant->id)
                    ->orWhere('accepted_by_user_id', $participant->id))
                ->orWhereHas('quotes', fn (Builder $quote): Builder => $quote
                    ->where('seller_user_id', $participant->id)
                    ->orWhere('submitted_by_user_id', $participant->id)
                    ->orWhere('created_by_user_id', $participant->id));
        })
            ->withCount(['quotes as active_quotes_count' => fn (Builder $quotes): Builder => $quotes->where('status', '<>', 'withdrawn')])
            ->with(['user', 'createdBy'])->latest('published_at')->paginate(20)->withQueryString();
    }

    /** @param array<string, mixed> $data */
    public function submitQuote(LotRequest $lotRequest, User $actor, array $data): LotRequestQuote
    {
        unset($data['market_id']);

        $quote = DB::transaction(function () use ($lotRequest, $actor, $data): LotRequestQuote {
            $request = LotRequest::query()->lockForUpdate()->findOrFail($lotRequest->id);
            if (! $actor->hasActiveInventory() || $this->requestCreatorId($request) === (int) $actor->id) {
                throw ValidationException::withMessages(['request' => 'An active inventory is required, and the request creator cannot submit a competing quotation.']);
            }
            if (! in_array($request->status, ['published', 'pending', 'negotiating'], true)) {
                throw ValidationException::withMessages(['request' => 'This request is closed to new quotations.']);
            }

            $existingQuote = LotRequestQuote::query()->where('lot_request_id', $request->id)
                ->where('status', '<>', 'withdrawn')
                ->where(fn ($query) => $query->where('seller_user_id', $actor->id)
                    ->orWhere('submitted_by_user_id', $actor->id)
                    ->orWhere('created_by_user_id', $actor->id))
                ->first();
            if ($existingQuote) {
                throw ValidationException::withMessages(['quote' => 'You have already submitted a quotation. Revise it if the buyer requests changes.']);
            }

            $participation = LotRequestParticipation::query()
                ->where('lot_request_id', $request->id)
                ->where('seller_user_id', $actor->id)
                ->lockForUpdate()
                ->first();
            $values = $this->quoteValues($data);
            $values['lot_request_id'] = $request->id;
            $values['seller_user_id'] = $actor->id;
            $values['created_by_user_id'] = null;
            $values['submitted_by_user_id'] = $actor->id;
            $values['current_version'] = 1;
            $values['status'] = 'submitted';
            $quote = LotRequestQuote::query()->create($values);

            if (! $participation) {
                $participation = new LotRequestParticipation([
                    'lot_request_id' => $request->id,
                    'seller_user_id' => $actor->id,
                ]);
            }
            $participation->fill([
                'seller_user_id' => $actor->id,
                'accepted_by_user_id' => $actor->id,
                'status' => 'quoted',
                'accepted_at' => $participation->accepted_at ?? now(),
            ])->save();

            $this->snapshotQuote($quote, $actor, 1, 'submitted');

            return $quote->refresh();
        });

        $message = sprintf(
            '%s submitted %s %s at %s %s per %s (total %s %s).',
            $actor->name,
            number_format((float) $quote->quantity, 3, '.', ','),
            $quote->unit,
            $quote->currency,
            number_format((float) $quote->unit_price, 4, '.', ','),
            $quote->unit,
            $quote->currency,
            number_format((float) $quote->total_value, 2, '.', ','),
        );
        $this->activity->record($lotRequest, $actor, 'quotation_submitted', $message, null, $quote->status, $quote, ['version' => $quote->current_version], 'quote-submitted-'.$quote->id.'-v'.$quote->current_version);
        return $quote;
    }

    /** @param array<string, mixed> $data */
    public function updateQuote(LotRequestQuote $quote, array $data, User $actor): LotRequestQuote
    {
        unset($data['market_id']);
        $result = DB::transaction(function () use ($quote, $data, $actor): array {
            $request = LotRequest::query()->lockForUpdate()->findOrFail($quote->lot_request_id);
            $lockedQuote = LotRequestQuote::query()->lockForUpdate()->findOrFail($quote->id);
            if ($this->quoteSellerId($lockedQuote) !== (int) $actor->id) {
                throw ValidationException::withMessages(['quote' => 'Only the user who submitted this quotation can revise it.']);
            }
            if (! in_array($request->status, ['published', 'pending', 'negotiating'], true)
                || $this->requestCreatorId($request) === (int) $actor->id
                || ! in_array($lockedQuote->status, ['changes_requested'], true)) {
                throw ValidationException::withMessages(['quote' => 'Only an active quotation requested for revision can be changed.']);
            }
            if ($lockedQuote->valid_until && $lockedQuote->valid_until->lt(today()) && blank($data['valid_until'] ?? null)) {
                throw ValidationException::withMessages(['valid_until' => 'A revised quotation must include a new validity date because the previous version has expired.']);
            }

            $version = max((int) $lockedQuote->current_version, 1);
            $this->snapshotQuote($lockedQuote, $actor, $version, $lockedQuote->status);
            $nextVersion = $version + 1;
            $lockedQuote->update([
                ...$this->quoteValues($data),
                'unit' => strtolower($data['unit']),
                'current_version' => $nextVersion,
                'submitted_by_user_id' => $actor->id,
                'seller_user_id' => $actor->id,
                'status' => 'revised',
            ]);
            $this->snapshotQuote($lockedQuote->refresh(), $actor, $nextVersion, 'revised');
            $request->update(['status' => 'negotiating']);

            return [$request->refresh(), $lockedQuote->refresh(), $nextVersion];
        });

        [$request, $updated, $version] = $result;
        $message = sprintf(
            '%s revised the quotation to %s %s at %s %s per %s (total %s %s).',
            $actor->name,
            number_format((float) $updated->quantity, 3, '.', ','),
            $updated->unit,
            $updated->currency,
            number_format((float) $updated->unit_price, 4, '.', ','),
            $updated->unit,
            $updated->currency,
            number_format((float) $updated->total_value, 2, '.', ','),
        );
        $this->activity->record($request, $actor, 'quotation_revised', $message, 'changes_requested', 'revised', $updated, ['version' => $version], 'quote-revised-'.$updated->id.'-v'.$version);
        return $updated;
    }

    public function confirmQuoteTerms(LotRequest $request, LotRequestQuote $quote, User $seller): LotRequestQuote
    {
        $confirmed = DB::transaction(function () use ($request, $quote, $seller): LotRequestQuote {
            $lockedRequest = LotRequest::query()->lockForUpdate()->findOrFail($request->id);
            $lockedQuote = LotRequestQuote::query()->lockForUpdate()->findOrFail($quote->id);
            if ($this->quoteSellerId($lockedQuote) !== (int) $seller->id
                || $this->requestCreatorId($lockedRequest) === (int) $seller->id
                || (int) $lockedQuote->lot_request_id !== (int) $lockedRequest->id
                || $lockedRequest->status !== 'agreement_preparation'
                || ! in_array($lockedQuote->status, ['approved', 'terms_agreed'], true)
                || (int) $lockedQuote->current_version < 1) {
                throw ValidationException::withMessages(['quote' => 'Only the responding user can confirm the buyer-approved quotation terms.']);
            }

            $version = LotRequestQuoteVersion::query()
                ->where('lot_request_quote_id', $lockedQuote->id)
                ->where('version', $lockedQuote->current_version)
                ->lockForUpdate()
                ->firstOrFail();
            if ($lockedQuote->status === 'terms_agreed' && $version->status === 'terms_agreed') {
                return $lockedQuote;
            }
            if ($lockedQuote->status !== 'approved' || $version->status !== 'approved') {
                throw ValidationException::withMessages(['quote' => 'The approved quotation version is no longer available for confirmation.']);
            }

            $lockedQuote->update(['status' => 'terms_agreed']);
            $version->update(['status' => 'terms_agreed']);
            return $lockedQuote->refresh();
        });

        $this->activity->record($request, $seller, 'quotation_terms_agreed', $seller->name.' confirmed the buyer-approved quotation terms.', 'approved', 'terms_agreed', $confirmed, ['version' => $confirmed->current_version], 'quote-terms-agreed-'.$confirmed->id.'-v'.$confirmed->current_version);
        return $confirmed;
    }

    public function requestQuoteChanges(LotRequest $request, LotRequestQuote $quote, User $buyer, string $message): LotRequestQuote
    {
        $updated = DB::transaction(function () use ($request, $quote, $buyer, $message): LotRequestQuote {
            $lockedRequest = LotRequest::query()->lockForUpdate()->findOrFail($request->id);
            $lockedQuote = LotRequestQuote::query()->lockForUpdate()->findOrFail($quote->id);
            if ($this->requestCreatorId($lockedRequest) !== (int) $buyer->id
                || (int) $lockedQuote->lot_request_id !== (int) $lockedRequest->id
                || ! in_array($lockedRequest->status, ['published', 'pending', 'negotiating'], true)
                || ! in_array($lockedQuote->status, ['submitted', 'revised'], true)) {
                throw ValidationException::withMessages(['quote' => 'This quotation is no longer available for negotiation.']);
            }

            $lockedQuote->update(['status' => 'changes_requested']);
            $lockedRequest->update(['status' => 'negotiating']);
            return $lockedQuote->refresh();
        });

        $this->activity->record($request, $buyer, 'quotation_changes_requested', $message, $quote->status, 'changes_requested', $updated, ['version' => $updated->current_version]);
        return $updated;
    }

    public function withdrawQuote(LotRequest $request, LotRequestQuote $quote, User $seller): void
    {
        [$previousStatus, $withdrawnQuote] = DB::transaction(function () use ($request, $quote, $seller): array {
            $lockedRequest = LotRequest::query()->lockForUpdate()->findOrFail($request->id);
            $lockedQuote = LotRequestQuote::query()->lockForUpdate()->findOrFail($quote->id);
            if ($this->quoteSellerId($lockedQuote) !== (int) $seller->id
                || $this->requestCreatorId($lockedRequest) === (int) $seller->id
            ) {
                throw ValidationException::withMessages(['quote' => 'Only the user who submitted this quotation can withdraw it.']);
            }
            if ((int) $lockedQuote->lot_request_id !== (int) $lockedRequest->id
                || ! in_array($lockedRequest->status, ['published', 'pending', 'negotiating'], true)
                || ! in_array($lockedQuote->status, ['submitted', 'revised', 'changes_requested'], true)) {
                throw ValidationException::withMessages(['quote' => 'This quotation can no longer be withdrawn.']);
            }
            $previousStatus = $lockedQuote->status;
            $lockedQuote->update(['status' => 'withdrawn', 'withdrawn_at' => now()]);

            return [$previousStatus, $lockedQuote->refresh()];
        });

        $this->activity->record(
            $request,
            $seller,
            'quotation_withdrawn',
            $seller->name.' withdrew a quotation from purchase request '.$request->request_number.'.',
            $previousStatus,
            'withdrawn',
            $withdrawnQuote,
            ['withdrawn_at' => $withdrawnQuote->withdrawn_at?->toIso8601String()],
            'quote-withdrawn-'.$withdrawnQuote->id,
        );
    }

    public function approveQuote(LotRequest $request, LotRequestQuote $quote, User $buyer, int $version): LotRequestQuote
    {
        $approved = DB::transaction(function () use ($request, $quote, $buyer, $version): LotRequestQuote {
            $lockedRequest = LotRequest::query()->lockForUpdate()->findOrFail($request->id);
            $lockedQuote = LotRequestQuote::query()->lockForUpdate()->findOrFail($quote->id);
            if ($this->requestCreatorId($lockedRequest) !== (int) $buyer->id
                || (int) $lockedQuote->lot_request_id !== (int) $lockedRequest->id
                || ! in_array($lockedRequest->status, ['published', 'pending', 'negotiating'], true)
                || ! in_array($lockedQuote->status, ['submitted', 'revised'], true)
                || (int) $lockedQuote->current_version !== $version
                || ($lockedQuote->valid_until && $lockedQuote->valid_until->lt(today()))) {
                throw ValidationException::withMessages(['quote' => 'Only the current, valid quotation version can be approved.']);
            }

            $versionRecord = LotRequestQuoteVersion::query()->where('lot_request_quote_id', $lockedQuote->id)->where('version', $version)->lockForUpdate()->firstOrFail();
            $lockedQuote->update(['status' => 'approved']);
            $versionRecord->update(['status' => 'approved']);
            $lockedRequest->update(['status' => 'agreement_preparation']);
            return $lockedQuote->refresh();
        });

        $this->activity->record($request, $buyer, 'quotation_approved', 'Buyer approved quotation version '.$version.'.', $request->status, 'agreement_preparation', $approved, ['version' => $version]);
        return $approved;
    }

    public function declineQuote(LotRequest $request, LotRequestQuote $quote, User $buyer, ?string $message = null): LotRequestQuote
    {
        $updated = DB::transaction(function () use ($request, $quote, $buyer): LotRequestQuote {
            $lockedRequest = LotRequest::query()->lockForUpdate()->findOrFail($request->id);
            $lockedQuote = LotRequestQuote::query()->lockForUpdate()->findOrFail($quote->id);
            if ($this->requestCreatorId($lockedRequest) !== (int) $buyer->id
                || (int) $lockedQuote->lot_request_id !== (int) $lockedRequest->id
                || ! in_array($lockedRequest->status, ['published', 'pending', 'negotiating'], true)
                || ! in_array($lockedQuote->status, ['submitted', 'revised'], true)) {
                throw ValidationException::withMessages(['quote' => 'This quotation is no longer available for review.']);
            }
            $lockedQuote->update(['status' => 'rejected']);
            return $lockedQuote->refresh();
        });
        $this->activity->record($request, $buyer, 'quotation_rejected', $message ?: 'Buyer declined the quotation.', $quote->status, 'rejected', $updated);
        return $updated;
    }

    public function close(LotRequest $lotRequest, string $status, User $actor): LotRequest
    {
        $request = DB::transaction(function () use ($lotRequest, $status, $actor): LotRequest {
            $lockedRequest = LotRequest::query()->lockForUpdate()->findOrFail($lotRequest->id);
            if ($this->requestCreatorId($lockedRequest) !== (int) $actor->id) {
                throw ValidationException::withMessages(['status' => 'Only the request creator can close or cancel this purchase request.']);
            }
            if (! in_array($status, ['closed', 'cancelled'], true)
                || ! in_array($lockedRequest->status, ['published', 'pending', 'negotiating'], true)) {
                throw ValidationException::withMessages(['status' => 'This request cannot transition to the selected status.']);
            }
            if ($lockedRequest->purchaseAgreements()->whereIn('status', ['awaiting_buyer_signature', 'awaiting_seller_signature', 'fully_signed', 'pending_due_diligence'])->exists()) {
                throw ValidationException::withMessages(['status' => 'A request with an agreement in progress must be handled through the transaction workflow.']);
            }
            $old = $lockedRequest->status;
            $lockedRequest->update(['status' => $status]);
            return $lockedRequest->refresh()->setAttribute('previous_status_for_event', $old);
        });

        $this->activity->record($request, $actor, 'request_'.$status, 'Purchase request '.$status.'.', $request->getAttribute('previous_status_for_event'), $status);
        return $request;
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function quoteValues(array $data): array
    {
        $keys = [
            'quantity', 'unit', 'unit_price', 'currency', 'origin', 'available_from', 'delivery_terms',
            'valid_until', 'notes', 'quality_specifications', 'processing_method', 'destination', 'incoterm',
            'expected_delivery_date', 'payment_terms', 'packaging', 'quality_conditions', 'inspection_conditions',
            'additional_conditions',
        ];
        $values = array_intersect_key($data, array_flip($keys));
        if (isset($values['quantity'], $values['unit_price'])) {
            $values['total_value'] = round((float) $values['quantity'] * (float) $values['unit_price'], 4);
        }
        if (isset($values['unit'])) $values['unit'] = strtolower((string) $values['unit']);
        return $values;
    }

    private function snapshotQuote(LotRequestQuote $quote, User $actor, int $version, string $status): LotRequestQuoteVersion
    {
        $snapshot = $quote->only([
            'quantity', 'unit', 'unit_price', 'total_value', 'currency', 'origin', 'available_from', 'delivery_terms',
            'valid_until', 'notes', 'quality_specifications', 'processing_method', 'destination', 'incoterm',
            'expected_delivery_date', 'payment_terms', 'packaging', 'quality_conditions', 'inspection_conditions',
            'additional_conditions',
        ]);
        return LotRequestQuoteVersion::query()->firstOrCreate(
            ['lot_request_quote_id' => $quote->id, 'version' => $version],
            ['submitted_by_user_id' => $actor->id, 'quote_data' => $snapshot, 'status' => $status, 'submitted_at' => now()],
        );
    }

    /** @param array<string, mixed> $filters */
    private function filteredQuery(array $filters): Builder
    {
        return LotRequest::query()
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(fn (Builder $nested) => $nested->where('request_number', 'like', '%'.$search.'%')
                    ->orWhere('crop_type', 'like', '%'.$search.'%')
                    ->orWhere('variety', 'like', '%'.$search.'%')
                    ->orWhere('grade', 'like', '%'.$search.'%'));
            })
            ->when($filters['coffee_type'] ?? null, fn (Builder $query, string $type) => $query->where('crop_type', $type))
            ->when($filters['min_quantity'] ?? null, fn (Builder $query, string $quantity) => $query->where('quantity', '>=', $quantity))
            ->when($filters['max_quantity'] ?? null, fn (Builder $query, string $quantity) => $query->where('quantity', '<=', $quantity))
            ->when($filters['origin'] ?? null, fn (Builder $query, string $origin) => $query->where('origin', 'like', '%'.$origin.'%'))
            ->when($filters['destination'] ?? null, fn (Builder $query, string $destination) => $query->where('destination', 'like', '%'.$destination.'%'))
            ->when($filters['grade'] ?? null, fn (Builder $query, string $grade) => $query->where('grade', $grade))
            ->when($filters['variety'] ?? null, fn (Builder $query, string $variety) => $query->where('variety', 'like', '%'.$variety.'%'))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status));
    }

    private function newReference(): string
    {
        do { $reference = 'BRQ-'.now()->format('Y').'-'.Str::upper(Str::random(8)); }
        while (LotRequest::query()->where('request_number', $reference)->exists());
        return $reference;
    }

    private function requestCreatorId(LotRequest $request): ?int
    {
        $id = $request->user_id ?? $request->created_by_user_id;

        return $id === null ? null : (int) $id;
    }

    private function quoteSellerId(LotRequestQuote $quote): ?int
    {
        $id = $quote->seller_user_id ?? $quote->submitted_by_user_id ?? $quote->created_by_user_id;

        return $id === null ? null : (int) $id;
    }
}
