<?php

use App\Models\Role;
use Livewire\Component;

new class extends Component
{
    public function render()
    {
        return $this->view([
            'roles' => Role::query()->withCount(['permissions', 'users'])->orderBy('name')->get(),
        ])->title(__('dashboard.roles.title'));
    }
};
