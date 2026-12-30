<?php

use App\Enums\DashboardPermission;
use App\Models\CompanyBankAccount;
use App\Models\PersonalBankAccount;
use App\Support\Search;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Personal and company accounts have their own numbers, so they are never in one list. */
new class extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'personal')]
    public string $kind = 'personal';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $isCompany = $this->kind === 'company';
        $query = $isCompany ? CompanyBankAccount::query()->with('company') : PersonalBankAccount::query()->with('player');
        $number = ltrim($this->search, '#');

        return $this->view([
            'isCompany' => $isCompany,
            'accounts' => $query
                ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where(fn (Builder $query) => Search::contains($query, 'name', $this->search))
                    ->when(ctype_digit($number), fn (Builder $query) => $query->orWhere('id', $number))
                    ->when(
                        $isCompany,
                        fn (Builder $query) => $query->orWhereHas(
                            'company', fn (Builder $query) => Search::contains($query, 'name', $this->search)),
                        fn (Builder $query) => $query->orWhereHas(
                            'player', fn (Builder $query) => Search::contains($query, 'username', $this->search)),
                    )))
                ->orderBy('id')
                ->simplePaginate(25),
            'canOpen' => auth()->user()->can(DashboardPermission::OpenAccounts->value),
        ])->title(__('dashboard.accounts.title'));
    }
};
