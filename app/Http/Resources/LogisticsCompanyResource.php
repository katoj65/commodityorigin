<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LogisticsCompanyResource extends JsonResource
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
            'name' => $this->name,
            'coverage_area' => $this->coverage_area,
            'contact_email' => $this->contact_email,
            'contact_phone' => $this->contact_phone,
            'rating' => $this->rating !== null ? (float) $this->rating : null,
            'status' => $this->status,
        ];
    }
}
