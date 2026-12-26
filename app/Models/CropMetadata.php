<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CropMetadata extends Model
{
    use HasFactory;

    protected $table = 'crop_metadata';

    protected $fillable = [
        'slug',
        'name',
        'description',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function farmCropDistributions(): HasMany
    {
        return $this->hasMany(FarmCropDistribution::class, 'crop_metadata_id');
    }
}
