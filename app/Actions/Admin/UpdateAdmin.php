<?php

namespace App\Actions\Admin;

use App\Actions\Admin\Concerns\GuardsAdminAccounts;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Change another admin's name or email. Main admin only.
 */
class UpdateAdmin
{
    use GuardsAdminAccounts;

    /**
     * @throws ValidationException
     */
    public function handle(User $admin, string $name, string $email): User
    {
        Gate::authorize('manage-admins');
        $this->ensureRegularAdmin($admin);

        $admin->fill(['name' => $name, 'email' => mb_strtolower(trim($email))])->save();

        return $admin;
    }
}
