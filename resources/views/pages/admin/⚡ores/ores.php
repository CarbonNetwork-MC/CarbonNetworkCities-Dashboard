<?php

use App\Actions\Progression\ChangeOre;
use App\Enums\DashboardPermission;
use App\Models\Item;
use App\Models\Mine;
use App\Models\MineOre;
use App\Models\ProgressionSetting;
use App\Support\Materials;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

new class extends Component
{
    /** The ore in the form. Is null for a new one. */
    #[Locked]
    public ?int $oreId = null;

    public string $block = '';

    public string $item = '';

    public string $experience = '';

    public string $level = '1';

    public function edit(int $oreId): void
    {
        $ore = MineOre::query()->findOrFail($oreId);
        $this->resetErrorBag();
        $this->oreId = $ore->id;
        $this->block = $ore->block_material;
        $this->item = (string) $ore->item_id;
        $this->experience = (string) $ore->experience;
        $this->level = (string) $ore->required_level;
    }

    public function cancel(): void
    {
        $this->reset();
        $this->resetErrorBag();
    }

    public function save(ChangeOre $changeOre): void
    {
        $this->authorize(DashboardPermission::ManageProgression->value);
        $this->block = Materials::normalize($this->block);
        $maximum = ProgressionSetting::query()->whereKey(ProgressionSetting::ID)->value('maximum_level') ?? 1;
        $this->validate([
            'block' => $this->oreId === null ? ['required', 'string', 'in:'.implode(',', Materials::blocks())] : [],
            'item' => ['required', 'integer'],
            'experience' => ['required', 'integer', 'between:1,'.ChangeOre::MAX_EXPERIENCE],
            'level' => ['required', 'integer', "between:1,{$maximum}"],
        ], ['block.in' => __('dashboard.progression.unknown_block')], [
            'block' => __('dashboard.progression.block'), 'item' => __('dashboard.progression.item'),
            'experience' => 'EXP', 'level' => __('dashboard.progression.from_level'),
        ]);
        $changed = $changeOre->save(
            auth()->user(), $this->oreId, $this->block, (int) $this->item, (int) $this->experience, (int) $this->level,
        );

        if ($changed) {
            Toaster::success(__('dashboard.progression.ores.saved'));
        } else {
            Toaster::info(__('dashboard.lists.nothing_changed'));
        }
        $this->cancel();
    }

    public function delete(int $oreId, ChangeOre $changeOre): void
    {
        $this->authorize(DashboardPermission::ManageProgression->value);
        $this->cancel();
        $changeOre->delete(auth()->user(), $oreId);
        Toaster::success(__('dashboard.progression.ores.deleted'));
    }

    public function render()
    {
        $ores = MineOre::query()->with('item')->orderBy('required_level')->orderBy('id')->get();
        $used = Mine::query()->get()->flatMap(fn (Mine $mine): array => array_keys($mine->shares()))->countBy();

        return $this->view([
            'ores' => $ores,
            'used' => $used,
            'items' => Item::query()->get()
                ->filter(fn (Item $item): bool => $item->isGrantable() || (string) $item->id === $this->item)
                ->sortBy(fn (Item $item) => $item->plainName()),
        ])->title(__('dashboard.progression.ores.title'));
    }
};
