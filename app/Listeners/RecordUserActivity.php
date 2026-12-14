<?php

namespace App\Listeners;

use App\Enums\UserActivityAction;
use App\Events\SpreadsheetSubmitted;
use App\Models\UserActivity;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

/**
 * Remplit le journal des utilisateurs : connexions, déconnexions, connexions échouées et soumissions.
 * (La création d'un tableau est notée par SpreadsheetService.) Laravel découvre seul ces méthodes.
 *
 * @author Hamza SRAIDI
 */
class RecordUserActivity
{
    /**
     * Connexion réussie.
     */
    public function handleLogin(Login $event): void
    {
        UserActivity::record(UserActivityAction::Login, $event->user->getAuthIdentifier());
    }

    /**
     * Déconnexion.
     */
    public function handleLogout(Logout $event): void
    {
        if ($event->user !== null) {
            UserActivity::record(UserActivityAction::Logout, $event->user->getAuthIdentifier());
        }
    }

    /**
     * Connexion refusée : l'adresse e-mail saisie est gardée pour repérer les essais suspects.
     */
    public function handleFailed(Failed $event): void
    {
        UserActivity::record(UserActivityAction::FailedLogin, $event->user?->getAuthIdentifier(), $event->credentials['email'] ?? null);
    }

    /**
     * Tableau soumis à l'administration.
     */
    public function handleSubmitted(SpreadsheetSubmitted $event): void
    {
        $submission = $event->submission;

        UserActivity::record(UserActivityAction::SpreadsheetSubmitted, $submission->user_id, $submission->title.' ('.$submission->year.')');
    }
}
