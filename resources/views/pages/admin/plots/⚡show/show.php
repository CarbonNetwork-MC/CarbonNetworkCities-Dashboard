<?php

use App\Actions\World\ChangePlotMembers;
use App\Actions\World\ChangeWorld;
use App\Actions\World\DeletePlot;
use App\Actions\World\SetPlotOwner;
use App\Actions\World\UpdatePlot;
use App\Enums\DashboardPermission;
use App\Enums\PlotType;
use App\Livewire\Forms\BoundsForm;
use App\Models\Company;
use App\Models\Plot;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

new class extends Component
{
    #[Locked]
    public int $plotId;

    public string $name = '';

    public string $type = '';

    public BoundsForm $bounds;

    /** @var array<string, string> */
    public array $teleport = [];

    public string $ownerName = '';

    public string $company = '';

    public string $memberName = '';

    public function mount(int $plot): void
    {
        $this->plotId = $plot;
        $current = Plot::query()->findOrFail($plot);
        $this->name = $current->name;
        $this->type = $current->type->value;
        $this->bounds->load($current);
        foreach (['x', 'y', 'z', 'yaw', 'pitch'] as $part) {
            $this->teleport[$part] = (string) $current->{"teleport_{$part}"};
        }
    }

    public function save(UpdatePlot $updatePlot): void
    {
        $this->authorize(DashboardPermission::ManagePlots->value);
        $this->name = trim($this->name);
        $this->validate([
            'name' => ['required', 'string', 'max:'.ChangeWorld::MAX_NAME_LENGTH, 'regex:'.ChangeWorld::DISPLAY_NAME_PATTERN],
            'type' => ['required', Rule::enum(PlotType::class)],
            ...$this->bounds->fieldRules(),
            // All of the first three, or no teleport point at all. Without a direction, the player looks south.
            'teleport.x' => ['nullable', 'required_with:teleport.y,teleport.z,teleport.yaw,teleport.pitch', 'numeric', 'between:-30000000,30000000'],
            'teleport.y' => ['nullable', 'required_with:teleport.x,teleport.z,teleport.yaw,teleport.pitch', 'numeric', 'between:-2032,2031'],
            'teleport.z' => ['nullable', 'required_with:teleport.x,teleport.y,teleport.yaw,teleport.pitch', 'numeric', 'between:-30000000,30000000'],
            'teleport.yaw' => ['nullable', 'numeric', 'between:-360,360'],
            'teleport.pitch' => ['nullable', 'numeric', 'between:-90,90'],
        ], ['name.regex' => __('dashboard.world.display_name_format'), ...$this->bounds->fieldMessages()], [
            'name' => __('dashboard.world.plots.name'), 'type' => __('dashboard.world.plots.type'),
            ...$this->bounds->fieldNames(),
            ...collect(__('dashboard.world.plots.teleport_parts'))
                ->mapWithKeys(fn (string $label, string $part): array => ["teleport.{$part}" => $label])->all(),
        ]);

        $this->tell($updatePlot->handle(
            auth()->user(), $this->plotId, $this->name, PlotType::from($this->type), $this->bounds->value(), $this->teleport(),
        ));
        $this->bounds->load(Plot::query()->findOrFail($this->plotId));
    }

    public function giveToPlayer(SetPlotOwner $setPlotOwner): void
    {
        $this->authorize(DashboardPermission::ManagePlots->value);
        $this->ownerName = trim($this->ownerName);
        $this->validate(
            ['ownerName' => ['required', 'string', 'max:16']],
            attributes: ['ownerName' => __('dashboard.world.plots.player')],
        );
        $this->tell($setPlotOwner->toPlayer(auth()->user(), $this->plotId, $this->ownerName));
        $this->reset('ownerName');
    }

    public function giveToCompany(SetPlotOwner $setPlotOwner): void
    {
        $this->authorize(DashboardPermission::ManagePlots->value);
        $this->validate(
            ['company' => ['required', 'integer']],
            attributes: ['company' => __('dashboard.world.plots.company')],
        );
        $this->tell($setPlotOwner->toCompany(auth()->user(), $this->plotId, (int) $this->company));
        $this->reset('company');
    }

    public function removeOwner(SetPlotOwner $setPlotOwner): void
    {
        $this->authorize(DashboardPermission::ManagePlots->value);
        $this->tell($setPlotOwner->remove(auth()->user(), $this->plotId));
    }

    public function addMember(ChangePlotMembers $changePlotMembers): void
    {
        $this->authorize(DashboardPermission::ManagePlots->value);
        $this->memberName = trim($this->memberName);
        $this->validate(
            ['memberName' => ['required', 'string', 'max:16']],
            attributes: ['memberName' => __('dashboard.world.plots.player')],
        );
        $changePlotMembers->add(auth()->user(), $this->plotId, $this->memberName);
        $this->tell(true);
        $this->reset('memberName');
    }

    public function removeMember(string $playerUuid, ChangePlotMembers $changePlotMembers): void
    {
        $this->authorize(DashboardPermission::ManagePlots->value);
        $this->tell($changePlotMembers->remove(auth()->user(), $this->plotId, $playerUuid));
    }

    public function delete(DeletePlot $deletePlot): void
    {
        $this->authorize(DashboardPermission::ManagePlots->value);
        if (! $deletePlot->handle(auth()->user(), $this->plotId)) {
            Toaster::error(__('dashboard.world.plots.in_use'));

            return;
        }

        Toaster::success(__('dashboard.world.plots.deleted'));
        $this->redirectRoute('admin.plots.index');
    }

    public function render()
    {
        $plot = Plot::query()
            ->with(['region.city.country', 'owner', 'ownerCompany'])->withCount(['fridges', 'placedItems'])
            ->findOrFail($this->plotId);
        $canManage = auth()->user()->can(DashboardPermission::ManagePlots->value);

        return $this->view([
            'plot' => $plot,
            'canManage' => $canManage,
            'types' => PlotType::cases(),
            'companies' => $canManage
                ? Company::query()->whereNull('closed_at')->orderBy('name')->get(['id', 'name', 'coc_number'])
                : collect(),
            'members' => $plot->members()->orderBy('username')->get(),
            'locks' => $plot->locks()->with('members')->orderBy('id')->get(),
        ])->title($plot->code);
    }

    /** @return array{x: float, y: float, z: float, yaw: float, pitch: float}|null */
    private function teleport(): ?array
    {
        if (($this->teleport['x'] ?? '') === '') {
            return null;
        }
        $value = fn (string $part): float => (float) ($this->teleport[$part] ?? 0);

        return [
            'x' => $value('x'), 'y' => $value('y'), 'z' => $value('z'),
            'yaw' => $value('yaw'), 'pitch' => $value('pitch'),
        ];
    }

    private function tell(bool $changed): void
    {
        if ($changed) {
            Toaster::success(__('dashboard.world.saved'));
        } else {
            Toaster::info(__('dashboard.world.nothing_changed'));
        }
    }
};
