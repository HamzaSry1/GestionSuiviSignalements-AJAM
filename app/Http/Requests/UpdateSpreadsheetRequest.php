<?php

namespace App\Http\Requests;

use App\Models\Spreadsheet;
use App\Services\SpreadsheetFormatting;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSpreadsheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('spreadsheet'));
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'cells' => ['sometimes', 'present', 'array', 'max:'.Spreadsheet::MAX_ROWS, $this->gridRule()],
            'formatting' => ['sometimes', 'nullable', 'array', $this->formattingRule()],
        ];
    }

    /**
     * Merged cells and cell classes, checked in one pass like the grid.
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
     * A grid is a list of rows; each row is a list of scalar-or-null cells.
     * Checked in one pass instead of a `cells.*.*` wildcard rule, which gets
     * very slow on large sheets.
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
