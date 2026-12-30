<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin'), 'admin.accounts.index' => __('dashboard.accounts.title')]" :title="__('dashboard.bank.open')" />

    <x-card>
        <form wire:submit="save" class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-select name="kind" wire:model.live="kind" :label="__('dashboard.bank.kind')" :error="$errors->first('kind')" required>
                    @foreach (['personal', 'company'] as $option)
                        <option value="{{ $option }}">{{ __('dashboard.bank.kinds.'.$option) }}</option>
                    @endforeach
                </x-select>
                @if ($kind === 'company')
                    <div wire:key="company">
                        <x-select name="company" wire:model="company" :label="__('dashboard.bank.company')" :error="$errors->first('company')" required>
                            <option value="">{{ __('dashboard.world.choose') }}</option>
                            @foreach ($companies as $option)
                                <option value="{{ $option->id }}">{{ $option->name }} ({{ $option->coc_number }})</option>
                            @endforeach
                        </x-select>
                    </div>
                @else
                    <div wire:key="player">
                        <x-input name="playerName" wire:model="playerName" :label="__('dashboard.bank.player')" :error="$errors->first('playerName')" maxlength="16" autocomplete="off" required />
                    </div>
                    <div wire:key="type">
                        <x-select name="type" wire:model="type" :label="__('dashboard.bank.type')" :error="$errors->first('type')" required>
                            @foreach ($types as $option)
                                <option value="{{ $option->value }}">{{ __('dashboard.accounts.types.'.$option->value) }}</option>
                            @endforeach
                        </x-select>
                    </div>
                @endif
                <div wire:key="name-{{ $kind }}">
                    <x-input name="name" wire:model="name" :label="__($kind === 'company' ? 'dashboard.bank.name' : 'dashboard.bank.optional_name')" :error="$errors->first('name')" maxlength="30" autocomplete="off" :required="$kind === 'company'" />
                </div>
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.bank.open_help', ['max' => App\Actions\Bank\OpenBankAccount::MAX_ACCOUNTS]) }}</p>
            <x-button>{{ __('dashboard.bank.open') }}</x-button>
        </form>
    </x-card>
</div>
