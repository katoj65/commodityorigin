<?php

namespace App\Http\Controllers\Exchange;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderInspectionResource;
use App\Models\Order;
use App\Models\OrderShipmentEvent;
use App\Services\CoffeeExchangeTradeService;
use App\Services\LotRequestActivityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ExchangeTradeController extends Controller
{
    public function __construct(
        private readonly CoffeeExchangeTradeService $trades,
        private readonly LotRequestActivityService $activity,
    ) {
    }

    public function show(Request $request, Order $order): Response
    {
        abort_unless($order->type === 'coffee_exchange_trade', 404);
        abort_unless(in_array((int) $request->user()->id, [(int) $order->buyer_id, (int) $order->seller_id], true), 403);

        $order->load([
            'buyer:id,first_name,last_name,email', 'seller:id,first_name,last_name,email', 'market.lot',
            'auction',
            'purchaseAgreement.signatures.signer:id,first_name,last_name,email',
            'shipmentEvents.reportedBy:id,first_name,last_name,email', 'inspection.requestedBy', 'inspection.completedBy',
        ]);
        $agreement = $order->purchaseAgreement;
        $requestRecord = $order->lotRequest;

        return Inertia::render('Exchange/TradePage', [
            'trade' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'quantity' => (float) $order->quantity,
                'unit' => $order->unit ?: $order->market?->unit ?: 'kg',
                'unit_price' => (float) $order->unit_price,
                'total_amount' => (float) $order->total_amount,
                'currency' => $order->currency,
                'buyer' => ['id' => $order->buyer_id, 'name' => $order->buyer?->name],
                'seller' => ['id' => $order->seller_id, 'name' => $order->seller?->name],
                'listing' => [
                    'id' => $order->market?->id,
                    'title' => $order->market?->title,
                    'lot_code' => $order->market?->lot?->lot_number,
                    'origin' => $order->market?->lot?->origin,
                    'grade' => $order->market?->lot?->grade,
                ],
                'auction' => $order->auction ? [
                    'reference' => $order->auction->auction_reference,
                    'status' => $order->auction->status,
                    'quantity' => (float) ($order->auction->awarded_quantity ?? $order->quantity),
                    'unit' => $order->auction->unit,
                    'price' => (float) ($order->auction->awarded_price ?? $order->unit_price),
                    'currency' => $order->auction->currency,
                    'selling_basis' => $order->auction->selling_basis,
                    'delivery_location' => $order->auction->delivery_location,
                    'delivery_timeframe' => $order->auction->delivery_timeframe,
                    'payment_terms' => $order->auction->payment_terms,
                    'inspection_requirements' => $order->auction->inspection_requirements,
                ] : null,
                'agreement' => $agreement ? [
                    'id' => $agreement->id,
                    'reference' => $agreement->agreement_reference,
                    'version' => $agreement->version,
                    'status' => $agreement->status,
                    'download_url' => route('buyer-requests.agreements.document', [$agreement->lot_request_id, $agreement->id]),
                    'signatures' => $agreement->signatures->map(fn ($signature): array => [
                        'role' => $signature->party_role,
                        'name' => $signature->signer_name,
                        'signed_at' => $signature->signed_at?->toIso8601String(),
                    ])->values(),
                ] : null,
                'inspection' => $order->inspection ? OrderInspectionResource::make($order->inspection)->resolve() : null,
                'inspection_history' => OrderInspectionResource::collection($order->inspections()->with(['requestedBy', 'completedBy'])->latest('created_at')->latest('id')->get())->resolve(),
                'shipment_events' => $order->shipmentEvents->map(fn (OrderShipmentEvent $event): array => [
                    'id' => $event->id,
                    'carrier' => $event->carrier,
                    'tracking_number' => $event->tracking_number,
                    'tracking_url' => $event->tracking_url,
                    'status' => $event->status,
                    'location' => $event->location,
                    'notes' => $event->notes,
                    'event_at' => $event->event_at?->toIso8601String(),
                    'reported_by' => $event->reportedBy?->name,
                ])->values(),
                'buyer_request_id' => $requestRecord?->id,
            ],
            'authUserId' => (int) $request->user()->id,
            'canRequestInspection' => (int) $order->seller_id === (int) $request->user()->id
                && (($order->status === 'confirmed' && ! $order->inspection) || ($order->status === 'inspection' && $order->inspection?->status === 'failed')),
            'canAcknowledgeInspection' => (int) $order->buyer_id === (int) $request->user()->id && $order->inspection?->status === 'pending' && ! $order->inspection?->buyer_acknowledged_at,
            'canRecordShipment' => (int) $order->seller_id === (int) $request->user()->id && in_array($order->status, ['processing', 'shipped'], true),
            'canConfirmDelivery' => (int) $order->buyer_id === (int) $request->user()->id && $order->status === 'shipped',
            'canCancel' => in_array((int) $request->user()->id, [(int) $order->buyer_id, (int) $order->seller_id], true) && in_array($order->status, ['pending', 'confirmed'], true),
        ]);
    }

    public function storeShipmentEvent(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->type === 'coffee_exchange_trade', 404);
        $this->authorizeTradeParty($request, $order);
        $data = $request->validate([
            'carrier' => ['nullable', 'string', 'max:120'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
            'tracking_url' => ['nullable', 'url', 'starts_with:http://,https://', 'max:2048'],
            'status' => ['required', Rule::in(['dispatched', 'in_transit', 'customs', 'arrived_at_destination', 'out_for_delivery'])],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['required', 'string', 'min:3', 'max:2000'],
        ]);
        if ($data['status'] === 'dispatched' && blank($data['tracking_number'] ?? null) && blank($data['tracking_url'] ?? null)) {
            throw ValidationException::withMessages(['tracking_number' => 'Add a tracking number or tracking URL before recording dispatch.']);
        }
        $event = $this->trades->recordShipmentEvent($order, $request->user(), $data);
        if ($order->lotRequest) {
            $this->activity->record($order->lotRequest, $request->user(), 'shipment_'.$event->status, 'Shipment updated: '.$event->status.($event->location ? ' at '.$event->location : '').'.', null, $event->status, null, ['order_id' => $order->id, 'shipment_event_id' => $event->id]);
        }

        return back()->with('success', 'Shipment tracking update recorded.');
    }

    public function confirmDelivery(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeTradeParty($request, $order);
        $order = $this->trades->completeDelivery($order, $request->user());
        if ($order->lotRequest) {
            $this->activity->record($order->lotRequest, $request->user(), 'delivery_confirmed', 'Buyer confirmed delivery of '.$order->order_number.'.', 'shipped', 'delivered', null, ['order_id' => $order->id]);
        }

        return back()->with('success', 'Delivery confirmed and the trade is complete.');
    }

    private function authorizeTradeParty(Request $request, Order $order): void
    {
        abort_unless($order->type === 'coffee_exchange_trade', 404);
        abort_unless(in_array((int) $request->user()->id, [(int) $order->buyer_id, (int) $order->seller_id], true), 403);
    }
}
