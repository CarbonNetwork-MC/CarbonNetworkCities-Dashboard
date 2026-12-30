<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.lists.countries.title')" :help="__('dashboard.lists.countries.help')">
        <x-slot:actions>
            <a href="{{ route('admin.countries.create') }}" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800">{{ __('dashboard.lists.countries.create') }}</a>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <ul class="divide-y divide-gray-200 dark:divide-gray-700">
            @foreach ($countries as $country)
                <li wire:key="{{ $country->id }}">
                    <a href="{{ route('admin.countries.edit', $country->id) }}" class="flex items-center gap-4 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <span class="min-w-0 flex-1 truncate font-medium">{{ $country->name }} <span class="font-normal text-gray-600 dark:text-gray-400">{{ $country->iso }}</span></span>
                        <span class="shrink-0 text-gray-600 dark:text-gray-400">{{ trans_choice('dashboard.lists.city_count', $country->cities_count) }}</span>
                        <span class="shrink-0 text-gray-600 dark:text-gray-400">{{ trans_choice('dashboard.lists.player_count', $country->players_count) }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </x-card>
</div>
