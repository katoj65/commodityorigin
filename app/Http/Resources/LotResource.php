<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LotResource extends JsonResource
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
            'user_id' => $this->user_id,
            'inventory_id' => $this->inventory_id,
            'lot_number' => $this->lot_number,
            'lot_name' => $this->lot_name,
            'description' => $this->description,
            'image' => $this->image,
            'process' => $this->process,
            'grade' => $this->grade,
            'variety' => $this->variety,
            'origin' => $this->origin,
            'region' => $this->region,
            'altitude' => $this->altitude,
            'year_of_harvest' => $this->year_of_harvest,
            'moisture' => $this->moisture,
            'defects_percentage' => $this->defects_percentage,
            'screen' => $this->screen,
            'net_weight_kg' => $this->net_weight_kg,
            'quantity_bags' => $this->quantity_bags,
            'bag_weight_kg' => $this->bag_weight_kg,
            'price' => $this->price,
            'currency' => $this->currency,
            'quality_score' => $this->quality_score,
            'acidity' => $this->acidity,
            'body' => $this->body,
            'flavor' => $this->flavor,
            'aroma' => $this->aroma,
            'balance' => $this->balance,
            'aftertaste' => $this->aftertaste,
            'packaging_type' => $this->packaging_type,
            'status' => $this->status,
            'notes' => $this->notes,
            'qr_code' => $this->qr_code,
            'public_traceability_url' => $this->public_traceability_token
                ? route('lot.public-traceability', $this->public_traceability_token)
                : null,
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
            'can_manage' => $request->user() ? $request->user()->can('update', $this->resource) : false,
            'can_edit' => $request->user() ? $request->user()->can('update', $this->resource) : false,
            'can_delete' => $request->user() ? $request->user()->can('delete', $this->resource) : false,
            'can_publish' => $request->user() ? $request->user()->can('publish', $this->resource) : false,
            'is_published' => $this->when($this->relationLoaded('market'), fn (): bool => $this->market !== null
                && $this->market->status === 'live'
                && (! data_get($this->market->metadata, 'offer_expires_at')
                    || data_get($this->market->metadata, 'offer_expires_at') >= now()->toDateString()), false),
            'market' => $this->whenLoaded('market', fn (): ?array => $this->market ? [
                'id' => $this->market->id,
                'title' => $this->market->title,
                'description' => $this->market->description,
                'status' => $this->market->status,
                'is_public' => (bool) $this->market->is_public,
                'quantity' => $this->market->quantity,
                'available_quantity' => $this->market->available_quantity,
                'reserved_quantity' => $this->market->reserved_quantity,
                'unit' => $this->market->unit,
                'currency' => $this->market->currency,
                'price_per_unit' => $this->market->price_per_unit,
                'pricing_type' => $this->market->pricing_type,
                'minimum_order_quantity' => $this->market->minimum_order_quantity,
                'payment_terms' => $this->market->payment_terms,
                'delivery_terms' => $this->market->delivery_terms,
                'delivery_location' => $this->market->delivery_location,
                'available_from' => $this->market->available_from,
                'delivery_method' => $this->market->delivery_method,
                'incoterm' => $this->market->incoterm,
                'dispatch' => $this->market->dispatch,
                'transport_arrangement' => $this->market->transport_arrangement,
                'insurance_arrangement' => $this->market->insurance_arrangement,
                'created_at' => optional($this->market->created_at)?->toDateTimeString(),
                'metadata' => [
                    'offer_expires_at' => data_get($this->market->metadata, 'offer_expires_at'),
                ],
            ] : null),
            'lot_batches' => $this->whenLoaded('lotBatches', fn (): array => LotBatchResource::collection($this->lotBatches)->resolve()),
            'lot_batch_farm_collections' => $this->whenLoaded('lotBatchFarmCollections', fn (): array => LotBatchFarmCollectionResource::collection($this->lotBatchFarmCollections)->resolve()),
            'sustainability_verifications' => $this->whenLoaded('sustainabilityVerifications', fn (): array => LotSustainabilityVerificationResource::collection($this->sustainabilityVerifications)->resolve()),
            'images' => $this->whenLoaded('images', fn (): array => LotImageResource::collection($this->images)->resolve()),
            'flavors' => $this->whenLoaded('flavors', fn (): array => $this->flavors->map(fn ($flavor): array => [
                'id' => $flavor->id,
                'slug' => $flavor->slug,
                'name' => $flavor->name,
            ])->all()),
            'blockchain' => $this->whenLoaded('blockchain', fn (): ?array => $this->blockchain ? BlockchainResource::make($this->blockchain)->resolve() : null),
            'activities' => $this->whenLoaded('activities', fn (): array => LotActivityResource::collection(
                $this->activities->sortByDesc('created_at')->values()
            )->resolve()),
            'storage_profile' => $this->whenLoaded('storageProfile', fn (): ?array => $this->storageProfile ? [
                'warehouse' => $this->storageProfile->warehouse,
                'storage_location' => $this->storageProfile->storage_location,
                'storage_condition' => $this->storageProfile->storage_condition,
            ] : null),
            'user' => $this->whenLoaded('user', fn (): ?array => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ] : null),
        ];
    }
}
