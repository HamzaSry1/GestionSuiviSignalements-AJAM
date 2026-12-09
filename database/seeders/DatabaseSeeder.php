<?php

namespace Database\Seeders;

use App\Models\OrganizationUnit;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Jeu de données de développement (php artisan db:seed).
 *
 * @author Hamza SRAIDI
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Crée les unités, un utilisateur ordinaire (dans la première cour régionale) et un administrateur.
     * Les deux ont le mot de passe par défaut de la fabrique (« password ») : à changer hors du développement local.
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
