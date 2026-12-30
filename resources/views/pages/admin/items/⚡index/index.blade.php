<div class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.items.title')" :help="__('dashboard.items.help')">
        <x-slot:actions>
            <a href="{{ route('admin.items.create') }}" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800">{{ __('dashboard.items.create') }}</a>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <div class="mb-5 grid items-end gap-4 sm:grid-cols-3">
            <x-input name="search" type="search" wire:model.live.debounce.400ms="search" :label="__('dashboard.items.search')" maxlength="100" />
            <x-select name="category" wire:model.live="category" :label="__('dashboard.items.category')">
                <option value="">{{ __('dashboard.world.all') }}</option>
                @foreach ($categories as $option)
                    <option value="{{ $option->id }}">{{ $option->display_name }}</option>
                @endforeach
            </x-select>
            <x-select name="status" wire:model.live="status" :label="__('dashboard.items.status')">
                <option value="">{{ __('dashboard.world.all') }}</option>
                <option value="on">{{ __('dashboard.items.on') }}</option>
                <option value="off">{{ __('dashboard.items.off') }}</option>
            </x-select>
        </div>

        @if ($items->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.items.none') }}</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($items as $item)
                    <li wire:key="{{ $item->id }}">
                        <a href="{{ route('admin.items.edit', $item->id) }}" class="flex items-center justify-between gap-4 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <span class="min-w-0">
                                <x-mini-message :text="$item->display_name" />
                                <span class="mt-1 block truncate text-gray-600 dark:text-gray-400">{{ $item->category->display_name }} · {{ $item->internal_id }}</span>
                            </span>
                            <span class="shrink-0 text-gray-600 dark:text-gray-400">{{ $item->enabled ? __('dashboard.items.kinds.'.$item->kind()->value) : __('dashboard.items.off') }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $items->links() }}</div>
        @endif
    </x-card>
</div>
