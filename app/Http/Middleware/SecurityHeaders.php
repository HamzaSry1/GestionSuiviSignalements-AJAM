<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ajoute à chaque réponse les en-têtes de sécurité lus par le navigateur.
 *
 * - Content-Security-Policy : seuls les scripts, styles et appels de ce site sont autorisés (contre le XSS).
 * - X-Frame-Options : interdit d'afficher l'application dans un cadre d'un autre site (contre le clickjacking).
 * - X-Content-Type-Options : le navigateur ne devine pas le type des fichiers.
 * - Referrer-Policy, Permissions-Policy, Cross-Origin-Opener-Policy : limitent ce qui fuit vers d'autres sites.
 * - Strict-Transport-Security (en HTTPS seulement) : impose HTTPS pendant un an.
 * L'en-tête X-Powered-By, qui révèle la version de PHP, est retiré.
 *
 * @author Hamza SRAIDI
 */
class SecurityHeaders
{
    /**
     * Laisse la requête produire sa réponse, puis y ajoute les en-têtes.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (function_exists('header_remove')) {
            header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');

        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    /**
     * Politique de contenu : ce site seulement, plus le serveur des polices et, en développement, le serveur Vite.
     * Alpine.js a besoin de 'unsafe-eval' et les pages utilisent des attributs JavaScript en ligne,
     * d'où 'unsafe-inline' pour les scripts.
     */
    private function contentSecurityPolicy(): string
    {
        // En développement, Vite peut écouter sur une adresse IPv6 qu'une CSP ne sait pas nommer : on autorise ses schémas.
        $dev = Vite::isRunningHot() ? ' http: ws:' : '';

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'".$dev,
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net".$dev,
            "font-src 'self' data: https://fonts.bunny.net".$dev,
            "img-src 'self' data: blob:".$dev,
            "connect-src 'self'".$dev,
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
