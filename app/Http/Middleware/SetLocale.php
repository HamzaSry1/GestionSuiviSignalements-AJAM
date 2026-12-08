<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the locale the user picked (kept in the session) to the request.
 */
class SetLocale
{
    public const SESSION_KEY = 'locale';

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
