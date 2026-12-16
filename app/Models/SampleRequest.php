<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SampleRequest extends Model
{
    protected $fillable = [
        'reference', 'submission_token', 'market_id', 'lot_id', 'requester_user_id', 'seller_user_id',
        'quantity', 'unit', 'purpose', 'requirements', 'recipient_name', 'organisation', 'contact_email',
        'contact_phone', 'destination_country', 'city', 'delivery_address', 'postal_code', 'delivery_method',
        'delivery_instructions', 'sample_cost_preference', 'buyer_covers_shipping', 'commercial_notes',
        'status', 'seller_response', 'preparation_notes', 'prepared_at', 'courier', 'tracking_reference',
        'dispatched_at', 'expected_delivery_date', 'dispatch_notes', 'delivered_by_user_id', 'delivered_at',
        'cancelled_by_user_id', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'buyer_covers_shipping' => 'boolean',
            'prepared_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'expected_delivery_date' => 'date',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function market(): BelongsTo { return $this->belongsTo(Market::class); }
    public function lot(): BelongsTo { return $this->belongsTo(Lot::class); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requester_user_id'); }
    public function seller(): BelongsTo { return $this->belongsTo(User::class, 'seller_user_id'); }
    public function deliveredBy(): BelongsTo { return $this->belongsTo(User::class, 'delivered_by_user_id'); }
    public function cancelledBy(): BelongsTo { return $this->belongsTo(User::class, 'cancelled_by_user_id'); }
    public function activities(): HasMany { return $this->hasMany(SampleRequestActivity::class)->orderBy('created_at')->orderBy('id'); }
    public function documents(): HasMany { return $this->hasMany(SampleRequestDocument::class)->latest(); }
}
