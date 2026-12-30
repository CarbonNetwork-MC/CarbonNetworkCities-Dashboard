<?php

use App\Models\Country;
use Livewire\Component;

new class extends Component
{
    public function render()
    {
        return $this->view([
            'countries' => Country::query()->withCount(['players', 'cities'])->orderBy('name')->get(),
        ])->title(__('dashboard.lists.countries.title'));
    }
};
