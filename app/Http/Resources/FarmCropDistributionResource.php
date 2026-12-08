<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FarmCropDistributionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'farm_id' => $this->farm_id,
            'crop_metadata_id' => $this->crop_metadata_id,
            'crop_name' => $this->crop_name,
            'crop' => $this->whenLoaded('crop', fn () => [
                'id' => $this->crop?->id,
                'slug' => $this->crop?->slug,
                'name' => $this->crop?->name,
            ]),
            'crop_variety_metadata_id' => $this->crop_variety_metadata_id,
            'crop_variety' => $this->whenLoaded('cropVariety', fn () => [
                'id' => $this->cropVariety?->id,
                'name' => $this->cropVariety?->name,
                'description' => $this->cropVariety?->description,
            ]),
            'percentage_occupied' => $this->percentage_occupied,
            'notes' => $this->notes,
            'created_by_user_id' => $this->created_by_user_id,
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
        ];
    }
}
