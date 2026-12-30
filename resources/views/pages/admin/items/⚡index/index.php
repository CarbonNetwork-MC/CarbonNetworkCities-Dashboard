<?php

use App\Models\Item;
use App\Models\ItemCategory;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    private const PER_PAGE = 25;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    /** Is `on`, `off` or empty for both. */
    #[Url(except: '')]
    public string $status = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        // The names contain colors, so the database cannot search or sort them.
        $items = Item::query()->with('category')
            ->when($this->category !== '', fn ($query) => $query->where('category_id', $this->category))
            ->when(in_array($this->status, ['on', 'off'], true), fn ($query) => $query->where('enabled', $this->status === 'on'))
            ->get()
            ->filter(fn (Item $item): bool => $this->search === ''
                || Str::contains($item->plainName(), $this->search, ignoreCase: true)
                || Str::contains($item->internal_id, $this->search, ignoreCase: true))
            ->sortBy(fn (Item $item): string => Str::lower($item->plainName()));
        $page = $this->getPage();

        return $this->view([
            'items' => new Paginator($items->slice(($page - 1) * self::PER_PAGE, self::PER_PAGE + 1), self::PER_PAGE, $page),
            'categories' => ItemCategory::query()->orderBy('display_name')->get(),
        ])->title(__('dashboard.items.title'));
    }
};
