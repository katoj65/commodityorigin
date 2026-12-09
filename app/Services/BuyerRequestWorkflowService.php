<?php

namespace App\Services;

use App\Models\BusinessProfile;
use App\Models\LotRequest;
use App\Models\LotRequestQuote;
use App\Models\Market;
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
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function publish(array $data, User $buyer): LotRequest
    {
        $existing = LotRequest::query()
            ->where('submission_token', $data['submission_token'])
            ->first();

        if ($existing) {
            return $existing;
        }

        try {
            $request = DB::transaction(function () use ($data, $buyer): LotRequest {
                $existing = LotRequest::query()
                    ->where('submission_token', $data['submission_token'])
                    ->first();

                if ($existing) {
                    return $existing;
                }

                return LotRequest::query()->create([
                    // Buyer identity is a business record. Keep the legacy user
                    // relationship null for new admin-entered requests.
                    'user_id' => null,
                    'created_by_user_id' => $buyer->id,
                    'business_profile_id' => $data['business_profile_id'] ?? null,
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
            // A simultaneous submission can race between the second token
            // lookup and the insert. The unique token index picks one winner;
            // return that request instead of creating a duplicate or a 500.
            $request = LotRequest::query()->where('submission_token', $data['submission_token'])->first();
            if (! $request) {
                throw $exception;
            }
        }

        // This happens after the request transaction commits. Notification
        // failures are logged by the notification service and cannot undo it.
        $this->notifications->queueMatchingSellerNotifications($request);

        return $request->refresh();
    }

    /** @param array<string, mixed> $filters */
    public function requestsForBuyer(User $buyer, array $filters): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)
            ->where('user_id', $buyer->id)
            ->withCount('quotes')
            ->with(['quotes.businessProfile'])
            ->latest('published_at')
            ->paginate(20)
            ->withQueryString();
    }

    /** @param array<string, mixed> $filters */
    public function requestsForAdmin(array $filters): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)
            ->withCount('quotes')
            ->with('businessProfile')
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();
    }

    /** @param array<string, mixed> $filters */
    public function publishedRequests(array $filters): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)
            ->whereIn('status', ['published', 'pending'])
            ->withCount('quotes')
            ->latest('published_at')
            ->paginate(20)
            ->withQueryString();
    }

    /** @param array<string, mixed> $data */
    public function submitQuote(LotRequest $lotRequest, BusinessProfile $business, User $admin, array $data): LotRequestQuote
    {
        return DB::transaction(function () use ($lotRequest, $business, $admin, $data): LotRequestQuote {
            $lockedRequest = LotRequest::query()->lockForUpdate()->findOrFail($lotRequest->id);
            if (! in_array($lockedRequest->status, ['published', 'pending'], true)) {
                throw ValidationException::withMessages(['request' => 'This request is closed to new seller offers.']);
            }

            if (isset($data['market_id']) && ! $this->marketMatchesRequest(
                (int) $data['market_id'], $business, $lockedRequest, (float) $data['quantity'], $data['unit'],
            )) {
                throw ValidationException::withMessages([
                    'market_id' => 'Select a live market lot owned by the selected seller business with enough available stock.',
                ]);
            }

            if (LotRequestQuote::query()
                ->where('lot_request_id', $lockedRequest->id)
                ->where('business_profile_id', $business->id)
                ->exists()) {
                throw ValidationException::withMessages([
                    'quote' => 'An offer from this business is already recorded for this request. Edit the existing offer instead.',
                ]);
            }

            return LotRequestQuote::query()->create([
                ...$data,
                'lot_request_id' => $lockedRequest->id,
                'business_profile_id' => $business->id,
                'seller_user_id' => null,
                'created_by_user_id' => $admin->id,
                'unit' => strtolower($data['unit']),
                'status' => 'submitted',
            ]);
        });
    }

    /** @param array<string, mixed> $data */
    public function updateQuote(LotRequestQuote $quote, array $data): LotRequestQuote
    {
        return DB::transaction(function () use ($quote, $data): LotRequestQuote {
            $lockedRequest = LotRequest::query()->lockForUpdate()->findOrFail($quote->lot_request_id);
            $lockedQuote = LotRequestQuote::query()->lockForUpdate()->findOrFail($quote->id);

            if (! in_array($lockedRequest->status, ['published', 'pending'], true) || $lockedQuote->status !== 'submitted') {
                throw ValidationException::withMessages(['quote' => 'Only an open request with a submitted offer can be edited.']);
            }

            if (isset($data['market_id']) && ! $this->marketMatchesRequest(
                (int) $data['market_id'], $lockedQuote->businessProfile, $lockedRequest, (float) $data['quantity'], $data['unit'],
            )) {
                throw ValidationException::withMessages([
                    'market_id' => 'Select a live market lot owned by the selected seller business with enough available stock.',
                ]);
            }

            $lockedQuote->update([...$data, 'unit' => strtolower($data['unit'])]);

            return $lockedQuote->refresh();
        });
    }

    public function reviewQuote(LotRequest $lotRequest, LotRequestQuote $quote, string $status): void
    {
        if ((int) $quote->lot_request_id !== (int) $lotRequest->id) {
            abort(404);
        }

        DB::transaction(function () use ($lotRequest, $quote, $status): void {
            $lockedRequest = LotRequest::query()->lockForUpdate()->findOrFail($lotRequest->id);
            $lockedQuote = LotRequestQuote::query()->lockForUpdate()->findOrFail($quote->id);

            if ($lockedQuote->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'status' => 'This quotation has already been reviewed.',
                ]);
            }

            if (! in_array($lockedRequest->status, ['published', 'pending'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This request is no longer open for quotation review.',
                ]);
            }

            if ($status === 'accepted' && $lockedRequest->quotes()->where('status', 'accepted')->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'A quotation has already been selected for this request.',
                ]);
            }

            $lockedQuote->update(['status' => $status]);
        });
    }

    public function close(LotRequest $lotRequest, string $status): LotRequest
    {
        return DB::transaction(function () use ($lotRequest, $status): LotRequest {
            $lockedRequest = LotRequest::query()->lockForUpdate()->findOrFail($lotRequest->id);
            if (! in_array($lockedRequest->status, ['published', 'pending'], true)) {
                throw ValidationException::withMessages(['status' => 'This request is already closed.']);
            }
            $lockedRequest->update(['status' => $status]);

            return $lockedRequest->refresh();
        });
    }

    /** @param array<string, mixed> $filters */
    private function filteredQuery(array $filters): Builder
    {
        return LotRequest::query()
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested->where('request_number', 'like', '%'.$search.'%')
                        ->orWhere('crop_type', 'like', '%'.$search.'%')
                        ->orWhere('variety', 'like', '%'.$search.'%')
                        ->orWhere('grade', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['coffee_type'] ?? null, fn (Builder $query, string $type) => $query->where('crop_type', $type))
            ->when($filters['min_quantity'] ?? null, fn (Builder $query, string $quantity) => $query->where('quantity', '>=', $quantity))
            ->when($filters['max_quantity'] ?? null, fn (Builder $query, string $quantity) => $query->where('quantity', '<=', $quantity))
            ->when($filters['origin'] ?? null, fn (Builder $query, string $origin) => $query->where('origin', 'like', '%'.$origin.'%'))
            ->when($filters['destination'] ?? null, fn (Builder $query, string $destination) => $query->where('destination', 'like', '%'.$destination.'%'))
            ->when($filters['grade'] ?? null, fn (Builder $query, string $grade) => $query->where('grade', $grade))
            ->when($filters['variety'] ?? null, fn (Builder $query, string $variety) => $query->where('variety', 'like', '%'.$variety.'%'))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate(DB::raw('COALESCE(published_at, created_at)'), '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate(DB::raw('COALESCE(published_at, created_at)'), '<=', $date))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status));
    }

    public function marketMatchesRequest(
        int $marketId,
        BusinessProfile $business,
        LotRequest $request,
        ?float $offeredQuantity = null,
        ?string $offeredUnit = null,
    ): bool
    {
        $market = Market::query()
            ->with('lot:id,user_id,lot_number,grade,variety,origin,process,screen,bag_weight_kg,net_weight_kg,status')
            ->whereKey($marketId)
            ->where('status', 'live')
            ->where('is_public', true)
            ->whereNotNull('lot_id')
            ->whereRaw('CASE WHEN available_quantity IS NOT NULL THEN available_quantity > 0 ELSE (COALESCE(quantity, 0) - COALESCE(reserved_quantity, 0)) > 0 END')
            ->whereHas('lot', function (Builder $lot) use ($request): void {
                $lot->whereColumn('lots.user_id', 'markets.user_id')
                    ->whereRaw("LOWER(lots.status) NOT IN ('draft', 'sold', 'depleted', 'reserved', 'archived', 'cancelled', 'deleted')");
                $lot->whereRaw('LOWER(variety) = ?', [mb_strtolower($request->crop_type)]);

                if ($request->grade) {
                    $lot->whereRaw('LOWER(grade) = ?', [mb_strtolower($request->grade)]);
                }
                if ($request->screen_size) {
                    $lot->where('screen', 'like', '%'.$request->screen_size.'%');
                }
                if ($request->processing_method) {
                    $lot->whereRaw('LOWER(process) = ?', [mb_strtolower($request->processing_method)]);
                }
                if ($request->origin) {
                    $lot->where('origin', 'like', '%'.$request->origin.'%');
                }
            })
            ->whereHas('user', fn (Builder $query) => $query
                ->where(function (Builder $ownerOrMember) use ($business): void {
                    $ownerOrMember->whereKey($business->user_id)
                        ->orWhereHas('businessMemberships', fn (Builder $members) => $members
                            ->where('business_profile_id', $business->id)
                            ->where('status', 'active'));
                }))
            ->first();

        if (! $market || ! $market->lot) {
            return false;
        }

        $available = $market->available_quantity !== null
            ? (float) $market->available_quantity
            : max((float) $market->quantity - (float) ($market->reserved_quantity ?? 0), 0);
        $marketUnit = strtoupper((string) $market->unit);
        $availableKg = match ($marketUnit) {
            'KG', 'KGS' => $available,
            'MT', 'TONNE', 'TONNES' => $available * 1000,
            'BAG', 'BAGS' => $available * (float) $market->lot->bag_weight_kg,
            default => 0,
        };

        if ($offeredQuantity === null) {
            return $availableKg > 0;
        }

        $offeredKg = strtolower((string) $offeredUnit) === 'mt' ? $offeredQuantity * 1000 : $offeredQuantity;

        return $availableKg > 0
            && $offeredKg <= $availableKg
            && ($market->lot->net_weight_kg === null || $offeredKg <= (float) $market->lot->net_weight_kg);
    }

    private function newReference(): string
    {
        do {
            $reference = 'BRQ-'.now()->format('Y').'-'.Str::upper(Str::random(8));
        } while (LotRequest::query()->where('request_number', $reference)->exists());

        return $reference;
    }
}
