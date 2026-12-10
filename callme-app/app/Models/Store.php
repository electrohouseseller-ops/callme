<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Store extends Model
{
    protected $fillable = ['name', 'website', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function apiKeys()
    {
        return $this->hasMany(StoreApiKey::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /** Creates a new key and returns the plain text once. Only a hash is stored. */
    public function issueApiKey(?string $name = null): string
    {
        $plain = 'cm_'.Str::random(40);
        $this->apiKeys()->create([
            'name' => $name,
            'prefix' => substr($plain, 0, 10),
            'key_hash' => hash('sha256', $plain),
        ]);

        return $plain;
    }
}
