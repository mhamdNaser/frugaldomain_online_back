<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** The only way to grant admin: run on the server. No web endpoint can change roles. */
class MakeAdmin extends Command
{
    protected $signature = 'app:make-admin {email : Email of an existing, registered user}';

    protected $description = 'Give an existing user the admin (super admin) role';

    public function handle(): int
    {
        $user = User::firstWhere('email', mb_strtolower((string) $this->argument('email')));
        if (! $user) {
            $this->error('No user with that email. Register the account on the website first.');

            return self::FAILURE;
        }

        $user->forceFill(['role' => 'admin'])->save();
        $this->info("{$user->email} is now an admin.");

        return self::SUCCESS;
    }
}
