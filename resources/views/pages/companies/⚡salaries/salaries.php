<?php

use App\Actions\Salaries\PaySalaries;
use App\Models\Company;
use App\Models\Player;
use App\Support\Money;
use App\Support\SalaryWeek;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Lets the owner and managers pay salaries per week, and shows employees what they earned themselves. */
new class extends Component
{
    /** About a year. Older weeks stay in the database. */
    private const SHOWN_WEEKS = 52;

    #[Locked]
    public string $companyId;

    #[Url]
    public string $week = '';

    public function mount(string $company): void
    {
        $this->companyId = $company;
    }

    /** Pays one person, or everyone without a UUID. The page sends the week, because it can show another week by now. */
    public function pay(PaySalaries $paySalaries, string $week, ?string $playerUuid = null): void
    {
        $count = $paySalaries->handle($this->player(), (int) $this->companyId, $week, $playerUuid);
        Toaster::success(trans_choice('dashboard.salary.paid_people', $count));
    }

    public function render()
    {
        $player = $this->player();
        $company = Company::query()->workedAtBy($player)->findOrFail($this->companyId);
        $isManager = $company->roleOf($player) !== 'employee';
        $weeks = $company->earnings()->distinct()->orderByDesc('week_start')->limit(self::SHOWN_WEEKS)->pluck('week_start');
        // The page opens at the oldest week that still has to be paid.
        $week = $weeks->contains($this->week) ? $this->week : ($company->earnings()->whereNull('company_payout_id')
            ->where('week_start', '<', SalaryWeek::current())->min('week_start') ?? $weeks->first());

        return $this->view([
            'company' => $company,
            'isManager' => $isManager,
            'weeks' => $isManager ? $weeks : collect(),
            'shownWeek' => $isManager ? $week : null,
            'isOver' => $week !== null && SalaryWeek::isOver($week),
            'people' => $isManager && $week !== null ? $this->rows($company, 'player_uuid', ['company_earnings.week_start' => $week]) : collect(),
            'names' => $isManager ? Player::query()->whereIn('uuid', $company->earnings()->select('player_uuid'))->pluck('username', 'uuid') : collect(),
            'own' => $this->rows($company, 'week_start', ['company_earnings.player_uuid' => $player->uuid]),
        ])->title(__('dashboard.salary.title').': '.$company->name);
    }

    private function player(): Player
    {
        return auth()->user()->accountLink->player;
    }

    /**
     * Adds up what was earned for every value of the column.
     *
     * @param  array<string, string>  $where
     * @return Collection<int, array{key: string, salary: string, tip: string, delivery: string, total: string, paidOn: string|null}>
     */
    private function rows(Company $company, string $column, array $where): Collection
    {
        return $company->earnings()->leftJoin('company_payouts', 'company_payouts.id', '=', 'company_earnings.company_payout_id')
            ->where($where)->groupBy("company_earnings.{$column}")
            ->selectRaw("company_earnings.{$column} AS grouped_by, MAX(company_payouts.created_at) AS paid_at, SUM(company_earnings.amount) AS total")
            ->selectRaw("SUM(CASE WHEN company_earnings.kind = 'salary' THEN company_earnings.amount ELSE 0 END) AS salary")
            ->selectRaw("SUM(CASE WHEN company_earnings.kind = 'tip' THEN company_earnings.amount ELSE 0 END) AS tip")
            ->selectRaw("SUM(CASE WHEN company_earnings.kind = 'delivery' THEN company_earnings.amount ELSE 0 END) AS delivery")
            ->orderByDesc('grouped_by')->when($column === 'week_start', fn ($query) => $query->limit(self::SHOWN_WEEKS))->toBase()->get()
            ->map(fn (object $row): array => [
                'key' => $row->grouped_by,
                'salary' => Money::fromSum($row->salary),
                'tip' => Money::fromSum($row->tip),
                'delivery' => Money::fromSum($row->delivery),
                'total' => Money::fromSum($row->total),
                'paidOn' => $row->paid_at === null ? null : CarbonImmutable::parse($row->paid_at)->format('d-m-Y'),
            ]);
    }
};
