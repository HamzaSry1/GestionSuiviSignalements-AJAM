<?php

namespace App\Listeners;

use App\Events\SpreadsheetSubmitted;
use App\Models\User;
use App\Notifications\SpreadsheetSubmittedNotification;
use Illuminate\Support\Facades\Notification;

class NotifyAdminsOfSubmission
{
    public function handle(SpreadsheetSubmitted $event): void
    {
        $admins = User::query()->where('is_admin', true)->get();

        Notification::send($admins, new SpreadsheetSubmittedNotification($event->submission));
    }
}
