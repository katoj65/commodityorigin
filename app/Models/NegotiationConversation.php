<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class NegotiationConversation extends Model
{
    protected $fillable = [
        'context_type', 'context_id', 'buyer_user_id', 'seller_user_id', 'buyer_business_profile_id', 'seller_business_profile_id', 'status',
        'buyer_last_read_at', 'seller_last_read_at', 'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'buyer_last_read_at' => 'datetime',
            'seller_last_read_at' => 'datetime',
            'last_message_at' => 'datetime',
        ];
    }

    public function context(): MorphTo { return $this->morphTo(); }
    public function buyer(): BelongsTo { return $this->belongsTo(User::class, 'buyer_user_id'); }
    public function seller(): BelongsTo { return $this->belongsTo(User::class, 'seller_user_id'); }
    public function buyerBusinessProfile(): BelongsTo { return $this->belongsTo(BusinessProfile::class, 'buyer_business_profile_id'); }
    public function sellerBusinessProfile(): BelongsTo { return $this->belongsTo(BusinessProfile::class, 'seller_business_profile_id'); }
    public function messages(): HasMany
    {
        return $this->hasMany(Chat::class, 'negotiation_conversation_id')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Chat::class, 'negotiation_conversation_id')->latestOfMany(['created_at', 'id']);
    }

    public function includesParticipant(User $user): bool
    {
        return in_array((int) $user->id, [(int) $this->buyer_user_id, (int) $this->seller_user_id], true);
    }
}
