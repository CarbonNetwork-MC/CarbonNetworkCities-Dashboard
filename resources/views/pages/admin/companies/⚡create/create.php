<?php

use App\Actions\Companies\RegisterCompany;
use App\Enums\DashboardPermission;
use App\Models\CompanyType;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

new class extends Component
{
    public string $name = '';

    public string $ownerName = '';

    public string $type = '';

    /** The code of the plot. */
    public string $plot = '';

    public function save(RegisterCompany $registerCompany): void
    {
        $this->authorize(DashboardPermission::ManageCompanies->value);
        $this->name = trim($this->name);
        $this->ownerName = trim($this->ownerName);
        $this->plot = mb_strtoupper(trim($this->plot));
        $this->validate([
            'name' => RegisterCompany::NAME_RULES,
            'ownerName' => ['required', 'string', 'max:16'],
            'type' => ['required', 'integer', 'exists:company_types,id'],
            'plot' => ['required', 'string', 'max:32'],
        ], ['name.regex' => __('dashboard.companies.name_format')], [
            'name' => __('dashboard.companies.name'), 'ownerName' => __('dashboard.companies.owner_name'),
            'type' => __('dashboard.types.type'), 'plot' => __('dashboard.types.plot_code'),
        ]);

        $company = $registerCompany->handle(auth()->user(), $this->name, $this->ownerName, (int) $this->type, $this->plot);
        Toaster::success(__('dashboard.companies.registered', ['number' => $company->coc_number]));
        $this->redirectRoute('admin.companies.show', $company->id);
    }

    public function render()
    {
        return $this->view(['types' => CompanyType::query()->orderBy('name')->get()])->title(__('dashboard.companies.create'));
    }
};
