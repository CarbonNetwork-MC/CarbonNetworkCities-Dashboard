<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.lists.languages.title')" :help="__('dashboard.lists.languages.help')" />

    <x-card>
        <ul class="divide-y divide-gray-200 dark:divide-gray-700">
            @foreach ($languages as $language)
                <li wire:key="{{ $language->id }}" class="flex items-center gap-4 px-2 py-3 text-sm">
                    <span class="min-w-0 flex-1 truncate font-medium">{{ $language->name }} <span class="font-normal text-gray-600 dark:text-gray-400">{{ $language->iso }}</span></span>
                    <span class="shrink-0 text-gray-600 dark:text-gray-400">{{ trans_choice('dashboard.lists.player_count', $language->players_count) }}</span>
                </li>
            @endforeach
        </ul>
    </x-card>
</div>
