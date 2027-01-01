<?php

use App\Actions\Companies\ApplyForCompany;
use App\Actions\Companies\FinishApplication;
use App\Actions\Companies\RegisterCompany;
use App\Enums\ApplicationStatus;
use App\Models\CompanyApplication;
use App\Models\CompanyType;
use App\Models\Player;
use App\Models\Plot;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Lets a player apply for a company, follow the application and pay when it is approved. */
new class extends Component
{
    public string $type = '';

    public string $plot = '';

    public string $name = '';

    public string $motivation = '';

    /** The personal account that pays the fee. */
    public string $account = '';

    public function apply(ApplyForCompany $applyForCompany): void
    {
        $this->name = trim($this->name);
        $this->motivation = trim($this->motivation);
        $this->validate([
            'type' => ['required', 'integer'],
            'plot' => ['required', 'integer'],
            'name' => RegisterCompany::NAME_RULES,
            'motivation' => ['required', 'string', 'max:500'],
        ], ['name.regex' => __('dashboard.companies.name_format')], [
            'type' => __('dashboard.types.type'), 'plot' => __('dashboard.applications.plot'),
            'name' => __('dashboard.companies.name'), 'motivation' => __('dashboard.applications.motivation'),
        ]);
        $applyForCompany->handle($this->player(), $this->name, (int) $this->type, (int) $this->plot, $this->motivation);

        Toaster::success(__('dashboard.applications.sent'));
        $this->reset();
    }

    public function withdraw(int $applicationId, FinishApplication $finishApplication): void
    {
        $finishApplication->withdraw($this->player(), $applicationId);
        Toaster::success(__('dashboard.applications.withdrawn'));
    }

    public function pay(int $applicationId, FinishApplication $finishApplication): void
    {
        $company = $finishApplication->pay(
            $this->player(), $applicationId, ctype_digit($this->account) ? (int) $this->account : null,
        );
        Toaster::success(__('dashboard.companies.registered', ['number' => $company->coc_number]));
        $this->redirectRoute('companies.show', $company->id);
    }

    public function render()
    {
        $player = $this->player();
        /** @var CompanyApplication|null $application */
        $application = $player->companyApplications()->with(['type', 'plot'])->latest('id')->first();
        $isOpen = $application?->status->isOpen() ?? false;
        $types = CompanyType::query()->where('is_requestable', true)->orderBy('name')->get();
        $chosen = $types->find((int) $this->type);

        return $this->view([
            // A withdrawn or finished application is no longer interesting. A rejected one shows its reason.
            'application' => $isOpen || $application?->status === ApplicationStatus::Rejected ? $application : null,
            'isOpen' => $isOpen,
            'types' => $types,
            'chosen' => $chosen,
            'plots' => $player->ownedPlots()->with('region.city')->orderBy('code')->get()
                ->filter(fn (Plot $plot): bool => $chosen === null || $chosen->fits($plot)),
            'accounts' => $player->personalBankAccounts()->orderBy('id')->get(),
        ])->title(__('dashboard.applications.apply'));
    }

    private function player(): Player
    {
        return auth()->user()->accountLink->player;
    }
};
