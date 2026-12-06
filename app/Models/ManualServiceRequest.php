<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ManualServiceRequest extends Model
{
    protected $fillable = ['user_id', 'tnx_id', 'group', 'option', 'service_name', 'details', 'picture_path', 'status', 'comment'];
    protected $casts = ['details' => 'encrypted:array'];
    public function user() { return $this->belongsTo(User::class); }
    public function transaction() { return $this->belongsTo(Transaction::class, 'tnx_id'); }
}
