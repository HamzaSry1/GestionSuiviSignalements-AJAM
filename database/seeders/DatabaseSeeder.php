<?php

namespace Database\Seeders;

use App\Models\OrganizationUnit;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the units, a regular user (in the first regional court) and an administrator.
     * Both use the factory's default password ("password"): change them outside local development.
     */
    public function run(): void
    {
        $this->call(OrganizationUnitSeeder::class);

        $user = User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            User::factory()->raw(['name' => 'Test User', 'email' => 'test@example.com']),
        );
        $user->organization_unit_id ??= OrganizationUnit::query()->ordered()->value('id');
        $user->save();

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            User::factory()->raw(['name' => 'Administrateur', 'email' => 'admin@example.com']),
        );
        $admin->forceFill(['is_admin' => true])->save();
    }
}
