<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\OrganizationUnit;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Inscription d'un nouveau compte (adapté de Laravel Breeze).
 *
 * Le compte créé doit être rattaché à une chambre ou une cour, et reste en attente tant qu'un
 * administrateur ne l'a pas validé (voir EnsureUserIsApproved).
 *
 * @author Hamza SRAIDI
 */
class RegisteredUserController extends Controller
{
    /**
     * Affiche le formulaire d'inscription, avec la liste des chambres et des cours.
     */
    public function create(): View
    {
        return view('auth.register', ['units' => OrganizationUnit::query()->ordered()->get()]);
    }

    /**
     * Valide le formulaire, crée le compte (mot de passe haché), puis connecte l'utilisateur.
     * La route est limitée en nombre d'essais (throttle:auth-forms) contre les inscriptions en masse.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'organization_unit_id' => ['required', 'integer', 'exists:organization_units,id'],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'organization_unit_id' => $request->integer('organization_unit_id'),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
