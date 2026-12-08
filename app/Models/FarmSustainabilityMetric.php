<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FarmSustainabilityMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'farm_id',
        'category',
        'metric_name',
        'description',
        'measured_value',
        'unit',
        'observation_date',
        'assessment_method',
        'data_source',
        'notes',
        'created_by_user_id',
    ];

    protected $casts = [
        'measured_value' => 'decimal:4',
        'observation_date' => 'date',
    ];

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
