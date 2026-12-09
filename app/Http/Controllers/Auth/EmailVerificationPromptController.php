<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Page qui demande à l'utilisateur de confirmer son adresse e-mail (fournie par Laravel Breeze).
 *
 * @author Hamza SRAIDI
 */
class EmailVerificationPromptController extends Controller
{
    /**
     * Affiche l'invitation à vérifier l'e-mail, ou renvoie vers le tableau de bord si c'est déjà fait.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        return $request->user()->hasVerifiedEmail()
                    ? redirect()->intended(route('dashboard', absolute: false))
                    : view('auth.verify-email');
    }
}
