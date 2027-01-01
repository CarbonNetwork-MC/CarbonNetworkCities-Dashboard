<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="[
        'dashboard' => __('dashboard.title'),
        'companies.index' => __('dashboard.companies.title'),
        route('companies.show', $company->id) => $company->name,
    ]" :title="__('dashboard.salary.settings')" :help="__('dashboard.salary.settings_help')" />

    <form wire:submit="save" class="space-y-4">
        <x-card :title="__('dashboard.salary.title')">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="percentage" wire:model="percentage" inputmode="decimal" :label="__('dashboard.salary.percentage')" :error="$errors->first('percentage')" maxlength="6" autocomplete="off" required />
                <x-select name="tipScheme" wire:model="tipScheme" :label="__('dashboard.salary.tip_scheme')" :error="$errors->first('tipScheme')" required>
                    @foreach (App\Enums\TipScheme::cases() as $scheme)
                        <option value="{{ $scheme->value }}">{{ __('dashboard.salary.tip_schemes.'.$scheme->value) }}</option>
                    @endforeach
                </x-select>
            </div>
            <p class="mt-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.salary.percentage_help') }}</p>
        </x-card>

        <x-card :title="__('dashboard.companies.employees')">
            @if ($employees->isEmpty())
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.companies.no_employees') }}</p>
            @else
                <p class="-mt-2 mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.salary.own_percentage_help') }}</p>
                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach ($employees as $employee)
                        <div wire:key="employee-{{ $employee->uuid }}">
                            <x-input
                                name="own-{{ $employee->uuid }}"
                                wire:model="own.{{ $employee->uuid }}"
                                inputmode="decimal"
                                :label="$employee->username.' ('.__('dashboard.companies.roles.'.$employee->pivot->role).')'"
                                :error="$errors->first('own.'.$employee->uuid)"
                                :placeholder="__('dashboard.salary.like_company')"
                                :disabled="$employee->uuid === $self"
                                class="disabled:opacity-50"
                                maxlength="6"
                                autocomplete="off"
                            />
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>

        @error('company')
            <p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
        <x-button wire:loading.attr="disabled" wire:target="save">{{ __('dashboard.lists.save') }}</x-button>
    </form>

    @if ($company->isWholesaler())
        <x-card :title="__('dashboard.trade.receive')">
            <form wire:submit="saveDelivery" class="space-y-5">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-input name="shopDeliveryFee" wire:model="shopDeliveryFee" inputmode="decimal" :label="__('dashboard.delivery.fee')" :error="$errors->first('shopDeliveryFee')" :placeholder="__('dashboard.delivery.no_fee')" maxlength="11" autocomplete="off" />
                    <x-input name="deliveryFee" wire:model="deliveryFee" inputmode="decimal" :label="__('dashboard.trade.fee')" :error="$errors->first('deliveryFee')" :placeholder="__('dashboard.trade.no_fee')" maxlength="11" autocomplete="off" />
                </div>
                @foreach ($company->country_id ? ['dashboard.delivery.help', 'dashboard.trade.receive_help'] : ['dashboard.trade.no_country'] as $text)
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __($text) }}</p>
                @endforeach
                <x-button wire:loading.attr="disabled" wire:target="saveDelivery">{{ __('dashboard.lists.save') }}</x-button>
            </form>
        </x-card>
    @endif
</div>
