<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class EnsureAdminUserCommand extends Command
{
    protected $signature = 'ecohorizon:ensure-admin
                            {--name= : Override administrator display name}
                            {--email= : Override administrator email address}
                            {--password= : Override administrator password (min 8 characters)}';

    protected $description = 'Create the initial active Administrator account safely from options or INITIAL_ADMIN_* env variables.';

    public function handle(): int
    {
        $email = trim((string) ($this->option('email') ?: env('INITIAL_ADMIN_EMAIL', '')));
        $password = (string) ($this->option('password') ?: env('INITIAL_ADMIN_PASSWORD', ''));
        $name = trim((string) ($this->option('name') ?: env('INITIAL_ADMIN_NAME', 'EcoHorizon Administrator')));

        if ($email === '' || $password === '') {
            $this->warn('Skipped admin bootstrap: INITIAL_ADMIN_EMAIL or INITIAL_ADMIN_PASSWORD is empty.');
            return self::SUCCESS;
        }

        if (strlen($password) < 8) {
            $this->error('INITIAL_ADMIN_PASSWORD must be at least 8 characters long.');
            return self::FAILURE;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name !== '' ? $name : 'EcoHorizon Administrator',
                'password' => Hash::make($password),
                'role' => 'admin',
                'company_name' => 'EcoHorizon Global HQ',
                'status' => 'active',
            ]
        );

        $this->info("Administrator account ensured cleanly: {$user->email}");

        return self::SUCCESS;
    }
}
