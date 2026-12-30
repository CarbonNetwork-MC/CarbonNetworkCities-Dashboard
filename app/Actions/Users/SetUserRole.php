<?php

namespace App\Actions\Users;

use App\Enums\AuditAction;
use App\Enums\DashboardPermission;
use App\Models\Role;
use App\Models\User;
use App\Support\StaffAudit;
use App\Support\StaffAuthority;

class SetUserRole
{
    /** Gives a role to a user, or takes it. Nothing happens when that is already so. */
    public function handle(User $actor, User $user, Role $role, bool $assigned): void
    {
        StaffAuthority::change($actor, DashboardPermission::ManageRoles, function (User $actor) use ($user, $role, $assigned): void {
            $user = User::query()->findOrFail($user->uuid);
            $role = Role::query()->findOrFail($role->uuid);
            StaffAuthority::ensure(
                StaffAuthority::canChangeUser($actor, $user) && StaffAuthority::canAssignRole($actor, $role),
            );
            if ($user->hasRole($role) === $assigned) {
                return;
            }

            if ($assigned) {
                $user->assignRole($role);
                StaffAudit::record($actor, AuditAction::UserRoleAdded, $user, after: ['role' => $role->name]);
            } else {
                $user->removeRole($role);
                StaffAudit::record($actor, AuditAction::UserRoleRemoved, $user, before: ['role' => $role->name]);
            }
        });
    }
}
