<?php

use App\Models\Language;
use Livewire\Component;

/** Nothing can be changed here, because a new language needs texts in the plugins. */
new class extends Component
{
    public function render()
    {
        return $this->view([
            'languages' => Language::query()->withCount('players')->orderBy('name')->get(),
        ])->title(__('dashboard.lists.languages.title'));
    }
};
