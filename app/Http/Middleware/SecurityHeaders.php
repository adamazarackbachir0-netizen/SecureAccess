<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ajoute les en-têtes HTTP de sécurité à toutes les réponses web.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        // Interdit d'afficher l'application dans une <iframe> (clickjacking).
        $headers->set('X-Frame-Options', 'DENY');
        // Le navigateur ne doit pas « deviner » le type d'un fichier.
        $headers->set('X-Content-Type-Options', 'nosniff');
        // Ne pas envoyer l'URL complète (jetons, identifiants) aux autres sites.
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Fonctions du navigateur dont l'application n'a pas besoin.
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        // Content-Security-Policy : seuls les fichiers du site lui-même sont chargés,
        // aucun script en ligne. C'est la principale protection contre le XSS.
        // Désactivée en mode debug, car la page d'erreur de Laravel utilise des scripts en ligne.
        if (! config('app.debug')) {
            $headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                "script-src 'self'",
                "style-src 'self'",
                "img-src 'self' data:",
                "font-src 'self'",
                "connect-src 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'none'",
            ]));
        }

        // HSTS : uniquement derrière HTTPS (sinon il bloquerait le site en local).
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Les pages d'un utilisateur connecté ne doivent pas rester dans le cache du navigateur.
        if ($request->user()) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
