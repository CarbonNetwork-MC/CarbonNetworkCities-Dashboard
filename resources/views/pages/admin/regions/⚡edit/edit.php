<?php

use App\Actions\World\ChangeWorld;
use App\Actions\World\DeleteRegion;
use App\Actions\World\UpdateRegion;
use App\Enums\DashboardPermission;
use App\Livewire\Forms\BoundsForm;
use App\Models\City;
use App\Models\Region;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

new class extends Component
{
    #[Locked]
    public int $regionId;

    public string $displayName = '';

    public string $city = '';

    public BoundsForm $bounds;

    public function mount(int $region): void
    {
        $this->regionId = $region;
        $current = $this->region();
        $this->displayName = $current->display_name;
        $this->city = (string) $current->city_id;
        $this->bounds->load($current);
    }

    public function save(UpdateRegion $updateRegion): void
    {
        $this->authorize(DashboardPermission::ManageRegions->value);
        $this->displayName = trim($this->displayName);
        $this->validate([
            'displayName' => ['required', 'string', 'max:'.ChangeWorld::MAX_NAME_LENGTH, 'regex:'.ChangeWorld::DISPLAY_NAME_PATTERN],
            'city' => ['required', 'integer', Rule::exists('cities', 'id')],
            ...$this->bounds->fieldRules(),
        ], [
            'displayName.regex' => __('dashboard.world.display_name_format'), ...$this->bounds->fieldMessages(),
        ], [
            'displayName' => __('dashboard.world.display_name'), 'city' => __('dashboard.world.city'),
            ...$this->bounds->fieldNames(),
        ]);
        $changed = $updateRegion->handle(
            auth()->user(), $this->regionId, $this->displayName, (int) $this->city, $this->bounds->value(),
        );

        if ($changed) {
            Toaster::success(__('dashboard.world.saved'));
        } else {
            Toaster::info(__('dashboard.world.nothing_changed'));
        }
        $this->redirectRoute('admin.regions.index');
    }

    public function delete(DeleteRegion $deleteRegion): void
    {
        $this->authorize(DashboardPermission::ManageRegions->value);
        if (! $deleteRegion->handle(auth()->user(), $this->regionId)) {
            Toaster::error(__('dashboard.world.regions.in_use'));

            return;
        }

        Toaster::success(__('dashboard.world.regions.deleted'));
        $this->redirectRoute('admin.regions.index');
    }

    public function render()
    {
        $region = $this->region();

        return $this->view([
            'region' => $region,
            'hasPlots' => $region->plots()->exists(),
            'cities' => City::query()->orderBy('display_name')->pluck('display_name', 'id'),
        ])->title($region->display_name);
    }

    private function region(): Region
    {
        return Region::query()->findOrFail($this->regionId);
    }
};
