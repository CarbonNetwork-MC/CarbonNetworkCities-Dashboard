<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.world.regions.title')" :help="__('dashboard.world.regions.help')" />

    <x-card>
        <div class="mb-5 grid items-end gap-4 sm:grid-cols-2">
            <x-input name="search" type="search" wire:model.live.debounce.400ms="search" :label="__('dashboard.world.search')" maxlength="50" />
            <x-select name="city" wire:model.live="city" :label="__('dashboard.world.city')">
                <option value="">{{ __('dashboard.world.all') }}</option>
                @foreach ($cities as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </x-select>
        </div>

        @if ($regions->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.world.regions.none') }}</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($regions as $region)
                    <li wire:key="{{ $region->id }}">
                        <a href="{{ route('admin.regions.edit', $region->id) }}" class="flex items-center gap-4 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <span class="min-w-0 flex-1 truncate font-medium">{{ $region->display_name }} <span class="font-normal text-gray-600 dark:text-gray-400">{{ $region->name }}</span></span>
                            <span class="shrink-0 text-gray-600 dark:text-gray-400">{{ $region->city->display_name }}</span>
                            <span class="shrink-0 text-gray-600 dark:text-gray-400">{{ trans_choice('dashboard.world.plot_count', $region->plots_count) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $regions->links() }}</div>
        @endif
    </x-card>
</div>
