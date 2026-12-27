<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LotRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $creator = $this->user ?? $this->createdBy;

        return [
            'id' => $this->id,
            'request_number' => $this->request_number,
            'market_id' => $this->market_id,
            'market_title' => $this->whenLoaded('market', fn () => $this->market?->title),
            'buyer_name' => $creator?->name,
            'is_my_request' => $request->user() !== null && (int) ($this->created_by_user_id ?? $this->user_id) === (int) $request->user()->id,
            'has_my_response' => (bool) ($this->has_my_response ?? false),
            'crop_type' => $this->crop_type,
            'quantity' => (float) $this->quantity,
            'unit' => $this->unit ?: 'kg',
            'variety' => $this->variety,
            'grade' => $this->grade,
            'screen_size' => $this->screen_size,
            'quality_specifications' => $this->quality_specifications,
            'processing_method' => $this->processing_method,
            'origin' => $this->origin,
            'destination' => $this->destination ?: $this->port,
            'preferred_delivery_date' => $this->preferred_delivery_date?->toDateString(),
            'target_price' => $this->target_price !== null ? (float) $this->target_price : null,
            'currency' => $this->currency,
            'notes' => $this->notes,
            'status' => $this->status,
            'published_at' => ($this->published_at ?? $this->created_at)?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'quote_count' => $this->active_quotes_count ?? $this->quotes_count ?? $this->whenCounted('quotes'),
            'quotes' => LotRequestQuoteResource::collection($this->whenLoaded('quotes')),
        ];
    }
}
