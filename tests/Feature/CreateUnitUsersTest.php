<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\OrganizationUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Tests : Commande app:create-unit-users : un compte par unité et fichier CSV des identifiants.
 *
 * @author Hamza SRAIDI
 */
class CreateUnitUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_one_user_per_unit_and_exports_working_credentials(): void
    {
        $this->seed(OrganizationUnitSeeder::class);
        $path = sys_get_temp_dir().'/unit-users-'.uniqid().'.csv';

        $this->artisan('app:create-unit-users', ['--output' => $path])->assertSuccessful();

        $this->assertSame(17, User::query()->whereNotNull('organization_unit_id')->count());

        $lines = array_map(fn (string $line): array => str_getcsv($line, ';', escape: ''), file($path, FILE_IGNORE_NEW_LINES));
        $this->assertCount(18, $lines);
        [, , , , $email, $password] = $lines[1];
        $this->assertTrue(Hash::check($password, User::query()->where('email', $email)->sole()->password));
        $this->assertSame('crc-tanger-tetouan-al-hoceima@cdc.test', $email);

        $this->artisan('app:create-unit-users', ['--output' => $path])->assertSuccessful();
        $this->assertSame(17, User::query()->count());
        $this->assertTrue(Hash::check($password, User::query()->where('email', $email)->sole()->password));

        unlink($path);
    }
}
