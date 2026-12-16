<?php

namespace App\Console\Commands;

use App\Actions\Admin\TransferOwnership;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:make-owner {email : The account to make main admin}')]
#[Description('Make an existing account the main admin (recovery); the current main admin becomes a regular admin')]
class MakeOwner extends Command
{
    public function handle(TransferOwnership $transferOwnership): int
    {
        $user = User::query()->where('email', mb_strtolower(trim($this->argument('email'))))->first();

        if ($user === null) {
            $this->components->error('No account uses that email address. Create it on the storefront first.');

            return self::FAILURE;
        }

        $transferOwnership->transfer($user);

        $this->components->info("{$user->email} is now the main admin. They can manage the other admins at /admin/team.");

        return self::SUCCESS;
    }
}
