<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FarmCollectionResource extends JsonResource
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
            'collection_code' => $this->collection_code,
            'status' => $this->status,
            'farm_id' => $this->farm_id,
            'user_id' => $this->user_id,
            'inventory_id' => $this->inventory_id,
            'collection_date' => optional($this->collection_date)?->toDateString(),
            'coffee_type' => $this->coffee_type,
            'variety' => $this->variety,
            'harvest_season' => $this->harvest_season,
            'quantity' => $this->quantity,
            'unit' => $this->unit,
            'allocated_quantity' => $this->when(isset($this->allocated_quantity) || $this->relationLoaded('batchFarmCollections'), fn (): float => (float) ($this->allocated_quantity ?? $this->batchFarmCollections->sum(fn ($link): float => $link->input_quantity === null ? (float) $this->quantity : (float) $link->input_quantity))),
            'available_quantity' => $this->when(isset($this->allocated_quantity) || $this->relationLoaded('batchFarmCollections'), fn (): float => max((float) $this->quantity - (float) ($this->allocated_quantity ?? $this->batchFarmCollections->sum(fn ($link): float => $link->input_quantity === null ? (float) $this->quantity : (float) $link->input_quantity)), 0)),
            'available_unit' => $this->when(isset($this->allocated_quantity) || $this->relationLoaded('batchFarmCollections'), fn (): ?string => $this->unit),
            'initial_moisture' => $this->initial_moisture,
            'initial_defects' => $this->initial_defects,
            'initial_grade' => $this->initial_grade,
            'initial_quality_score' => $this->initial_quality_score,
            'collection_price' => $this->collection_price,
            'currency' => $this->currency,
            'payment_status' => $this->payment_status,
            'reference' => $this->reference,
            'notes' => $this->notes,
            'can_manage' => $request->user() ? $request->user()->can('update', $this->resource) : false,
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
            'farm' => $this->whenLoaded('farm', fn (): array => FarmResource::make($this->farm)->resolve()),
            'user' => $this->whenLoaded('user', fn (): array => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),
            'batch' => $this->whenLoaded('batchFarmCollections', function (): ?array {
                $batch = $this->batchFarmCollections->first()?->batch;

                return $batch ? [
                    'id' => $batch->id,
                    'batch_number' => $batch->batch_number,
                ] : null;
            }),
            'batches' => $this->whenLoaded('batchFarmCollections', fn (): array => $this->batchFarmCollections
                ->map(fn ($link): ?array => $link->batch ? ['id' => $link->batch->id, 'batch_number' => $link->batch->batch_number, 'input_quantity' => $link->input_quantity, 'input_unit' => $link->input_unit] : null)
                ->filter()->values()->all()),
        ];
    }
}
