<?php

namespace App\Repositories;

use App\Contracts\SpreadsheetRepositoryInterface;
use App\Enums\UserActivityAction;
use App\Models\Spreadsheet;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Support\Collection;

/**
 * Implémentation du dépôt des tableaux avec Eloquent (la base de données de l'application).
 *
 * C'est la seule classe qui sait comment les tableaux sont lus et écrits en base ; le reste du code
 * passe par SpreadsheetRepositoryInterface. La liaison est faite dans AppServiceProvider::$bindings.
 *
 * @author Hamza SRAIDI
 */
class EloquentSpreadsheetRepository implements SpreadsheetRepositoryInterface
{
    /**
     * Les tableaux de l'utilisateur, année la plus récente en premier, avec leur dernière soumission.
     */
    public function allForUser(User $user): Collection
    {
        // La liste n'a pas besoin du contenu de la grille, qui peut être volumineux : on ne lit que les colonnes utiles.
        return $user->spreadsheets()
            ->select(['id', 'user_id', 'year', 'title', 'edited_at', 'created_at', 'updated_at'])
            ->with('latestSubmission:id,spreadsheet_id,submitted_at')
            ->orderByDesc('year')
            ->get();
    }

    /**
     * Le tableau de l'utilisateur pour une année, ou null.
     */
    public function findForUserAndYear(User $user, int $year): ?Spreadsheet
    {
        return $user->spreadsheets()->where('year', $year)->first();
    }

    /**
     * Crée un tableau rattaché à l'utilisateur, et note la création dans le journal des utilisateurs.
     */
    public function createForUser(User $user, array $attributes): Spreadsheet
    {
        $spreadsheet = $user->spreadsheets()->create($attributes);

        UserActivity::record(UserActivityAction::SpreadsheetCreated, $user->id, $spreadsheet->title.' ('.$spreadsheet->year.')');

        return $spreadsheet;
    }

    /**
     * Enregistre les modifications puis relit le tableau, pour renvoyer les valeurs telles qu'en base.
     */
    public function update(Spreadsheet $spreadsheet, array $attributes): Spreadsheet
    {
        $spreadsheet->fill($attributes)->save();

        return $spreadsheet->refresh();
    }

    /**
     * Supprime le tableau (ses soumissions sont supprimées en cascade par la base).
     */
    public function delete(Spreadsheet $spreadsheet): void
    {
        $spreadsheet->delete();
    }
}
