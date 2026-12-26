<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FarmSoilProfileResource extends JsonResource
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
            'farm_id' => $this->farm_id,
            'item' => $this->item,
            'description' => $this->description,
            'soil_ph' => $this->soil_ph,
            'drainage' => $this->drainage,
            'fertility_classification' => $this->fertility_classification,
            'organic_matter_percentage' => $this->organic_matter_percentage,
            'data_source' => $this->data_source,
            'recorded_by' => $this->whenLoaded('user', fn (): ?array => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ] : null),
            'created_at' => optional($this->created_at)?->toDateTimeString(),
        ];
    }
}
