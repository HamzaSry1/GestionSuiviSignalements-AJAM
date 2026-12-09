<?php

namespace App\Services;

use App\Contracts\SpreadsheetRepositoryInterface;
use App\Models\Spreadsheet;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Règles métier des tableaux annuels : création, mise à jour, suppression.
 *
 * Les contrôleurs (page et API) restent minces et appellent ce service ; l'accès à la base est caché
 * derrière SpreadsheetRepositoryInterface. Le service nettoie aussi les données avant de les enregistrer
 * et note la date de la dernière vraie modification (edited_at).
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetService
{
    public function __construct(
        private readonly SpreadsheetRepositoryInterface $spreadsheets,
        private readonly SpreadsheetFormatting $formatting,
    ) {}

    /**
     * Les tableaux d'un utilisateur, année la plus récente en premier.
     *
     * @return Collection<int, Spreadsheet>
     */
    public function listFor(User $user): Collection
    {
        return $this->spreadsheets->allForUser($user);
    }

    /**
     * Crée le tableau d'une année avec la grille vide du modèle ; sans titre, « Tableau <année> ».
     */
    public function createForYear(User $user, int $year, ?string $title = null): Spreadsheet
    {
        return $this->spreadsheets->createForUser($user, [
            'year' => $year,
            'title' => $title ?: __('Spreadsheet :year', ['year' => $year]),
            'cells' => Spreadsheet::emptyGrid(),
        ]);
    }

    /**
     * Le tableau d'un utilisateur pour une année, ou null.
     */
    public function findForYear(User $user, int $year): ?Spreadsheet
    {
        return $this->spreadsheets->findForUserAndYear($user, $year);
    }

    /**
     * Enregistre les modifications. La grille et la mise en forme sont normalisées ; edited_at n'est
     * mis à jour que si le contenu a vraiment changé (un enregistrement automatique identique ne compte pas).
     *
     * @param  array{title?:string, cells?:array, formatting?:array|null}  $attributes
     */
    public function update(Spreadsheet $spreadsheet, array $attributes): Spreadsheet
    {
        if (array_key_exists('cells', $attributes)) {
            $attributes['cells'] = $this->normalizeGrid($attributes['cells']);

            if ($attributes['cells'] !== $spreadsheet->cells) {
                $attributes['edited_at'] = now();
            }
        }

        if (array_key_exists('formatting', $attributes)) {
            $attributes['formatting'] = $this->formatting->normalize($attributes['formatting']);

            if ($attributes['formatting'] !== $spreadsheet->formatting) {
                $attributes['edited_at'] = now();
            }
        }

        return $this->spreadsheets->update($spreadsheet, $attributes);
    }

    /**
     * Supprime un tableau.
     */
    public function delete(Spreadsheet $spreadsheet): void
    {
        $this->spreadsheets->delete($spreadsheet);
    }

    /**
     * Renumérote lignes et cellules en listes simples et remplace les textes vides par null, pour que
     * le JSON enregistré reste compact et prévisible.
     *
     * @param  array<int|string, mixed>  $grid
     * @return array<int, array<int, scalar|null>>
     */
    private function normalizeGrid(array $grid): array
    {
        return array_values(array_map(
            fn (array $row) => array_values(array_map(
                fn ($cell) => $cell === '' ? null : $cell,
                $row,
            )),
            $grid,
        ));
    }
}
