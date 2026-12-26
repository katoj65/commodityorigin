<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FarmerResource extends JsonResource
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
            'cooperative_id' => $this->cooperative_id,
            'cooperative_joined_at' => optional($this->cooperative_joined_at)?->toDateString(),
            'membership_category' => $this->membership_category,
            'membership_status' => $this->membership_status,
            'membership_notes' => $this->membership_notes,
            'farmer_number' => $this->farmer_number,
            'first_name' => $this->first_name,
            'middle_name' => $this->middle_name,
            'last_name' => $this->last_name,
            'full_name' => trim(collect([$this->first_name, $this->middle_name, $this->last_name])->filter()->implode(' ')),
            'farms_count' => isset($this->farms_count) ? (int) $this->farms_count : null,
            'gender' => $this->gender,
            'date_of_birth' => optional($this->date_of_birth)?->toDateString(),
            'tel' => $this->tel,
            'email' => $this->email,
            'country' => $this->country,
            'region' => $this->region,
            'district' => $this->district,
            'county' => $this->county,
            'subcounty' => $this->subcounty,
            'parish' => $this->parish,
            'village' => $this->village,
            'national_id' => $this->national_id,
            'status' => $this->status,
            'verification_status' => $this->verification_status,
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
            'registration' => $this->whenLoaded('registration', fn () => $this->registration ? [
                'id' => $this->registration->id,
                'admin_user' => $this->registration->relationLoaded('adminUser') && $this->registration->adminUser ? [
                    'id' => $this->registration->adminUser->id,
                    'name' => $this->registration->adminUser->name,
                    'email' => $this->registration->adminUser->email,
                ] : null,
                'created_at' => optional($this->registration->created_at)?->toDateTimeString(),
            ] : null),
            'cooperative' => $this->whenLoaded('cooperative', fn () => $this->cooperative ? [
                'id' => $this->cooperative->id,
                'name' => $this->cooperative->name,
            ] : null),
        ];
    }
}
