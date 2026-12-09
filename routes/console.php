<?php

use App\Models\MonitoringEntry;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Commandes console et tâches planifiées
|--------------------------------------------------------------------------
|
| Les tâches planifiées tournent si « php artisan schedule:run » est lancé chaque minute
| (tâche cron, ou Planificateur de tâches sous Windows).
|
| @author Hamza SRAIDI
*/

// Commande d'exemple de Laravel : affiche une citation.
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Supprime chaque jour les entrées du monitoring plus anciennes que la durée de conservation choisie.
Schedule::command('model:prune', ['--model' => [MonitoringEntry::class]])->daily();
