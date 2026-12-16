<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SampleRequestActivity extends Model
{
    protected $fillable = ['sample_request_id', 'actor_user_id', 'event_type', 'from_status', 'to_status', 'message', 'event_data'];

    protected function casts(): array { return ['event_data' => 'array']; }

    public function sampleRequest(): BelongsTo { return $this->belongsTo(SampleRequest::class); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_user_id'); }
}
