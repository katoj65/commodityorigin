<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LotRequestQuoteVersion extends Model
{
    protected $fillable = ['lot_request_quote_id', 'version', 'submitted_by_user_id', 'chat_message_id', 'quote_data', 'status', 'submitted_at'];

    protected function casts(): array
    {
        return ['quote_data' => 'array', 'version' => 'integer', 'submitted_at' => 'datetime'];
    }

    public function quote(): BelongsTo { return $this->belongsTo(LotRequestQuote::class, 'lot_request_quote_id'); }
    public function submittedBy(): BelongsTo { return $this->belongsTo(User::class, 'submitted_by_user_id'); }
    public function chatMessage(): BelongsTo { return $this->belongsTo(Chat::class, 'chat_message_id'); }
}
