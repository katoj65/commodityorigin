<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LotRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $creatorId = $this->user_id ?? $this->created_by_user_id;
        $isOwner = $request->user()?->isAdmin()
            || ($creatorId !== null && (int) $creatorId === (int) $request->user()?->id)
            || ($request->user() && ! $request->user()->isAdmin() && $this->businessProfile
                && app(\App\Services\BusinessAccessService::class)->canManage($request->user(), $this->businessProfile));

        return [
            'id' => $this->id,
            'request_number' => $this->request_number,
            'buyer_business_name' => $isOwner ? $this->businessProfile?->business_name : null,
            'buyer_business_profile_id' => $isOwner ? $this->business_profile_id : null,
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
            'quote_count' => $this->whenCounted('quotes'),
            'quotes' => LotRequestQuoteResource::collection($this->whenLoaded('quotes')),
        ];
    }
}
