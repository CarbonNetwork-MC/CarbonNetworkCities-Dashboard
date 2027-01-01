<?php

use App\Support\ProfessionProgress;
use App\Support\ResourceIncome;
use Livewire\Component;

/** Shows the professions of the linked player. The `linked` middleware makes sure that there is one. */
new class extends Component
{
    public function render()
    {
        $player = auth()->user()->accountLink->player;

        return $this->view([
            'professions' => ProfessionProgress::of($player),
            'income' => ResourceIncome::of($player),
        ])->title(__('dashboard.progression.title'));
    }
};
