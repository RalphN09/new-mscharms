<?php

namespace App\Actions\Admin;

use App\Actions\Admin\Concerns\GuardsAdminAccounts;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Delete another admin's account. Their orders stay (unlinked by the foreign key);
 * their personal promotion codes go with the account. Main admin only.
 */
class DeleteAdmin
{
    use GuardsAdminAccounts;

    /**
     * @throws ValidationException
     */
    public function handle(User $admin): void
    {
        Gate::authorize('manage-admins');
        $this->ensureRegularAdmin($admin);

        $admin->delete();
    }
}
