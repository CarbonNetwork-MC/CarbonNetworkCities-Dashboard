<?php

use App\Models\Company;
use App\Support\Transactions;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Shows the owner and managers an account of their company. */
new class extends Component
{
    use WithPagination;

    #[Locked]
    public string $companyId;

    #[Locked]
    public string $accountId;

    #[Url(except: 'all')]
    public string $direction = 'all';

    public function mount(string $company, string $account): void
    {
        $this->companyId = $company;
        $this->accountId = $account;
    }

    public function updatedDirection(): void
    {
        $this->resetPage();
    }

    /** Checks the role on every request, because someone can be fired while the page is open. */
    public function render()
    {
        $company = Company::query()->managedBy(auth()->user()->accountLink->player)->findOrFail($this->companyId);
        $account = $company->bankAccounts()->findOrFail($this->accountId);

        return $this->view([
            'company' => $company,
            'account' => $account,
            'transactions' => Transactions::of($account, $this->direction),
        ])->title("{$company->name}: {$account->name}");
    }
};
