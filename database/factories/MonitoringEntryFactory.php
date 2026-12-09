<?php

namespace Database\Factories;

use App\Enums\MonitoringEntryType;
use App\Models\MonitoringEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonitoringEntry>
 */
class MonitoringEntryFactory extends Factory
{
    /**
     * Define the model's default state: a page served.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => MonitoringEntryType::Request,
            'label' => 'GET /dashboard',
            'status' => 200,
            'duration_ms' => fake()->numberBetween(20, 400),
            'ip' => fake()->ipv4(),
            'created_at' => now(),
        ];
    }

    /** An error that was reported. */
    public function exception(string $class = 'RuntimeException'): static
    {
        return $this->state(fn (): array => [
            'type' => MonitoringEntryType::Exception,
            'label' => $class,
            'status' => null,
            'duration_ms' => null,
            'details' => ['message' => 'Something went wrong', 'url' => '/dashboard', 'file' => 'app/Example.php:12'],
        ]);
    }

    /** A failed sign-in attempt. */
    public function failedLogin(string $email = 'someone@example.com'): static
    {
        return $this->state(fn (): array => [
            'type' => MonitoringEntryType::FailedLogin,
            'label' => $email,
            'status' => null,
            'duration_ms' => null,
        ]);
    }
}
