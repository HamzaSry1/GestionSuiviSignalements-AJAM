<?php

namespace App\Policies;

use App\Models\Spreadsheet;
use App\Models\User;

class SpreadsheetPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Spreadsheet $spreadsheet): bool
    {
        return $this->owns($user, $spreadsheet);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Spreadsheet $spreadsheet): bool
    {
        return $this->owns($user, $spreadsheet);
    }

    public function delete(User $user, Spreadsheet $spreadsheet): bool
    {
        return $this->owns($user, $spreadsheet);
    }

    private function owns(User $user, Spreadsheet $spreadsheet): bool
    {
        return $spreadsheet->user_id === $user->id;
    }
}
