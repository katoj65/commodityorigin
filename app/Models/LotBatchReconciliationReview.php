<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class LotBatchReconciliationReview extends Model
{
    protected $fillable = [
        'lot_batch_id', 'admin_user_id', 'decision', 'original_values',
        'approved_values', 'reason', 'action_performed',
    ];

    protected $casts = [
        'original_values' => 'array',
        'approved_values' => 'array',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Reconciliation review records are append-only.'));
        static::deleting(fn () => throw new LogicException('Reconciliation review records are append-only.'));
    }

    public function lotBatch(): BelongsTo
    {
        return $this->belongsTo(LotBatch::class);
    }

    public function administrator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }
}
