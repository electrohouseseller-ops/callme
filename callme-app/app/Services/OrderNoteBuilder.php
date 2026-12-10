<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;

class OrderNoteBuilder
{
    /** e.g. "2 + 1 جل المفاصل – 249 درهم + كريم X" */
    public static function build(Order $order): string
    {
        $currency = Setting::get('currency_label') ?: Setting::get('currency');
        $main = [];
        $extras = [];
        foreach ($order->items as $item) {
            if ($item->is_upsell) {
                $extras[] = $item->name;
                continue;
            }
            $name = $item->product?->display_name ?? $item->name;
            $main[] = trim($item->offerLabel().' '.$name);
        }
        $line = implode(' + ', $main).' – '.self::money($order->total_price).' '.$currency;
        foreach ($extras as $e) {
            $line .= ' + '.$e;
        }

        return trim($line, ' –');
    }

    public static function money($value): string
    {
        $v = (float) $value;

        return floor($v) == $v ? number_format($v, 0, '.', ' ') : number_format($v, 2, '.', ' ');
    }
}
