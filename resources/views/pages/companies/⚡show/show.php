<?php

use App\Models\Company;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Shows players a company they own or work at. Only the owner and managers see its people and money. */
new class extends Component
{
    #[Locked]
    public string $companyId;

    public function mount(string $company): void
    {
        $this->companyId = $company;
    }

    /** Checks the role on every request, because someone can be fired while the page is open. */
    public function render()
    {
        $player = auth()->user()->accountLink->player;
        $company = Company::query()->workedAtBy($player)->with(['owner', 'employees'])->findOrFail($this->companyId);
        $role = $company->roleOf($player);
        $isManager = $role !== 'employee';

        return $this->view([
            'company' => $company,
            'role' => $role,
            'isManager' => $isManager,
            'accounts' => $isManager ? $company->bankAccounts()->orderBy('id')->get() : collect(),
            'consoles' => $isManager ? $company->pinConsoles()->with(['plot', 'companyBankAccount'])->orderBy('id')->get() : collect(),
        ])->title($company->name);
    }
};
