<?php

namespace App\Http\Resources;

use App\Models\AgriculturalInput;
use App\Models\Market;
use App\Services\MarketService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class CartItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * Line items can point at different purchasable models (a coffee
     * Market listing or an AgriculturalInput store product), each with its
     * own idea of "unit", "image", and "seller" — this resource normalizes
     * those into one shape so the cart/checkout UI doesn't need to branch
     * on type for every field.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cartable = $this->whenLoaded('cartable');
        $unitPrice = (float) $this->unit_price;

        return match (true) {
            $cartable instanceof Market => $this->marketFields($cartable, $unitPrice),
            $cartable instanceof AgriculturalInput => $this->agriculturalInputFields($cartable, $unitPrice),
            default => $this->missingCartableFields($unitPrice),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function marketFields(Market $market, float $unitPrice): array
    {
        $available = app(MarketService::class)->availableListingQuantity($market);
        $lot = $market->lot;
        $snapshot = $this->listing_snapshot ?? [];
        $eligible = $market->status === 'live' && $market->is_public && $available > 0
            && $lot !== null && (int) $lot->user_id === (int) $market->user_id;

        return [
            'id' => $this->id,
            'cartable_type' => 'market',
            'cartable_id' => $market->id,
            'status' => $this->status,
            'quantity' => (float) $this->quantity,
            'unit' => $this->unit ?: ($market->unit ?? 'kg'),
            'unit_price' => $unitPrice,
            'line_total' => round($unitPrice * $this->quantity, 2),
            'current_price' => (float) $market->price_per_unit,
            'current_line_total' => round((float) $market->price_per_unit * (float) $this->quantity, 2),
            'currency' => $this->currency ?: $market->currency,
            'available_quantity' => $available,
            'minimum_order_quantity' => (float) ($market->minimum_order_quantity ?? 0),
            'availability_status' => $eligible ? 'available' : 'unavailable',
            'availability_message' => $eligible ? null : ($available <= 0 ? 'No quantity is currently available.' : 'The listing or physical lot is no longer eligible for purchase.'),
            'name' => $market->title ?? $market->lot_code,
            'subtitle' => trim(collect([$market->type, $lot?->grade, $market->origin ?: $lot?->origin, $market->process ?: $lot?->process])->filter()->implode(' · '), ' ·'),
            'image_url' => $market->image ? Storage::disk('public')->url($market->image) : null,
            'quality_score' => $market->quality_score !== null ? (float) $market->quality_score : null,
            'seller_name' => $market->user?->name,
            'detail_route' => ['name' => 'market.show', 'params' => $market->id],
            'lot_code' => $market->lot_code,
            'listing_reference' => $snapshot['listing_reference'] ?? ($market->lot_code ?: 'Listing #'.$market->id),
            'physical_lot_id' => $this->physical_lot_id ?: $market->lot_id,
            'physical_lot_reference' => $snapshot['physical_lot_reference'] ?? $lot?->lot_number,
            'grade' => $snapshot['grade'] ?? $lot?->grade,
            'origin' => $snapshot['origin'] ?? ($market->origin ?: $lot?->origin),
            'processing_method' => $snapshot['processing_method'] ?? ($market->process ?: $lot?->process),
            'seller_reference' => $snapshot['seller_id'] ?? $market->user_id,
            'listing_snapshot' => $snapshot,
            'delivery_destination' => $this->requirements['destination'] ?? $market->delivery_location,
            'preferred_delivery_period' => $this->requirements['preferred_delivery_date'] ?? null,
            'requirements' => $this->requirements ?? [],
            'created_at' => optional($this->created_at)?->toDateTimeString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function agriculturalInputFields(AgriculturalInput $input, float $unitPrice): array
    {
        return [
            'id' => $this->id,
            'cartable_type' => 'agricultural_input',
            'cartable_id' => $input->id,
            'status' => $this->status,
            'quantity' => (float) $this->quantity,
            'unit' => $input->unit,
            'unit_price' => $unitPrice,
            'line_total' => round($unitPrice * $this->quantity, 2),
            'current_price' => (float) $input->price,
            'current_line_total' => round((float) $input->price * (float) $this->quantity, 2),
            'currency' => null,
            'available_quantity' => (float) $input->stock_quantity,
            'name' => $input->name,
            'subtitle' => trim(($input->tag ?? ucfirst($input->category)).' · '.($input->manufacturer ?? '—'), ' ·'),
            'image_url' => $input->image ? Storage::disk('public')->url($input->image) : null,
            'quality_score' => null,
            'seller_name' => $input->creator?->name,
            'detail_route' => null,
            'lot_code' => $input->sku,
            'listing_reference' => $input->sku,
            'physical_lot_id' => null,
            'physical_lot_reference' => null,
            'minimum_order_quantity' => 1,
            'availability_status' => (float) $input->stock_quantity > 0 ? 'available' : 'unavailable',
            'grade' => null,
            'origin' => null,
            'processing_method' => null,
            'seller_reference' => $input->user_id,
            'delivery_destination' => null,
            'preferred_delivery_period' => null,
            'requirements' => [],
            'created_at' => optional($this->created_at)?->toDateTimeString(),
        ];
    }

    /**
     * The purchasable item behind this line was deleted after it was added
     * to the cart — render enough to let the user remove it, nothing more.
     *
     * @return array<string, mixed>
     */
    private function missingCartableFields(float $unitPrice): array
    {
        return [
            'id' => $this->id,
            'cartable_type' => null,
            'cartable_id' => null,
            'status' => $this->status,
            'quantity' => (float) $this->quantity,
            'unit' => 'unit',
            'unit_price' => $unitPrice,
            'line_total' => round($unitPrice * $this->quantity, 2),
            'current_price' => null,
            'current_line_total' => null,
            'currency' => null,
            'available_quantity' => 0,
            'name' => 'No longer available',
            'subtitle' => 'This item was removed from the store.',
            'image_url' => null,
            'quality_score' => null,
            'seller_name' => null,
            'detail_route' => null,
            'lot_code' => null,
            'listing_reference' => null,
            'physical_lot_id' => null,
            'physical_lot_reference' => null,
            'minimum_order_quantity' => null,
            'availability_status' => 'unavailable',
            'grade' => null,
            'origin' => null,
            'processing_method' => null,
            'seller_reference' => null,
            'delivery_destination' => null,
            'preferred_delivery_period' => null,
            'requirements' => [],
            'created_at' => optional($this->created_at)?->toDateTimeString(),
        ];
    }
}
