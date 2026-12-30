<?php

namespace App\Actions\Roles;

use App\Enums\AuditAction;
use App\Enums\DashboardPermission;
use App\Models\Role;
use App\Models\User;
use App\Support\StaffAudit;
use App\Support\StaffAuthority;

class DeleteRole
{
    /** Deletes a role. Users who have it lose its permissions. */
    public function handle(User $actor, Role $role): void
    {
        StaffAuthority::change($actor, DashboardPermission::ManageRoles, function (User $actor) use ($role): void {
            $role = Role::query()->findOrFail($role->uuid);
            StaffAuthority::ensure(StaffAuthority::canChangeRole($actor, $role));
            $before = [
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name')->sort()->values()->all(),
                'users' => $role->users()->count(),
            ];

            $role->delete();
            StaffAudit::record($actor, AuditAction::RoleDeleted, $role, before: $before);
        });
    }
}
