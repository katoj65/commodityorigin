<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LotRequestParticipation extends Model
{
    protected $fillable = ['lot_request_id', 'business_profile_id', 'accepted_by_user_id', 'status', 'accepted_at', 'withdrawn_at'];

    protected function casts(): array
    {
        return ['accepted_at' => 'datetime', 'withdrawn_at' => 'datetime'];
    }

    public function lotRequest(): BelongsTo { return $this->belongsTo(LotRequest::class); }
    public function businessProfile(): BelongsTo { return $this->belongsTo(BusinessProfile::class); }
    public function acceptedBy(): BelongsTo { return $this->belongsTo(User::class, 'accepted_by_user_id'); }
}
