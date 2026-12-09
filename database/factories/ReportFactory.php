<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\SpreadsheetSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'spreadsheet_submission_id' => SpreadsheetSubmission::factory(),
            'row_number' => fake()->unique()->numberBetween(2, 100000),
            'reference' => 'ش/'.fake()->year().'/'.fake()->numerify('####'),
            'received_on' => fake()->date(),
            'subject' => fake()->sentence(),
            'concerned_body' => fake()->company(),
            'values' => [],
        ];
    }
}
