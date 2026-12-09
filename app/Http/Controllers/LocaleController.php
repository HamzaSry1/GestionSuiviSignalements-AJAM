<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Changement de langue de l'interface (Français / العربية), depuis le sélecteur de l'en-tête.
 *
 * Le choix est gardé dans la session ; le middleware SetLocale l'applique ensuite à chaque page.
 *
 * @author Hamza SRAIDI
 */
class LocaleController extends Controller
{
    /**
     * Enregistre la langue choisie dans la session et revient sur la page d'où vient l'utilisateur.
     * Une langue inconnue (absente de config/app.php) donne une erreur 404.
     */
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(array_key_exists($locale, config('app.available_locales')), 404);

        $request->session()->put(SetLocale::SESSION_KEY, $locale);

        return redirect()->back();
    }
}
