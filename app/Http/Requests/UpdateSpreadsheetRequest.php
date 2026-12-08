<?php

namespace App\Http\Requests;

use App\Models\Spreadsheet;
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
        ];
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
                    $fail("Row {$r} must be an array.");

                    return;
                }
                if (count($row) > Spreadsheet::MAX_COLS) {
                    $fail('A row may not have more than '.Spreadsheet::MAX_COLS.' columns.');

                    return;
                }
                foreach ($row as $c => $cell) {
                    if (! is_null($cell) && ! is_scalar($cell)) {
                        $fail("Cell [{$r}][{$c}] must be text, a number, a boolean or empty.");

                        return;
                    }
                    if (is_string($cell) && mb_strlen($cell) > 10000) {
                        $fail("Cell [{$r}][{$c}] is too long.");

                        return;
                    }
                }
            }
        };
    }
}
