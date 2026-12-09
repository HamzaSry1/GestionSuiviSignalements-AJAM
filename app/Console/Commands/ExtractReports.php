<?php

namespace App\Console\Commands;

use App\Models\SpreadsheetSubmission;
use App\Services\ReportExtractor;
use Illuminate\Console\Command;

/**
 * Commande « php artisan app:extract-reports » : reconstruit la table des signalements à partir des
 * cellules de toutes les soumissions.
 *
 * Utile pour les soumissions envoyées avant que les signalements soient enregistrés à part, ou après
 * un changement des règles d'extraction. Les soumissions sont lues par paquets de 50 (lazyById) pour
 * ne pas charger toute la table en mémoire.
 *
 * @author Hamza SRAIDI
 */
class ExtractReports extends Command
{
    /** Nom de la commande à taper dans le terminal. */
    protected $signature = 'app:extract-reports';

    /** Description affichée par « php artisan list ». */
    protected $description = 'Extract the reports (filled rows) of every submission into the reports table';

    /**
     * Repasse sur chaque soumission, en extrait les signalements, puis affiche le total.
     */
    public function handle(ReportExtractor $extractor): int
    {
        $submissions = 0;
        $reports = 0;

        SpreadsheetSubmission::query()->lazyById(50)->each(function (SpreadsheetSubmission $submission) use ($extractor, &$submissions, &$reports): void {
            $reports += $extractor->store($submission);
            $submissions++;
        });

        $this->info("{$reports} reports extracted from {$submissions} submissions.");

        return self::SUCCESS;
    }
}
