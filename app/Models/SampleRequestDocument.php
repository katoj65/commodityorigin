<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SampleRequestDocument extends Model
{
    protected $fillable = ['sample_request_id', 'uploaded_by_user_id', 'storage_path', 'original_name', 'mime_type', 'file_size'];

    public function sampleRequest(): BelongsTo { return $this->belongsTo(SampleRequest::class); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by_user_id'); }
}
