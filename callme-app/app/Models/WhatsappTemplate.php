<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappTemplate extends Model
{
    protected $fillable = ['product_id', 'body'];

    public const DEFAULT_BODY = "السلام عليكم {customer_name} 👋\nمعاك {store_name}، كنأكدو معاك الطلبية ديالك: {offer} {product_display_name}\nالمجموع: {total}\nالمدينة: {city}\nالتوصيل خلال {delivery_eta}. واش نأكدو الطلب؟";

    public static function defaultBody(): string
    {
        return static::whereNull('product_id')->value('body') ?? static::DEFAULT_BODY;
    }
}
