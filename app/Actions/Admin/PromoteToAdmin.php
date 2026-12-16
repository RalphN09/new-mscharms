<?php

namespace App\Actions\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Make an existing customer account an admin. Main admin only.
 */
class PromoteToAdmin
{
    /**
     * @throws ValidationException when there is no such account or it is already an admin
     */
    public function handle(string $email): User
    {
        Gate::authorize('manage-admins');

        $user = User::query()->where('email', mb_strtolower(trim($email)))->first();

        if ($user === null) {
            throw ValidationException::withMessages(['email' => 'No account uses this email. Ask them to create an account on the shop first.']);
        }

        if ($user->isAdmin()) {
            throw ValidationException::withMessages(['email' => "{$user->email} is already an admin."]);
        }

        $user->forceFill(['role' => UserRole::Admin])->save();

        return $user;
    }
}
