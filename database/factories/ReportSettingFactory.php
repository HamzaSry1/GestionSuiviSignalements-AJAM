<?php

namespace Database\Factories;

use App\Models\ReportSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportSetting>
 */
class ReportSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ReportSetting::defaults();
    }
}
