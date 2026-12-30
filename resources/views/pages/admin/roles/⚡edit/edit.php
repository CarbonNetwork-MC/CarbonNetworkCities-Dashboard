<?php

use App\Actions\Roles\DeleteRole;
use App\Actions\Roles\SaveRole;
use App\Enums\DashboardPermission;
use App\Enums\DashboardRole;
use App\Models\Permission;
use App\Models\Role;
use App\Support\StaffAuthority;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Creates a role, or changes one. The actions check again what the staff member may change. */
new class extends Component
{
    /** Is null for a new role. */
    #[Locked]
    public ?string $roleId = null;

    public string $name = '';

    /** @var list<string> */
    public array $permissions = [];

    public function mount(?string $role = null): void
    {
        $this->roleId = $role;
        if ($role !== null) {
            $this->name = $this->role()->name;
            $this->permissions = $this->role()->permissions->pluck('name')->all();
        }
    }

    public function save(SaveRole $saveRole): void
    {
        $this->name = trim($this->name);
        $this->validate([
            'name' => ['required', 'string', 'max:50'],
            'permissions' => ['array'],
            'permissions.*' => ['string'],
        ]);
        $saveRole->handle(auth()->user(), $this->role(), $this->name, array_values($this->permissions));

        Toaster::success(__('dashboard.roles.saved'));
        $this->redirectRoute('admin.roles.index');
    }

    public function delete(DeleteRole $deleteRole): void
    {
        $role = $this->role();
        abort_if($role === null, 404);
        $deleteRole->handle(auth()->user(), $role);

        Toaster::success(__('dashboard.roles.deleted'));
        $this->redirectRoute('admin.roles.index');
    }

    public function render()
    {
        $actor = auth()->user();
        $role = $this->role();
        $canChange = $role === null || StaffAuthority::canChangeRole($actor, $role);
        $existing = Permission::query()->where('guard_name', 'web')->pluck('name');

        return $this->view([
            'role' => $role,
            'userCount' => $role?->users()->count() ?? 0,
            'canChange' => $canChange,
            'isSuperadmin' => $role?->name === DashboardRole::Superadmin->value,
            // A permission is missing until RolesAndPermissionsSeeder has run.
            'options' => collect(DashboardPermission::cases())
                ->filter(fn (DashboardPermission $permission): bool => $existing->contains($permission->value))
                ->map(fn (DashboardPermission $permission): array => [
                    'name' => $permission->value,
                    'allowed' => $canChange && StaffAuthority::has($actor, $permission->value),
                ]),
        ])->title($role->name ?? __('dashboard.roles.create'));
    }

    private function role(): ?Role
    {
        return $this->roleId === null ? null : Role::query()->findOrFail($this->roleId);
    }
};
