<?php

namespace App\Repositories;

use App\Contracts\SpreadsheetRepositoryInterface;
use App\Models\Spreadsheet;
use App\Models\User;
use Illuminate\Support\Collection;

class EloquentSpreadsheetRepository implements SpreadsheetRepositoryInterface
{
    public function allForUser(User $user): Collection
    {
        // Listing does not need the (potentially large) grid payload.
        return $user->spreadsheets()
            ->select(['id', 'user_id', 'year', 'title', 'edited_at', 'created_at', 'updated_at'])
            ->with('latestSubmission:id,spreadsheet_id,submitted_at')
            ->orderByDesc('year')
            ->get();
    }

    public function findForUserAndYear(User $user, int $year): ?Spreadsheet
    {
        return $user->spreadsheets()->where('year', $year)->first();
    }

    public function createForUser(User $user, array $attributes): Spreadsheet
    {
        return $user->spreadsheets()->create($attributes);
    }

    public function update(Spreadsheet $spreadsheet, array $attributes): Spreadsheet
    {
        $spreadsheet->fill($attributes)->save();

        return $spreadsheet->refresh();
    }

    public function delete(Spreadsheet $spreadsheet): void
    {
        $spreadsheet->delete();
    }
}
