<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Confirmation du mot de passe avant une action sensible (fournie par Laravel Breeze).
 *
 * @author Hamza SRAIDI
 */
class ConfirmablePasswordController extends Controller
{
    /**
     * Affiche le formulaire de confirmation.
     */
    public function show(): View
    {
        return view('auth.confirm-password');
    }

    /**
     * Vérifie le mot de passe saisi ; en cas de succès, note l'heure de confirmation dans la session
     * et renvoie vers la page demandée au départ.
     */
    public function store(Request $request): RedirectResponse
    {
        if (! Auth::guard('web')->validate([
            'email' => $request->user()->email,
            'password' => $request->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        $request->session()->put('auth.password_confirmed_at', time());

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
