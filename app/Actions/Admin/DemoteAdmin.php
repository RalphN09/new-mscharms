<?php

namespace App\Actions\Admin;

use App\Actions\Admin\Concerns\GuardsAdminAccounts;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Take admin rights away: the account becomes a customer again. Main admin only.
 */
class DemoteAdmin
{
    use GuardsAdminAccounts;

    /**
     * @throws ValidationException
     */
    public function handle(User $admin): void
    {
        Gate::authorize('manage-admins');
        $this->ensureRegularAdmin($admin);

        $admin->forceFill(['role' => UserRole::Customer])->save();
    }
}
