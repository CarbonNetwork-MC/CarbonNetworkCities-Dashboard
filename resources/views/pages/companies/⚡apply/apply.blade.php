@php($muted = 'text-sm text-gray-600 dark:text-gray-400')

<div @if ($isOpen) wire:poll.10s @endif class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['dashboard' => __('dashboard.title'), 'companies.index' => __('dashboard.companies.title')]" :title="__('dashboard.applications.apply')" :help="$isOpen ? null : __('dashboard.applications.apply_help')" />

    @error('application')
        <x-card><p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p></x-card>
    @enderror

    @if ($application)
        <x-card :title="__('dashboard.applications.yours')">
            <p class="mb-5 flex flex-wrap items-center gap-3 text-sm">
                <x-badge>{{ __('dashboard.applications.statuses.'.$application->status->value) }}</x-badge>
                <span>{{ __('dashboard.applications.status_help.'.$application->status->value) }}</span>
            </p>
            <x-area :rows="[
                __('dashboard.companies.name') => $application->name,
                __('dashboard.types.type') => $application->type->name,
                __('dashboard.applications.plot') => $application->plot->code ?? __('dashboard.applications.plot_gone'),
                __('dashboard.applications.sent_on') => $application->created_at?->format('d-m-Y H:i') ?? '–',
                ...($application->reason === null ? [] : [__('dashboard.applications.reason') => $application->reason]),
            ]" />

            @if ($application->status === App\Enums\ApplicationStatus::Approved)
                <form wire:submit="pay({{ $application->id }})" class="mt-6 space-y-4 border-t border-gray-200 pt-6 dark:border-gray-700">
                    <p class="text-sm">{{ __('dashboard.applications.fee') }}: <x-money :amount="$application->fee" class="font-semibold" /></p>
                    @if ((float) $application->fee > 0)
                        <x-select name="account" wire:model="account" :label="__('dashboard.applications.account')" :error="$errors->first('account')" required>
                            <option value="">{{ __('dashboard.world.choose') }}</option>
                            @foreach ($accounts as $option)
                                <option value="{{ $option->id }}">#{{ $option->id }} {{ $option->displayName() }} (€{{ number_format((float) $option->balance, 2) }})</option>
                            @endforeach
                        </x-select>
                    @endif
                    @foreach (['plot', 'name', 'type'] as $field)
                        @error($field)
                            <p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    @endforeach
                    <p class="{{ $muted }}">{{ __('dashboard.applications.pay_help') }}</p>
                    <x-button wire:loading.attr="disabled" wire:target="pay">{{ __('dashboard.applications.pay') }}</x-button>
                </form>
            @endif

            @if ($isOpen)
                <div class="mt-6 border-t border-gray-200 pt-6 dark:border-gray-700">
                    <x-confirm-button
                        wire:click="withdraw({{ $application->id }})"
                        :label="__('dashboard.applications.withdraw')"
                        :help="__('dashboard.applications.withdraw_help')"
                        :confirm="__('dashboard.applications.withdraw_confirm')"
                    />
                </div>
            @endif
        </x-card>
    @endif

    @if (! $isOpen)
        <x-card>
            <form wire:submit="apply" class="space-y-5">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-select name="type" wire:model.live="type" :label="__('dashboard.types.type')" :error="$errors->first('type')" required>
                        <option value="">{{ __('dashboard.world.choose') }}</option>
                        @foreach ($types as $option)
                            <option value="{{ $option->id }}">{{ $option->name }}</option>
                        @endforeach
                    </x-select>
                    <x-select name="plot" wire:model="plot" :label="__('dashboard.applications.plot')" :error="$errors->first('plot')" required>
                        <option value="">{{ __('dashboard.world.choose') }}</option>
                        @foreach ($plots as $option)
                            <option wire:key="plot-{{ $option->id }}" value="{{ $option->id }}">{{ $option->code }} · {{ $option->region->city->display_name }} · {{ __('dashboard.world.plots.types.'.$option->type->value) }}</option>
                        @endforeach
                    </x-select>
                </div>
                @if ($chosen)
                    <p class="{{ $muted }}">
                        {{ __('dashboard.applications.type_needs', ['plots' => collect($chosen->plot_types)->map(fn ($type) => __('dashboard.world.plots.types.'.$type))->implode(', ')]) }}
                        {{ __('dashboard.applications.fee') }}: <x-money :amount="$chosen->fee" />
                    </p>
                @endif
                @if ($plots->isEmpty())
                    <p class="text-sm text-amber-700 dark:text-amber-400">{{ __('dashboard.applications.no_plots') }}</p>
                @endif
                <x-input name="name" wire:model="name" :label="__('dashboard.companies.name')" :error="$errors->first('name')" maxlength="50" autocomplete="off" required />
                <x-textarea name="motivation" wire:model="motivation" :label="__('dashboard.applications.motivation')" :error="$errors->first('motivation')" maxlength="500" required />
                <x-button wire:loading.attr="disabled" wire:target="apply">{{ __('dashboard.applications.send') }}</x-button>
            </form>
        </x-card>
    @endif
</div>
