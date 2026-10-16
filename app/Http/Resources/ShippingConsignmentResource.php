<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShippingConsignmentResource extends JsonResource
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
            'lot' => LotResource::make($this->whenLoaded('lot')),
            'origin_region' => $this->whenLoaded('originRegion', fn () => $this->originRegion?->region),
            'export_port' => ShippingPortResource::make($this->whenLoaded('exportPort')),
            'destination_port' => ShippingPortResource::make($this->whenLoaded('destinationPort')),
            'quantity_bags' => $this->quantity_bags,
            'net_weight_kg' => $this->net_weight_kg,
            'packaging_format' => $this->packaging_format,
            'transport_mode' => $this->transport_mode,
            'target_ship_date' => $this->target_ship_date?->toDateString(),
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'notes' => $this->notes,
            'registered_by' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
