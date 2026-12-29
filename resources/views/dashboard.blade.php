<x-layouts::app :title="__('dashboard.title')">
    <h1 class="mb-4 text-xl font-semibold">{{ __('dashboard.welcome', ['name' => auth()->user()->name]) }}</h1>

    <x-card :title="__('dashboard.player.title')">
        <p class="text-sm text-gray-600 dark:text-gray-400">
            @if ($player = auth()->user()->accountLink?->player)
                {{ __('dashboard.player.linked', ['username' => $player->username]) }}
            @else
                {{ __('dashboard.player.not_linked') }}
            @endif
        </p>
    </x-card>
</x-layouts::app>
