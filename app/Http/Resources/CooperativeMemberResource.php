<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CooperativeMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'member_number' => $this->member_number,
            'member_type' => $this->member_type,
            'farmer_id' => $this->farmer_id,
            'farmer_number' => $this->farmer?->farmer_number,
            'cooperative_id' => $this->cooperative_id,
            'business_name' => $this->business_name,
            'business_registration_number' => $this->business_registration_number,
            'first_name' => $this->first_name,
            'middle_name' => $this->middle_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'gender' => $this->gender,
            'national_id' => $this->national_id,
            'tel' => $this->telephone,
            'email' => $this->email,
            'country' => $this->country,
            'region' => $this->region,
            'district' => $this->district,
            'county' => $this->county,
            'subcounty' => $this->subcounty,
            'parish' => $this->parish,
            'village' => $this->village,
            'address' => $this->address,
            'cooperative_joined_at' => optional($this->membership_date)?->toDateString(),
            'membership_category' => $this->membership_category,
            'membership_status' => $this->membership_status,
            'membership_notes' => $this->notes,
            'farms_count' => $this->farmer?->farms_count !== null ? (int) $this->farmer->farms_count : 0,
            'status' => $this->membership_status,
            'created_at' => optional($this->created_at)?->toDateTimeString(),
        ];
    }
}
