<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /** Default values used until the owner changes them in the admin panel. */
    public const DEFAULTS = [
        'company_name' => 'CallMe',
        'company_color' => '#4f46e5',
        'default_language' => 'ar',
        'currency' => 'MAD',
        'currency_label' => 'درهم',
        'default_country' => 'MA',
        'queue_sort' => 'oldest',               // oldest | newest
        'assignment_mode' => 'round_robin',     // round_robin | manual
        'max_attempts' => 3,
        'lock_minutes' => 10,
        'poll_seconds' => 15,
        'fake_require_tracking' => true,
        'duplicate_window_hours' => 24,
        'duplicate_action' => 'flag',           // flag | merge
        'blacklist_threshold' => 2,
        'delivery_eta' => '24-48h',
        'cancel_reasons' => ['price', 'not_needed', 'wrong_number', 'by_mistake', 'other'],
        'round_robin_pointer' => 0,
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::allValues();

        return array_key_exists($key, $all) ? $all[$key] : ($default ?? (static::DEFAULTS[$key] ?? null));
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => json_encode($value, JSON_UNESCAPED_UNICODE)]);
        Cache::forget('settings.all');
    }

    public static function allValues(): array
    {
        $stored = Cache::rememberForever('settings.all', function () {
            try {
                return static::query()->pluck('value', 'key')
                    ->map(fn ($v) => json_decode($v, true))->all();
            } catch (\Throwable) {
                return [];
            }
        });

        return array_merge(static::DEFAULTS, $stored);
    }
}
