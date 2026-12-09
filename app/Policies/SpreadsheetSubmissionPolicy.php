<?php

namespace App\Policies;

use App\Models\Spreadsheet;
use App\Models\SpreadsheetSubmission;
use App\Models\User;

/**
 * Règles d'accès aux versions soumises des tableaux.
 *
 * Laravel découvre cette classe tout seul grâce à son nom (modèle + « Policy ») ; on l'appelle avec
 * Gate::authorize('view', $submission) ou $user->can(...).
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetSubmissionPolicy
{
    /**
     * Seul le propriétaire d'un tableau peut l'envoyer à l'administration.
     */
    public function create(User $user, Spreadsheet $spreadsheet): bool
    {
        return $spreadsheet->user_id === $user->id;
    }

    /**
     * Les administrateurs lisent toutes les soumissions ; un utilisateur ne lit que les siennes.
     */
    public function view(User $user, SpreadsheetSubmission $submission): bool
    {
        return (bool) $user->is_admin || $submission->user_id === $user->id;
    }

    /**
     * Seuls les administrateurs voient la liste de toutes les soumissions.
     */
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_admin;
    }
}
