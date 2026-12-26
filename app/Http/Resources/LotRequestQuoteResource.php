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
            'seller_user_id' => $this->seller_user_id ?? $this->submitted_by_user_id ?? $this->created_by_user_id,
            'seller_name' => ($this->seller ?? $this->submittedBy ?? $this->createdBy)?->name,
            'quantity' => (float) $this->quantity,
            'unit' => $this->unit,
            'unit_price' => (float) $this->unit_price,
            'total_value' => (float) ($this->total_value ?? ($this->quantity * $this->unit_price)),
            'currency' => $this->currency,
            'origin' => $this->origin,
            'available_from' => $this->available_from?->toDateString(),
            'delivery_terms' => $this->delivery_terms,
            'incoterm' => $this->incoterm,
            'destination' => $this->destination,
            'expected_delivery_date' => $this->expected_delivery_date?->toDateString(),
            'processing_method' => $this->processing_method,
            'quality_specifications' => $this->quality_specifications,
            'payment_terms' => $this->payment_terms,
            'packaging' => $this->packaging,
            'quality_conditions' => $this->quality_conditions,
            'inspection_conditions' => $this->inspection_conditions,
            'additional_conditions' => $this->additional_conditions,
            'valid_until' => $this->valid_until?->toDateString(),
            'notes' => $this->notes,
            'status' => $this->valid_until && $this->valid_until->lt(today()) && in_array($this->status, ['submitted', 'revised'], true)
                ? 'expired'
                : $this->status,
            'withdrawn_at' => $this->withdrawn_at?->toIso8601String(),
            'current_version' => (int) $this->current_version,
            'created_at' => $this->created_at?->toIso8601String(),
            'versions' => $this->whenLoaded('versions', fn () => $this->versions->map(fn ($version): array => [
                'version' => $version->version,
                'quote_data' => $version->quote_data,
                'status' => $version->status,
                'submitted_at' => $version->submitted_at?->toIso8601String(),
                'submitted_by' => $version->submittedBy?->name,
            ])->values()),
        ];
    }
}
