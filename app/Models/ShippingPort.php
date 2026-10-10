<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ShippingPort extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'code',
        'country',
        'region',
        'status',
    ];

    /**
     * Get this port's current congestion status, if recorded.
     */
    public function congestionStatus(): HasOne
    {
        return $this->hasOne(PortCongestionStatus::class);
    }
}
