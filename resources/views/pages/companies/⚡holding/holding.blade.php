@php($muted = 'text-gray-600 dark:text-gray-400')
@php($total = $overview['total'])

<div wire:poll.10s class="mx-auto max-w-7xl space-y-4">
    <x-page-header :pages="[
        'dashboard' => __('dashboard.title'),
        'companies.index' => __('dashboard.companies.title'),
        route('companies.show', $holding->id) => $holding->name,
    ]" :title="__('dashboard.holding.title')" :help="__('dashboard.holding.help')" />

    <x-card :title="__('dashboard.holding.total')">
        <dl class="grid grid-cols-2 gap-x-6 gap-y-5 text-sm sm:grid-cols-3 xl:grid-cols-6">
            @foreach (['balance', 'revenue', 'salaries'] as $key)
                <div>
                    <dt class="{{ $muted }}">{{ __('dashboard.holding.'.$key) }}</dt>
                    <dd class="mt-1 text-lg font-semibold"><x-money :amount="$total[$key]" /></dd>
                </div>
            @endforeach
            @foreach (['stock', 'orders'] as $key)
                <div>
                    <dt class="{{ $muted }}">{{ __('dashboard.holding.'.$key) }}</dt>
                    <dd class="mt-1 text-lg font-semibold tabular-nums">{{ $total[$key] }}</dd>
                </div>
            @endforeach
            <div>
                <dt class="{{ $muted }}">{{ __('dashboard.holding.headquarters') }}</dt>
                <dd class="mt-1 text-lg font-semibold [overflow-wrap:anywhere]">{{ $headquarters ?: '–' }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card :title="__('dashboard.companies.title')">
        @error('company')
            <p role="alert" class="mb-4 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
        <ul class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
            @foreach ($overview['companies'] as $row)
                @php($company = $row['company'])
                @php($isHolding = $company->is($holding))
                <li wire:key="company-{{ $company->id }}" class="space-y-3 py-4 first:pt-0 last:pb-0">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('companies.show', $company->id) }}" class="font-medium [overflow-wrap:anywhere] hover:underline">{{ $company->name }}</a>
                            <p class="{{ $muted }}">{{ $company->type->name ?? __('dashboard.types.no_type') }} · {{ $company->country->name ?? '–' }}</p>
                        </div>
                        @if ($isOwner && ! $isHolding)
                            <x-confirm-button
                                wire:click="remove({{ $company->id }})"
                                :label="__('dashboard.holding.remove')"
                                :help="__('dashboard.holding.remove_help')"
                                :confirm="__('dashboard.holding.remove_confirm')"
                            />
                        @endif
                    </div>
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-3 sm:grid-cols-5">
                        @foreach ($isHolding ? ['balance'] : ['balance', 'revenue', 'salaries'] as $key)
                            <div>
                                <dt class="{{ $muted }}">{{ __('dashboard.holding.'.$key) }}</dt>
                                <dd class="mt-1 font-medium"><x-money :amount="$row[$key]" /></dd>
                            </div>
                        @endforeach
                        @unless ($isHolding)
                            @foreach (['stock', 'orders'] as $key)
                                <div>
                                    <dt class="{{ $muted }}">{{ __('dashboard.holding.'.$key) }}</dt>
                                    <dd class="mt-1 font-medium tabular-nums">{{ $row[$key] }}</dd>
                                </div>
                            @endforeach
                        @endunless
                    </dl>
                </li>
            @endforeach
        </ul>
    </x-card>

    @if ($isOwner)
        <x-card :title="__('dashboard.holding.add_title')">
            <p class="mb-4 text-sm {{ $muted }}">{{ __('dashboard.holding.add_help') }}</p>
            @if ($available->isEmpty())
                <p class="text-sm {{ $muted }}">{{ __('dashboard.holding.none_available') }}</p>
            @else
                <form wire:submit="add" class="space-y-5">
                    <div class="sm:w-1/2">
                        <x-select name="companyId" wire:model="companyId" :label="__('dashboard.holding.company')" :error="$errors->first('companyId')" required>
                            <option value="">{{ __('dashboard.world.choose') }}</option>
                            @foreach ($available as $option)
                                <option wire:key="available-{{ $option->id }}" value="{{ $option->id }}">{{ $option->name }}</option>
                            @endforeach
                        </x-select>
                    </div>
                    <x-button wire:loading.attr="disabled" wire:target="add">{{ __('dashboard.holding.add') }}</x-button>
                </form>
            @endif
        </x-card>
    @endif
</div>
