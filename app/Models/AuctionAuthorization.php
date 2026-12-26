<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuctionAuthorization extends Model
{
    protected $fillable = [
        'auction_id', 'owner_user_id', 'relationship', 'authorization_type',
        'verification_status', 'verification_notes', 'verified_by_user_id', 'verified_at',
    ];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function auction(): BelongsTo { return $this->belongsTo(Auction::class); }
    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_user_id'); }
    public function verifiedBy(): BelongsTo { return $this->belongsTo(User::class, 'verified_by_user_id'); }
}
