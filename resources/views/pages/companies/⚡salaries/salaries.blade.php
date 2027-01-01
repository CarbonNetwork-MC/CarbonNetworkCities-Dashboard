<div wire:poll.10s class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="[
        'dashboard' => __('dashboard.title'),
        'companies.index' => __('dashboard.companies.title'),
        route('companies.show', $company->id) => $company->name,
    ]" :title="__('dashboard.salary.title')" :help="__('dashboard.salary.help')" />

    @foreach (['salary', 'company'] as $field)
        @error($field)
            <x-card><p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p></x-card>
        @enderror
    @endforeach

    @if ($isManager)
        <x-card>
            @if ($shownWeek === null)
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.salary.none') }}</p>
            @else
                <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
                    <div class="w-full sm:w-72">
                        <x-select name="week" wire:change="$set('week', $event.target.value)" :label="__('dashboard.salary.week')">
                            @foreach ($weeks as $option)
                                <option wire:key="week-{{ $option }}" value="{{ $option }}" @selected($option === $shownWeek)>{{ App\Support\SalaryWeek::label($option) }}</option>
                            @endforeach
                        </x-select>
                    </div>
                    @if ($isOver && $people->contains('paidOn', null))
                        <x-button type="button" wire:click="pay('{{ $shownWeek }}')" wire:loading.attr="disabled" wire:target="pay">{{ __('dashboard.salary.pay_all') }}</x-button>
                    @endif
                </div>
                @if (! $isOver)
                    <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.salary.week_not_over') }}</p>
                @endif
                <ul class="divide-y divide-gray-200 border-t border-gray-200 text-sm dark:divide-gray-700 dark:border-gray-700">
                    @foreach ($people->sortBy(fn ($row) => Str::lower($names[$row['key']] ?? '')) as $row)
                        <li wire:key="person-{{ $shownWeek }}-{{ $row['key'] }}" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-3">
                            <span class="min-w-0">
                                <span class="block font-medium">{{ $names[$row['key']] ?? '–' }}</span>
                                <span class="block text-gray-600 dark:text-gray-400">{{ __('dashboard.salary.salary') }} <x-money :amount="$row['salary']" /> · {{ __('dashboard.salary.tips') }} <x-money :amount="$row['tip']" />@if ($row['delivery'] !== '0.00') · {{ __('dashboard.salary.deliveries') }} <x-money :amount="$row['delivery']" />@endif</span>
                            </span>
                            <span class="flex items-center gap-4">
                                <x-money :amount="$row['total']" class="text-base font-semibold" />
                                @if ($row['paidOn'])
                                    <span class="text-gray-600 dark:text-gray-400">{{ __('dashboard.salary.paid_on', ['date' => $row['paidOn']]) }}</span>
                                @elseif ($isOver)
                                    <button type="button" wire:click="pay('{{ $shownWeek }}', '{{ $row['key'] }}')" wire:loading.attr="disabled" wire:target="pay" class="cursor-pointer font-medium text-green-700 hover:underline dark:text-green-400">{{ __('dashboard.salary.pay') }}</button>
                                @else
                                    <span class="text-gray-600 dark:text-gray-400">{{ __('dashboard.salary.running') }}</span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    @endif

    @if (! $isManager || $own->isNotEmpty())
        <x-card :title="__('dashboard.salary.own')">
            @if ($own->isEmpty())
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.salary.own_none') }}</p>
            @else
                <ul class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    @foreach ($own as $row)
                        <li wire:key="own-{{ $row['key'] }}" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-3">
                            <span>
                                <span class="block font-medium">{{ App\Support\SalaryWeek::label($row['key']) }}</span>
                                <span class="block text-gray-600 dark:text-gray-400">{{ __('dashboard.salary.salary') }} <x-money :amount="$row['salary']" /> · {{ __('dashboard.salary.tips') }} <x-money :amount="$row['tip']" />@if ($row['delivery'] !== '0.00') · {{ __('dashboard.salary.deliveries') }} <x-money :amount="$row['delivery']" />@endif</span>
                            </span>
                            <span class="flex items-center gap-4">
                                <x-money :amount="$row['total']" class="text-base font-semibold" />
                                <span class="text-gray-600 dark:text-gray-400">{{ $row['paidOn'] ? __('dashboard.salary.paid_on', ['date' => $row['paidOn']]) : __(App\Support\SalaryWeek::isOver($row['key']) ? 'dashboard.salary.unpaid' : 'dashboard.salary.running') }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    @endif
</div>
