<?php

namespace App\Support;

use App\Enums\DashboardPermission;
use App\Enums\DashboardRole;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Decides which users and roles a staff member may change. Nobody can give, take or change more than they may do
 * themselves, and only a Superadmin decides about Superadmins.
 */
class StaffAuthority
{
    /**
     * Runs a change of users or roles. Only one runs at a time, and the rights are read again first, so two changes
     * together cannot do more than each of them alone. A Superadmin cannot change themselves, so one always remains.
     *
     * @template T
     *
     * @param  Closure(User): T  $change  gets the actor with their current rights
     * @return T
     *
     * @throws AuthorizationException when the actor does not have the permission
     */
    public static function change(User $actor, DashboardPermission $permission, Closure $change): mixed
    {
        $result = DB::transaction(function () use ($actor, $permission, $change): mixed {
            Role::query()->where('name', DashboardRole::Superadmin->value)->lockForUpdate()->first();
            $actor = User::query()->findOrFail($actor->uuid);
            self::ensure(self::has($actor, $permission->value));

            return $change($actor);
        });
        // Another request can store the old permissions in the cache until the change is committed.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $result;
    }

    /** @throws AuthorizationException when it is not allowed */
    public static function ensure(bool $allowed): void
    {
        throw_unless($allowed, AuthorizationException::class);
    }

    public static function isSuperadmin(User $user): bool
    {
        return $user->hasRole(DashboardRole::Superadmin);
    }

    public static function has(User $user, string $permission): bool
    {
        return self::isSuperadmin($user) || $user->getAllPermissions()->contains('name', $permission);
    }

    public static function canChangeUser(User $actor, User $user): bool
    {
        if ($actor->is($user)) {
            return false;
        }

        return self::isSuperadmin($actor)
            || (! self::isSuperadmin($user) && self::covers($actor, $user->getAllPermissions()));
    }

    /** Whether the actor may give the role to someone or take it. */
    public static function canAssignRole(User $actor, Role $role): bool
    {
        return self::isSuperadmin($actor)
            || ($role->name !== DashboardRole::Superadmin->value
                && self::covers($actor, $role->permissions));
    }

    /** Whether the actor may change what the role is. The role Superadmin is fixed. */
    public static function canChangeRole(User $actor, Role $role): bool
    {
        return $role->name !== DashboardRole::Superadmin->value
            && (self::isSuperadmin($actor) || (! $actor->hasRole($role) && self::canAssignRole($actor, $role)));
    }

    public static function canChangePermission(User $actor, User $user, Permission $permission): bool
    {
        return self::canChangeUser($actor, $user) && self::has($actor, $permission->name);
    }

    /** @param  Collection<int, *>  $permissions */
    private static function covers(User $actor, Collection $permissions): bool
    {
        return $permissions->pluck('name')->diff($actor->getAllPermissions()->pluck('name'))->isEmpty();
    }
}
