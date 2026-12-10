<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreApiKey extends Model
{
    protected $fillable = ['name', 'prefix', 'key_hash', 'last_used_at', 'revoked_at'];

    protected $casts = ['last_used_at' => 'datetime', 'revoked_at' => 'datetime'];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public static function findActive(?string $plain): ?self
    {
        if (! $plain) {
            return null;
        }

        return static::where('key_hash', hash('sha256', $plain))->whereNull('revoked_at')
            ->whereHas('store', fn ($q) => $q->where('is_active', true))->first();
    }
}
