<?php

namespace App\Policies;

use App\Models\Spreadsheet;
use App\Models\SpreadsheetSubmission;
use App\Models\User;

class SpreadsheetSubmissionPolicy
{
    /**
     * Only the owner can send their spreadsheet to the administration.
     */
    public function create(User $user, Spreadsheet $spreadsheet): bool
    {
        return $spreadsheet->user_id === $user->id;
    }

    /**
     * Admins read every submission; a user can read their own.
     */
    public function view(User $user, SpreadsheetSubmission $submission): bool
    {
        return (bool) $user->is_admin || $submission->user_id === $user->id;
    }

    public function viewAny(User $user): bool
    {
        return (bool) $user->is_admin;
    }
}
