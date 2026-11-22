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
        if (! $user) {
            return $next($request);
        }

        $hasRole = $user->roles()->exists();
        if ($user->is_active && $hasRole) {
            return $next($request);
        }

        $isInactive = ! $user->is_active;
        $action = $isInactive ? 'authorization.inactive_account' : 'authorization.unassigned_account';
        $message = $isInactive
            ? 'Un compte désactivé a tenté d’accéder à une page protégée.'
            : 'Un compte sans rôle a tenté d’accéder à une page protégée.';

        app(ActivityLogger::class)->record(
            $request,
            $action,
            'denied',
            $message,
            $user
        );

        if ($request->expectsJson()) {
            abort(403, 'Ce compte est désactivé ou aucun rôle ne lui a été attribué.');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => 'Votre compte est désactivé ou en attente d’attribution d’un rôle.']);
    }
}
