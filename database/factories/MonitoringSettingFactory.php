<?php

namespace Database\Factories;

use App\Models\MonitoringSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonitoringSetting>
 */
class MonitoringSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return MonitoringSetting::defaults();
    }

    /** Monitoring switched off. */
    public function disabled(): static
    {
        return $this->state(fn (): array => ['enabled' => false]);
    }
}
