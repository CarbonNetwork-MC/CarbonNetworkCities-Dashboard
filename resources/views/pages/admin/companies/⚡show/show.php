<?php

use App\Actions\Companies\ChangeEmployees;
use App\Actions\Companies\CloseCompany;
use App\Actions\Companies\SendCompanyMessage;
use App\Actions\Companies\SetCompanyOwner;
use App\Actions\Companies\SetCompanyType;
use App\Enums\CompanyRole;
use App\Enums\DashboardPermission;
use App\Models\Company;
use App\Models\CompanyType;
use App\Models\Country;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

new class extends Component
{
    #[Locked]
    public int $companyId;

    public string $ownerName = '';

    public string $employeeName = '';

    public string $role = 'employee';

    public string $message = '';

    public string $type = '';

    public string $country = '';

    public function mount(int $company): void
    {
        $this->companyId = $company;
        $current = Company::query()->findOrFail($company);
        $this->type = (string) $current->company_type_id;
        $this->country = (string) $current->country_id;
    }

    public function setOwner(SetCompanyOwner $setCompanyOwner): void
    {
        $this->authorize(DashboardPermission::ManageCompanies->value);
        $this->ownerName = trim($this->ownerName);
        $this->validate(
            ['ownerName' => ['required', 'string', 'max:16']],
            attributes: ['ownerName' => __('dashboard.companies.owner_name')],
        );
        $this->tell($setCompanyOwner->handle(auth()->user(), $this->companyId, $this->ownerName));
        $this->reset('ownerName');
    }

    public function hire(ChangeEmployees $changeEmployees): void
    {
        $this->authorize(DashboardPermission::ManageEmployees->value);
        $this->employeeName = trim($this->employeeName);
        $this->validate([
            'employeeName' => ['required', 'string', 'max:16'],
            'role' => ['required', Rule::enum(CompanyRole::class)],
        ], attributes: [
            'employeeName' => __('dashboard.companies.employee_name'), 'role' => __('dashboard.companies.role'),
        ]);
        $changeEmployees->hire(auth()->user(), $this->companyId, $this->employeeName, CompanyRole::from($this->role));
        $this->tell(true);
        $this->reset('employeeName', 'role');
    }

    public function setRole(string $playerUuid, CompanyRole $role, ChangeEmployees $changeEmployees): void
    {
        $this->authorize(DashboardPermission::ManageEmployees->value);
        $this->tell($changeEmployees->setRole(auth()->user(), $this->companyId, $playerUuid, $role));
    }

    public function fire(string $playerUuid, ChangeEmployees $changeEmployees): void
    {
        $this->authorize(DashboardPermission::ManageEmployees->value);
        $this->tell($changeEmployees->fire(auth()->user(), $this->companyId, $playerUuid));
    }

    public function close(CloseCompany $closeCompany): void
    {
        $this->authorize(DashboardPermission::ManageCompanies->value);
        $closeCompany->handle(auth()->user(), $this->companyId);
        Toaster::success(__('dashboard.companies.closed'));
    }

    public function setType(SetCompanyType $setCompanyType): void
    {
        $this->authorize(DashboardPermission::ManageCompanies->value);
        $this->validate([
            'type' => ['required', 'integer', 'exists:company_types,id'],
            'country' => ['required', 'integer', 'exists:countries,id'],
        ], attributes: ['type' => __('dashboard.types.type'), 'country' => __('dashboard.world.country')]);
        $this->tell($setCompanyType->handle(auth()->user(), $this->companyId, (int) $this->type, (int) $this->country));
    }

    public function sendMessage(SendCompanyMessage $sendCompanyMessage): void
    {
        $this->authorize(DashboardPermission::MessageCompanies->value);
        $this->message = trim($this->message);
        $this->validate(
            ['message' => ['required', 'string', 'max:500']],
            attributes: ['message' => __('dashboard.notifications.message')],
        );
        $sendCompanyMessage->handle(auth()->user(), $this->companyId, $this->message);
        Toaster::success(__('dashboard.notifications.sent'));
        $this->reset('message');
    }

    public function render()
    {
        $user = auth()->user();
        $company = Company::query()->with(['owner', 'type', 'country', 'holding', 'subsidiaries'])->findOrFail($this->companyId);
        $isOpen = $company->closed_at === null;
        $canViewAccounts = $user->can(DashboardPermission::ViewAccounts->value);

        return $this->view([
            'company' => $company,
            'canManage' => $isOpen && $user->can(DashboardPermission::ManageCompanies->value),
            'canChangeEmployees' => $isOpen && $user->can(DashboardPermission::ManageEmployees->value),
            'canSendMessage' => $isOpen && $user->can(DashboardPermission::MessageCompanies->value),
            'canViewAccounts' => $canViewAccounts,
            'roles' => CompanyRole::cases(),
            'types' => CompanyType::query()->orderBy('name')->get(),
            'countries' => Country::query()->orderBy('name')->get(),
            'employees' => $company->employees()->orderBy('username')->get(),
            'plots' => $company->plots()->orderBy('code')->get(),
            'accounts' => $canViewAccounts ? $company->bankAccounts()->orderBy('id')->get() : collect(),
            'history' => $company->history()->with(['actor', 'player'])->orderByDesc('id')->limit(10)->get(),
        ])->title($company->name);
    }

    private function tell(bool $changed): void
    {
        if ($changed) {
            Toaster::success(__('dashboard.companies.saved'));
        } else {
            Toaster::info(__('dashboard.companies.nothing_changed'));
        }
    }
};
