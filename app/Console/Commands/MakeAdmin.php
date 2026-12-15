<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:make-admin {email : The account to change} {--revoke : Make it a customer again}')]
#[Description('Give an existing account the admin role (access to /admin), or take it away with --revoke')]
class MakeAdmin extends Command
{
    /**
     * The role is deliberately not mass-assignable, so this command is the only way to change it.
     */
    public function handle(): int
    {
        $user = User::query()->where('email', mb_strtolower(trim($this->argument('email'))))->first();

        if ($user === null) {
            $this->components->error('No account uses that email address. Register it on the storefront first.');

            return self::FAILURE;
        }

        $role = $this->option('revoke') ? UserRole::Customer : UserRole::Admin;
        $user->forceFill(['role' => $role])->save();

        $this->components->info($role === UserRole::Admin
            ? "{$user->email} is now an admin and can open /admin after signing in."
            : "{$user->email} is a customer again.");

        return self::SUCCESS;
    }
}
