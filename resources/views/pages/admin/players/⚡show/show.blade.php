@php($link = 'cursor-pointer text-red-600 hover:underline dark:text-red-400')

<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin'), 'admin.players.index' => __('dashboard.players.title')]" :title="$player->username" :help="$canManage ? __('dashboard.players.online_help') : null" />

    <x-card :title="__('dashboard.players.details')">
        <dl class="grid gap-4 text-sm sm:grid-cols-2">
            @foreach ([
                __('dashboard.players.user') => $user->name ?? __('dashboard.players.no_user'),
                __('dashboard.player.playtime') => __('dashboard.player.playtime_value', ['hours' => intdiv($player->playtime, 3600), 'minutes' => intdiv($player->playtime % 3600, 60)]),
                __('dashboard.player.country') => $player->country?->name,
                __('dashboard.player.language') => $player->language?->name,
                __('dashboard.player.first_joined') => $player->created_at?->format('d-m-Y'),
                __('dashboard.player.last_login') => $player->last_login?->format('d-m-Y H:i') ?? __('dashboard.players.never'),
                __('dashboard.players.level') => $player->level,
                __('dashboard.players.past_usernames') => $pastUsernames->implode(', ') ?: null,
            ] as $label => $value)
                <div>
                    <dt class="text-gray-600 dark:text-gray-400">{{ $label }}</dt>
                    <dd class="mt-1 font-medium [overflow-wrap:anywhere]">
                        @if ($loop->first && $user && auth()->user()->can(App\Enums\DashboardPermission::ViewUsers->value))
                            <a href="{{ route('admin.users.show', $user->uuid) }}" class="text-green-700 hover:underline dark:text-green-400">{{ $value }}</a>
                        @else
                            {{ $value ?? '–' }}
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    </x-card>

    @if ($canManage)
        <x-card :title="__('dashboard.players.origin')">
            <form wire:submit="saveOrigin" class="space-y-5">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-select name="country" wire:model="country" :label="__('dashboard.player.country')" :error="$errors->first('country')" required>
                        <option value="">{{ __('dashboard.players.choose') }}</option>
                        @foreach ($countries as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-select>
                    <x-select name="language" wire:model="language" :label="__('dashboard.player.language')" :error="$errors->first('language')" required>
                        <option value="">{{ __('dashboard.players.choose') }}</option>
                        @foreach ($languages as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-select>
                </div>
                <x-button>{{ __('dashboard.players.save') }}</x-button>
            </form>
        </x-card>
    @endif

    <livewire:pages::admin.players.progression :player="$player->uuid" />

    <x-card :title="__('dashboard.players.plots')">
        @if ($plots->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.players.no_plots') }}</p>
        @else
            <ul class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                @foreach ($plots as $plot)
                    <li wire:key="plot-{{ $plot->id }}" class="flex items-center justify-between gap-4 py-3">
                        <span class="min-w-0 [overflow-wrap:anywhere]">
                            @if (auth()->user()->can(App\Enums\DashboardPermission::ViewPlots->value))
                                <a href="{{ route('admin.plots.show', $plot->id) }}" class="font-medium text-green-700 hover:underline dark:text-green-400">{{ $plot->code }}</a>
                            @else
                                <span class="font-medium">{{ $plot->code }}</span>
                            @endif
                            <span class="text-gray-600 dark:text-gray-400">{{ $plot->name }}</span>
                        </span>
                        <span class="shrink-0 text-gray-600 dark:text-gray-400">{{ __($plot->owner_player_uuid === $player->uuid ? 'dashboard.players.plot_owner' : 'dashboard.players.plot_member') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    <x-card :title="__('dashboard.players.prefixes')">
        @if ($prefixes->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.players.no_prefixes') }}</p>
        @else
            <ul class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                @foreach ($prefixes as $playerPrefix)
                    <li wire:key="prefix-{{ $playerPrefix->id }}" class="flex items-center justify-between gap-4 py-3">
                        <span class="flex min-w-0 flex-wrap items-center gap-2">
                            <span class="font-medium [overflow-wrap:anywhere]">{{ $playerPrefix->prefix }}</span>
                            @if ($playerPrefix->selected)
                                <x-badge>{{ __('dashboard.players.active') }}</x-badge>
                            @endif
                        </span>
                        @if ($canManage)
                            <span x-data="{ confirming: false }" class="shrink-0">
                                <button type="button" x-show="! confirming" @click="confirming = true" class="{{ $link }}">{{ __('dashboard.players.remove') }}</button>
                                <button type="button" x-show="confirming" x-cloak wire:click="removePrefix({{ $playerPrefix->id }})" class="{{ $link }} font-semibold">{{ __('dashboard.players.remove_confirm') }}</button>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($canManage)
            <form wire:submit="addPrefix" class="mt-5 space-y-4">
                <x-input name="prefix" wire:model="prefix" :label="__('dashboard.players.prefix')" :error="$errors->first('prefix')" autocomplete="off" :maxlength="App\Actions\Players\AddPlayerPrefix::MAX_LENGTH" required />
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.players.prefix_help') }}</p>
                <x-button>{{ __('dashboard.players.add_prefix') }}</x-button>
            </form>
        @endif
    </x-card>

    <x-card :title="__('dashboard.players.colors')">
        <div role="group" aria-label="{{ __('dashboard.players.colors') }}" class="mb-4 flex flex-wrap gap-2 text-sm">
            @foreach ($colorTypes as $type)
                <button
                    type="button"
                    wire:click="$set('colorType', '{{ $type->value }}')"
                    aria-pressed="{{ $type === $colorType ? 'true' : 'false' }}"
                    @class([
                        'cursor-pointer rounded-lg px-4 py-2 font-medium',
                        'bg-green-700 text-white' => $type === $colorType,
                        'bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600' => $type !== $colorType,
                    ])
                >{{ __('dashboard.players.color_types.'.$type->value) }}</button>
            @endforeach
        </div>

        @if ($canManage)
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.players.colors_help') }}</p>
        @elseif ($colors->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.players.no_colors') }}</p>
        @endif

        <ul class="grid gap-2 text-sm sm:grid-cols-2">
            @foreach ($colors as $color)
                @php($has = $owned->has($color->id))
                <li wire:key="color-{{ $colorType->value }}-{{ $color->id }}">
                    <button
                        type="button"
                        @if ($canManage) wire:click="setColors({{ $has ? 'false' : 'true' }}, {{ $color->id }})" @else disabled @endif
                        wire:loading.attr="disabled"
                        aria-pressed="{{ $has ? 'true' : 'false' }}"
                        @class([
                            'flex w-full items-center gap-3 rounded-lg border px-3 py-2 text-left',
                            'cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700/50' => $canManage,
                            'border-green-600 bg-green-600/10' => $has,
                            'border-gray-200 dark:border-gray-700' => ! $has,
                        ])
                    >
                        <span class="size-5 shrink-0 rounded border border-gray-400" @if ($color->hex) style="background-color: {{ $color->hex }}" @endif aria-hidden="true"></span>
                        <span class="min-w-0 flex-1">{{ $color->label() }}@if ($color->is_bold) <strong>({{ __('dashboard.players.bold') }})</strong>@endif</span>
                        @if ($owned->get($color->id))
                            <x-badge>{{ __('dashboard.players.active') }}</x-badge>
                        @endif
                        @if ($has)
                            <x-icon name="check-circle" class="text-green-700 dark:text-green-400" />
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>

        @if ($canManage)
            <div class="mt-5 flex flex-wrap items-center gap-4">
                <x-button type="button" wire:click="setColors(true)" wire:loading.attr="disabled">{{ __('dashboard.players.add_all') }}</x-button>
                @if ($owned->isNotEmpty())
                    <span wire:key="remove-all-{{ $colorType->value }}" x-data="{ confirming: false }" class="text-sm">
                        <button type="button" x-show="! confirming" @click="confirming = true" class="{{ $link }}">{{ __('dashboard.players.remove_all') }}</button>
                        <button type="button" x-show="confirming" x-cloak wire:click="setColors(false)" class="{{ $link }} font-semibold">{{ __('dashboard.players.remove_all_confirm') }}</button>
                    </span>
                @endif
            </div>
        @endif
    </x-card>
</div>
