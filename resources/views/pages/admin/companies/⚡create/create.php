<?php

use App\Actions\Companies\RegisterCompany;
use App\Actions\World\ChangeWorld;
use App\Enums\DashboardPermission;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

new class extends Component
{
    public string $name = '';

    public string $ownerName = '';

    public function save(RegisterCompany $registerCompany): void
    {
        $this->authorize(DashboardPermission::ManageCompanies->value);
        $this->name = trim($this->name);
        $this->ownerName = trim($this->ownerName);
        $this->validate([
            // A name of only digits could be mistaken for a CoC number in the game.
            'name' => [
                'bail', 'required', 'string', 'max:'.ChangeWorld::MAX_NAME_LENGTH,
                'regex:'.ChangeWorld::DISPLAY_NAME_PATTERN, 'regex:/\p{L}/u',
            ],
            'ownerName' => ['required', 'string', 'max:16'],
        ], ['name.regex' => __('dashboard.companies.name_format')], [
            'name' => __('dashboard.companies.name'), 'ownerName' => __('dashboard.companies.owner_name'),
        ]);

        $company = $registerCompany->handle(auth()->user(), $this->name, $this->ownerName);
        Toaster::success(__('dashboard.companies.registered', ['number' => $company->coc_number]));
        $this->redirectRoute('admin.companies.show', $company->id);
    }

    public function render()
    {
        return $this->view()->title(__('dashboard.companies.create'));
    }
};
