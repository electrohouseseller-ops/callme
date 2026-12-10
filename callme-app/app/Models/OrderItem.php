<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['product_id', 'offer_id', 'upsell_id', 'name', 'qty_paid', 'qty_free', 'price', 'is_upsell'];

    protected $casts = ['price' => 'decimal:2', 'is_upsell' => 'boolean'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function offer()
    {
        return $this->belongsTo(ProductOffer::class, 'offer_id');
    }

    public function offerLabel(): string
    {
        return $this->qty_free > 0 ? "{$this->qty_paid} + {$this->qty_free}" : (string) $this->qty_paid;
    }
}
