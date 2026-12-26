<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LogisticsQuoteRequestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status,
            'origin_detail' => $this->origin_detail,
            'origin_region' => $this->whenLoaded('originRegion', fn () => $this->originRegion?->region),
            'export_port' => ShippingPortResource::make($this->whenLoaded('exportPort')),
            'destination_port' => ShippingPortResource::make($this->whenLoaded('destinationPort')),
            'cargo_description' => $this->cargo_description,
            'net_weight_kg' => $this->net_weight_kg,
            'packaging_format' => $this->packaging_format,
            'transport_mode' => $this->transport_mode,
            'target_ship_date' => $this->target_ship_date?->toDateString(),
            'notes' => $this->notes,
            'quoted_amount' => $this->quoted_amount !== null ? (float) $this->quoted_amount : null,
            'quoted_currency' => $this->quoted_currency,
            'quoted_at' => $this->quoted_at?->toIso8601String(),
            'requested_by' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),
            'quoted_by' => $this->whenLoaded('quotedBy', fn () => $this->quotedBy ? [
                'id' => $this->quotedBy->id,
                'name' => $this->quotedBy->name,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
