<?php

namespace Database\Factories;

use App\Models\ReportSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fabrique de réglages du Paramétrage pour les tests.
 *
 * @author Hamza SRAIDI
 *
 * @extends Factory<ReportSetting>
 */
class ReportSettingFactory extends Factory
{
    /**
     * État par défaut du modèle.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ReportSetting::defaults();
    }
}
