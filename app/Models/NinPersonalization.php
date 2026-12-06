<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NinPersonalization extends Model
{
    protected $fillable = ['user_id', 'verification_id', 'provider_id', 'tracking_id', 'status', 'express'];

    public function verification(): BelongsTo
    {
        return $this->belongsTo(Verification::class);
    }
}
