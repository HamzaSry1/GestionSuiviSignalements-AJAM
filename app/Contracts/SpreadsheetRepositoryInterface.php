<?php

namespace App\Contracts;

use App\Models\Spreadsheet;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Contrat d'accès aux tableaux annuels (pattern Repository + principe d'inversion des dépendances).
 *
 * Le code métier (SpreadsheetService) dépend de cette interface et non d'Eloquent directement.
 * L'implémentation utilisée est EloquentSpreadsheetRepository, liée dans AppServiceProvider ;
 * on pourrait la remplacer (autre stockage, faux dépôt pour les tests) sans toucher au service.
 *
 * @author Hamza SRAIDI
 */
interface SpreadsheetRepositoryInterface
{
    /**
     * Tous les tableaux d'un utilisateur, l'année la plus récente en premier.
     *
     * @return Collection<int, Spreadsheet>
     */
    public function allForUser(User $user): Collection;

    /**
     * Le tableau d'un utilisateur pour une année donnée, ou null s'il n'existe pas.
     */
    public function findForUserAndYear(User $user, int $year): ?Spreadsheet;

    /**
     * Crée un tableau pour un utilisateur.
     *
     * @param  array{year:int, title:string, cells:array}  $attributes
     */
    public function createForUser(User $user, array $attributes): Spreadsheet;

    /**
     * Met à jour un tableau existant (titre, cellules, mise en forme…).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(Spreadsheet $spreadsheet, array $attributes): Spreadsheet;

    /**
     * Supprime un tableau.
     */
    public function delete(Spreadsheet $spreadsheet): void;
}
