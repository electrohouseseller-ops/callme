<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class OrderStatus extends Model
{
    protected $fillable = ['key', 'label_en', 'label_fr', 'label_ar', 'color', 'sort'];

    /** Built-in statuses. Labels and colors can be changed from the admin panel. */
    public const SYSTEM = [
        'new' => ['New', 'Nouvelle', 'جديدة', '#3b82f6'],
        'no_answer_1' => ['No answer 1', 'Pas de réponse 1', 'ما جاوبش 1', '#f59e0b'],
        'no_answer_2' => ['No answer 2', 'Pas de réponse 2', 'ما جاوبش 2', '#f97316'],
        'no_answer_3' => ['No answer 3', 'Pas de réponse 3', 'ما جاوبش 3', '#ea580c'],
        'no_answer_final' => ['No answer (final)', 'Injoignable', 'ما جاوبش نهائيا', '#9a3412'],
        'call_back_later' => ['Call back later', 'Rappeler plus tard', 'عاود عيط من بعد', '#8b5cf6'],
        'confirmed' => ['Confirmed', 'Confirmée', 'مأكدة', '#16a34a'],
        'cancelled' => ['Cancelled', 'Annulée', 'ملغاة', '#dc2626'],
        'duplicate' => ['Duplicate', 'Doublon', 'مكررة', '#6b7280'],
        'fake' => ['Fake', 'Fausse', 'مزورة', '#111827'],
    ];

    /** Statuses that are still waiting for an agent. */
    public static function queueKeys(): array
    {
        return ['new', 'call_back_later', ...array_map(fn ($i) => "no_answer_$i", range(1, 20))];
    }

    public static function map(): array
    {
        return Cache::rememberForever('order_statuses', function () {
            try {
                return static::orderBy('sort')->get()->keyBy('key')->map(fn ($s) => $s->only('key', 'label_en', 'label_fr', 'label_ar', 'color'))->all();
            } catch (\Throwable) {
                return [];
            }
        });
    }

    public static function flush(): void
    {
        Cache::forget('order_statuses');
    }

    public static function label(string $key): string
    {
        $map = static::map();
        $locale = app()->getLocale();
        if (isset($map[$key])) {
            return $map[$key]['label_'.$locale] ?? $map[$key]['label_en'];
        }
        if (preg_match('/^no_answer_(\d+)$/', $key, $m)) {
            return __('No answer').' '.$m[1];
        }

        return $key;
    }

    public static function color(string $key): string
    {
        $map = static::map();
        if (isset($map[$key])) {
            return $map[$key]['color'];
        }

        return str_starts_with($key, 'no_answer') ? '#ea580c' : '#64748b';
    }
}
