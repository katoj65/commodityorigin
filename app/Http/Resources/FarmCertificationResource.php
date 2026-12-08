<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FarmCertificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'farm_id' => $this->farm_id,
            'certification_metadata_id' => $this->certification_metadata_id,
            'certification_name' => $this->certification_name ?: $this->metadata?->name,
            'certification_type' => $this->certification_type,
            'certificate_number' => $this->certificate_number,
            'issuing_body' => $this->issuing_body,
            'issue_date' => $this->issue_date?->toDateString(),
            'expiry_date' => $this->expiry_date?->toDateString(),
            'status' => $this->effectiveStatus(),
            'recorded_status' => $this->status,
            'scope' => $this->scope,
            'notes' => $this->notes,
            'days_until_expiry' => $this->daysUntilExpiry(),
            'is_approaching_expiry' => $this->isApproachingExpiry(),
            'has_document' => $this->document !== null,
            'document_name' => $this->document?->original_name,
            'document_download_url' => $this->document
                ? route('farm.certifications.document', [$this->farm_id, $this->id])
                : null,
            'created_by' => $this->whenLoaded('creator', fn () => $this->creator ? [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
            ] : null),
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
        ];
    }
}
