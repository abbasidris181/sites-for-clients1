<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstantIpeRequest extends Model
{
    protected $fillable = ['user_id', 'transaction_id', 'tracking_id', 'status', 'result'];

    protected $casts = ['result' => 'encrypted:array', 'refunded_at' => 'datetime'];
}
