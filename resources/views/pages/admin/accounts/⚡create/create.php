<?php

use App\Actions\Bank\OpenBankAccount;
use App\Enums\BankAccountType;
use App\Enums\DashboardPermission;
use App\Models\Company;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

new class extends Component
{
    public string $kind = 'personal';

    public string $playerName = '';

    public string $type = 'checking';

    public string $company = '';

    public string $name = '';

    public function save(OpenBankAccount $openBankAccount): void
    {
        $this->authorize(DashboardPermission::OpenAccounts->value);
        $this->playerName = trim($this->playerName);
        $this->name = trim($this->name);
        $isCompany = $this->kind === 'company';
        $this->validate([
            'kind' => ['required', 'in:personal,company'],
            'name' => [
                $isCompany ? 'required' : 'nullable', 'string', 'max:'.OpenBankAccount::MAX_NAME_LENGTH,
                'regex:'.OpenBankAccount::NAME_PATTERN,
            ],
            ...($isCompany ? ['company' => ['required', 'integer', Rule::exists('companies', 'id')]] : [
                'playerName' => ['required', 'string', 'max:16'],
                'type' => ['required', Rule::enum(BankAccountType::class)],
            ]),
        ], ['name.regex' => __('dashboard.bank.name_format')], [
            'name' => __('dashboard.bank.name'), 'company' => __('dashboard.bank.company'),
            'playerName' => __('dashboard.bank.player'), 'type' => __('dashboard.bank.type'),
        ]);

        $account = $isCompany
            ? $openBankAccount->forCompany(auth()->user(), (int) $this->company, $this->name)
            : $openBankAccount->forPlayer(
                auth()->user(), $this->playerName, BankAccountType::from($this->type), $this->name === '' ? null : $this->name,
            );
        Toaster::success(__('dashboard.bank.opened', ['number' => $account->id]));
        $this->redirectRoute('admin.accounts.show', [$this->kind, $account->id]);
    }

    public function render()
    {
        return $this->view([
            'types' => BankAccountType::cases(),
            'companies' => Company::query()->whereNull('closed_at')->orderBy('name')->get(['id', 'name', 'coc_number']),
        ])->title(__('dashboard.bank.open'));
    }
};
