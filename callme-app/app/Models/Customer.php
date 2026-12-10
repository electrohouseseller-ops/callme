<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['phone', 'name', 'city', 'address', 'orders_count', 'refused_count'];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
