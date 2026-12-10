<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CallAttempt extends Model
{
    public $timestamps = false;

    protected $fillable = ['order_id', 'user_id', 'channel', 'result', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];
}
