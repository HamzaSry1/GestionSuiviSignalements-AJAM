<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applique à chaque requête la langue choisie par l'utilisateur (français ou arabe).
 *
 * Le choix est gardé dans la session par LocaleController. Sans choix valable, on garde la langue
 * par défaut de config/app.php, ou à défaut la première langue disponible. C'est cette langue qui
 * sélectionne les traductions de lang/fr.json ou lang/ar.json et le sens d'écriture (RTL en arabe).
 *
 * @author Hamza SRAIDI
 */
class SetLocale
{
    /** Clé de session où est rangée la langue choisie. */
    public const SESSION_KEY = 'locale';

    /**
     * Choisit la langue de la requête, puis passe au middleware suivant.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $available = config('app.available_locales');
        $chosen = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;

        App::setLocale(match (true) {
            is_string($chosen) && array_key_exists($chosen, $available) => $chosen,
            array_key_exists(App::getLocale(), $available) => App::getLocale(),
            default => array_key_first($available),
        });

        return $next($request);
    }
}
