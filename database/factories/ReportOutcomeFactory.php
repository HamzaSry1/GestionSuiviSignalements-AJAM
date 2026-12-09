<?php

namespace Database\Factories;

use App\Models\ReportOutcome;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportOutcome>
 */
class ReportOutcomeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label' => fake()->unique()->words(3, true),
        ];
    }
}
