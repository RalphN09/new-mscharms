<?php

namespace App\Actions\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Hand the main-admin role to another account; the current main admin stays an admin.
 * There is only ever one main admin.
 */
class TransferOwnership
{
    /**
     * From /admin/team: the main admin picks one of the admins.
     *
     * @throws ValidationException when the account is not a regular admin
     */
    public function handle(User $newOwner): void
    {
        Gate::authorize('manage-admins');

        if ($newOwner->role !== UserRole::Admin) {
            throw ValidationException::withMessages(['page' => 'Only an admin can become the main admin. Make them an admin first.']);
        }

        $this->transfer($newOwner);
    }

    /**
     * Without the Gate: used by `php artisan app:make-owner`, which runs from the terminal
     * to recover access, and accepts any account.
     */
    public function transfer(User $newOwner): void
    {
        DB::transaction(function () use ($newOwner): void {
            User::query()->whereIn('role', [UserRole::Owner, UserRole::Admin])->lockForUpdate()->get();

            User::query()
                ->where('role', UserRole::Owner)
                ->whereKeyNot($newOwner->getKey())
                ->get()
                ->each(fn (User $owner): bool => $owner->forceFill(['role' => UserRole::Admin])->save());

            $newOwner->forceFill(['role' => UserRole::Owner])->save();
        });
    }
}
