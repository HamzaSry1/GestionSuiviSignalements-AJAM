<?php

namespace App\Notifications;

use App\Models\SpreadsheetSubmission;
use Illuminate\Notifications\Notification;

/**
 * Tells an administrator that a user submitted a spreadsheet. Stored in the
 * database and shown in the admin's notification list; the text is built at
 * display time so it follows the admin's chosen language.
 */
class SpreadsheetSubmittedNotification extends Notification
{
    public function __construct(public SpreadsheetSubmission $submission) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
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
