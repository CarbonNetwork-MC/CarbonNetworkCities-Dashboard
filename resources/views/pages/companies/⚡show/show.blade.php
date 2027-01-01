<div wire:poll.10s class="mx-auto max-w-7xl space-y-4">
    <x-page-header :pages="['dashboard' => __('dashboard.title'), 'companies.index' => __('dashboard.companies.title')]" :title="$company->name">
        <x-slot:actions>
            @if (! $company->isHolding())
                <a href="{{ route('companies.sell', $company->id) }}" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800">{{ __('dashboard.shop.new_sale') }}</a>
            @elseif ($isManager)
                <a href="{{ route('companies.holding', $company->id) }}" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800">{{ __('dashboard.holding.title') }}</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($isManager)
        <x-notifications :company="$company" :notifications="$notifications" />
    @endif

    <div class="grid grid-flow-dense gap-4 md:grid-cols-2 xl:grid-cols-3">
        @if (! $company->isHolding())
            <x-card :title="__('dashboard.shop.stock')" :href="route('companies.products', $company->id)">
                @if ($products->isEmpty())
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.no_products') }}</p>
                @else
                    <ul class="grid grid-cols-2 gap-x-6 gap-y-4 text-sm">
                        @foreach ($products as $product)
                            <li wire:key="product-{{ $product->id }}" class="min-w-0">
                                <span class="block truncate font-medium">{{ $product->item->plainName() }}</span>
                                <span class="block text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.in_stock', ['quantity' => $product->stock]) }}</span>
                                <x-stock-bar :product="$product" class="mt-2" />
                            </li>
                        @endforeach
                    </ul>
                    @if ($moreProducts > 0)
                        <a href="{{ route('companies.products', $company->id) }}" class="mt-4 inline-block text-sm font-medium text-green-700 hover:underline dark:text-green-400">{{ trans_choice('dashboard.shop.more_products', $moreProducts) }}</a>
                    @endif
                @endif
            </x-card>

            <x-card :title="__('dashboard.shop.week.title')" :href="route('companies.sales', $company->id)">
                <dl class="grid grid-cols-2 gap-x-6 gap-y-5 text-sm">
                    @if ($isManager)
                        <div>
                            <dt class="text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.week.revenue') }}</dt>
                            <dd class="mt-1 text-lg font-semibold"><x-money :amount="$week['revenue']" /></dd>
                        </div>
                        <div>
                            <dt class="text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.sales') }}</dt>
                            <dd class="mt-1 text-lg font-semibold tabular-nums">{{ $week['sales'] }}</dd>
                        </div>
                    @endif
                    @foreach (['best', 'worst', 'customer'] as $key)
                        <div class="min-w-0">
                            <dt class="text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.week.'.$key) }}</dt>
                            <dd class="mt-1">
                                <span class="block font-medium [overflow-wrap:anywhere]">{{ $week[$key]['name'] ?? '–' }}</span>
                                @isset($week[$key]['quantity'])
                                    <span class="block text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.week.sold', ['quantity' => $week[$key]['quantity']]) }}</span>
                                @endisset
                                @if ($isManager && $week[$key])
                                    <x-money :amount="$week[$key]['amount']" class="text-gray-600 dark:text-gray-400" />
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </x-card>

        @endif

        <x-card :title="__('dashboard.companies.employees')">
            @if ($isManager)
                <p class="-mt-2 mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.companies.employees_help') }}</p>
            @endif
            <ul class="grid grid-cols-2 gap-4 text-sm">
                @foreach ([$company->owner, ...$employees] as $person)
                    @if ($person)
                        <li wire:key="person-{{ $person->uuid }}" class="flex min-w-0 items-center gap-3">
                            <img src="https://cravatar.eu/avatar/{{ $person->uuid }}/64.png" alt="" referrerpolicy="no-referrer" loading="lazy" class="size-9 shrink-0">
                            <span class="min-w-0">
                                <span class="block truncate font-medium">{{ $person->username }}</span>
                                <span class="block text-gray-600 dark:text-gray-400">{{ $company->roleName($person->pivot->role ?? 'owner') }}</span>
                            </span>
                        </li>
                    @endif
                @endforeach
            </ul>
            @if ($employees->isEmpty())
                <p class="mt-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.companies.no_employees') }}</p>
            @endif
        </x-card>

        @if ($isManager)
            <x-card :title="__('dashboard.companies.accounts')" class="md:col-span-2">
                <x-bank-accounts :accounts="$accounts" :href="fn ($account) => route('companies.account', [$company->id, $account->id])" />
            </x-card>
        @endif

        <x-card :title="__('dashboard.companies.details')">
            <x-area :rows="[
                __('dashboard.companies.coc_number') => $company->coc_number,
                __('dashboard.types.type') => $company->type->name ?? '–',
                __('dashboard.world.country') => $company->country->name ?? '–',
                __('dashboard.companies.owner') => $company->owner->username ?? '–',
                ...($company->holding ? [__('dashboard.holding.part_of') => $company->holding->name] : []),
                __('dashboard.companies.your_role') => $company->roleName($role),
            ]" />
        </x-card>

        @if ($isManager)
            <x-card :title="__('dashboard.bank.consoles.title')" class="md:col-span-2 xl:col-span-3">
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
</div>
