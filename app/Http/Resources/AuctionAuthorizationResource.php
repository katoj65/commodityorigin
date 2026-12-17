<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuctionAuthorizationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'relationship' => $this->relationship,
            'type' => $this->authorization_type,
            'status' => $this->verification_status,
            'notes' => $this->verification_notes,
            'verified_by' => $this->verifiedBy?->name,
            'verified_at' => $this->verified_at?->toIso8601String(),
        ];
    }
}
