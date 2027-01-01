<?php

use App\Models\Mine;
use Livewire\Component;

new class extends Component
{
    public function render()
    {
        return $this->view([
            'mines' => Mine::query()->orderBy('name')->get(),
        ])->title(__('dashboard.progression.mines.title'));
    }
};
