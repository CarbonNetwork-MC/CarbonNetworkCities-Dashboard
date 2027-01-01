<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.progression.rules.title')" :help="__('dashboard.progression.rules.help')" />

    @if (! $ready)
        <x-card>
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.not_ready') }}</p>
        </x-card>
    @else
        <x-card :title="__('dashboard.progression.rules.general')">
            <form wire:submit="saveRules" class="space-y-6">
                @foreach ($numbers as $group => $fields)
                    <fieldset>
                        <legend class="mb-3 font-medium">{{ __('dashboard.progression.rules.groups.'.$group) }}</legend>
                        <div class="grid items-end gap-5 sm:grid-cols-2">
                            @foreach ($fields as $field => [$minimum, $maximum])
                                <x-input name="values.{{ $field }}" wire:model="values.{{ $field }}" :inputmode="in_array($field, $decimals, true) ? 'decimal' : 'numeric'" :label="__('dashboard.progression.rules.fields.'.$field)" :error="$errors->first('values.'.$field)" maxlength="10" autocomplete="off" required />
                            @endforeach
                            @if ($group === 'mines')
                                <x-material-input name="values.depleted_block" wire:model="values.depleted_block" blocks :label="__('dashboard.progression.rules.fields.depleted_block')" :error="$errors->first('values.depleted_block')" required />
                            @endif
                        </div>
                        <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.rules.group_help.'.$group) }}</p>
                    </fieldset>
                @endforeach
                <fieldset>
                    <legend class="mb-3 font-medium">{{ __('dashboard.progression.rules.available_professions') }}</legend>
                    <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
                        @foreach ($allProfessions as $profession)
                            <label class="flex items-center gap-2">
                                <input type="checkbox" wire:model="professions" value="{{ $profession->value }}" class="size-4 accent-green-700">
                                {{ $profession->label() }}
                            </label>
                        @endforeach
                    </div>
                    @error('professions')
                        <p role="alert" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.rules.professions_help') }}</p>
                </fieldset>
                <x-button>{{ __('dashboard.lists.save') }}</x-button>
            </form>
        </x-card>

        <x-card :title="__('dashboard.progression.rules.upgrades')">
            <form wire:submit="saveUpgrades" class="space-y-6">
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.rules.upgrades_help') }}</p>
                @foreach (array_intersect_key($upgrades, $upgradeLabels->all()) as $key => $upgrade)
                    <fieldset wire:key="upgrade-{{ $key }}">
                        <legend class="mb-1 font-medium">{{ $upgradeLabels[$key] }}</legend>
                        <p class="mb-3 text-sm text-gray-600 dark:text-gray-400">{{ __("dashboard.progression.upgrades.{$key}.description") }}</p>
                        <div class="grid items-end gap-5 sm:grid-cols-3">
                            @foreach (['required_level' => 'numeric', 'costs' => 'text', 'effect_per_rank' => 'decimal'] as $field => $mode)
                                <x-input name="upgrades.{{ $key }}.{{ $field }}" wire:model="upgrades.{{ $key }}.{{ $field }}" :inputmode="$mode" :label="__('dashboard.progression.rules.upgrade_fields.'.$field)" :error="$errors->first('upgrades.'.$key.'.'.$field)" maxlength="100" autocomplete="off" required />
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                <x-button>{{ __('dashboard.lists.save') }}</x-button>
            </form>
        </x-card>

        <x-card :title="__('dashboard.progression.rules.prefixes')">
            <form wire:submit="savePrefixes" class="space-y-5">
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.rules.prefixes_help') }}</p>
                @foreach ($prefixes as $index => $row)
                    <div wire:key="prefix-{{ $index }}" class="grid items-start gap-x-5 gap-y-3 sm:grid-cols-[8rem_1fr_auto]">
                        <x-input name="prefixes.{{ $index }}.level" type="number" min="1" wire:model="prefixes.{{ $index }}.level" :label="__('dashboard.players.level')" :error="$errors->first('prefixes.'.$index.'.level')" required />
                        <x-input name="prefixes.{{ $index }}.prefix" wire:model="prefixes.{{ $index }}.prefix" :label="__('dashboard.player.prefix')" :error="$errors->first('prefixes.'.$index.'.prefix')" :maxlength="App\Actions\Players\AddPlayerPrefix::MAX_LENGTH" autocomplete="off" required />
                        <button type="button" wire:click="removePrefix({{ $index }})" class="cursor-pointer text-red-600 hover:underline dark:text-red-400 justify-self-start text-sm sm:mt-9">{{ __('dashboard.progression.remove') }}</button>
                    </div>
                @endforeach
                <button type="button" wire:click="addPrefix" class="block cursor-pointer text-green-700 hover:underline dark:text-green-400 text-sm font-medium">+ {{ __('dashboard.progression.rules.add_prefix') }}</button>
                <x-button>{{ __('dashboard.lists.save') }}</x-button>
            </form>
        </x-card>

        <x-card :title="__('dashboard.progression.rules.gems')">
            <form wire:submit="saveGems" class="space-y-5">
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.rules.gems_help') }}</p>
                <div class="grid max-h-80 gap-2 overflow-y-auto text-sm sm:grid-cols-2">
                    @foreach ($items as $item)
                        <label wire:key="gem-{{ $item->id }}" class="flex items-center gap-2">
                            <input type="checkbox" wire:model="gems" value="{{ $item->id }}" class="size-4 accent-green-700">
                            {{ $item->plainName() }}
                        </label>
                    @endforeach
                </div>
                @error('gems')
                    <p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
                <x-button>{{ __('dashboard.lists.save') }}</x-button>
            </form>
        </x-card>
    @endif
</div>
