<?php

use App\Support\CitiesLevel;
use App\Support\ProfessionProgress;
use Livewire\Component;

/** Shows the linked player. The `linked` middleware makes sure that there is one. */
new class extends Component
{
    public function render()
    {
        $player = auth()->user()->accountLink->player;

        return $this->view([
            'player' => $player,
            'prefix' => $player->prefixes()->where('selected', true)->value('prefix'),
            'level' => CitiesLevel::of($player),
            // The active profession comes first.
            'progress' => ProfessionProgress::of($player)[0] ?? null,
            'accounts' => $player->personalBankAccounts()->orderBy('id')->get(),
        ])->title(__('dashboard.title'));
    }
};
