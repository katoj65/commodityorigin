<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FarmResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $legacyUser = $this->whenLoaded('legacyUser', fn () => $this->legacyUser ? [
            'id' => $this->legacyUser->id,
            'first_name' => $this->legacyUser->first_name,
            'last_name' => $this->legacyUser->last_name,
            'full_name' => trim(collect([$this->legacyUser->first_name, $this->legacyUser->last_name])->filter()->implode(' ')),
            'email' => $this->legacyUser->email,
            'telephone' => $this->legacyUser->telephone,
        ] : null);

        return [
            'id' => $this->id,
            'farmer_id' => $this->farmer_id,
            'created_by_user_id' => $this->created_by_user_id,
            'user_id' => $this->user_id,
            'name' => $this->name,
            'farm_code' => $this->farm_code,
            'country' => $this->country,
            'region' => $this->region,
            'district' => $this->district,
            'county' => $this->county,
            'subcounty' => $this->subcounty,
            'parish' => $this->parish,
            'village' => $this->village,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'elevation' => $this->elevation,
            'total_area' => $this->total_area,
            'coffee_area' => $this->coffee_area,
            'coffee_type' => $this->coffee_type,
            'tel' => $this->tel,
            'email' => $this->email,
            'status' => $this->status,
            'archived_at' => optional($this->archived_at)?->toDateTimeString(),
            'is_archived' => $this->archived_at !== null,
            'water_conservation_percentage' => $this->water_conservation_percentage,
            'carbon_sequestration' => $this->carbon_sequestration,
            'soil_health_index' => $this->soil_health_index,
            'soil_type' => $this->soil_type,
            'soil_metadata_id' => $this->soil_metadata_id,
            'climate_zone_metadata_id' => $this->climate_zone_metadata_id,
            'annual_rainfall_mm' => $this->annual_rainfall_mm,
            'average_temperature_c' => $this->average_temperature_c,
            'minimum_temperature_c' => $this->minimum_temperature_c,
            'maximum_temperature_c' => $this->maximum_temperature_c,
            'relative_humidity_percent' => $this->relative_humidity_percent,
            'climate_reference_year' => $this->climate_reference_year,
            'climate_data_source' => $this->climate_data_source,
            'climate_notes' => $this->climate_notes,
            'soil' => $this->whenLoaded('soil', fn () => $this->soil ? SoilMetadataResource::make($this->soil)->resolve() : null),
            'climate_zone' => $this->whenLoaded('climateZone', fn () => $this->climateZone ? ClimateZoneMetadataResource::make($this->climateZone)->resolve() : null),
            'crop_varieties' => $this->whenLoaded('cropVarieties', fn () => $this->cropVarieties->map(fn ($v) => [
                'id' => $v->id,
                'name' => $v->name,
                'description' => $v->description,
            ])->all()),
            'certifications' => $this->whenLoaded('certifications', fn () => $this->certifications->unique('id')->values()->map(fn ($c) => [
                'id' => $c->id,
                'slug' => $c->slug,
                'name' => $c->name,
                'description' => $c->description,
            ])->all()),
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
            'collections_count' => isset($this->collections_count) ? (int) $this->collections_count : null,
            'collected_quantity_kg' => isset($this->collected_quantity_kg) ? (float) $this->collected_quantity_kg : null,
            'legacy_user' => $legacyUser,
            // Keep the old key during the compatibility phase; new callers
            // should use creator or farmer rather than treating this as owner.
            'user' => $legacyUser,
            'creator' => $this->whenLoaded('creator', fn () => $this->creator ? [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
                'first_name' => $this->creator->first_name,
                'last_name' => $this->creator->last_name,
                'email' => $this->creator->email,
            ] : null),
            'farmer' => $this->whenLoaded('farmer', fn () => $this->farmer ? [
                'id' => $this->farmer->id,
                'farmer_number' => $this->farmer->farmer_number,
                'first_name' => $this->farmer->first_name,
                'middle_name' => $this->farmer->middle_name,
                'last_name' => $this->farmer->last_name,
                'full_name' => trim(collect([$this->farmer->first_name, $this->farmer->middle_name, $this->farmer->last_name])->filter()->implode(' ')),
                'tel' => $this->farmer->tel,
                'email' => $this->farmer->email,
                'district' => $this->farmer->district,
            ] : null),
        ];
    }
}
