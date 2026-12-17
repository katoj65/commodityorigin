<?php

namespace App\Services;

use App\Models\Auction;
use App\Models\AuctionAuthorization;
use App\Models\AuctionEvent;
use App\Models\AuctionParticipant;
use App\Models\Bid;
use App\Models\Inventory;
use App\Models\Lot;
use App\Models\Market;
use App\Models\Order;
use App\Models\User;
use App\Support\WeightMath;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuctionManagementService
{
    private const RESERVED_STATUSES = ['scheduled', 'live', 'closing', 'closed', 'pending_award', 'awarded'];

    public function __construct(private readonly NotificationService $notifications)
    {
    }

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return Auction::query()
            ->whereNotNull('auction_reference')
            ->with(['lot', 'seller', 'owner', 'winner', 'authorization'])
            ->with(['bids' => fn (Builder $bids) => $bids->where('status', 'valid')->select('id', 'auction_id', 'user_id', 'bid_amount', 'status')])
            ->withCount(['bids as valid_bids_count' => fn (Builder $bids) => $bids->where('status', 'valid')])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when(trim((string) ($filters['search'] ?? '')) !== '', function (Builder $query) use ($filters): void {
                $search = '%'.trim((string) $filters['search']).'%';
                $query->where(fn (Builder $q) => $q->where('auction_reference', 'like', $search)
                    ->orWhere('lot_code', 'like', $search)
                    ->orWhere('name', 'like', $search)
                    ->orWhereHas('lot', fn (Builder $lot) => $lot->where('lot_number', 'like', $search)->orWhere('lot_name', 'like', $search))
                    ->orWhereHas('seller', fn (Builder $seller) => $seller->where('first_name', 'like', $search)->orWhere('last_name', 'like', $search)));
            })
            ->orderByRaw("CASE status WHEN 'live' THEN 0 WHEN 'closing' THEN 1 WHEN 'pending_verification' THEN 2 WHEN 'pending_award' THEN 3 WHEN 'scheduled' THEN 4 ELSE 5 END")
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $query = Auction::query()->whereNotNull('auction_reference');
        return [
            'live' => (clone $query)->whereIn('status', ['live', 'closing'])->count(),
            'pending_verification' => (clone $query)->where('status', 'pending_verification')->count(),
            'scheduled' => (clone $query)->where('status', 'scheduled')->count(),
            'pending_award' => (clone $query)->where('status', 'pending_award')->count(),
            'completed' => (clone $query)->where('status', 'completed')->count(),
        ];
    }

    public function publicListings(User $viewer): LengthAwarePaginator
    {
        return Auction::query()->whereNotNull('auction_reference')
            ->whereIn('status', ['scheduled', 'live', 'closing'])
            ->where('verification_status', 'verified')
            ->whereNotNull('closes_at')->where('closes_at', '>', now())
            ->when($viewer->role !== 'admin', fn (Builder $query) => $query->where(function (Builder $visible) use ($viewer): void {
                $visible->where('eligibility_type', 'verified_buyers')
                    ->orWhere('owner_user_id', $viewer->id)
                    ->orWhere('seller_user_id', $viewer->id)
                    ->orWhereHas('participants', fn (Builder $participants) => $participants->where('user_id', $viewer->id));
            }))
            ->with(['lot', 'seller'])
            ->withMax(['bids as highest_bid' => fn (Builder $bids) => $bids->where('status', 'valid')], 'bid_amount')
            ->withCount(['bids as valid_bid_count' => fn (Builder $bids) => $bids->where('status', 'valid')])
            ->latest('published_at')->paginate(12)->withQueryString();
    }

    public function buyerBids(User $buyer): LengthAwarePaginator
    {
        return Bid::query()->whereNotNull('auction_id')->where('user_id', $buyer->id)
            ->with('auction.lot')->latest()->paginate(15)->through(fn (Bid $bid): array => [
                'id' => $bid->id,
                'lot_id' => $bid->auction_id,
                'lot_number' => $bid->auction?->auction_reference ?? '—',
                'amount' => (float) $bid->bid_amount,
                'quantity' => (float) $bid->quantity,
                'status' => $bid->status,
                'placed_ago' => $bid->created_at?->diffForHumans(),
            ])->withQueryString();
    }

    /** @return array{lots: array<int, array<string, mixed>>, sellers: array<int, array<string, mixed>>, buyers: array<int, array<string, mixed>>} */
    public function creationOptions(): array
    {
        $lots = Lot::query()
            ->with(['inventory.user', 'user', 'market', 'lotBatches.batch.batchFarmCollections.farmCollection.farm.farmer.cooperative'])
            ->withCount('markets')
            ->whereHas('inventory', fn (Builder $inventory) => $inventory
                ->where('status', Inventory::STATUS_ACTIVE)->whereNotNull('activated_at'))
            ->marketEligible()
            ->whereNotNull('net_weight_kg')
            ->where('net_weight_kg', '>', 0)
            ->orderBy('lot_number')
            ->get()
            ->map(function (Lot $lot): array {
                $market = $lot->market;
                $owner = $lot->inventory?->user ?? $lot->user;
                $ownershipConflict = $lot->inventory?->user && $lot->user
                    && (int) $lot->inventory->user->id !== (int) $lot->user->id;
                $available = $market
                    ? min((float) ($market->available_quantity ?? max((float) $market->quantity - (float) $market->reserved_quantity, 0)), (float) $lot->net_weight_kg)
                    : (float) $lot->net_weight_kg;

                return [
                    'id' => $lot->id,
                    'reference' => $lot->lot_number,
                    'name' => $lot->lot_name,
                    'type' => $lot->variety,
                    'grade' => $lot->grade,
                    'origin' => collect([$lot->origin, $lot->region])->filter()->implode(', '),
                    'process' => $lot->process,
                    'quality_score' => $lot->quality_score,
                    'moisture' => $lot->moisture,
                    'defects_percentage' => $lot->defects_percentage,
                    'screen' => $lot->screen,
                    'quantity' => (float) $lot->net_weight_kg,
                    'available_quantity' => $available,
                    'reserved_quantity' => (float) ($market?->reserved_quantity ?? 0),
                    'owner_id' => $owner?->id,
                    'owner_name' => $owner?->name,
                    'ownership_conflict' => $ownershipConflict,
                    'seller_id' => $market?->user_id ?? $owner?->id,
                    'market_id' => $market?->id,
                    'market_count' => (int) $lot->markets_count,
                    'market_unit' => $market?->unit,
                    'inventory_id' => $lot->inventory_id,
                    'batches' => $lot->lotBatches->map(fn ($link) => $link->batch?->batch_number)->filter()->unique()->values()->all(),
                    'farms' => $lot->lotBatches->flatMap(fn ($link) => $link->batch?->batchFarmCollections ?? collect())
                        ->map(fn ($link) => $link->farmCollection?->farm?->name)->filter()->unique()->values()->all(),
                    'farmers' => $lot->lotBatches->flatMap(fn ($link) => $link->batch?->batchFarmCollections ?? collect())
                        ->map(fn ($link) => $link->farmCollection?->farm?->farmer)
                        ->filter()->map(fn ($farmer) => trim(implode(' ', array_filter([$farmer->first_name, $farmer->middle_name, $farmer->last_name]))))
                        ->filter()->unique()->values()->all(),
                    'cooperatives' => $lot->lotBatches->flatMap(fn ($link) => $link->batch?->batchFarmCollections ?? collect())
                        ->map(fn ($link) => $link->farmCollection?->farm?->farmer?->cooperative?->name)->filter()->unique()->values()->all(),
                ];
            })
            ->values()->all();

        $ownerIds = collect($lots)->pluck('owner_id')->filter()->unique()->all();
        $sellers = User::query()
            ->whereNotNull('email_verified_at')
            ->where(function (Builder $query) use ($ownerIds): void {
                $query->whereHas('businessProfile')
                    ->orWhereHas('businessMemberships', fn (Builder $members) => $members->where('status', 'active'))
                    ->orWhereIn('id', $ownerIds);
            })
            ->with('businessProfile:id,user_id,business_name,business_type')
            ->orderBy('first_name')->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'email'])
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->businessProfile?->business_name ?: $user->name, 'email' => $user->email])
            ->values()->all();

        $buyers = User::query()->where('role', 'buyer')->whereNotNull('email_verified_at')
            ->orderBy('first_name')->orderBy('last_name')->get(['id', 'first_name', 'last_name', 'email'])
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email])
            ->values()->all();

        return compact('lots', 'sellers', 'buyers');
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, User $admin, ?string $documentPath): Auction
    {
        return DB::transaction(function () use ($data, $admin, $documentPath): Auction {
            $currentMarket = Market::query()->where('lot_id', $data['lot_id'])->lockForUpdate()->first();
            $lot = Lot::query()->lockForUpdate()->with(['inventory.user', 'user'])->findOrFail($data['lot_id']);
            if (! $lot->isMarketEligible() || ! $lot->inventory?->isActive() || (float) $lot->net_weight_kg <= 0) {
                throw ValidationException::withMessages(['lot_id' => 'Select an eligible lot in active inventory.']);
            }
            if ($lot->inventory?->user && $lot->user && (int) $lot->inventory->user->id !== (int) $lot->user->id) {
                throw ValidationException::withMessages(['lot_id' => 'The lot and inventory identify different owners. Resolve the ownership record before auctioning this lot.']);
            }

            if (Auction::query()->where('lot_id', $lot->id)->whereIn('status', self::RESERVED_STATUSES)
                ->whereNotNull('auction_reference')->exists()) {
                throw ValidationException::withMessages(['lot_id' => 'This lot already has an auction commitment.']);
            }

            $owner = $lot->inventory?->user ?? $lot->user;
            if (! $owner) {
                throw ValidationException::withMessages(['lot_id' => 'The physical lot owner could not be established.']);
            }
            $seller = User::query()->whereKey($data['seller_user_id'])->whereNotNull('email_verified_at')->firstOrFail();
            if ((int) $seller->id !== (int) $owner->id && ! $seller->businessProfile()->exists()
                && ! $seller->businessMemberships()->where('status', 'active')->exists()) {
                throw ValidationException::withMessages(['seller_user_id' => 'The selected seller must be the physical owner or have an existing business profile.']);
            }
            if (Market::query()->where('lot_id', $lot->id)->count() > 1) {
                throw ValidationException::withMessages(['lot_id' => 'This physical lot has multiple market listings. Resolve the listing relationship before auctioning it.']);
            }
            if ($currentMarket && strtolower((string) $currentMarket->unit) !== 'kg') {
                throw ValidationException::withMessages(['lot_id' => 'Normalize this listing quantity to kilograms before auctioning it.']);
            }
            $currentlyAvailable = $currentMarket
                ? min((float) ($currentMarket->available_quantity ?? max((float) $currentMarket->quantity - (float) $currentMarket->reserved_quantity, 0)), (float) $lot->net_weight_kg)
                : (float) $lot->net_weight_kg;
            if ((float) $data['quantity'] > $currentlyAvailable) {
                throw ValidationException::withMessages(['quantity' => 'Auction quantity cannot exceed the lot\'s currently available amount.']);
            }

            $opensAt = Carbon::parse($data['opens_at'], $data['timezone'] ?? 'UTC')->utc();
            $closesAt = Carbon::parse($data['closes_at'], $data['timezone'] ?? 'UTC')->utc();
            if ($opensAt->lt(now('UTC')) || $closesAt->lte($opensAt)) {
                throw ValidationException::withMessages(['opens_at' => 'Opening and closing times must form a valid future schedule in the selected time zone.']);
            }

            $auction = Auction::query()->create([
                'lot_id' => $lot->id,
                'user_id' => $seller->id,
                'owner_user_id' => $owner->id,
                'seller_user_id' => $seller->id,
                'created_by_user_id' => $admin->id,
                'auction_reference' => $this->reference('AUC'),
                'lot_code' => $lot->lot_number,
                'name' => $lot->lot_name ?: $lot->variety,
                'origin' => trim(($lot->origin ?: '').($lot->region ? ', '.$lot->region : ''), ', '),
                'type' => $lot->variety ?: 'Coffee',
                'process' => $lot->process ?: 'Not recorded',
                'quality_score' => $lot->quality_score,
                'quantity' => $data['quantity'],
                'price_per_kg' => $data['starting_price'],
                'status' => 'pending_verification',
                'verification_status' => 'pending',
                'reserve_price' => $data['reserve_price'] ?? null,
                'bid_increment' => $data['bid_increment'],
                'currency' => strtoupper($data['currency']),
                'unit' => strtolower($data['unit'] ?? 'kg'),
                'opens_at' => $opensAt,
                'closes_at' => $closesAt,
                'timezone' => $data['timezone'] ?? 'UTC',
                'eligibility_type' => $data['eligibility_type'],
                'bid_visibility' => 'open',
                'reserve_visible' => false,
                'extension_threshold_minutes' => $data['extension_threshold_minutes'] ?? 0,
                'extension_minutes' => $data['extension_minutes'] ?? 0,
                'max_extensions' => $data['max_extensions'] ?? 0,
                'selling_basis' => $data['selling_basis'],
                'delivery_location' => $data['delivery_location'],
                'delivery_timeframe' => $data['delivery_timeframe'] ?? null,
                'logistics_conditions' => $data['logistics_conditions'] ?? null,
                'inspection_requirements' => $data['inspection_requirements'] ?? null,
                'payment_terms' => $data['payment_terms'],
                'notes' => $data['notes'] ?? null,
            ]);

            AuctionAuthorization::query()->create([
                'auction_id' => $auction->id,
                'owner_user_id' => $owner->id,
                'seller_user_id' => $seller->id,
                'relationship' => $data['relationship'],
                'authorization_type' => $data['authorization_type'],
                'authorization_reference' => $data['authorization_reference'] ?? null,
                'document_path' => $documentPath,
                'authorization_expires_at' => $data['authorization_expires_at'] ?? null,
                'verification_status' => 'pending',
            ]);

            if (($data['eligibility_type'] ?? 'verified_buyers') !== 'verified_buyers') {
                foreach ($data['buyer_ids'] ?? [] as $buyerId) {
                    AuctionParticipant::query()->create([
                        'auction_id' => $auction->id,
                        'user_id' => $buyerId,
                        'invited_by_user_id' => $admin->id,
                        'invited_at' => now(),
                    ]);
                }
            }

            $this->event($auction, $admin, 'created', ['status' => 'pending_verification']);

            return $auction->load(['lot', 'owner', 'seller', 'authorization']);
        });
    }

    public function verify(Auction $auction, User $admin, string $status, ?string $notes): Auction
    {
        return DB::transaction(function () use ($auction, $admin, $status, $notes): Auction {
            $locked = Auction::query()->lockForUpdate()->with('authorization')->findOrFail($auction->id);
            if ($locked->status !== 'pending_verification' || ! $locked->authorization) {
                throw ValidationException::withMessages(['verification' => 'This auction is no longer awaiting verification.']);
            }

            $locked->authorization->update([
                'verification_status' => $status,
                'verification_notes' => $notes,
                'verified_by_user_id' => $admin->id,
                'verified_at' => now(),
            ]);
            $locked->update([
                'verification_status' => $status,
                'verified_by_user_id' => $admin->id,
                'verified_at' => now(),
                'status' => $status === 'verified' ? 'draft' : 'cancelled',
                'cancelled_at' => $status === 'rejected' ? now() : null,
                'outcome_reason' => $status === 'rejected' ? $notes : null,
            ]);
            $this->event($locked, $admin, 'authorization_'.$status, ['notes' => $notes]);

            return $locked->refresh();
        });
    }

    public function publish(Auction $auction, User $admin): Auction
    {
        $published = DB::transaction(function () use ($auction, $admin): Auction {
            $locked = Auction::query()->lockForUpdate()->with(['authorization', 'lot.inventory', 'lot.market'])->findOrFail($auction->id);
            if ($locked->status !== 'draft' || $locked->verification_status !== 'verified'
                || $locked->authorization?->verification_status !== 'verified') {
                throw ValidationException::withMessages(['auction' => 'Verify ownership and seller authorization before publishing this auction.']);
            }
            if ($locked->authorization?->authorization_expires_at?->isPast()) {
                $locked->authorization->update(['verification_status' => 'expired']);
                $locked->update(['verification_status' => 'expired', 'status' => 'pending_verification']);
                $this->event($locked, $admin, 'authorization_expired');
                return $locked->refresh();
            }
            if (! $locked->opens_at || ! $locked->closes_at || $locked->closes_at->lte($locked->opens_at)) {
                throw ValidationException::withMessages(['schedule' => 'The auction schedule is invalid.']);
            }

            $market = Market::query()->where('lot_id', $locked->lot_id)->lockForUpdate()->first();
            $lot = Lot::query()->lockForUpdate()->with(['inventory', 'market'])->findOrFail($locked->lot_id);
            if (! $lot->isMarketEligible() || ! $lot->inventory?->isActive()) {
                throw ValidationException::withMessages(['lot' => 'The physical lot is no longer eligible for auction.']);
            }
            $currentOwner = $lot->inventory?->user ?? $lot->user;
            if ((int) $currentOwner?->id !== (int) $locked->owner_user_id
                || ($lot->inventory?->user && $lot->user && (int) $lot->inventory->user->id !== (int) $lot->user->id)
                || (int) $locked->authorization->owner_user_id !== (int) $locked->owner_user_id
                || (int) $locked->authorization->seller_user_id !== (int) $locked->seller_user_id) {
                throw ValidationException::withMessages(['authorization' => 'Lot ownership or seller authorization changed after verification. Verify the current relationship before publishing.']);
            }

            if (Market::query()->where('lot_id', $lot->id)->count() > 1) {
                throw ValidationException::withMessages(['lot' => 'This physical lot has multiple market listings. Resolve the listing relationship before auctioning it.']);
            }
            if ($market && strtolower((string) $market->unit) !== strtolower((string) $locked->unit)) {
                throw ValidationException::withMessages(['unit' => 'The linked listing uses a different quantity unit. Normalize the listing before publishing this auction.']);
            }
            if ($market && $market->status !== 'live') {
                throw ValidationException::withMessages(['lot' => 'The linked Coffee Exchange listing is not live.']);
            }
            if (! $market) {
                $weight = (float) $lot->net_weight_kg;
                $market = Market::query()->create([
                    'lot_id' => $lot->id,
                    'user_id' => $locked->owner_user_id,
                    'title' => $lot->lot_name ?: $lot->variety ?: $lot->lot_number,
                    'description' => 'Private inventory reference for auction '.$locked->auction_reference,
                    'quantity' => $weight,
                    'available_quantity' => $weight,
                    'reserved_quantity' => 0,
                    'unit' => $locked->unit,
                    'currency' => $locked->currency,
                    'price_per_unit' => $locked->price_per_kg,
                    'pricing_type' => 'auction',
                    'minimum_order_quantity' => $locked->quantity,
                    'status' => 'live',
                    'is_public' => false,
                    'metadata' => ['auction_reference' => $locked->auction_reference],
                ]);
            } elseif (! $market->is_public && $market->pricing_type === 'auction') {
                $market->forceFill(['metadata' => array_merge($market->metadata ?? [], ['auction_reference' => $locked->auction_reference])])->save();
            }

            $available = $market->available_quantity !== null
                ? WeightMath::toHundredths($market->available_quantity)
                : max(WeightMath::toHundredths($market->quantity) - WeightMath::toHundredths($market->reserved_quantity), 0);
            $reserve = WeightMath::toHundredths($market->reserved_quantity);
            $quantity = WeightMath::toHundredths($locked->quantity);
            if ($quantity <= 0 || $quantity > $available || $quantity > WeightMath::toHundredths($lot->net_weight_kg)
                || $available + $reserve > WeightMath::toHundredths($market->quantity)) {
                throw ValidationException::withMessages(['quantity' => 'The requested auction quantity is no longer available.']);
            }

            $market->forceFill([
                'available_quantity' => WeightMath::fromHundredths($available - $quantity),
                'reserved_quantity' => WeightMath::fromHundredths($reserve + $quantity),
            ])->save();

            $status = $locked->opens_at->isFuture() ? 'scheduled' : 'live';
            $locked->update([
                'market_id' => $market->id,
                'status' => $status,
                'published_at' => now(),
            ]);
            $this->event($locked, $admin, 'published', ['market_id' => $market->id, 'status' => $status]);
            $this->notifyAfterCommit((int) $locked->seller_user_id, 'auction_published', $locked, 'Auction published', 'Auction '.$locked->auction_reference.' is available to eligible buyers.', null, $admin);
            if ((int) $locked->owner_user_id !== (int) $locked->seller_user_id) {
                $this->notifyAfterCommit((int) $locked->owner_user_id, 'auction_published', $locked, 'Auction published', 'Auction '.$locked->auction_reference.' is available to eligible buyers.', null, $admin);
            }
            $locked->participants()->with('user')->get()->each(fn (AuctionParticipant $participant) => $this->notifyAfterCommit((int) $participant->user_id, 'auction_published', $locked, 'Auction invitation published', 'Auction '.$locked->auction_reference.' is available to you.', null, $admin));

            return $locked->refresh();
        });

        if ($published->verification_status === 'expired') {
            throw ValidationException::withMessages(['authorization' => 'Seller authorization has expired. Verify current authorization before publishing.']);
        }

        return $published;
    }

    public function cancel(Auction $auction, User $admin, ?string $reason): Auction
    {
        return DB::transaction(function () use ($auction, $admin, $reason): Auction {
            $locked = Auction::query()->lockForUpdate()->findOrFail($auction->id);
            if (in_array($locked->status, ['awarded', 'completed', 'cancelled', 'unsuccessful'], true)) {
                throw ValidationException::withMessages(['status' => 'This auction cannot be cancelled in its current state.']);
            }
            if ($locked->order()->exists()) {
                throw ValidationException::withMessages(['status' => 'The auction has a resulting trade. Manage cancellation through that trade.']);
            }
            $this->releaseReservation($locked);
            $locked->update(['status' => 'cancelled', 'cancelled_at' => now(), 'outcome_reason' => $reason]);
            $this->event($locked, $admin, 'cancelled', ['reason' => $reason]);
            collect([$locked->seller_user_id, $locked->owner_user_id])
                ->merge(Bid::query()->where('auction_id', $locked->id)->where('status', 'valid')->distinct()->pluck('user_id'))
                ->merge($locked->participants()->pluck('user_id'))
                ->filter()->unique()
                ->each(fn (int $userId) => $this->notifyAfterCommit($userId, 'auction_cancelled', $locked, 'Auction cancelled', 'Auction '.$locked->auction_reference.' was cancelled.', null, $admin));

            return $locked->refresh();
        });
    }

    /** @param array<string, mixed> $data */
    public function placeBid(Auction $auction, User $bidder, array $data): Bid
    {
        return DB::transaction(function () use ($auction, $bidder, $data): Bid {
            $existing = Bid::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                if ((int) $existing->user_id !== (int) $bidder->id || (int) $existing->auction_id !== (int) $auction->id) {
                    throw ValidationException::withMessages(['idempotency_key' => 'This bid submission key has already been used.']);
                }
                return $existing;
            }

            $locked = Auction::query()->lockForUpdate()->findOrFail($auction->id);
            $now = now($locked->timezone ?: 'UTC');
            if (! in_array($locked->status, ['live', 'closing'], true) || ! $locked->opens_at || $now->lt($locked->opens_at) || ! $locked->closes_at || $now->gte($locked->closes_at)) {
                throw ValidationException::withMessages(['auction' => 'This auction is not open for bidding.']);
            }
            // Use a current locking read after acquiring the auction lock.
            // Under InnoDB REPEATABLE READ, a second plain read can remain on
            // the transaction snapshot and miss a bid committed by the
            // request that held this auction lock immediately before us.
            $existing = Bid::query()->where('idempotency_key', $data['idempotency_key'])->lockForUpdate()->first();
            if ($existing) {
                if ((int) $existing->user_id !== (int) $bidder->id || (int) $existing->auction_id !== (int) $locked->id) {
                    throw ValidationException::withMessages(['idempotency_key' => 'This bid submission key has already been used.']);
                }
                return $existing;
            }
            if (! $this->eligible($locked, $bidder)) {
                throw ValidationException::withMessages(['auction' => 'Your account is not eligible to bid in this auction.']);
            }
            if ((int) $locked->seller_user_id === (int) $bidder->id || (int) $locked->owner_user_id === (int) $bidder->id) {
                throw ValidationException::withMessages(['auction' => 'The owner and seller cannot bid in this auction.']);
            }

            $highest = Bid::query()->where('auction_id', $locked->id)->where('status', 'valid')->orderByDesc('bid_amount')->lockForUpdate()->first();
            $minimum = $highest ? (float) $highest->bid_amount + (float) $locked->bid_increment : (float) $locked->price_per_kg;
            if ((float) $data['bid_amount'] < $minimum) {
                throw ValidationException::withMessages(['bid_amount' => 'Your bid must be at least '.number_format($minimum, 2).' '.$locked->currency.' per '.$locked->unit.'.']);
            }

            $bid = Bid::query()->create([
                'auction_id' => $locked->id,
                'lot_id' => $locked->lot_id,
                'user_id' => $bidder->id,
                'bid_reference' => $this->reference('BID'),
                'bid_amount' => $data['bid_amount'],
                'quantity' => $locked->quantity,
                'currency' => $locked->currency,
                'unit' => $locked->unit,
                'idempotency_key' => $data['idempotency_key'],
                'validation_result' => ['valid' => true, 'minimum_bid' => $minimum],
                'notes' => $data['notes'] ?? null,
                'status' => 'valid',
            ]);
            $this->event($locked, $bidder, 'bid_placed', ['bid_id' => $bid->id, 'bid_reference' => $bid->bid_reference, 'amount' => (float) $bid->bid_amount]);

            $threshold = (int) $locked->extension_threshold_minutes;
            if ($threshold > 0 && (int) $locked->extension_count < (int) $locked->max_extensions
                && $locked->closes_at->diffInSeconds($now, false) >= -($threshold * 60)) {
                $locked->closes_at = $locked->closes_at->addMinutes((int) $locked->extension_minutes);
                $locked->extension_count++;
                $locked->save();
                $this->event($locked, $bidder, 'closing_extended', ['closes_at' => $locked->closes_at->toIso8601String()]);
            }

            $this->notifyAfterCommit((int) $locked->seller_user_id, 'auction_bid_received', $locked, 'New auction bid', 'A valid bid was placed on '.$locked->auction_reference.'.', null, $bidder);
            if ((int) $locked->owner_user_id !== (int) $locked->seller_user_id) {
                $this->notifyAfterCommit((int) $locked->owner_user_id, 'auction_bid_received', $locked, 'New auction bid', 'A valid bid was placed on '.$locked->auction_reference.'.', null, $bidder);
            }
            if ($highest && (int) $highest->user_id !== (int) $bidder->id) {
                $this->notifyAfterCommit((int) $highest->user_id, 'auction_bid_outbid', $locked, 'You have been outbid', 'A higher bid was placed on '.$locked->auction_reference.'.', null, $bidder);
            }

            return $bid;
        });
    }

    /** Process schedule transitions; safe to invoke repeatedly. */
    public function processSchedule(): void
    {
        Auction::query()->whereNotNull('auction_reference')->where('status', 'closed')
            ->select('id')->orderBy('id')->chunkById(100, function ($auctions): void {
                foreach ($auctions as $auction) $this->moveToPendingAward($auction->id);
            });

        Auction::query()->whereNotNull('auction_reference')->where('status', 'live')
            ->where('closes_at', '>', now())->where('closes_at', '<=', now()->addMinutes(5))
            ->select('id')->orderBy('id')->chunkById(100, function ($auctions): void {
                foreach ($auctions as $auction) $this->markClosing($auction->id);
            });

        Auction::query()->whereNotNull('auction_reference')->where('status', 'scheduled')->where('opens_at', '<=', now())
            ->select('id')->orderBy('id')->chunkById(100, function ($auctions): void {
                foreach ($auctions as $auction) $this->open($auction->id);
            });

        Auction::query()->whereNotNull('auction_reference')->whereIn('status', ['live', 'closing'])
            ->where('closes_at', '<=', now())->select('id')->orderBy('id')->chunkById(100, function ($auctions): void {
                foreach ($auctions as $auction) $this->close($auction->id);
            });

        Auction::query()->where('status', 'awarded')->whereHas('order', fn (Builder $order) => $order->where('status', 'delivered'))
            ->update(['status' => 'completed']);
    }

    private function markClosing(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $auction = Auction::query()->lockForUpdate()->find($id);
            if (! $auction || $auction->status !== 'live' || $auction->closes_at?->lte(now())) return;
            $auction->update(['status' => 'closing']);
            $this->event($auction, null, 'closing_soon', ['closes_at' => $auction->closes_at?->toIso8601String()]);
            $this->notifyAfterCommit((int) $auction->seller_user_id, 'auction_closing_soon', $auction, 'Auction closing soon', 'Auction '.$auction->auction_reference.' closes within five minutes.');
            if ((int) $auction->owner_user_id !== (int) $auction->seller_user_id) {
                $this->notifyAfterCommit((int) $auction->owner_user_id, 'auction_closing_soon', $auction, 'Auction closing soon', 'Auction '.$auction->auction_reference.' closes within five minutes.');
            }
            $auction->participants()->with('user')->get()->each(fn (AuctionParticipant $participant) => $this->notifyAfterCommit((int) $participant->user_id, 'auction_closing_soon', $auction, 'Auction closing soon', 'Auction '.$auction->auction_reference.' closes within five minutes.'));
        });
    }

    private function moveToPendingAward(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $auction = Auction::query()->lockForUpdate()->find($id);
            if (! $auction || $auction->status !== 'closed') return;
            $auction->update(['status' => 'pending_award']);
            $this->event($auction, null, 'pending_award');
        });
    }

    public function award(Auction $auction, User $admin): Order
    {
        return DB::transaction(function () use ($auction, $admin): Order {
            $locked = Auction::query()->lockForUpdate()->with(['market', 'lot'])->findOrFail($auction->id);
            $existing = Order::query()->where('auction_id', $locked->id)->first();
            if ($existing) return $existing;
            if ($locked->status !== 'pending_award') {
                throw ValidationException::withMessages(['status' => 'This auction is not awaiting an award.']);
            }

            $winningBid = Bid::query()->where('auction_id', $locked->id)->where('status', 'valid')->orderByDesc('bid_amount')->orderBy('created_at')->first();
            if (! $winningBid || ($locked->reserve_price !== null && (float) $winningBid->bid_amount < (float) $locked->reserve_price)) {
                throw ValidationException::withMessages(['award' => 'There is no eligible winning bid above the reserve price.']);
            }
            $market = Market::query()->lockForUpdate()->findOrFail($locked->market_id);
            if (WeightMath::toHundredths($market->reserved_quantity) < WeightMath::toHundredths($locked->quantity)) {
                throw ValidationException::withMessages(['inventory' => 'The auction reservation no longer reconciles with the listing.']);
            }

            $price = (float) $winningBid->bid_amount;
            $quantity = (float) $locked->quantity;
            $order = Order::query()->create([
                'order_number' => 'AUC-TRADE-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
                'type' => 'coffee_exchange_trade',
                'buyer_id' => $winningBid->user_id,
                'seller_id' => $locked->seller_user_id,
                'market_id' => $market->id,
                'auction_id' => $locked->id,
                'crop_type' => $locked->type,
                'variety' => $locked->lot?->variety,
                'grade' => $locked->lot?->grade,
                'quantity' => $quantity,
                'unit' => $locked->unit,
                'unit_price' => $price,
                'total_amount' => $price * $quantity,
                'currency' => $locked->currency,
                'notes' => 'Awarded auction '.$locked->auction_reference.'; auction rules and winning bid recorded in auction history.',
                'status' => 'confirmed',
            ]);
            $locked->update([
                'status' => 'awarded',
                'winner_user_id' => $winningBid->user_id,
                'awarded_price' => $price,
                'awarded_quantity' => $quantity,
                'awarded_at' => now(),
                'reservation_committed_at' => now(),
            ]);
            $this->event($locked, $admin, 'awarded', ['winner_user_id' => $winningBid->user_id, 'bid_id' => $winningBid->id, 'order_id' => $order->id]);
            $this->notifyAfterCommit((int) $winningBid->user_id, 'auction_awarded', $locked, 'Auction awarded to you', 'Auction '.$locked->auction_reference.' has been awarded to your bid.', route('exchange.trades.show', $order), $admin);
            $this->notifyAfterCommit((int) $locked->seller_user_id, 'auction_awarded', $locked, 'Auction awarded', 'Auction '.$locked->auction_reference.' has been awarded.', route('exchange.trades.show', $order), $admin);
            if ((int) $locked->owner_user_id !== (int) $locked->seller_user_id) {
                $this->notifyAfterCommit((int) $locked->owner_user_id, 'auction_awarded', $locked, 'Auction awarded', 'Auction '.$locked->auction_reference.' has been awarded.', route('exchange.trades.show', $order), $admin);
            }

            return $order;
        });
    }

    private function open(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $auction = Auction::query()->lockForUpdate()->find($id);
            if (! $auction || $auction->status !== 'scheduled' || $auction->opens_at?->isFuture()) return;
            if ($auction->closes_at?->isPast()) {
                $auction->update(['status' => 'live']);
                return;
            }
            $auction->update(['status' => 'live']);
            $this->event($auction, null, 'opened');
            $this->notifyAfterCommit((int) $auction->seller_user_id, 'auction_opened', $auction, 'Auction is live', 'Auction '.$auction->auction_reference.' is now open for bids.');
            if ((int) $auction->owner_user_id !== (int) $auction->seller_user_id) {
                $this->notifyAfterCommit((int) $auction->owner_user_id, 'auction_opened', $auction, 'Auction is live', 'Auction '.$auction->auction_reference.' is now open for bids.');
            }
            $auction->participants()->with('user')->get()->each(fn (AuctionParticipant $participant) => $this->notifyAfterCommit((int) $participant->user_id, 'auction_opened', $auction, 'Auction is live', 'Auction '.$auction->auction_reference.' is now open for bids.'));
        });
    }

    private function close(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $auction = Auction::query()->lockForUpdate()->find($id);
            if (! $auction || ! in_array($auction->status, ['live', 'closing'], true) || $auction->closes_at?->isFuture()) return;
            $highest = Bid::query()->where('auction_id', $auction->id)->where('status', 'valid')->orderByDesc('bid_amount')->first();
            $reserveMet = $highest && ($auction->reserve_price === null || (float) $highest->bid_amount >= (float) $auction->reserve_price);
            $auction->update([
                'status' => $reserveMet ? 'closed' : 'unsuccessful',
                'closed_at' => now(),
                'outcome_reason' => $reserveMet ? null : ($highest ? 'Reserve price was not met.' : 'No valid bids were received.'),
            ]);
            if (! $reserveMet) $this->releaseReservation($auction);
            $this->event($auction, null, 'closed', ['outcome' => $reserveMet ? 'pending_award' : 'unsuccessful', 'highest_bid_id' => $highest?->id]);
            $this->notifyAfterCommit((int) $auction->seller_user_id, $reserveMet ? 'auction_pending_award' : 'auction_unsuccessful', $auction, $reserveMet ? 'Auction closed' : 'Auction unsuccessful', 'Auction '.$auction->auction_reference.' has closed.');
            if ((int) $auction->owner_user_id !== (int) $auction->seller_user_id) {
                $this->notifyAfterCommit((int) $auction->owner_user_id, $reserveMet ? 'auction_pending_award' : 'auction_unsuccessful', $auction, $reserveMet ? 'Auction closed' : 'Auction unsuccessful', 'Auction '.$auction->auction_reference.' has closed.');
            }
            Bid::query()->where('auction_id', $auction->id)->where('status', 'valid')->distinct()->pluck('user_id')
                ->each(fn (int $userId) => $this->notifyAfterCommit($userId, $reserveMet ? 'auction_closed' : 'auction_unsuccessful', $auction, $reserveMet ? 'Auction closed' : 'Auction unsuccessful', 'Auction '.$auction->auction_reference.' has closed.'));
        });
    }

    private function eligible(Auction $auction, User $bidder): bool
    {
        if ($bidder->role !== 'buyer' || ! $bidder->email_verified_at) return false;
        if ($auction->eligibility_type === 'verified_buyers') return true;
        return $auction->participants()->where('user_id', $bidder->id)->exists();
    }

    private function releaseReservation(Auction $auction): void
    {
        if ($auction->reservation_released_at || $auction->reservation_committed_at || ! $auction->market_id) return;
        $market = Market::query()->lockForUpdate()->find($auction->market_id);
        if (! $market) return;
        $quantity = WeightMath::toHundredths($auction->quantity);
        $reserved = WeightMath::toHundredths($market->reserved_quantity);
        $available = WeightMath::toHundredths($market->available_quantity);
        if ($reserved < $quantity || $available + $reserved > WeightMath::toHundredths($market->quantity)) {
            throw ValidationException::withMessages(['inventory' => 'The auction reservation no longer reconciles with available listing stock.']);
        }
        $market->forceFill([
            'available_quantity' => WeightMath::fromHundredths($available + $quantity),
            'reserved_quantity' => WeightMath::fromHundredths($reserved - $quantity),
        ])->save();
        $auction->update(['reservation_released_at' => now()]);
    }

    private function event(Auction $auction, ?User $actor, string $event, array $details = []): void
    {
        AuctionEvent::query()->create(['auction_id' => $auction->id, 'actor_user_id' => $actor?->id, 'event' => $event, 'details' => $details, 'created_at' => now()]);
    }

    private function notifyAfterCommit(int $userId, string $type, Auction $auction, string $title, string $body, ?string $url = null, ?User $actor = null): void
    {
        if ($userId <= 0 || $actor?->id === $userId) return;
        DB::afterCommit(fn () => $this->notifications->notify(
            $userId, $type, 'auction', $title, $body, 'normal',
            $url ?: route('auction.show', $auction), 'Trophy',
            [
                'auction_id' => $auction->id,
                'auction_reference' => $auction->auction_reference,
                'action' => $type,
                'actor_user_id' => $actor?->id,
                'actor_name' => $actor?->name,
                'occurred_at' => now()->toIso8601String(),
            ], $auction,
        ));
    }

    private function reference(string $prefix): string
    {
        do {
            $reference = $prefix.'-'.now()->format('Y').'-'.Str::upper(Str::random(8));
        } while ($prefix === 'AUC'
            ? Auction::query()->where('auction_reference', $reference)->exists()
            : Bid::query()->where('bid_reference', $reference)->exists());
        return $reference;
    }
}
