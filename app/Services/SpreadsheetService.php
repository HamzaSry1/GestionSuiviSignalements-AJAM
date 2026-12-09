<?php

namespace App\Services;

use App\Contracts\SpreadsheetRepositoryInterface;
use App\Models\Spreadsheet;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Business rules for yearly spreadsheets. Controllers stay thin and the
 * persistence details live behind SpreadsheetRepositoryInterface.
 */
class SpreadsheetService
{
    public function __construct(
        private readonly SpreadsheetRepositoryInterface $spreadsheets,
        private readonly SpreadsheetFormatting $formatting,
    ) {}

    /** @return Collection<int, Spreadsheet> */
    public function listFor(User $user): Collection
    {
        return $this->spreadsheets->allForUser($user);
    }

    public function createForYear(User $user, int $year, ?string $title = null): Spreadsheet
    {
        return $this->spreadsheets->createForUser($user, [
            'year' => $year,
            'title' => $title ?: __('Spreadsheet :year', ['year' => $year]),
            'cells' => Spreadsheet::emptyGrid(),
        ]);
    }

    public function findForYear(User $user, int $year): ?Spreadsheet
    {
        return $this->spreadsheets->findForUserAndYear($user, $year);
    }

    /** @param array{title?:string, cells?:array, formatting?:array|null} $attributes */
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

    public function delete(Spreadsheet $spreadsheet): void
    {
        $this->spreadsheets->delete($spreadsheet);
    }

    /**
     * Re-index rows/cells as plain lists and turn empty strings into null so
     * the stored JSON stays compact and predictable.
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
