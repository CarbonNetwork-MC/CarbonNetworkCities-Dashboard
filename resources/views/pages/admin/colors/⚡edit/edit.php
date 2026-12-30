<?php

use App\Actions\Lists\DeleteChatColor;
use App\Actions\Lists\SaveChatColor;
use App\Enums\DashboardPermission;
use App\Models\ChatColor;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Creates a chat color, or changes one. */
new class extends Component
{
    /** Is null for a new color. */
    #[Locked]
    public ?int $colorId = null;

    public string $name = '';

    public string $hex = '#55ff55';

    public bool $bold = false;

    public function mount(?int $color = null): void
    {
        $this->colorId = $color;
        $current = $this->color();
        if ($current !== null) {
            $this->name = $current->name;
            $this->hex = Str::lower($current->hex ?? '#ffffff');
            $this->bold = $current->is_bold;
        }
    }

    public function save(SaveChatColor $saveChatColor): void
    {
        $this->authorize(DashboardPermission::ManageLists->value);
        $this->name = trim($this->name);
        $this->validate([
            'name' => ['required', 'string', 'max:32', 'regex:/^[a-z0-9][a-z0-9_ ]*$/i'],
            'hex' => ['required', 'string', 'regex:/^#[0-9a-f]{6}$/i'],
        ], ['name.regex' => __('dashboard.lists.colors.name_format')], [
            'name' => __('dashboard.lists.name'), 'hex' => __('dashboard.lists.colors.hex'),
        ]);
        $changed = $saveChatColor->handle(auth()->user(), $this->colorId, $this->name, $this->hex, $this->bold);

        if ($changed) {
            Toaster::success(__('dashboard.lists.saved'));
        } else {
            Toaster::info(__('dashboard.lists.nothing_changed'));
        }
        $this->redirectRoute('admin.colors.index');
    }

    public function delete(DeleteChatColor $deleteChatColor): void
    {
        $this->authorize(DashboardPermission::ManageLists->value);
        abort_if($this->colorId === null, 404);
        $deleteChatColor->handle(auth()->user(), $this->colorId);

        Toaster::success(__('dashboard.lists.colors.deleted'));
        $this->redirectRoute('admin.colors.index');
    }

    public function render()
    {
        $color = $this->color();

        return $this->view([
            'color' => $color,
            'isStandard' => $color?->isStandard() ?? false,
            'playerCount' => $color?->playerCount() ?? 0,
        ])->title($color?->label() ?? __('dashboard.lists.colors.create'));
    }

    private function color(): ?ChatColor
    {
        return $this->colorId === null ? null : ChatColor::query()->findOrFail($this->colorId);
    }
};
