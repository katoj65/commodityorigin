<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inventory extends Model
{
    use HasFactory;

    public const STATUS_PENDING_ACTIVATION = 'pending_activation';
    public const STATUS_ACTIVE = 'active';

    protected $fillable = [
        'user_id',
        'status',
        'activation_code_hash',
        'activation_code_expires_at',
        'activation_attempts',
        'activated_at',
    ];

    protected function casts(): array
    {
        return [
            'activation_code_expires_at' => 'datetime',
            'activated_at' => 'datetime',
            'activation_attempts' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function farmCollections(): HasMany
    {
        return $this->hasMany(FarmCollection::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function lots(): HasMany
    {
        return $this->hasMany(Lot::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->activated_at !== null;
    }
}
