<?php

namespace App\Http\Requests;

use App\Models\Spreadsheet;
use App\Services\SpreadsheetFormatting;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation de l'enregistrement d'un tableau (enregistrement automatique du tableur).
 *
 * Elle protège la base contre des données mal formées ou trop volumineuses : nombre de lignes et de
 * colonnes limité, cellules simples uniquement (texte, nombre, booléen ou vide), texte de 10 000
 * caractères au plus par cellule, mise en forme vérifiée par SpreadsheetFormatting.
 *
 * @author Hamza SRAIDI
 */
class UpdateSpreadsheetRequest extends FormRequest
{
    /**
     * Seul le propriétaire peut modifier son tableau (SpreadsheetPolicy::update).
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('spreadsheet'));
    }

    /**
     * Chaque champ est facultatif (« sometimes ») : le tableur n'envoie que ce qui a changé.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'cells' => ['sometimes', 'present', 'array', 'max:'.Spreadsheet::MAX_ROWS, $this->gridRule()],
            'formatting' => ['sometimes', 'nullable', 'array', $this->formattingRule()],
        ];
    }

    /**
     * Cellules fusionnées et styles des cellules, contrôlés en un seul passage comme la grille.
     */
    private function formattingRule(): Closure
    {
        return function (string $attribute, mixed $formatting, Closure $fail): void {
            $error = app(SpreadsheetFormatting::class)->firstError($formatting);
            if ($error !== null) {
                $fail($error);
            }
        };
    }

    /**
     * Une grille est une liste de lignes ; chaque ligne est une liste de cellules simples ou vides.
     * Le contrôle se fait en un seul passage plutôt qu'avec une règle « cells.*.* », qui devient
     * très lente sur les grands tableaux. On s'arrête à la première erreur.
     */
    private function gridRule(): Closure
    {
        return function (string $attribute, mixed $grid, Closure $fail): void {
            if (! is_array($grid)) {
                return;
            }

            foreach ($grid as $r => $row) {
                if (! is_array($row)) {
                    $fail(__('Row :row must be a list of cells.', ['row' => $r + 1]));

                    return;
                }
                if (count($row) > Spreadsheet::MAX_COLS) {
                    $fail(__('A row may not have more than :max columns.', ['max' => Spreadsheet::MAX_COLS]));

                    return;
                }
                foreach ($row as $c => $cell) {
                    if (! is_null($cell) && ! is_scalar($cell)) {
                        $fail(__('Cell :cell must be text, a number, a boolean or empty.', ['cell' => '['.($r + 1).', '.($c + 1).']']));

                        return;
                    }
                    if (is_string($cell) && mb_strlen($cell) > 10000) {
                        $fail(__('Cell :cell is too long.', ['cell' => '['.($r + 1).', '.($c + 1).']']));

                        return;
                    }
                }
            }
        };
    }
}
