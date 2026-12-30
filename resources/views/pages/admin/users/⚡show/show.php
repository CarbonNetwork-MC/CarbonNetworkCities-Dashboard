<?php

use App\Actions\Users\DeleteUser;
use App\Actions\Users\RemoveUserPermission;
use App\Actions\Users\SendResetLink;
use App\Actions\Users\SetUserRole;
use App\Actions\Users\UnlinkUser;
use App\Enums\DashboardPermission;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\StaffAuthority;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Shows one user. The actions check again what the staff member may change. */
new class extends Component
{
    #[Locked]
    public string $userId;

    public string $newRole = '';

    public function mount(string $user): void
    {
        $this->userId = $user;
    }

    public function sendResetLink(SendResetLink $sendResetLink): void
    {
        if ($sendResetLink->handle(auth()->user(), $this->user())) {
            Toaster::success(__('dashboard.users.reset_link_sent'));
        } else {
            Toaster::error(__('dashboard.users.reset_link_wait'));
        }
    }

    public function unlink(UnlinkUser $unlinkUser): void
    {
        $unlinkUser->handle(auth()->user(), $this->user());

        Toaster::success(__('dashboard.users.unlinked'));
    }

    public function delete(DeleteUser $deleteUser): void
    {
        $deleteUser->handle(auth()->user(), $this->user());

        Toaster::success(__('dashboard.users.deleted'));
        $this->redirectRoute('admin.users.index');
    }

    public function addRole(SetUserRole $setUserRole): void
    {
        $this->validate(['newRole' => ['required', 'uuid']], attributes: ['newRole' => __('dashboard.users.role')]);
        $setUserRole->handle(auth()->user(), $this->user(), Role::query()->findOrFail($this->newRole), true);

        $this->reset('newRole');
        Toaster::success(__('dashboard.users.role_added'));
    }

    public function removeRole(string $roleId, SetUserRole $setUserRole): void
    {
        $setUserRole->handle(auth()->user(), $this->user(), Role::query()->findOrFail($roleId), false);

        Toaster::success(__('dashboard.users.role_removed'));
    }

    public function removePermission(string $permissionId, RemoveUserPermission $removeUserPermission): void
    {
        $removeUserPermission->handle(auth()->user(), $this->user(), Permission::query()->findOrFail($permissionId));

        Toaster::success(__('dashboard.users.permission_removed'));
    }

    public function render()
    {
        $actor = auth()->user();
        $user = $this->user();
        $canChange = StaffAuthority::canChangeUser($actor, $user);
        $canManageRoles = $canChange && StaffAuthority::has($actor, DashboardPermission::ManageRoles->value);

        return $this->view([
            'user' => $user,
            'player' => $user->accountLink?->player,
            'isSelf' => $actor->is($user),
            'canChange' => $canChange,
            'canManageUser' => $canChange && StaffAuthority::has($actor, DashboardPermission::ManageUsers->value),
            'canManageRoles' => $canManageRoles,
            'roles' => $user->roles->sortBy('name')->map(fn (Role $role): array => [
                'id' => $role->uuid,
                'name' => $role->name,
                'removable' => $canManageRoles && StaffAuthority::canAssignRole($actor, $role),
            ]),
            'newRoles' => $canManageRoles
                ? Role::query()->with('permissions')->whereNotIn('uuid', $user->roles->modelKeys())->orderBy('name')->get()
                    ->filter(fn (Role $role): bool => StaffAuthority::canAssignRole($actor, $role))
                : collect(),
            'isSuperadmin' => StaffAuthority::isSuperadmin($user),
            'permissions' => $user->getAllPermissions()->pluck('name')->sort(),
            'directPermissions' => $user->permissions->sortBy('name')->map(fn (Permission $permission): array => [
                'id' => $permission->uuid,
                'name' => $permission->name,
                'removable' => $canManageRoles && StaffAuthority::canChangePermission($actor, $user, $permission),
            ]),
        ])->title($user->name);
    }

    private function user(): User
    {
        return User::query()->findOrFail($this->userId);
    }
};
