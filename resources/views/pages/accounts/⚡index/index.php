<?php

use Livewire\Component;

new class extends Component
{
    public function render()
    {
        return $this->view([
            'accounts' => auth()->user()->accountLink->player->personalBankAccounts()->orderBy('id')->get(),
        ])->title(__('dashboard.accounts.menu'));
    }
};
