<?php

namespace App\Http\Controllers\Auction;

use App\Http\Controllers\Controller;
use App\Models\Auction;
use App\Models\Currency;
use App\Models\User;
use App\Services\AuctionManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AuctionManagementController extends Controller
{
    public function __construct(private readonly AuctionManagementService $auctions)
    {
    }

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(Auction::MANAGED_STATUSES)],
        ]);
        $paginator = $this->auctions->paginate($filters);
        $rows = collect($paginator->items())->map(function (Auction $auction): array {
            $bids = $auction->bids->where('status', 'valid');
            return [
                'id' => $auction->id,
                'reference' => $auction->auction_reference,
                'lot_reference' => $auction->lot?->lot_number ?? $auction->lot_code,
                'coffee' => $auction->lot?->variety ?? $auction->type,
                'grade' => $auction->lot?->grade,
                'origin' => $auction->lot?->origin,
                'seller' => $auction->seller?->name,
                'quantity' => (float) $auction->quantity,
                'unit' => $auction->unit,
                'starting_price' => (float) $auction->price_per_kg,
                'reserve_price' => $auction->reserve_price !== null ? (float) $auction->reserve_price : null,
                'currency' => $auction->currency,
                'highest_bid' => $bids->max('bid_amount') !== null ? (float) $bids->max('bid_amount') : null,
                'bidders_count' => $bids->pluck('user_id')->unique()->count(),
                'opens_at' => $auction->opens_at?->toIso8601String(),
                'closes_at' => $auction->closes_at?->toIso8601String(),
                'status' => $auction->status,
                'verification_status' => $auction->verification_status,
                'url' => route('auction.manage.show', $auction),
            ];
        })->values();

        return Inertia::render('Auction/Management/Index', [
            'auctions' => ['data' => $rows, 'links' => $paginator->linkCollection(), 'meta' => [
                'current_page' => $paginator->currentPage(), 'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(), 'total' => $paginator->total(),
            ]],
            'counts' => $this->auctions->counts(),
            'filters' => ['search' => $filters['search'] ?? '', 'status' => $filters['status'] ?? ''],
            'statuses' => Auction::MANAGED_STATUSES,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Auction/Management/Create', [
            ...$this->auctions->creationOptions(),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('sort_order')->orderBy('code')->pluck('code'),
            'sellingBases' => ['FOB', 'FOT', 'CIF', 'EXW'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'lot_id' => ['required', 'integer', 'exists:lots,id'],
            'seller_user_id' => ['required', 'integer', 'exists:users,id'],
            'relationship' => ['required', 'string', 'max:120'],
            'authorization_type' => ['required', 'string', 'max:80'],
            'authorization_reference' => ['nullable', 'string', 'max:160'],
            'authorization_expires_at' => ['nullable', 'date', 'after_or_equal:today'],
            'authorization_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'starting_price' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'reserve_price' => ['nullable', 'numeric', 'gte:starting_price', 'decimal:0,2'],
            'bid_increment' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'currency' => ['required', 'string', 'size:3', Rule::exists('currencies', 'code')->where('is_active', true)],
            'unit' => ['required', Rule::in(['kg'])],
            'opens_at' => ['required', 'date'],
            'closes_at' => ['required', 'date', 'after:opens_at'],
            'timezone' => ['required', 'timezone'],
            'eligibility_type' => ['required', Rule::in(['verified_buyers', 'selected_buyers', 'invitation_only'])],
            'buyer_ids' => ['required_if:eligibility_type,selected_buyers,invitation_only', 'array', 'min:1'],
            'buyer_ids.*' => ['integer', 'distinct', 'exists:users,id'],
            'extension_threshold_minutes' => ['nullable', 'integer', 'between:0,1440'],
            'extension_minutes' => ['nullable', 'integer', 'between:0,1440'],
            'max_extensions' => ['nullable', 'integer', 'between:0,100'],
            'selling_basis' => ['required', Rule::in(['FOB', 'FOT', 'CIF', 'EXW'])],
            'delivery_location' => ['required', 'string', 'max:255'],
            'delivery_timeframe' => ['nullable', 'string', 'max:255'],
            'logistics_conditions' => ['nullable', 'string', 'max:3000'],
            'inspection_requirements' => ['nullable', 'string', 'max:3000'],
            'payment_terms' => ['required', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if ((int) ($data['extension_threshold_minutes'] ?? 0) > 0
            && ((int) ($data['extension_minutes'] ?? 0) < 1 || (int) ($data['max_extensions'] ?? 0) < 1)) {
            throw ValidationException::withMessages(['extension_minutes' => 'Set an extension length and maximum extension count when automatic extension is enabled.']);
        }

        $buyerIds = $data['buyer_ids'] ?? [];
        if ($buyerIds !== [] && User::query()->whereIn('id', $buyerIds)->where('role', 'buyer')->whereNotNull('email_verified_at')->count() !== count(array_unique($buyerIds))) {
            throw ValidationException::withMessages(['buyer_ids' => 'Choose verified buyer accounts only.']);
        }

        $documentPath = null;
        if ($request->file('authorization_document')) {
            $documentPath = $request->file('authorization_document')->store('auction-authorizations', 'local');
        }

        try {
            $auction = $this->auctions->create($data, $request->user(), $documentPath);
        } catch (Throwable $exception) {
            if ($documentPath) Storage::disk('local')->delete($documentPath);
            throw $exception;
        }

        return redirect()->route('auction.manage.show', $auction)->with('success', 'Auction saved and sent for ownership and seller authorization verification.');
    }

    public function show(Auction $auction): Response
    {
        abort_unless($auction->auction_reference, 404);
        $auction->load([
            'lot.inventory.user', 'owner', 'seller', 'winner', 'authorization.verifiedBy',
            'participants.user', 'events.actor', 'order.buyer', 'order.seller', 'order.shipmentEvents',
            'bids' => fn ($query) => $query->where('status', 'valid')->with('user')->orderByDesc('bid_amount')->orderBy('created_at'),
        ]);
        $highest = $auction->bids->first();

        return Inertia::render('Auction/Management/Show', [
            'auction' => [
                'id' => $auction->id,
                'reference' => $auction->auction_reference,
                'status' => $auction->status,
                'verification_status' => $auction->verification_status,
                'lot' => $auction->lot ? [
                    'id' => $auction->lot->id, 'reference' => $auction->lot->lot_number,
                    'name' => $auction->lot->lot_name, 'coffee' => $auction->lot->variety,
                    'grade' => $auction->lot->grade, 'origin' => $auction->lot->origin,
                    'region' => $auction->lot->region, 'process' => $auction->lot->process,
                    'quality_score' => $auction->lot->quality_score, 'screen' => $auction->lot->screen,
                    'moisture' => $auction->lot->moisture, 'weight' => $auction->lot->net_weight_kg,
                ] : null,
                'owner' => ['id' => $auction->owner_user_id, 'name' => $auction->owner?->name],
                'seller' => ['id' => $auction->seller_user_id, 'name' => $auction->seller?->name],
                'quantity' => (float) $auction->quantity, 'unit' => $auction->unit,
                'starting_price' => (float) $auction->price_per_kg, 'reserve_price' => $auction->reserve_price !== null ? (float) $auction->reserve_price : null,
                'bid_increment' => (float) $auction->bid_increment, 'currency' => $auction->currency,
                'highest_bid' => $highest ? (float) $highest->bid_amount : null,
                'bidders_count' => $auction->bids->pluck('user_id')->unique()->count(),
                'bids' => $auction->bids->map(fn ($bid): array => [
                    'id' => $bid->id, 'reference' => $bid->bid_reference, 'bidder' => $bid->user?->name,
                    'bidder_id' => $bid->user_id, 'amount' => (float) $bid->bid_amount,
                    'currency' => $bid->currency, 'unit' => $bid->unit, 'created_at' => $bid->created_at?->toIso8601String(),
                ])->values(),
                'opens_at' => $auction->opens_at?->toIso8601String(), 'closes_at' => $auction->closes_at?->toIso8601String(),
                'timezone' => $auction->timezone, 'eligibility_type' => $auction->eligibility_type,
                'selling_basis' => $auction->selling_basis, 'delivery_location' => $auction->delivery_location,
                'delivery_timeframe' => $auction->delivery_timeframe, 'logistics_conditions' => $auction->logistics_conditions,
                'inspection_requirements' => $auction->inspection_requirements, 'payment_terms' => $auction->payment_terms,
                'notes' => $auction->notes, 'authorization' => $auction->authorization ? [
                    'relationship' => $auction->authorization->relationship,
                    'type' => $auction->authorization->authorization_type,
                    'reference' => $auction->authorization->authorization_reference,
                    'expires_at' => $auction->authorization->authorization_expires_at?->toDateString(),
                    'document_url' => $auction->authorization->document_path ? route('auction.manage.authorization-document', $auction) : null,
                    'status' => $auction->authorization->verification_status,
                    'notes' => $auction->authorization->verification_notes,
                    'verified_by' => $auction->authorization->verifiedBy?->name,
                    'verified_at' => $auction->authorization->verified_at?->toIso8601String(),
                ] : null,
                'participants' => $auction->participants->map(fn ($participant) => ['id' => $participant->user_id, 'name' => $participant->user?->name, 'email' => $participant->user?->email])->values(),
                'order' => $auction->order ? [
                    'id' => $auction->order->id, 'number' => $auction->order->order_number,
                    'status' => $auction->order->status, 'buyer' => $auction->order->buyer?->name,
                    'seller' => $auction->order->seller?->name,
                    'url' => route('exchange.trades.show', $auction->order),
                    'shipment_events' => $auction->order->shipmentEvents->map(fn ($event): array => [
                        'status' => $event->status,
                        'location' => $event->location,
                        'event_at' => $event->event_at?->toIso8601String(),
                    ])->values(),
                ] : null,
                'events' => $auction->events->map(fn ($event) => [
                    'event' => $event->event, 'actor' => $event->actor?->name,
                    'details' => $event->details, 'at' => $event->created_at?->toIso8601String(),
                ])->values(),
            ],
            'canPublish' => $auction->status === 'draft' && $auction->verification_status === 'verified',
            'canAward' => $auction->status === 'pending_award',
            'canCancel' => ! in_array($auction->status, ['awarded', 'completed', 'cancelled', 'unsuccessful'], true),
        ]);
    }

    public function verify(Request $request, Auction $auction): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['verified', 'rejected'])],
            'verification_notes' => ['nullable', 'string', 'max:3000'],
        ]);
        $this->auctions->verify($auction, $request->user(), $data['status'], $data['verification_notes'] ?? null);
        return back()->with('success', 'Ownership and seller authorization review was recorded.');
    }

    public function publish(Request $request, Auction $auction): RedirectResponse
    {
        $this->auctions->publish($auction, $request->user());
        return back()->with('success', 'Auction published and inventory reserved.');
    }

    public function cancel(Request $request, Auction $auction): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:2000']]);
        $this->auctions->cancel($auction, $request->user(), $data['reason']);
        return back()->with('success', 'Auction cancelled and its inventory reservation released.');
    }

    public function award(Request $request, Auction $auction): RedirectResponse
    {
        $order = $this->auctions->award($auction, $request->user());
        return redirect()->route('exchange.trades.show', $order)->with('success', 'The auction winner was confirmed and a trade was created.');
    }

    public function downloadAuthorization(Auction $auction): StreamedResponse
    {
        abort_unless($auction->auction_reference, 404);
        $path = $auction->authorization?->document_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->download($path);
    }
}
