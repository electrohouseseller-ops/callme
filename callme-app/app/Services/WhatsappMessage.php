<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use App\Models\WhatsappTemplate;

class WhatsappMessage
{
    public const VARIABLES = ['{customer_name}', '{product_display_name}', '{offer}', '{total}', '{city}', '{store_name}', '{delivery_eta}'];

    public static function render(Order $order): string
    {
        $item = $order->mainItem();
        $product = $item?->product;
        $body = ($product ? WhatsappTemplate::where('product_id', $product->id)->value('body') : null)
            ?: WhatsappTemplate::defaultBody();
        $currency = Setting::get('currency_label') ?: Setting::get('currency');

        return strtr($body, [
            '{customer_name}' => $order->customer_name,
            '{product_display_name}' => $product?->display_name ?? $item?->name ?? '',
            '{offer}' => $item?->offerLabel() ?? '',
            '{total}' => OrderNoteBuilder::money($order->total_price).' '.$currency,
            '{city}' => (string) $order->city,
            '{store_name}' => $order->store?->name ?? (string) Setting::get('company_name'),
            '{delivery_eta}' => (string) Setting::get('delivery_eta'),
        ]);
    }

    public static function link(Order $order): string
    {
        return 'https://wa.me/'.$order->whatsappNumber().'?text='.rawurlencode(static::render($order));
    }
}
