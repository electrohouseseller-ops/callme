<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use App\Models\User;

class AssignmentService
{
    /** Round-robin: gives the order to the next online agent. Does nothing in manual mode or when nobody is online. */
    public static function assign(Order $order): void
    {
        if (Setting::get('assignment_mode') !== 'round_robin' || $order->is_fake) {
            return;
        }
        $agents = User::where('role', 'agent')->where('is_active', true)
            ->where('last_seen_at', '>=', now()->subMinutes(10))->orderBy('id')->pluck('id')->values();
        if ($agents->isEmpty()) {
            return;
        }
        $pointer = (int) Setting::get('round_robin_pointer', 0);
        $next = $agents->first(fn ($id) => $id > $pointer) ?? $agents->first();
        $order->forceFill(['assigned_to' => $next])->save();
        Setting::set('round_robin_pointer', $next);
    }
}
