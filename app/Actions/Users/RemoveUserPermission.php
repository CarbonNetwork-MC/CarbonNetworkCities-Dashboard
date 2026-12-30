<?php

namespace App\Actions\Users;

use App\Enums\AuditAction;
use App\Enums\DashboardPermission;
use App\Models\Permission;
use App\Models\User;
use App\Support\StaffAudit;
use App\Support\StaffAuthority;

class RemoveUserPermission
{
    /** Takes a permission that the user got directly. The Dashboard only gives permissions with a role. */
    public function handle(User $actor, User $user, Permission $permission): void
    {
        StaffAuthority::change($actor, DashboardPermission::ManageRoles, function (User $actor) use ($user, $permission): void {
            $user = User::query()->findOrFail($user->uuid);
            StaffAuthority::ensure(StaffAuthority::canChangePermission($actor, $user, $permission));
            if (! $user->permissions->contains($permission)) {
                return;
            }

            $user->revokePermissionTo($permission);
            StaffAudit::record(
                $actor, AuditAction::UserPermissionRemoved, $user, before: ['permission' => $permission->name],
            );
        });
    }
}
