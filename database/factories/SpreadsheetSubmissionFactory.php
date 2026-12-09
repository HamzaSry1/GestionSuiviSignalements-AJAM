<?php

namespace Database\Factories;

use App\Models\Spreadsheet;
use App\Models\SpreadsheetSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fabrique de soumissions pour les tests.
 *
 * @author Hamza SRAIDI
 *
 * @extends Factory<SpreadsheetSubmission>
 */
class SpreadsheetSubmissionFactory extends Factory
{
    protected $model = SpreadsheetSubmission::class;

    public function definition(): array
    {
        return [
            'spreadsheet_id' => Spreadsheet::factory(),
            'user_id' => fn (array $attributes) => Spreadsheet::query()->find($attributes['spreadsheet_id'])->user_id,
            'year' => fn (array $attributes) => Spreadsheet::query()->find($attributes['spreadsheet_id'])->year,
            'title' => fn (array $attributes) => Spreadsheet::query()->find($attributes['spreadsheet_id'])->title,
            'cells' => [['a', 1]],
            'submitted_at' => now(),
        ];
    }
}
