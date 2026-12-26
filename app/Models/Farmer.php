<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Farmer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'cooperative_id',
        'cooperative_joined_at',
        'membership_category',
        'membership_status',
        'membership_notes',
        'farmer_number',
        'first_name',
        'middle_name',
        'last_name',
        'gender',
        'date_of_birth',
        'tel',
        'email',
        'country',
        'region',
        'district',
        'county',
        'subcounty',
        'parish',
        'village',
        'national_id',
        'status',
        'verification_status',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'cooperative_joined_at' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function registration(): HasOne
    {
        return $this->hasOne(FarmerRegistration::class);
    }

    public function cooperative(): BelongsTo
    {
        return $this->belongsTo(Cooperative::class);
    }

    /**
     * Farms recorded under this managed farmer profile.
     */
    public function farms(): HasMany
    {
        return $this->hasMany(Farm::class);
    }
}
