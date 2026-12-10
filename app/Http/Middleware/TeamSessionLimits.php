<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline 4.2: team sessions end after 30 idle minutes and 8 hours in all,
 * whatever the general session lifetime is.
 */
class TeamSessionLimits
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->role->isTeam()) {
            $now = now()->getTimestamp();
            $started = (int) $request->session()->get('auth.started_at', $now);
            $seen = (int) $request->session()->get('auth.last_seen_at', $now);

            if ($now - $seen > 60 * (int) config('madarij.auth.team_idle_minutes')
                || $now - $started > 60 * (int) config('madarij.auth.team_absolute_minutes')) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors(['email' => 'انتهت الجلسة لطول المدة. ادخلي من جديد.']);
            }

            $request->session()->put('auth.started_at', $started);
            $request->session()->put('auth.last_seen_at', $now);
        }

        return $next($request);
    }
}
