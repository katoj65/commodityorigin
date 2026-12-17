<?php

namespace App\Http\Controllers\Bid;

use App\Http\Controllers\Controller;
use App\Models\Bid;
use App\Models\Lot;
use App\Models\Auction;
use App\Services\AuctionManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BidController extends Controller
{
    public function __construct(private readonly AuctionManagementService $auctions)
    {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        return Inertia::render('Bid/BidPage');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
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

    public function placeBid(Lot $lot): RedirectResponse
    {
        $auction = Auction::query()->where('lot_id', $lot->id)->whereNotNull('auction_reference')->latest('id')->firstOrFail();
        return redirect()->route('auction.show', $auction);
    }



    public function storeBid(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'lot_id' => ['required', 'integer', 'exists:lots,id'],
            'bid_amount' => ['required', 'numeric', 'gt:0'],
            'idempotency_key' => ['required', 'uuid'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $auction = Auction::query()->where('lot_id', $data['lot_id'])->whereNotNull('auction_reference')->latest('id')->firstOrFail();
        $this->auctions->placeBid($auction, $request->user(), $data);
        return redirect()->route('auction.show', $auction)->with('success', 'Your bid has been recorded.');
    }

    public function storeAuctionBid(Request $request, Auction $auction): RedirectResponse
    {
        abort_unless($auction->auction_reference, 404);
        $data = $request->validate([
            'bid_amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'idempotency_key' => ['required', 'uuid'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $this->auctions->placeBid($auction, $request->user(), $data);
        return back()->with('success', 'Your bid has been recorded.');
    }




    public function bidStatus(): Response
    {
        return Inertia::render('Bid/BidStatus');
    }








}
