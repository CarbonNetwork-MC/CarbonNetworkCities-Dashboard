<?php

use App\Models\ItemCategory;
use Livewire\Component;

new class extends Component
{
    public function render()
    {
        return $this->view([
            'categories' => ItemCategory::query()->withCount('items')->orderBy('id')->get(),
        ])->title(__('dashboard.items.categories.title'));
    }
};
