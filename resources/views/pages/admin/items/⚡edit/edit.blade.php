<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header
        :pages="['admin.index' => __('dashboard.admin'), 'admin.items.index' => __('dashboard.items.title')]"
        :title="$title"
        :help="$item ? $item->internal_id.' · '.__('dashboard.items.kinds.'.$itemKind->value).' · '.__($item->enabled ? 'dashboard.items.on' : 'dashboard.items.off') : null"
    />

    <x-card>
        <form wire:submit="save" class="space-y-6">
            <div class="grid gap-5 sm:grid-cols-2">
                @if (! $item)
                    <div>
                        <x-input name="key" wire:model="key" :label="__('dashboard.items.fields.key')" :error="$errors->first('key')" maxlength="80" autocomplete="off" spellcheck="false" required />
                        <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.items.key_help') }}</p>
                    </div>
                    <div>
                        <x-select name="kind" wire:model.live="kind" :label="__('dashboard.items.fields.kind')" :error="$errors->first('kind')">
                            @foreach ($kinds as $option)
                                <option value="{{ $option->value }}">{{ __('dashboard.items.kinds.'.$option->value) }}</option>
                            @endforeach
                        </x-select>
                        <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.items.kind_help') }}</p>
                    </div>
                @endif
                <x-select name="category" wire:model="category" :label="__('dashboard.items.fields.category')" :error="$errors->first('category')" required>
                    <option value="">{{ __('dashboard.world.choose') }}</option>
                    @foreach ($categories as $option)
                        <option value="{{ $option->id }}">{{ $option->display_name }}</option>
                    @endforeach
                </x-select>
                <x-material-input name="material" wire:model="material" :label="__('dashboard.items.fields.material')" :error="$errors->first('material')" required />
                <x-input name="name" wire:model.live.debounce.400ms="name" :label="__('dashboard.items.fields.name')" :error="$errors->first('name')" maxlength="100" autocomplete="off" spellcheck="false" required />
                <x-input name="model" wire:model="model" :label="__('dashboard.items.fields.model')" :error="$errors->first('model')" maxlength="100" autocomplete="off" spellcheck="false" placeholder="carbonnetwork:bread" />
            </div>

            @if ($itemKind->hasLore())
                <div>
                    <label for="lore" class="mb-2 block text-sm">{{ __('dashboard.items.fields.lore') }}</label>
                    <textarea id="lore" wire:model.live.debounce.400ms="lore" rows="3" maxlength="2000" spellcheck="false" @error('lore') aria-invalid="true" aria-describedby="lore-error" @enderror class="block w-full rounded-lg border border-gray-300 bg-gray-100 p-2.5 text-sm text-gray-900 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600"></textarea>
                    @error('lore')
                        <p id="lore-error" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div class="space-y-2 text-sm">
                @if (! $textIsValid)
                    <p class="text-red-600 dark:text-red-400">{{ __('dashboard.items.text_format') }}</p>
                @elseif ($name !== '')
                    <p>{{ __('dashboard.items.preview') }}</p>
                    <div class="overflow-hidden rounded-lg bg-gray-950 p-3">
                        <x-mini-message :text="$name" class="block! rounded-none! p-0!" />
                        @if ($itemKind->hasLore())
                            @foreach ($loreLines as $line)
                                <x-mini-message :text="$line === '' ? ' ' : $line" class="block! min-h-5 rounded-none! p-0!" />
                            @endforeach
                        @endif
                    </div>
                @endif
                <p class="text-gray-600 dark:text-gray-400">{{ __('dashboard.items.text_help') }}</p>
            </div>

            @if ($itemKind === App\Enums\ItemKind::Food)
                <fieldset class="space-y-5 border-t border-gray-200 pt-5 dark:border-gray-700">
                    <legend class="sr-only">{{ __('dashboard.items.kinds.food') }}</legend>
                    <div class="grid gap-5 sm:grid-cols-3">
                        <x-input name="shelfLife" type="number" min="1" max="100000" wire:model="shelfLife" :label="__('dashboard.items.fields.shelfLife')" :error="$errors->first('shelfLife')" required />
                        <x-select name="unit" wire:model="unit" :label="__('dashboard.items.fields.unit')" :error="$errors->first('unit')">
                            @foreach ($units as $option)
                                <option value="{{ $option }}">{{ __('dashboard.items.units.'.$option) }}</option>
                            @endforeach
                        </x-select>
                        <x-select name="spoiled" wire:model="spoiled" :label="__('dashboard.items.fields.spoiled')" :error="$errors->first('spoiled')">
                            <option value="">{{ __('dashboard.items.stays_food') }}</option>
                            @foreach ($spoiledItems as $option)
                                <option value="{{ $option->id }}">{{ $option->plainName() }}</option>
                            @endforeach
                        </x-select>
                        @foreach (['normal', 'fridge', 'freezer'] as $field)
                            <x-input :name="$field" inputmode="decimal" wire:model="{{ $field }}" :label="__('dashboard.items.fields.'.$field)" :error="$errors->first($field)" maxlength="7" autocomplete="off" required />
                        @endforeach
                    </div>
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.items.food_help') }}</p>
                </fieldset>
            @endif

            @if ($itemKind === App\Enums\ItemKind::Tool)
                <fieldset class="space-y-5 border-t border-gray-200 pt-5 dark:border-gray-700">
                    <legend class="sr-only">{{ __('dashboard.items.kinds.tool') }}</legend>
                    <div class="grid gap-5 sm:grid-cols-3">
                        <x-select name="profession" wire:model="profession" :label="__('dashboard.items.fields.profession')" :error="$errors->first('profession')">
                            @foreach ($professions as $option)
                                <option value="{{ $option->value }}">{{ __('dashboard.items.professions.'.$option->value) }}</option>
                            @endforeach
                        </x-select>
                        <x-input name="level" type="number" min="1" max="1000" wire:model="level" :label="__('dashboard.items.fields.level')" :error="$errors->first('level')" required />
                        <x-input name="speed" inputmode="decimal" wire:model="speed" :label="__('dashboard.items.fields.speed')" :error="$errors->first('speed')" maxlength="6" autocomplete="off" required />
                    </div>
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="reward" class="size-4 accent-green-700">
                        {{ __('dashboard.items.fields.reward') }}
                    </label>
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.items.tool_help') }}</p>
                </fieldset>
            @endif

            @if ($itemKind->isPlaceable())
                <fieldset class="grid gap-5 border-t border-gray-200 pt-5 sm:grid-cols-3 dark:border-gray-700">
                    <legend class="sr-only">{{ __('dashboard.items.fields.area') }}</legend>
                    <x-select name="area" wire:model.live="area" :label="__('dashboard.items.fields.area')" :error="$errors->first('area')">
                        @foreach (['' => 'none', 'street' => 'street', 'plot' => 'plot'] as $value => $text)
                            <option value="{{ $value }}">{{ __('dashboard.items.areas.'.$text) }}</option>
                        @endforeach
                    </x-select>
                    @if ($area !== '')
                        <x-input name="width" type="number" min="1" max="5" wire:model="width" :label="__('dashboard.items.fields.width')" :error="$errors->first('width')" required />
                        <x-input name="height" inputmode="decimal" wire:model="height" :label="__('dashboard.items.fields.height')" :error="$errors->first('height')" maxlength="4" autocomplete="off" required />
                    @endif
                </fieldset>
            @endif

            @if (count($allCountries) > 0)
                <fieldset class="border-t border-gray-200 pt-5 dark:border-gray-700">
                    <legend class="sr-only">{{ __('dashboard.items.fields.countries') }}</legend>
                    <p class="mb-3 text-sm font-medium" aria-hidden="true">{{ __('dashboard.items.fields.countries') }}</p>
                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach ($allCountries as $option)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" wire:model="countries" value="{{ $option->id }}" class="size-4 accent-green-700">
                                {{ $option->name }}
                            </label>
                        @endforeach
                    </div>
                    @error('countries.*')
                        <p role="alert" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.trade.origin_help') }}</p>
                </fieldset>
            @endif

            @if ($item)
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.items.existing_help') }}</p>
            @endif
            <x-button>{{ __('dashboard.lists.save') }}</x-button>
        </form>
    </x-card>

    @if ($item)
        <x-card :title="__('dashboard.items.usage')">
            @if ($usage)
                <ul class="mb-5 space-y-1 text-sm">
                    @foreach ($usage as $place => $count)
                        <li>{{ trans_choice('dashboard.items.used_in.'.$place, $count) }}</li>
                    @endforeach
                </ul>
            @else
                <p class="mb-5 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.items.not_used') }}</p>
            @endif

            @if (! $item->enabled)
                <x-button type="button" wire:click="setEnabled(true)">{{ __('dashboard.items.turn_on') }}</x-button>
            @elseif ($neededFor)
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.items.needed_for.'.$neededFor) }}</p>
            @else
                <x-confirm-button
                    wire:click="setEnabled(false)"
                    :label="__('dashboard.items.turn_off')"
                    :help="__('dashboard.items.turn_off_help.'.$itemKind->value)"
                    :confirm="__('dashboard.items.turn_off_confirm')"
                />
            @endif
            @error('enabled')
                <p role="alert" class="mt-3 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </x-card>
    @endif
</div>
