<?php

namespace App\Notifications;

use App\Models\SpreadsheetSubmission;
use Illuminate\Notifications\Notification;

/**
 * Notification qui prévient un administrateur qu'un utilisateur a soumis un tableau.
 *
 * Elle est enregistrée en base (table notifications) et compte dans la pastille rouge de « Soumissions ».
 * On n'y stocke que des données brutes : le texte est construit à l'affichage, pour suivre la langue
 * choisie par l'administrateur (français ou arabe).
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetSubmittedNotification extends Notification
{
    /**
     * @param  SpreadsheetSubmission  $submission  La version soumise dont on prévient l'administrateur.
     */
    public function __construct(public SpreadsheetSubmission $submission) {}

    /**
     * Canal d'envoi : la base de données seulement (pas d'e-mail).
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Données enregistrées avec la notification.
     *
     * @return array{submission_id:int, spreadsheet_id:int, year:int, title:string, user_name:string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'submission_id' => $this->submission->id,
            'spreadsheet_id' => $this->submission->spreadsheet_id,
            'year' => $this->submission->year,
            'title' => $this->submission->title,
            'user_name' => $this->submission->user->name,
        ];
    }
}
