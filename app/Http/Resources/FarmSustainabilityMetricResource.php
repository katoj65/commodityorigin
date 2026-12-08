<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FarmSustainabilityMetricResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'farm_id' => $this->farm_id,
            'category' => $this->category,
            'metric_name' => $this->metric_name,
            'description' => $this->description,
            'measured_value' => $this->measured_value,
            'unit' => $this->unit,
            'observation_date' => optional($this->observation_date)?->toDateString(),
            'assessment_method' => $this->assessment_method,
            'data_source' => $this->data_source,
            'notes' => $this->notes,
            'created_by_user_id' => $this->created_by_user_id,
            'created_by' => $this->whenLoaded('creator', fn () => $this->creator ? [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
            ] : null),
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
        ];
    }
}
