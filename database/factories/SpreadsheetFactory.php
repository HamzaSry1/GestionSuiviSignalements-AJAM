<?php

namespace Database\Factories;

use App\Models\Spreadsheet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fabrique de tableaux annuels pour les tests.
 *
 * @author Hamza SRAIDI
 *
 * @extends Factory<Spreadsheet>
 */
class SpreadsheetFactory extends Factory
{
    protected $model = Spreadsheet::class;

    public function definition(): array
    {
        $year = fake()->unique()->numberBetween(2000, 2099);

        return [
            'user_id' => User::factory(),
            'year' => $year,
            'title' => "Tableau {$year}",
            'cells' => Spreadsheet::emptyGrid(5, 5),
        ];
    }
}
