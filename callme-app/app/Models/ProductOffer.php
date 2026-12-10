<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductOffer extends Model
{
    protected $fillable = ['qty_paid', 'qty_free', 'price', 'sort'];

    protected $casts = ['price' => 'decimal:2'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /** "1", "2 + 1", "3 + 2" */
    public function label(): string
    {
        return $this->qty_free > 0 ? "{$this->qty_paid} + {$this->qty_free}" : (string) $this->qty_paid;
    }
}
