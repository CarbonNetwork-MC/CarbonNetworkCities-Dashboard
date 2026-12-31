<div class="space-y-4">
    <x-progression :$professions :$income>{{ __('dashboard.progression.player_no_profession') }}</x-progression>

    @if ($canManage)
        <x-card :title="__('dashboard.progression.manage')">
            <form wire:submit="setProfession" class="mb-6 space-y-4 border-b border-gray-200 pb-6 dark:border-gray-700">
                <x-select name="activeProfession" wire:model="activeProfession" :label="__('dashboard.progression.active_profession')" :error="$errors->first('activeProfession')" required>
                    <option value="">{{ __('dashboard.world.choose') }}</option>
                    @foreach ($available as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </x-select>
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.set_profession_help') }}</p>
                <x-button>{{ __('dashboard.lists.save') }}</x-button>
            </form>

            <form wire:submit="changeExperience(true)" class="space-y-4">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-select name="profession" wire:model="profession" :label="__('dashboard.progression.profession')" :error="$errors->first('profession')" required>
                        @foreach ($allProfessions as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </x-select>
                    <x-input name="amount" type="number" min="1" :max="App\Actions\Progression\ChangePlayerProgression::MAX_EXPERIENCE" wire:model="amount" label="EXP" :error="$errors->first('amount')" required />
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.experience_help') }}</p>
                <div class="flex flex-wrap gap-4">
                    <x-button wire:loading.attr="disabled">{{ __('dashboard.progression.give') }}</x-button>
                    <x-button type="button" danger wire:click="changeExperience(false)" wire:loading.attr="disabled">{{ __('dashboard.progression.take') }}</x-button>
                </div>
            </form>

            <div class="mt-6 border-t border-gray-200 pt-6 dark:border-gray-700">
                <x-confirm-button
                    wire:click="resetUpgrades"
                    :label="__('dashboard.progression.reset_upgrades')"
                    :help="__('dashboard.progression.reset_upgrades_help')"
                    :confirm="__('dashboard.progression.reset_confirm')"
                />
            </div>
        </x-card>
    @endif
</div>
