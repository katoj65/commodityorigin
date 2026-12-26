<?php

namespace App\Http\Resources;

use App\Models\Lot;
use App\Models\Market;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $loadedMarket = $this->whenLoaded('market');
        $loadedLot = $this->whenLoaded('lot');
        $market = $loadedMarket instanceof Market ? $loadedMarket : null;
        $lot = $loadedLot instanceof Lot ? $loadedLot : null;

        return [
            'id' => $this->id,
            'market_id' => $this->market_id,
            'lot_id' => $this->lot_id,
            'market_reference' => $market ? ($market->lot_code ?: 'Listing #'.$market->id) : null,
            'lot_reference' => $lot?->lot_number,
            'coffee_description' => $lot
                ? collect([$market?->type, $lot->grade, $lot->origin ?: $market?->origin, $lot->process ?: $market?->process])->filter()->implode(' · ')
                : null,
            'quantity' => (float) $this->quantity,
            'unit' => $this->unit,
            'unit_price' => (float) $this->unit_price,
            'price_basis' => $this->price_basis,
            'subtotal' => (float) $this->subtotal,
        ];
    }
}
