<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NinModification extends Model
{
    protected $fillable = ['user_id', 'tnx_id', 'type', 'nin', 'details', 'picture_path', 'status', 'comment'];
    protected $casts = ['details' => 'encrypted:array'];

    public function transaction() { return $this->belongsTo(Transaction::class, 'tnx_id'); }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
