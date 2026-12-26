<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyerRequestNotificationDelivery extends Model
{
    use HasFactory;

    protected $fillable = [
        'lot_request_id', 'business_profile_id', 'recipient', 'status',
        'attempts', 'sent_at', 'last_error',
    ];

    protected function casts(): array
    {
        return ['attempts' => 'integer', 'sent_at' => 'datetime'];
    }

    public function lotRequest(): BelongsTo
    {
        return $this->belongsTo(LotRequest::class);
    }

    public function businessProfile(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class);
    }
}
