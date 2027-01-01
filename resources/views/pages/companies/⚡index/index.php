<?php

use App\Models\Company;
use Livewire\Component;

new class extends Component
{
    public function render()
    {
        $player = auth()->user()->accountLink->player;

        return $this->view([
            'player' => $player,
            'hasApplication' => $player->companyApplications()->open()->exists(),
            'companies' => Company::query()->workedAtBy($player)->with(['employees', 'type', 'holding.employees'])->orderBy('name')->get(),
        ])->title(__('dashboard.companies.title'));
    }
};
