<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Gabarit des pages accessibles sans être connecté (connexion, inscription, mot de passe),
 * utilisé avec la balise <x-guest-layout>. Le HTML est dans resources/views/layouts/guest.blade.php.
 *
 * @author Hamza SRAIDI
 */
class GuestLayout extends Component
{
    /**
     * @param  string|null  $title  Titre de la page, affiché avant le nom de l'application dans l'onglet du navigateur.
     */
    public function __construct(public ?string $title = null) {}

    /**
     * Vue Blade qui dessine le gabarit.
     */
    public function render(): View
    {
        return view('layouts.guest');
    }
}
