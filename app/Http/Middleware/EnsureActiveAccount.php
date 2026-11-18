<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->is_active) {
            return $next($request);
        }

        app(ActivityLogger::class)->record(
            $request,
            'authorization.inactive_account',
            'denied',
            'Un compte désactivé a tenté d’accéder à une page protégée.',
            $user
        );

        if ($request->expectsJson()) {
            abort(403, 'Ce compte est désactivé.');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => 'Ce compte est désactivé.']);
    }
}
