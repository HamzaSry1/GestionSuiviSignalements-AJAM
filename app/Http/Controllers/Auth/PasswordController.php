<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * Changement du mot de passe depuis la page Profil (fourni par Laravel Breeze).
 *
 * @author Hamza SRAIDI
 */
class PasswordController extends Controller
{
    /**
     * Vérifie le mot de passe actuel, puis enregistre le nouveau (haché, jamais en clair).
     * Le nouveau mot de passe doit respecter la règle définie dans AppServiceProvider
     * (10 caractères minimum, majuscules, minuscules et chiffres).
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'password-updated');
    }
}
