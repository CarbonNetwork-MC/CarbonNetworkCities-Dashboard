<?php

use App\Enums\BankTransactionType;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Shows players one of their own bank accounts. Only Cities changes it. */
new class extends Component
{
    use WithPagination;

    private const DIRECTIONS = ['all', 'incoming', 'outgoing'];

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
        if (! in_array($this->direction, self::DIRECTIONS, true)) {
            $this->direction = 'all';
        }

        return $this->view([
            'account' => $account,
            'transactions' => $account->transactions()
                ->when($this->direction === 'incoming', fn (Builder $query) => $query->whereNotIn('type', BankTransactionType::outgoing()))
                ->when($this->direction === 'outgoing', fn (Builder $query) => $query->whereIn('type', BankTransactionType::outgoing()))
                ->orderByDesc('id')
                ->simplePaginate(25),
            'directions' => self::DIRECTIONS,
        ])->title($account->displayName());
    }
};
