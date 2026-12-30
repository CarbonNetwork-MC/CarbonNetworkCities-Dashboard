<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.world.cities.title')" :help="__('dashboard.world.cities.help')">
        <x-slot:actions>
            <a href="{{ route('admin.cities.create') }}" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800">{{ __('dashboard.world.cities.create') }}</a>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <div class="mb-5 max-w-sm">
            <x-input name="search" type="search" wire:model.live.debounce.400ms="search" :label="__('dashboard.world.search')" maxlength="50" />
        </div>

        @if ($cities->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.world.cities.none') }}</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($cities as $city)
                    <li wire:key="{{ $city->id }}">
                        <a href="{{ route('admin.cities.edit', $city->id) }}" class="flex items-center gap-4 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <span class="min-w-0 flex-1 truncate font-medium">{{ $city->display_name }} <span class="font-normal text-gray-600 dark:text-gray-400">{{ $city->name }}</span></span>
                            <span class="shrink-0 text-gray-600 dark:text-gray-400">{{ $city->country->name }}</span>
                            <span class="shrink-0 text-gray-600 dark:text-gray-400">{{ trans_choice('dashboard.world.region_count', $city->regions_count) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $cities->links() }}</div>
        @endif
    </x-card>
</div>
