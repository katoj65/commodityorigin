<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A farm's allocation of land to one catalogue crop variety.
 *
 * This model intentionally uses the existing farm_crop_varieties table.
 */
class FarmCropDistribution extends Model
{
    protected $table = 'farm_crop_varieties';

    protected $fillable = [
        'farm_id',
        'crop_metadata_id',
        'crop_variety_metadata_id',
        'crop_name',
        'percentage_occupied',
        'notes',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'percentage_occupied' => 'decimal:2',
        ];
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function cropVariety(): BelongsTo
    {
        return $this->belongsTo(CropVarietyMetadata::class, 'crop_variety_metadata_id');
    }

    public function crop(): BelongsTo
    {
        return $this->belongsTo(CropMetadata::class, 'crop_metadata_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
