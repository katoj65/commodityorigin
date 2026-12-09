<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LotRequestQuoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'business_profile_id' => $this->business_profile_id,
            'business_name' => $this->businessProfile?->business_name,
            'market_id' => $this->market_id,
            'market_title' => $this->market?->title,
            'quantity' => (float) $this->quantity,
            'unit' => $this->unit,
            'unit_price' => (float) $this->unit_price,
            'currency' => $this->currency,
            'origin' => $this->origin,
            'available_from' => $this->available_from?->toDateString(),
            'delivery_terms' => $this->delivery_terms,
            'valid_until' => $this->valid_until?->toDateString(),
            'notes' => $this->notes,
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
