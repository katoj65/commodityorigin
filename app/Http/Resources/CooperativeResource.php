<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CooperativeResource extends JsonResource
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
            'code' => $this->code,
            'registration_number' => $this->registration_number,
            'contact_person' => $this->contact_person,
            'telephone' => $this->telephone,
            'email' => $this->email,
            'district' => $this->district,
            'sub_county' => $this->sub_county,
            'address' => $this->address,
            'logo' => $this->logo,
            'status' => $this->status,
            'members_count' => $this->when(isset($this->members_count), (int) $this->members_count),
            // Keep the former key for any older client still reading it.
            'farmers_count' => $this->when(isset($this->members_count), (int) $this->members_count),
            'notes' => $this->notes,
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
        ];
    }
}
