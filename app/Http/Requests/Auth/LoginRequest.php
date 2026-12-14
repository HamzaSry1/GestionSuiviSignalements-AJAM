<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Formulaire de connexion : validation, vérification du mot de passe et protection contre la force brute.
 *
 * Après 5 essais ratés pour un même couple e-mail + adresse IP, la connexion est bloquée quelques
 * instants et l'événement Lockout est émis.
 * Une seconde limite, par adresse IP seulement, est posée sur la route (throttle:login).
 *
 * @author Hamza SRAIDI
 */
class LoginRequest extends FormRequest
{
    /**
     * Tout le monde peut tenter de se connecter.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * L'e-mail et le mot de passe sont obligatoires.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Vérifie les identifiants. Un échec compte un essai de plus ; un succès remet le compteur à zéro.
     *
     * Point de branchement du LDAP : c'est le seul endroit où l'e-mail et le mot de passe sont vérifiés.
     * Aujourd'hui Auth::attempt() les compare à la table users ; avec le LDAP, il suffira de remplacer cet
     * appel (ou de configurer un autre fournisseur dans config/auth.php) sans toucher au reste de l'application.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Refuse la tentative si le nombre d'essais est dépassé, en indiquant combien de temps attendre.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Clé du compteur d'essais : l'e-mail en minuscules et l'adresse IP.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
