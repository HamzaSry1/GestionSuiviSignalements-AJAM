<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with a regular user and an administrator.
     * Both use the factory's default password ("password"): change them outside local development.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            User::factory()->raw(['name' => 'Test User', 'email' => 'test@example.com']),
        );

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            User::factory()->raw(['name' => 'Administrateur', 'email' => 'admin@example.com']),
        );
        $admin->forceFill(['is_admin' => true])->save();
    }
}
