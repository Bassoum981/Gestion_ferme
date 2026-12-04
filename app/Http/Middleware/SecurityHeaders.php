<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de sécurité ajoutés à toutes les réponses web.
 *
 * Pourquoi : l'application manipule des données financières ; ces en-têtes ferment des
 * vecteurs classiques (clickjacking, reniflage MIME, fuite d'URL par le Referer).
 * Pas de Content-Security-Policy stricte : Alpine.js (build standard) et Livewire évaluent
 * des expressions, une CSP sans « unsafe-eval » casserait l'interface.
 */
class SecurityHeaders
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;
        // Aucune page de l'application n'a à s'afficher dans un cadre (clickjacking).
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('X-Content-Type-Options', 'nosniff');
        // Les URL internes (ids de recettes, filtres) ne partent pas vers d'autres sites.
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Aucune API sensible du navigateur n'est utilisée.
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        // HSTS seulement derrière HTTPS : l'envoyer en HTTP n'a pas d'effet et gênerait le dev local.
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
