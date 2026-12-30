<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isParty = $request->user() && in_array((int) $request->user()->id, [(int) $this->buyer_id, (int) $this->seller_id], true);
        $firstItem = $this->relationLoaded('items') ? $this->items->first() : null;
        $unit = $firstItem?->unit ?: 'kg';
        $quantity = $firstItem
            ? (float) $this->items->where('unit', $unit)->sum('quantity')
            : null;

        return [
            'id' => $this->id,
            'order_number' => $this->order_reference,
            'order_reference' => $this->order_reference,
            'type' => null,
            'buyer_id' => $this->buyer_id,
            'seller_id' => $this->seller_id,
            'buyer_name' => $this->whenLoaded('buyer', fn () => $this->buyer?->name),
            'buyer_email' => $this->whenLoaded('buyer', fn () => $this->buyer?->email),
            'buyer_phone' => $this->whenLoaded('buyer', fn () => $this->buyer?->telephone),
            'seller_name' => $this->whenLoaded('seller', fn () => $this->seller?->name),
            'seller_email' => $this->whenLoaded('seller', fn () => $this->seller?->email),
            'seller_phone' => $this->whenLoaded('seller', fn () => $this->seller?->telephone),
            'crop_type' => $firstItem?->market?->type,
            'variety' => $firstItem?->lot?->variety,
            'grade' => $firstItem?->lot?->grade,
            'quantity' => $quantity,
            'unit' => $unit,
            'unit_price' => $firstItem ? (float) $firstItem->unit_price : null,
            'subtotal' => $this->subtotal !== null ? (float) $this->subtotal : null,
            'delivery_cost' => $this->delivery_cost !== null ? (float) $this->delivery_cost : null,
            'other_charges' => $this->other_charges !== null ? (float) $this->other_charges : null,
            'total_amount' => (float) $this->total_amount,
            'currency' => $this->currency,
            'payment_method' => $isParty && $this->relationLoaded('payment') ? $this->payment?->payment_method : null,
            'payment_status' => $this->payment_status,
            'payment_reference' => $isParty && $this->relationLoaded('payment') ? $this->payment?->reference : null,
            'payment_confirmed_at' => $isParty && $this->relationLoaded('payment') ? optional($this->payment?->confirmed_at)?->toDateTimeString() : null,
            'is_demo_payment' => $isParty && $this->relationLoaded('payment') ? (bool) $this->payment?->is_demo : false,
            'settlement' => $isParty && $this->relationLoaded('sellerSettlement') && $this->sellerSettlement ? [
                'reference' => $this->sellerSettlement->reference,
                'status' => $this->sellerSettlement->status,
                'amount' => (float) $this->sellerSettlement->amount,
                'currency' => $this->sellerSettlement->currency,
                'scheduled_at' => optional($this->sellerSettlement->scheduled_at)?->toDateTimeString(),
                'settled_at' => optional($this->sellerSettlement->settled_at)?->toDateTimeString(),
                'is_demo' => (bool) $this->sellerSettlement->is_demo,
            ] : null,
            'payment_terms' => $isParty ? $this->payment_terms : null,
            'delivery_method' => $isParty ? $this->delivery_method : null,
            'delivery_address' => $isParty ? $this->delivery_address : null,
            'delivery_country' => $isParty ? $this->delivery_country : null,
            'delivery_contact' => $isParty ? $this->delivery_contact : null,
            'incoterm' => $isParty ? $this->incoterm : null,
            'expected_delivery_date' => optional($this->expected_delivery_date)?->toDateString(),
            'actual_delivery_date' => optional($this->actual_delivery_date)?->toDateString(),
            'buyer_notes' => $isParty ? $this->buyer_notes : null,
            'seller_notes' => $isParty ? $this->seller_notes : null,
            'confirmed_at' => optional($this->confirmed_at)?->toDateTimeString(),
            'completed_at' => optional($this->completed_at)?->toDateTimeString(),
            'cancelled_at' => optional($this->cancelled_at)?->toDateTimeString(),
            'items' => $this->relationLoaded('items')
                ? OrderItemResource::collection($this->items)->resolve()
                : [],
            'items_count' => $this->relationLoaded('items') ? $this->items->count() : null,
            'notes' => $isParty ? $this->buyer_notes : null,
            'status' => $this->status,
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
        ];
    }
}
