<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LotRequestEventDelivery extends Model
{
    protected $fillable = ['lot_request_activity_id', 'user_id', 'delivery_key', 'channel', 'recipient', 'status', 'attempts', 'sent_at', 'last_error'];

    protected function casts(): array { return ['sent_at' => 'datetime']; }

    public function activity(): BelongsTo { return $this->belongsTo(LotRequestActivity::class, 'lot_request_activity_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
