<?php

namespace Database\Factories;

use App\Enums\OrganizationUnitType;
use App\Models\OrganizationUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fabrique d'unités (cours régionales par défaut) pour les tests.
 *
 * @author Hamza SRAIDI
 *
 * @extends Factory<OrganizationUnit>
 */
class OrganizationUnitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $city = fake()->unique()->city();

        return [
            'type' => OrganizationUnitType::RegionalCourt,
            'code' => 'crc-'.fake()->unique()->slug(2),
            'name_fr' => $city,
            'name_ar' => $city,
            'position' => fake()->numberBetween(1, 50),
        ];
    }

    public function chamber(): static
    {
        return $this->state(fn (array $attributes) => ['type' => OrganizationUnitType::Chamber]);
    }
}
