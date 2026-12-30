<?php

use App\Actions\Items\ChangeItems;
use App\Actions\Items\DeleteCategory;
use App\Actions\Items\SaveCategory;
use App\Actions\World\ChangeWorld;
use App\Enums\DashboardPermission;
use App\Models\ItemCategory;
use App\Support\Materials;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Creates a category of items, or changes one. */
new class extends Component
{
    /** Is null for a new category. */
    #[Locked]
    public ?int $categoryId = null;

    public string $key = '';

    public string $name = '';

    public string $material = '';

    /** The category that gets the items when this one is deleted. */
    public string $target = '';

    public function mount(?int $category = null): void
    {
        $this->categoryId = $category;
        $current = $this->category();
        if ($current !== null) {
            $this->key = $current->internal_key;
            $this->name = $current->display_name;
            $this->material = $current->icon_material;
        }
    }

    public function save(SaveCategory $saveCategory): void
    {
        $this->authorize(DashboardPermission::ManageItems->value);
        $this->key = trim($this->key);
        $this->name = trim($this->name);
        $this->material = Materials::normalize($this->material);
        $this->validate([
            ...($this->categoryId === null ? ['key' => ['required', 'string', 'max:80', 'regex:'.ChangeItems::KEY_PATTERN]] : []),
            'name' => ['required', 'string', 'max:'.ChangeWorld::MAX_NAME_LENGTH, 'regex:'.ChangeWorld::DISPLAY_NAME_PATTERN],
            'material' => ['required', 'string', 'in:'.implode(',', Materials::all())],
        ], [
            'key.regex' => __('dashboard.items.key_format'),
            'material.in' => __('dashboard.items.material_unknown'),
        ], [
            'key' => __('dashboard.items.categories.key'),
            'name' => __('dashboard.lists.name'),
            'material' => __('dashboard.items.categories.icon'),
        ]);

        if ($saveCategory->handle(auth()->user(), $this->categoryId, $this->key, $this->name, $this->material)) {
            Toaster::success(__('dashboard.lists.saved'));
        } else {
            Toaster::info(__('dashboard.lists.nothing_changed'));
        }
        $this->redirectRoute('admin.categories.index');
    }

    public function delete(DeleteCategory $deleteCategory): void
    {
        $this->authorize(DashboardPermission::ManageItems->value);
        abort_if($this->categoryId === null, 404);
        $deleteCategory->handle(auth()->user(), $this->categoryId, $this->target === '' ? null : (int) $this->target);

        Toaster::success(__('dashboard.items.categories.deleted'));
        $this->redirectRoute('admin.categories.index');
    }

    public function render()
    {
        $category = $this->category();
        $title = $category->display_name ?? __('dashboard.items.categories.create');

        return $this->view([
            'category' => $category,
            'title' => $title,
            'itemCount' => $category?->items()->count() ?? 0,
            'others' => ItemCategory::query()->whereKeyNot($this->categoryId)->orderBy('display_name')->get(),
        ])->title($title);
    }

    private function category(): ?ItemCategory
    {
        return $this->categoryId === null ? null : ItemCategory::query()->findOrFail($this->categoryId);
    }
};
