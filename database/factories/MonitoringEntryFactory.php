<?php

namespace Database\Factories;

use App\Enums\MonitoringEntryType;
use App\Models\MonitoringEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fabrique d'événements de monitoring pour les tests.
 *
 * @author Hamza SRAIDI
 *
 * @extends Factory<MonitoringEntry>
 */
class MonitoringEntryFactory extends Factory
{
    /**
     * État par défaut : une page servie.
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

    /** Une erreur signalée par l'application. */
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

    /** Une tentative de connexion échouée. */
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
