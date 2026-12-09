<?php

namespace Database\Factories;

use App\Models\ReportOutcome;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fabrique d'aboutissements pour les tests.
 *
 * @author Hamza SRAIDI
 *
 * @extends Factory<ReportOutcome>
 */
class ReportOutcomeFactory extends Factory
{
    /**
     * État par défaut du modèle.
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
