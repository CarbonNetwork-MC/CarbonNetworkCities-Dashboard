<?php

namespace App\Actions\Roles;

use App\Enums\AuditAction;
use App\Enums\DashboardPermission;
use App\Enums\DashboardRole;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\StaffAudit;
use App\Support\StaffAuthority;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaveRole
{
    /**
     * Creates a role, or changes its name and permissions.
     *
     * @param  Role|null  $role  null for a new role
     * @param  list<string>  $permissions  the names of all permissions the role must have
     *
     * @throws ValidationException when the name is in use
     */
    public function handle(User $actor, ?Role $role, string $name, array $permissions): Role
    {
        return StaffAuthority::change($actor, DashboardPermission::ManageRoles, function (User $actor) use ($role, $name, $permissions): Role {
            $role = $role === null ? new Role(['guard_name' => 'web']) : Role::query()->findOrFail($role->uuid);
            StaffAuthority::ensure(! $role->exists || StaffAuthority::canChangeRole($actor, $role));
            $this->checkName($role, $name);

            // Permissions that the Dashboard does not know are not on the page, so they stay.
            $current = $role->exists ? $role->permissions->pluck('name')->all() : [];
            $known = array_column(DashboardPermission::cases(), 'value');
            $new = [...array_diff($current, $known), ...array_intersect($known, $permissions)];
            foreach (array_diff($new, $current) as $permission) {
                StaffAuthority::ensure(StaffAuthority::has($actor, $permission));
            }

            $before = ['name' => $role->name, 'permissions' => $this->sorted($current)];
            $after = ['name' => $name, 'permissions' => $this->sorted($new)];
            if ($before === $after) {
                return $role;
            }

            $created = ! $role->exists;
            $role->name = $name;
            $role->save();
            $role->syncPermissions(Permission::query()->where('guard_name', 'web')->whereIn('name', $new)->get());
            if ($created) {
                StaffAudit::record($actor, AuditAction::RoleCreated, $role, after: $after);
            } else {
                $changed = array_filter(['name', 'permissions'], fn (string $key): bool => $before[$key] !== $after[$key]);
                $keys = array_flip($changed);
                StaffAudit::record(
                    $actor, AuditAction::RoleChanged, $role,
                    before: array_intersect_key($before, $keys), after: array_intersect_key($after, $keys),
                );
            }

            return $role;
        });
    }

    /** @throws ValidationException when another role has the name */
    private function checkName(Role $role, string $name): void
    {
        $taken = Role::query()
            ->whereRaw('LOWER(name) = ?', [Str::lower($name)])
            ->when($role->exists, fn ($query) => $query->whereKeyNot($role->uuid))
            ->exists();
        if ($taken || Str::lower($name) === Str::lower(DashboardRole::Superadmin->value)) {
            throw ValidationException::withMessages(['name' => __('dashboard.roles.name_taken')]);
        }
    }

    /**
     * @param  array<int, string>  $permissions
     * @return list<string>
     */
    private function sorted(array $permissions): array
    {
        sort($permissions);

        return $permissions;
    }
}
