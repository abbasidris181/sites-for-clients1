<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ManualFundingSubmission extends Model
{
    protected $fillable = ['user_id', 'email', 'image_path'];
}
