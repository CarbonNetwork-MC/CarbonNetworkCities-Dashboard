<?php

use App\Models\ItemGroup;
use Livewire\Component;

new class extends Component
{
    public function render()
    {
        return $this->view([
            'groups' => ItemGroup::query()->withCount('items')->orderBy('name')->get(),
        ])->title(__('dashboard.shop.groups'));
    }
};
