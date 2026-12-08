<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FarmSoilProfile extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'farm_id',
        'user_id',
        'item',
        'description',
        'soil_ph',
        'drainage',
        'fertility_classification',
        'organic_matter_percentage',
        'data_source',
    ];

    protected $casts = [
        'soil_ph' => 'float',
        'organic_matter_percentage' => 'float',
    ];

    /**
     * Get the farm this soil profile entry was recorded for.
     */
    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    /**
     * Get the user who recorded this entry, if known.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
