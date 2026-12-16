<?php

namespace App\Actions\Admin\Concerns;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * The team actions only ever change a regular admin: never the main admin (who hands the
 * role over first), never a customer, and never the account doing the change.
 */
trait GuardsAdminAccounts
{
    /**
     * @throws ValidationException
     */
    private function ensureRegularAdmin(User $user): void
    {
        $message = match (true) {
            $user->is(auth()->user()) => 'You can’t change your own account here. Use your account page instead.',
            $user->role === UserRole::Owner => 'The main admin can’t be changed here. Make another admin the main admin first.',
            $user->role !== UserRole::Admin => "{$user->email} is not an admin.",
            default => null,
        };

        if ($message !== null) {
            throw ValidationException::withMessages(['page' => $message]);
        }
    }
}
