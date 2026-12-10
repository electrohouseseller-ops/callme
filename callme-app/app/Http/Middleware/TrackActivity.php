<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Marks the user as online, and signs out deactivated users. */
class TrackActivity
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user) {
            if (! $user->is_active) {
                Auth::logout();
                $request->session()->invalidate();

                return redirect()->route('login')->withErrors(['email' => __('Your account is disabled.')]);
            }
            if (! $user->last_seen_at || $user->last_seen_at->lt(now()->subMinute())) {
                $user->forceFill(['last_seen_at' => now()])->saveQuietly();
            }
        }

        return $next($request);
    }
}
