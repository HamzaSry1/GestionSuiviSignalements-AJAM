<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Demande d'un lien de réinitialisation du mot de passe (page /forgot-password, fournie par Breeze).
 *
 * Le lien « Mot de passe oublié ? » a été retiré de la page de connexion (remplacé par l'adresse de
 * contact), mais la page reste accessible directement à son adresse.
 *
 * @author Hamza SRAIDI
 */
class PasswordResetLinkController extends Controller
{
    /**
     * Affiche le formulaire où l'on saisit son adresse e-mail.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Envoie le lien de réinitialisation à l'adresse saisie.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // Même réponse que l'adresse ait un compte ou non : le formulaire ne doit pas révéler qui est inscrit.
        Password::sendResetLink($request->only('email'));

        return back()->with('status', __('If an account exists for this address, a reset link has been sent to it.'));
    }
}
