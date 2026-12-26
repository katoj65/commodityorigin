<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FarmCertification extends Model
{
    use HasFactory;

    protected $table = 'farm_certifications';

    protected $fillable = [
        'farm_id',
        'certification_metadata_id',
        'certification_name',
        'certification_type',
        'certificate_number',
        'issuing_body',
        'issue_date',
        'expiry_date',
        'status',
        'scope',
        'notes',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'expiry_date' => 'date',
        ];
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function metadata(): BelongsTo
    {
        return $this->belongsTo(CertificationMetadata::class, 'certification_metadata_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function document(): HasOne
    {
        return $this->hasOne(FarmDocument::class, 'farm_certification_id');
    }

    /** Derived at read time so an active record never goes stale after expiry. */
    public function effectiveStatus(): string
    {
        if ($this->status === 'active' && $this->expiry_date && $this->expiry_date->lt(today())) {
            return 'expired';
        }

        return $this->status;
    }

    public function daysUntilExpiry(): ?int
    {
        if (! $this->expiry_date || $this->expiry_date->lt(today())) {
            return null;
        }

        return (int) today()->diffInDays($this->expiry_date);
    }

    public function isApproachingExpiry(int $withinDays = 30): bool
    {
        $days = $this->daysUntilExpiry();

        return $this->effectiveStatus() === 'active' && $days !== null && $days <= $withinDays;
    }
}
