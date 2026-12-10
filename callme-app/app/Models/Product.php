<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['internal_name', 'display_name', 'sku', 'color', 'unit_cost', 'weight',
        'default_provider', 'priority', 'is_active'];

    /** Costs never leave the server unless a manager asked for them explicitly. */
    protected $hidden = ['unit_cost'];

    protected $casts = ['is_active' => 'boolean', 'unit_cost' => 'decimal:2', 'weight' => 'decimal:3'];

    public function offers()
    {
        return $this->hasMany(ProductOffer::class)->orderBy('sort')->orderBy('qty_paid');
    }

    public function upsells()
    {
        return $this->hasMany(ProductUpsell::class);
    }

    public function whatsappTemplate()
    {
        return $this->hasOne(WhatsappTemplate::class);
    }
}
