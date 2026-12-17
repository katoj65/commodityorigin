<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuctionAuthorization extends Model
{
    protected $fillable = [
        'auction_id', 'owner_user_id', 'seller_user_id', 'relationship', 'authorization_type',
        'authorization_reference', 'document_path', 'verification_status', 'verification_notes',
        'authorization_expires_at', 'verified_by_user_id', 'verified_at',
    ];

    protected function casts(): array
    {
        return ['authorization_expires_at' => 'date', 'verified_at' => 'datetime'];
    }

    public function auction(): BelongsTo { return $this->belongsTo(Auction::class); }
    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_user_id'); }
    public function seller(): BelongsTo { return $this->belongsTo(User::class, 'seller_user_id'); }
    public function verifiedBy(): BelongsTo { return $this->belongsTo(User::class, 'verified_by_user_id'); }
}
