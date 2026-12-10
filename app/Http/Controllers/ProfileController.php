<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

/**
 * Page « Profil » : nom et adresse e-mail (fournie par Laravel Breeze).
 *
 * Un utilisateur ne peut pas supprimer son compte : cela effacerait aussi les tableaux qu'il a
 * soumis à l'administration. La désactivation d'un compte relève de l'administrateur (et du LDAP).
 *
 * @author Hamza SRAIDI
 */
class ProfileController extends Controller
{
    /**
     * Affiche le formulaire du profil de l'utilisateur connecté.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Enregistre le nom et l'e-mail. Si l'e-mail change, il doit être vérifié à nouveau.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }
}
