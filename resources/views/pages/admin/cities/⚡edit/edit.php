<?php

use App\Actions\World\ChangeWorld;
use App\Actions\World\DeleteCity;
use App\Actions\World\SaveCity;
use App\Enums\DashboardPermission;
use App\Models\City;
use App\Models\Country;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Creates a city, or changes one. */
new class extends Component
{
    /** Is null for a new city. */
    #[Locked]
    public ?int $cityId = null;

    public string $name = '';

    public string $displayName = '';

    public string $country = '';

    public function mount(?int $city = null): void
    {
        $this->cityId = $city;
        $current = $this->city();
        if ($current !== null) {
            $this->name = $current->name;
            $this->displayName = $current->display_name;
            $this->country = (string) $current->country_id;
        }
    }

    public function save(SaveCity $saveCity): void
    {
        $this->authorize(DashboardPermission::ManageRegions->value);
        $this->displayName = trim($this->displayName);
        $this->validate([
            'name' => $this->cityId === null
                ? ['required', 'string', 'max:'.ChangeWorld::MAX_NAME_LENGTH, 'regex:'.ChangeWorld::NAME_PATTERN]
                : [],
            'displayName' => ['required', 'string', 'max:'.ChangeWorld::MAX_NAME_LENGTH, 'regex:'.ChangeWorld::DISPLAY_NAME_PATTERN],
            'country' => ['required', 'integer', Rule::exists('countries', 'id')],
        ], [
            'name.regex' => __('dashboard.world.name_format'),
            'displayName.regex' => __('dashboard.world.display_name_format'),
        ], [
            'name' => __('dashboard.world.name'), 'displayName' => __('dashboard.world.display_name'),
            'country' => __('dashboard.world.country'),
        ]);
        $changed = $saveCity->handle(auth()->user(), $this->cityId, $this->name, $this->displayName, (int) $this->country);

        if ($changed) {
            Toaster::success(__('dashboard.world.saved'));
        } else {
            Toaster::info(__('dashboard.world.nothing_changed'));
        }
        $this->redirectRoute('admin.cities.index');
    }

    public function delete(DeleteCity $deleteCity): void
    {
        $this->authorize(DashboardPermission::ManageRegions->value);
        abort_if($this->cityId === null, 404);
        if (! $deleteCity->handle(auth()->user(), $this->cityId)) {
            Toaster::error(__('dashboard.world.cities.in_use'));

            return;
        }

        Toaster::success(__('dashboard.world.cities.deleted'));
        $this->redirectRoute('admin.cities.index');
    }

    public function render()
    {
        $city = $this->city();

        return $this->view([
            'city' => $city,
            'hasRegions' => $city?->regions()->exists() ?? false,
            'countries' => Country::query()->orderBy('name')->pluck('name', 'id'),
        ])->title($city->display_name ?? __('dashboard.world.cities.create'));
    }

    private function city(): ?City
    {
        return $this->cityId === null ? null : City::query()->findOrFail($this->cityId);
    }
};
