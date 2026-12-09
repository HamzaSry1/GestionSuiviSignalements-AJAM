<?php

namespace App\Services;

use App\Events\SpreadsheetSubmitted;
use App\Models\Spreadsheet;
use App\Models\SpreadsheetSubmission;
use Illuminate\Support\Facades\DB;

/**
 * Sends a user's spreadsheet to the administration as a frozen snapshot.
 * The live sheet stays editable; admins only ever read submissions. Its filled
 * rows are stored as reports in the same transaction.
 */
class SpreadsheetSubmissionService
{
    public function __construct(
        private readonly SpreadsheetFormatting $formatting,
        private readonly ReportExtractor $reports,
    ) {}

    public function submit(Spreadsheet $spreadsheet): SpreadsheetSubmission
    {
        $submission = DB::transaction(function () use ($spreadsheet): SpreadsheetSubmission {
            /** @var SpreadsheetSubmission $submission */
            $submission = $spreadsheet->submissions()->make([
                'year' => $spreadsheet->year,
                'title' => $spreadsheet->title,
                'cells' => $this->trimEmptyEdges($spreadsheet->cells, $this->formatting->extent($spreadsheet->formatting)),
                'formatting' => $spreadsheet->formatting,
                'submitted_at' => now(),
            ]);
            $submission->user()->associate($spreadsheet->user_id);
            $submission->organizationUnit()->associate($spreadsheet->user->organization_unit_id);
            $submission->save();
            $this->reports->store($submission);

            return $submission;
        });

        SpreadsheetSubmitted::dispatch($submission);

        return $submission;
    }

    public static function hasContent(array $cells): bool
    {
        foreach ($cells as $row) {
            foreach ($row as $cell) {
                if ($cell !== null && $cell !== '') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Drop trailing empty rows and columns (the grid always keeps spare ones),
     * so the snapshot holds only the part the user filled in or formatted.
     *
     * @param  array<int, array<int, scalar|null>>  $cells
     * @param  array{rows: int, cols: int}  $keep  area to keep even when empty
     * @return array<int, array<int, scalar|null>>
     */
    private function trimEmptyEdges(array $cells, array $keep): array
    {
        $isEmpty = fn ($cell): bool => $cell === null || $cell === '';

        while (count($cells) > $keep['rows'] && array_all(end($cells), $isEmpty)) {
            array_pop($cells);
        }

        $width = min($keep['cols'], max(array_map('count', $cells ?: [[]])));
        foreach ($cells as $row) {
            for ($c = count($row) - 1; $c >= $width; $c--) {
                if (! $isEmpty($row[$c])) {
                    $width = $c + 1;
                    break;
                }
            }
        }

        return array_map(fn (array $row): array => array_slice(array_pad($row, $width, null), 0, $width), $cells);
    }
}
