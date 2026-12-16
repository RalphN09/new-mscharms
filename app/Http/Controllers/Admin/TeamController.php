<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\DeleteAdmin;
use App\Actions\Admin\DemoteAdmin;
use App\Actions\Admin\PromoteToAdmin;
use App\Actions\Admin\TransferOwnership;
use App\Actions\Admin\UpdateAdmin;
use App\Enums\UserRole;
use App\Http\Requests\Admin\PromoteAdminRequest;
use App\Http\Requests\Admin\TeamMemberRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The people who can open /admin. Every admin can see the list; only the main admin
 * (Gate "manage-admins", checked again by each action) can change it.
 */
class TeamController extends AdminController
{
    public function index(): View
    {
        return view('admin.team.index', [
            'members' => User::query()
                ->whereIn('role', [UserRole::Owner, UserRole::Admin])
                ->orderByRaw('case when role = ? then 0 else 1 end', [UserRole::Owner->value])
                ->orderBy('created_at')
                ->get(),
        ]);
    }

    public function store(PromoteAdminRequest $request, PromoteToAdmin $promoteToAdmin): RedirectResponse
    {
        $user = $promoteToAdmin->handle($request->validated('email'));

        return to_route('admin.team.index')->with('status', "{$user->name} is now an admin. They can open the admin after signing in.");
    }

    public function update(TeamMemberRequest $request, User $user, UpdateAdmin $updateAdmin): RedirectResponse
    {
        $updateAdmin->handle($user, $request->validated('name'), $request->validated('email'));

        return to_route('admin.team.index')->with('status', "{$user->name}’s details were saved.");
    }

    public function demote(User $user, DemoteAdmin $demoteAdmin): RedirectResponse
    {
        $demoteAdmin->handle($user);

        return to_route('admin.team.index')->with('status', "{$user->name} is no longer an admin. Their account stays as a customer account.");
    }

    public function destroy(User $user, DeleteAdmin $deleteAdmin): RedirectResponse
    {
        $deleteAdmin->handle($user);

        return to_route('admin.team.index')->with('status', "{$user->name}’s account was deleted. Their orders are kept.");
    }

    public function transfer(User $user, TransferOwnership $transferOwnership): RedirectResponse
    {
        $transferOwnership->handle($user);

        return to_route('admin.team.index')->with('status', "{$user->name} is now the main admin. You are still an admin.");
    }
}
