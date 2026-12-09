<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Renvoi de l'e-mail de vérification de l'adresse (fourni par Laravel Breeze).
 *
 * @author Hamza SRAIDI
 */
class EmailVerificationNotificationController extends Controller
{
    /**
     * Envoie un nouveau lien de vérification, sauf si l'adresse est déjà vérifiée.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
