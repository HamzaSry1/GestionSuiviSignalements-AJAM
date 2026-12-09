<?php

namespace App\Policies;

use App\Models\Spreadsheet;
use App\Models\User;

/**
 * Règles d'accès aux tableaux annuels : chacun ne voit et ne modifie que ses propres tableaux.
 *
 * Laravel associe automatiquement cette classe au modèle Spreadsheet (convention de nommage).
 * Elle est utilisée par les contrôleurs et les FormRequest via $user->can(...) ou Gate::authorize(...).
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetPolicy
{
    /**
     * Tout utilisateur connecté peut voir la liste de ses tableaux.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Ouvrir un tableau : seulement le sien.
     */
    public function view(User $user, Spreadsheet $spreadsheet): bool
    {
        return $this->owns($user, $spreadsheet);
    }

    /**
     * Tout utilisateur connecté peut créer un tableau (une fois par année, vérifié ailleurs).
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Modifier un tableau : seulement le sien.
     */
    public function update(User $user, Spreadsheet $spreadsheet): bool
    {
        return $this->owns($user, $spreadsheet);
    }

    /**
     * Supprimer un tableau : seulement le sien.
     */
    public function delete(User $user, Spreadsheet $spreadsheet): bool
    {
        return $this->owns($user, $spreadsheet);
    }

    /**
     * Vrai si le tableau appartient à l'utilisateur.
     */
    private function owns(User $user, Spreadsheet $spreadsheet): bool
    {
        return $spreadsheet->user_id === $user->id;
    }
}
