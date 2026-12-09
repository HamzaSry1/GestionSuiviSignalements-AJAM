<?php

namespace Database\Factories;

use App\Models\MonitoringSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fabrique de réglages du monitoring pour les tests.
 *
 * @author Hamza SRAIDI
 *
 * @extends Factory<MonitoringSetting>
 */
class MonitoringSettingFactory extends Factory
{
    /**
     * État par défaut du modèle.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return MonitoringSetting::defaults();
    }

    /** Monitoring coupé. */
    public function disabled(): static
    {
        return $this->state(fn (): array => ['enabled' => false]);
    }
}
