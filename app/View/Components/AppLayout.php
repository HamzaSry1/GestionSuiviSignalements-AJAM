<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Gabarit des pages de l'application une fois connecté, utilisé avec la balise <x-app-layout>.
 *
 * Il affiche l'en-tête (logo, menus, langue, compte), le titre de la page et son contenu ;
 * le HTML est dans resources/views/layouts/app.blade.php.
 *
 * @author Hamza SRAIDI
 */
class AppLayout extends Component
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
        return view('layouts.app');
    }
}
