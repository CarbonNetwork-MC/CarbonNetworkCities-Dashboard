<div wire:poll.10s class="mx-auto max-w-5xl space-y-4">
    <x-page-header :title="__('dashboard.welcome', ['name' => auth()->user()->name])" />

    <x-card>
        <div class="mb-5 flex items-center gap-4">
            <img src="https://cravatar.eu/avatar/{{ $player->uuid }}/64.png" alt="" referrerpolicy="no-referrer" class="size-16 rounded-lg">
            <div class="min-w-0">
                <h2 class="truncate text-xl font-semibold">{{ $player->username }}</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.player.level', ['level' => $player->level]) }}</p>
            </div>
        </div>
        <dl class="grid gap-4 text-sm sm:grid-cols-3">
            @foreach ([
                'playtime' => __('dashboard.player.playtime_value', ['hours' => intdiv($player->playtime, 3600), 'minutes' => intdiv($player->playtime % 3600, 60)]),
                'country' => $player->country?->name,
                'language' => $player->language?->name,
                'prefix' => $prefix,
                'first_joined' => $player->created_at?->format('d-m-Y'),
                'last_login' => $player->last_login?->format('d-m-Y H:i'),
            ] as $label => $value)
                <div>
                    <dt class="text-gray-600 dark:text-gray-400">{{ __('dashboard.player.'.$label) }}</dt>
                    <dd class="font-medium break-words">{{ $value ?? '–' }}</dd>
                </div>
            @endforeach
        </dl>
    </x-card>

    <x-card :title="__('dashboard.cities_level.title')">
        <x-progress-bar :progress="$level" :label="__('dashboard.cities_level.name')" />
    </x-card>

    <x-card :title="__('dashboard.progression.title')" :href="route('progression')">
        @if ($progress?->active)
            <x-progress-bar :$progress :label="$progress->profession->label()" />
        @else
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.no_profession') }}</p>
        @endif
    </x-card>

    <x-card :title="__('dashboard.accounts.title')">
        <x-bank-accounts :accounts="$accounts" />
    </x-card>
</div>
