<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductUpsell extends Model
{
    protected $fillable = ['upsell_product_id', 'name', 'price'];

    protected $casts = ['price' => 'decimal:2'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
