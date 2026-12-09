<?php

namespace App\Services;

use App\Events\SpreadsheetSubmitted;
use App\Models\Spreadsheet;
use App\Models\SpreadsheetSubmission;
use Illuminate\Support\Facades\DB;

/**
 * Envoi d'un tableau à l'administration sous forme de copie figée.
 *
 * Le tableau de l'utilisateur reste modifiable ; les administrateurs ne lisent que les copies.
 * Dans la même transaction, les lignes remplies sont extraites comme signalements (ReportExtractor) :
 * soit tout est enregistré, soit rien. Ensuite, l'événement SpreadsheetSubmitted prévient les administrateurs.
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetSubmissionService
{
    public function __construct(
        private readonly SpreadsheetFormatting $formatting,
        private readonly ReportExtractor $reports,
    ) {}

    /**
     * Crée la copie du tableau (avec l'unité de l'utilisateur à cet instant), extrait ses signalements
     * et déclenche la notification des administrateurs.
     */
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

    /**
     * Vrai si au moins une cellule de la grille est remplie (un tableau vide ne peut pas être soumis).
     *
     * @param  array<int, array<int, scalar|null>>  $cells
     */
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
     * Retire les lignes et colonnes vides en fin de grille (le tableur en garde toujours en réserve),
     * pour que la copie ne contienne que la partie remplie ou mise en forme par l'utilisateur.
     *
     * @param  array<int, array<int, scalar|null>>  $cells
     * @param  array{rows: int, cols: int}  $keep  zone à garder même vide (couverte par la mise en forme)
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
