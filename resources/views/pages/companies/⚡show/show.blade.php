<div wire:poll.10s class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="['dashboard' => __('dashboard.title'), 'companies.index' => __('dashboard.companies.title')]" :title="$company->name" />

    <x-card :title="__('dashboard.companies.details')">
        <x-area :rows="[
            __('dashboard.companies.coc_number') => $company->coc_number,
            __('dashboard.companies.owner') => $company->owner->username ?? '–',
            __('dashboard.companies.your_role') => __('dashboard.companies.roles.'.$role),
        ]" />
    </x-card>

    @if ($isManager)
        <x-card :title="__('dashboard.companies.accounts')">
            <x-bank-accounts :accounts="$accounts" :href="fn ($account) => route('companies.account', [$company->id, $account->id])" />
        </x-card>

        <x-card :title="__('dashboard.companies.employees')">
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.companies.employees_help') }}</p>
            @if ($company->employees->isEmpty())
                <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.companies.no_employees') }}</p>
            @else
                <ul class="mt-2 divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    @foreach ($company->employees->sortBy('username') as $employee)
                        <li wire:key="employee-{{ $employee->uuid }}" class="flex items-center justify-between gap-4 py-3">
                            <span class="font-medium">{{ $employee->username }}</span>
                            <span class="text-gray-600 dark:text-gray-400">{{ __('dashboard.companies.roles.'.$employee->pivot->role) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card :title="__('dashboard.bank.consoles.title')">
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.companies.consoles_help') }}</p>
            @if ($consoles->isEmpty())
                <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.companies.no_consoles') }}</p>
            @else
                <ul class="mt-2 divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    @foreach ($consoles as $console)
                        <li wire:key="console-{{ $console->id }}" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-3">
                            <span>
                                <span class="font-medium">{{ $console->plot->code }}</span>
                                <span class="text-gray-600 dark:text-gray-400">{{ $console->x }}, {{ $console->y }}, {{ $console->z }}</span>
                            </span>
                            <span class="text-gray-600 dark:text-gray-400">{{ __('dashboard.bank.consoles.states.'.$console->state()) }} · {{ $console->companyBankAccount->name }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    @endif
</div>
