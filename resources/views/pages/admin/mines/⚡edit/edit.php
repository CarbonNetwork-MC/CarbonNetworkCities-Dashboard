<?php

use App\Actions\Progression\ChangeMine;
use App\Enums\DashboardPermission;
use App\Livewire\Forms\BoundsForm;
use App\Models\Mine;
use App\Models\MineOre;
use App\Support\Decimals;
use App\Support\Materials;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

new class extends Component
{
    private const NEW_ROW = ['block' => '', 'share' => ''];

    /** The length of the column in the database. */
    private const MAX_LENGTH = 1000;

    #[Locked]
    public int $mineId;

    /** @var list<array{block: string, share: string}> */
    public array $rows = [];

    public BoundsForm $bounds;

    public function mount(int $mine): void
    {
        $this->mineId = $mine;
        $current = $this->mine();
        foreach ($current->shares() as $block => $share) {
            $this->rows[] = ['block' => $block, 'share' => $share];
        }
        $this->bounds->load($current);
    }

    public function addRow(): void
    {
        $this->rows[] = self::NEW_ROW;
    }

    public function removeRow(int $index): void
    {
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
        $this->resetErrorBag();
    }

    public function saveBlocks(ChangeMine $changeMine): void
    {
        $this->authorize(DashboardPermission::ManageProgression->value);
        foreach ($this->rows as $index => $row) {
            $this->rows[$index]['share'] = Decimals::normalize((string) ($row['share'] ?? ''));
        }
        $this->validate([
            'rows' => ['required', 'array', 'max:100'],
            'rows.*.block' => ['required', 'string', 'distinct'],
            'rows.*.share' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:100'],
        ], ['rows.required' => __('dashboard.progression.mines.no_blocks')], [
            'rows.*.block' => __('dashboard.progression.block'),
            'rows.*.share' => __('dashboard.progression.mines.share'),
        ]);
        $shares = array_column($this->rows, 'share', 'block');
        if (strlen(Mine::pattern($shares)) > self::MAX_LENGTH) {
            throw ValidationException::withMessages(['blocks' => __('dashboard.progression.mines.too_many_blocks')]);
        }

        $this->notify($changeMine->setBlocks(auth()->user(), $this->mineId, $shares));
    }

    public function saveBorders(ChangeMine $changeMine): void
    {
        $this->authorize(DashboardPermission::ManageProgression->value);
        $this->validate($this->bounds->fieldRules(), $this->bounds->fieldMessages(), $this->bounds->fieldNames());

        $this->notify($changeMine->setBorders(auth()->user(), $this->mineId, $this->bounds->value()));
    }

    public function delete(ChangeMine $changeMine): void
    {
        $this->authorize(DashboardPermission::ManageProgression->value);
        $changeMine->delete(auth()->user(), $this->mineId);
        Toaster::success(__('dashboard.progression.mines.deleted'));
        $this->redirectRoute('admin.mines.index');
    }

    public function render()
    {
        $mine = $this->mine();
        $ores = MineOre::query()->orderBy('required_level')->orderBy('id')->pluck('block_material')->all();

        return $this->view([
            'mine' => $mine,
            // A block that is no ore any more stays visible, so staff can replace it.
            'blocks' => collect([...$ores, ...array_keys($mine->shares())])->unique()
                ->mapWithKeys(fn (string $block): array => [$block => Materials::label($block)]),
            'total' => array_sum(array_map(
                fn (array $row): float => (float) Decimals::normalize((string) ($row['share'] ?? '')), $this->rows,
            )),
        ])->title($mine->name);
    }

    private function notify(bool $changed): void
    {
        if ($changed) {
            Toaster::success(__('dashboard.progression.mines.saved'));
        } else {
            Toaster::info(__('dashboard.lists.nothing_changed'));
        }
    }

    private function mine(): Mine
    {
        return Mine::query()->findOrFail($this->mineId);
    }
};
