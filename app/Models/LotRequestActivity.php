<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LotRequestActivity extends Model
{
    protected $fillable = [
        'lot_request_id', 'lot_request_quote_id', 'business_profile_id', 'actor_user_id',
        'event_type', 'event_key', 'from_status', 'to_status', 'message', 'event_data',
    ];

    protected function casts(): array { return ['event_data' => 'array']; }

    public function lotRequest(): BelongsTo { return $this->belongsTo(LotRequest::class); }
    public function quote(): BelongsTo { return $this->belongsTo(LotRequestQuote::class, 'lot_request_quote_id'); }
    public function businessProfile(): BelongsTo { return $this->belongsTo(BusinessProfile::class); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_user_id'); }
    public function deliveries(): HasMany { return $this->hasMany(LotRequestEventDelivery::class); }
}
