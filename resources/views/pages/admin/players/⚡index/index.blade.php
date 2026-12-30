<div class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.players.title')" />

    <x-card>
        <div class="mb-5 grid items-end gap-4 sm:grid-cols-3">
            <x-input name="search" type="search" wire:model.live.debounce.400ms="search" :label="__('dashboard.players.search')" maxlength="16" />
            <x-select name="country" wire:model.live="country" :label="__('dashboard.players.country')">
                <option value="">{{ __('dashboard.players.all_countries') }}</option>
                @foreach ($countries as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </x-select>
        </div>

        @if ($players->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.players.none') }}</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($players as $player)
                    <li wire:key="{{ $player->uuid }}">
                        <a href="{{ route('admin.players.show', $player->uuid) }}" class="grid gap-x-4 gap-y-1 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 sm:grid-cols-3 sm:items-center dark:hover:bg-gray-700/50">
                            <span class="flex min-w-0 items-center gap-3">
                                <img src="https://cravatar.eu/avatar/{{ $player->uuid }}/64.png" alt="" loading="lazy" referrerpolicy="no-referrer" class="size-9 shrink-0 rounded">
                                <span class="min-w-0">
                                    <span class="block truncate font-medium">{{ $player->username }}</span>
                                    @if ($search !== '' && $player->pastUsernames->isNotEmpty())
                                        <span class="block text-gray-600 dark:text-gray-400">{{ __('dashboard.players.formerly', ['names' => $player->pastUsernames->pluck('past_username')->unique()->implode(', ')]) }}</span>
                                    @endif
                                </span>
                            </span>
                            <span class="text-gray-600 dark:text-gray-400">
                                {{ collect([__('dashboard.player.level', ['level' => $player->level]), $player->country?->name, $player->language?->name])->filter()->implode(' · ') }}
                            </span>
                            <span class="text-gray-600 sm:text-right dark:text-gray-400">
                                @if ($player->last_login)
                                    <span class="sm:hidden">{{ __('dashboard.player.last_login') }}:</span>
                                @endif
                                {{ $player->last_login?->format('d-m-Y H:i') ?? __('dashboard.players.never') }}
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $players->links() }}</div>
        @endif
    </x-card>
</div>
