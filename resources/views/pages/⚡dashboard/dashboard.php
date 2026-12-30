<?php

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
            'accounts' => $player->personalBankAccounts()->orderBy('id')->get(),
        ])->title(__('dashboard.title'));
    }
};
