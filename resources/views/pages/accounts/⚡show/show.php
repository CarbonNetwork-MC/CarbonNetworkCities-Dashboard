<?php

use App\Support\Transactions;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Shows players one of their own bank accounts. Only Cities changes it. */
new class extends Component
{
    use WithPagination;

    #[Locked]
    public string $accountId;

    #[Url(except: 'all')]
    public string $direction = 'all';

    public function mount(string $account): void
    {
        $this->accountId = $account;
    }

    public function updatedDirection(): void
    {
        $this->resetPage();
    }

    /** Checks the owner on every request. An account of someone else gives the same 404 as one that does not exist. */
    public function render()
    {
        $account = auth()->user()->accountLink->player->personalBankAccounts()->findOrFail($this->accountId);

        return $this->view([
            'account' => $account,
            'transactions' => Transactions::of($account, $this->direction),
        ])->title($account->displayName());
    }
};
