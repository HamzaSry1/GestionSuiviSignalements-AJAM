<?php

namespace App\Console\Commands;

use App\Enums\OrganizationUnitType;
use App\Models\OrganizationUnit;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Creates one account per regional court and chamber and writes their
 * credentials to a CSV file. Passwords are random and only ever shown in
 * that file, so they never end up in the code or the repository.
 */
class CreateUnitUsers extends Command
{
    protected $signature = 'app:create-unit-users
                            {--output= : CSV file to write the credentials to}
                            {--domain=cdc.test : Email domain of the accounts}
                            {--reset : Give existing accounts a new password}';

    protected $description = 'Create one user per regional court and chamber and export their credentials to CSV';

    public function handle(): int
    {
        $units = OrganizationUnit::query()->ordered()->get();
        if ($units->isEmpty()) {
            $this->error('No unit found: run php artisan db:seed --class=OrganizationUnitSeeder first.');

            return self::FAILURE;
        }

        $output = $this->option('output') ?: storage_path('app/private/identifiants-utilisateurs.csv');
        $rows = [];

        foreach ($units as $unit) {
            $email = $unit->code.'@'.$this->option('domain');
            $user = User::query()->where('email', $email)->first();
            $password = null;

            if ($user === null || $this->option('reset')) {
                $password = $this->randomPassword();
                $user ??= new User(['email' => $email]);
                $user->fill([
                    'name' => $this->accountName($unit),
                    'password' => $password,
                    'organization_unit_id' => $unit->id,
                ]);
                $user->email_verified_at ??= now();
                $user->save();
            }

            $rows[] = [
                $unit->type === OrganizationUnitType::RegionalCourt ? 'Cour régionale des comptes' : 'Chambre',
                $unit->name_fr,
                $unit->name_ar,
                $user->name,
                $email,
                $password ?? '(inchangé)',
            ];
        }

        $this->writeCsv($output, $rows);
        $this->table(['Type', 'Entité', 'الجهة', 'Nom', 'E-mail', 'Mot de passe'], $rows);
        $this->info("Credentials written to {$output}");

        return self::SUCCESS;
    }

    private function accountName(OrganizationUnit $unit): string
    {
        return $unit->type === OrganizationUnitType::RegionalCourt ? 'CRC '.$unit->name_fr : $unit->name_fr;
    }

    /**
     * 14 characters with upper and lower case letters and digits, without
     * look-alike characters (0/O, 1/l/I) so it can be typed from a printout.
     */
    private function randomPassword(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';

        do {
            $password = '';
            for ($i = 0; $i < 14; $i++) {
                $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (! preg_match('/[A-Z]/', $password) || ! preg_match('/[a-z]/', $password) || ! preg_match('/\d/', $password));

        return $password;
    }

    /**
     * UTF-8 with a byte order mark and ";" separators, so Excel opens the
     * accents and the Arabic names correctly.
     *
     * @param  list<list<string>>  $rows
     */
    private function writeCsv(string $path, array $rows): void
    {
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $handle = fopen($path, 'w');
        fwrite($handle, "\u{FEFF}");
        fputcsv($handle, ['Type', 'Entité', 'الجهة', 'Nom', 'E-mail', 'Mot de passe'], ';', escape: '');
        foreach ($rows as $row) {
            fputcsv($handle, $row, ';', escape: '');
        }
        fclose($handle);
    }
}
