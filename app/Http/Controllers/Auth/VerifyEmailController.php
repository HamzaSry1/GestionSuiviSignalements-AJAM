<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Lien de vérification reçu par e-mail (fourni par Laravel Breeze).
 *
 * @author Hamza SRAIDI
 */
class VerifyEmailController extends Controller
{
    /**
     * Marque l'adresse e-mail de l'utilisateur connecté comme vérifiée, puis l'envoie au tableau de bord.
     * La signature du lien est contrôlée par EmailVerificationRequest.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
    }
}
