<?php

namespace App\Contracts;

use App\Models\Spreadsheet;
use App\Models\User;
use Illuminate\Support\Collection;

interface SpreadsheetRepositoryInterface
{
    /** @return Collection<int, Spreadsheet> newest year first */
    public function allForUser(User $user): Collection;

    public function findForUserAndYear(User $user, int $year): ?Spreadsheet;

    /** @param array{year:int, title:string, cells:array} $attributes */
    public function createForUser(User $user, array $attributes): Spreadsheet;

    /** @param array<string, mixed> $attributes */
    public function update(Spreadsheet $spreadsheet, array $attributes): Spreadsheet;

    public function delete(Spreadsheet $spreadsheet): void;
}
