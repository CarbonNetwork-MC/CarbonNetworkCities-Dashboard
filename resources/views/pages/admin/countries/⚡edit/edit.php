<?php

use App\Actions\Lists\DeleteCountry;
use App\Actions\Lists\SaveCountry;
use App\Actions\Players\AddPlayerPrefix;
use App\Enums\DashboardPermission;
use App\Models\Country;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Creates a country, or changes one. */
new class extends Component
{
    /** Is null for a new country. */
    #[Locked]
    public ?int $countryId = null;

    public string $name = '';

    public string $iso = '';

    public string $flagCode = '';

    public string $headId = '';

    public string $deliveryDays = '1';

    public function mount(?int $country = null): void
    {
        $this->countryId = $country;
        $current = $this->country();
        if ($current !== null) {
            $this->name = $current->name;
            $this->iso = $current->iso;
            $this->flagCode = $current->flag_code;
            $this->headId = (string) $current->headdb_id;
            $this->deliveryDays = (string) $current->delivery_days;
        }
    }

    public function save(SaveCountry $saveCountry): void
    {
        $this->authorize(DashboardPermission::ManageLists->value);
        $this->name = trim($this->name);
        $this->validate([
            // The onboarding shows the name in a menu, so it cannot have tags either.
            'name' => ['required', 'string', 'max:100', 'regex:'.AddPlayerPrefix::PATTERN],
            'iso' => ['required', 'string', 'regex:/^[a-z]{2}$/i'],
            'flagCode' => ['required', 'string', 'regex:'.SaveCountry::FLAG_PATTERN],
            'headId' => ['nullable', 'integer', 'between:1,2147483647'],
            'deliveryDays' => ['required', 'integer', 'between:1,30'],
        ], [
            'name.regex' => __('dashboard.lists.countries.name_format'),
            'iso.regex' => __('dashboard.lists.countries.iso_format'),
            'flagCode.regex' => __('dashboard.lists.countries.flag_format'),
        ], [
            'name' => __('dashboard.lists.name'), 'iso' => __('dashboard.lists.countries.iso'),
            'flagCode' => __('dashboard.lists.countries.flag'), 'headId' => __('dashboard.lists.countries.head'),
            'deliveryDays' => __('dashboard.trade.delivery_days'),
        ]);
        $changed = $saveCountry->handle(
            auth()->user(), $this->countryId, $this->name, $this->iso, $this->flagCode,
            $this->headId === '' ? null : (int) $this->headId, (int) $this->deliveryDays,
        );

        if ($changed) {
            Toaster::success(__('dashboard.lists.saved'));
        } else {
            Toaster::info(__('dashboard.lists.nothing_changed'));
        }
        $this->redirectRoute('admin.countries.index');
    }

    public function delete(DeleteCountry $deleteCountry): void
    {
        $this->authorize(DashboardPermission::ManageLists->value);
        abort_if($this->countryId === null, 404);
        if (! $deleteCountry->handle(auth()->user(), $this->countryId)) {
            Toaster::error(__('dashboard.lists.countries.in_use'));

            return;
        }

        Toaster::success(__('dashboard.lists.countries.deleted'));
        $this->redirectRoute('admin.countries.index');
    }

    public function render()
    {
        $country = $this->country();

        return $this->view([
            'country' => $country,
            'isStandard' => $country?->isStandard() ?? false,
            'isInUse' => $country?->isInUse() ?? false,
        ])->title($country->name ?? __('dashboard.lists.countries.create'));
    }

    private function country(): ?Country
    {
        return $this->countryId === null ? null : Country::query()->findOrFail($this->countryId);
    }
};
