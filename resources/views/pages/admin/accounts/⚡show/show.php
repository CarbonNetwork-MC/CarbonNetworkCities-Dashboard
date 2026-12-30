<?php

use App\Actions\Bank\CorrectBalance;
use App\Actions\World\ChangeWorld;
use App\Enums\DashboardPermission;
use App\Models\CompanyBankAccount;
use App\Models\PersonalBankAccount;
use App\Support\Transactions;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Masmerise\Toaster\Toaster;

new class extends Component
{
    use WithPagination;

    #[Locked]
    public string $kind;

    #[Locked]
    public string $accountId;

    #[Url(except: 'all')]
    public string $direction = 'all';

    public string $change = 'add';

    public string $amount = '';

    public string $reason = '';

    /** Stays the same until the correction is saved, so a double click cannot store it twice. */
    #[Locked]
    public string $correctionKey = '';

    public function mount(string $kind, string $account): void
    {
        $this->kind = $kind;
        $this->accountId = $account;
        $this->correctionKey = (string) Str::uuid();
    }

    public function updatedDirection(): void
    {
        $this->resetPage();
    }

    public function correct(CorrectBalance $correctBalance): void
    {
        $this->authorize(DashboardPermission::CorrectAccounts->value);
        // Dutch users type a comma.
        $this->amount = str_replace(',', '.', trim($this->amount));
        $this->reason = trim($this->reason);
        $this->validate([
            'change' => ['required', 'in:add,take'],
            'amount' => ['bail', 'required', 'regex:/^\d{1,10}(\.\d{1,2})?$/D', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'max:150', 'regex:'.ChangeWorld::DISPLAY_NAME_PATTERN],
        ], [
            'amount.regex' => __('dashboard.bank.amount_format'),
            'reason.regex' => __('dashboard.bank.reason_format'),
        ], [
            'amount' => __('dashboard.bank.amount'), 'reason' => __('dashboard.bank.reason'),
        ]);

        $correctBalance->handle(
            auth()->user(), $this->account(), $this->change === 'add', $this->amount, $this->reason, $this->correctionKey,
        );
        Toaster::success(__('dashboard.bank.corrected'));
        $this->reset('change', 'amount', 'reason');
        $this->correctionKey = (string) Str::uuid();
        $this->resetPage();
    }

    public function render()
    {
        $account = $this->account();
        $isOpen = ! $account instanceof CompanyBankAccount || $account->company->closed_at === null;

        return $this->view([
            'account' => $account,
            'company' => $account instanceof CompanyBankAccount ? $account->company : null,
            'player' => $account instanceof PersonalBankAccount ? $account->player : null,
            'canCorrect' => $isOpen && auth()->user()->can(DashboardPermission::CorrectAccounts->value),
            'transactions' => Transactions::of($account, $this->direction),
        ])->title("#{$account->id}");
    }

    private function account(): PersonalBankAccount|CompanyBankAccount
    {
        return $this->kind === 'company'
            ? CompanyBankAccount::query()->with('company')->findOrFail($this->accountId)
            : PersonalBankAccount::query()->with('player')->findOrFail($this->accountId);
    }
};
