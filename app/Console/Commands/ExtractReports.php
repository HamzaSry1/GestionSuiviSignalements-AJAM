<?php

namespace App\Console\Commands;

use App\Models\SpreadsheetSubmission;
use App\Services\ReportExtractor;
use Illuminate\Console\Command;

/**
 * Rebuilds the reports table from the cells of the submissions, e.g. for
 * submissions sent before reports were stored, or after the extraction rules change.
 */
class ExtractReports extends Command
{
    protected $signature = 'app:extract-reports';

    protected $description = 'Extract the reports (filled rows) of every submission into the reports table';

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
