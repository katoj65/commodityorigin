<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CooperativeMember extends Model
{
    use HasFactory;

    public const TYPES = ['farmer', 'trader', 'other'];

    protected $fillable = [
        'cooperative_id',
        'farmer_id',
        'created_by_user_id',
        'member_number',
        'member_type',
        'business_name',
        'business_registration_number',
        'first_name',
        'middle_name',
        'last_name',
        'gender',
        'national_id',
        'telephone',
        'email',
        'country',
        'region',
        'district',
        'county',
        'subcounty',
        'parish',
        'village',
        'address',
        'membership_date',
        'membership_category',
        'membership_status',
        'notes',
    ];

    protected $casts = [
        'membership_date' => 'date',
    ];

    public function cooperative(): BelongsTo
    {
        return $this->belongsTo(Cooperative::class);
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(Farmer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function getFullNameAttribute(): string
    {
        return trim(collect([$this->first_name, $this->middle_name, $this->last_name])->filter()->implode(' '));
    }
}
