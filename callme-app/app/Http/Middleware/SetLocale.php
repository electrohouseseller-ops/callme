<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public const LOCALES = ['ar', 'fr', 'en'];

    public function handle(Request $request, Closure $next)
    {
        $locale = $request->user()?->locale ?: $request->session()->get('locale') ?: Setting::get('default_language', 'ar');
        app()->setLocale(in_array($locale, self::LOCALES, true) ? $locale : 'ar');

        return $next($request);
    }
}
