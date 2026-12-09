<?php

namespace App\Listeners;

use App\Events\SpreadsheetSubmitted;
use App\Models\User;
use App\Notifications\SpreadsheetSubmittedNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Écouteur de l'événement SpreadsheetSubmitted : prévient tous les administrateurs qu'un tableau a été soumis.
 *
 * La notification est enregistrée en base ; c'est elle qui alimente la pastille rouge du lien
 * « Soumissions » dans l'en-tête, jusqu'à ce que l'administrateur ouvre la soumission.
 *
 * @author Hamza SRAIDI
 */
class NotifyAdminsOfSubmission
{
    /**
     * Envoie la notification à chaque compte administrateur.
     */
    public function handle(SpreadsheetSubmitted $event): void
    {
        $admins = User::query()->where('is_admin', true)->get();

        Notification::send($admins, new SpreadsheetSubmittedNotification($event->submission));
    }
}
