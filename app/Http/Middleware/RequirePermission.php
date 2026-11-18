<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        if ($user?->isSuperAdmin()) {
            return $next($request);
        }

        if (! $user || ! $user->hasPermission($permission)) {
            app(ActivityLogger::class)->record(
                $request,
                'authorization.denied',
                'denied',
                'Une tentative d’accès non autorisé a été refusée.',
                $user,
                'route',
                $request->route()?->getName()
            );

            abort(403, 'Vous n’avez pas l’autorisation requise.');
        }

        return $next($request);
    }
}
