<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OfferProposalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->proposal_number,
            'offer_id' => $this->offer_id,
            'market_id' => $this->market_id,
            'conversation_id' => $this->negotiation_conversation_id,
            'buyer_user_id' => $this->buyer_user_id,
            'seller_user_id' => $this->seller_user_id,
            'quantity' => (float) $this->quantity,
            'unit' => $this->unit,
            'proposed_price' => (float) $this->proposed_price,
            'currency' => $this->currency,
            'destination' => $this->destination,
            'preferred_delivery_date' => $this->preferred_delivery_date?->toDateString(),
            'incoterm' => $this->incoterm,
            'notes' => $this->notes,
            'status' => $this->status,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'url' => $this->offer_id
                ? route('offers.show', ['offer' => $this->offer_id, 'conversation' => $this->negotiation_conversation_id])
                : null,
        ];
    }
}
