@php
    $user = auth()->user();
    $player = $user->accountLink?->player;
    $adminGroups = $player ? App\Support\AdminMenu::for($user) : [];
    // The company whose pages are open. Those pages check the access themselves.
    $company = $player && request()->routeIs('companies.*') && request()->route('company')
        ? App\Models\Company::query()->workedAtBy($player)->with(['employees', 'type', 'holding.employees'])->find(request()->route('company'))
        : null;
    $row = 'flex w-full items-center gap-2 px-3 py-2 text-sm text-zinc-700 dark:text-zinc-200';
@endphp

{{-- Bar with the menu button on small screens --}}
<div class="sticky top-0 z-30 flex items-center gap-3 border-b border-zinc-200 bg-white p-3 text-zinc-800 lg:hidden dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-100">
    <button type="button" @click="menuOpen = true" :aria-expanded="menuOpen" aria-label="{{ __('dashboard.menu') }}" class="cursor-pointer rounded-xl border border-zinc-200 p-2 dark:border-zinc-800">
        <x-icon name="menu" />
    </button>
    <x-logo />
</div>
<div x-show="menuOpen" x-cloak x-transition.opacity @click="menuOpen = false" class="fixed inset-0 z-40 bg-black/40 lg:hidden"></div>

<aside
    @keydown.escape.window="menuOpen = false"
    class="fixed top-0 z-50 flex h-dvh w-64 shrink-0 flex-col border-r border-zinc-200 bg-white p-3 transition-all duration-200 lg:visible lg:sticky lg:translate-x-0 lg:p-4 dark:border-zinc-800 dark:bg-zinc-900"
    :class="{ 'max-lg:invisible max-lg:-translate-x-full': ! menuOpen, 'lg:w-20': collapsed }"
    x-cloak
>
    <div class="mb-2 flex items-center justify-between gap-2 border-b border-zinc-200 pb-3 dark:border-zinc-800">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2 text-zinc-800 dark:text-zinc-100" :class="collapsed && 'lg:hidden'">
            @if ($player)
                <img src="https://cravatar.eu/avatar/{{ $player->uuid }}/64.png" alt="" referrerpolicy="no-referrer" class="size-8">
                <span class="truncate text-lg font-semibold">{{ $player->username }}</span>
            @else
                <x-logo class="text-base! whitespace-nowrap" />
            @endif
        </a>
        <button type="button" @click="collapsed = ! collapsed" :aria-expanded="! collapsed" aria-label="{{ __('dashboard.collapse_menu') }}" class="hidden cursor-pointer rounded-xl p-2 text-zinc-600 hover:text-zinc-900 lg:block dark:text-zinc-300 dark:hover:text-white">
            <x-icon name="chevron-left" class="transition-transform" ::class="collapsed && 'rotate-180'" />
        </button>
    </div>

    <nav aria-label="{{ __('dashboard.menu') }}" class="flex min-h-0 flex-1 flex-col gap-2 overflow-x-hidden overflow-y-auto" :class="collapsed && 'lg:[scrollbar-width:none]'">
        @if ($player && request()->routeIs('admin.*'))
            <x-nav-item route="dashboard" icon="chevron-left">{{ __('dashboard.back_to_dashboard') }}</x-nav-item>
            <hr class="border-zinc-200 dark:border-zinc-800">
            @foreach ($adminGroups as $group)
                @if (count($group['pages']) === 1)
                    <x-nav-item :route="$group['pages'][0]['route']" :active="$group['pages'][0]['active']" :icon="$group['pages'][0]['icon']">{{ $group['pages'][0]['label'] }}</x-nav-item>
                @else
                    <x-nav-group :label="$group['label']" :icon="$group['icon']" :active="$group['active']">
                        @foreach ($group['pages'] as $page)
                            <x-nav-item :route="$page['route']" :active="$page['active']" :icon="$page['icon']">{{ $page['label'] }}</x-nav-item>
                        @endforeach
                    </x-nav-group>
                @endif
            @endforeach
        @elseif ($player)
            <x-nav-item route="dashboard" icon="home">{{ __('dashboard.title') }}</x-nav-item>
            <x-nav-item route="progression" icon="chart">{{ __('dashboard.progression.title') }}</x-nav-item>
            <x-nav-item route="accounts.index" active="accounts.*" icon="bank">{{ __('dashboard.accounts.menu') }}</x-nav-item>
            <x-nav-item route="companies.index" icon="briefcase">{{ __('dashboard.companies.title') }}</x-nav-item>
            @if ($company)
                <x-nav-group :label="$company->name" icon="building" :active="true">
                    <x-nav-item route="companies.show" :params="[$company->id]" :active="['companies.show', 'companies.account']" icon="home">{{ __('dashboard.companies.overview') }}</x-nav-item>
                    {{-- A holding sells nothing itself, so it has no other pages. --}}
                    @if ($company->isHolding())
                        @if ($company->roleOf($player) !== 'employee')
                            <x-nav-item route="companies.holding" :params="[$company->id]" icon="briefcase">{{ __('dashboard.holding.title') }}</x-nav-item>
                        @endif
                    @else
                        <x-nav-item route="companies.sales" :params="[$company->id]" :active="['companies.sales', 'companies.sale', 'companies.sell']" icon="cash">{{ __('dashboard.shop.sales') }}</x-nav-item>
                        <x-nav-item route="companies.products" :params="[$company->id]" :active="['companies.products', 'companies.product']" icon="list">{{ __('dashboard.shop.products') }}</x-nav-item>
                        @if ($company->roleOf($player) !== 'employee')
                            <x-nav-item route="companies.stock" :params="[$company->id]" icon="box">{{ __('dashboard.shop.update_stock') }}</x-nav-item>
                        @endif
                        {{-- Without open orders, a company that stopped as a wholesaler has nothing to deliver. --}}
                        @if ($company->isWholesaler() || App\Models\WholesaleOrder::query()->open()->handledBy($company)->exists())
                            <x-nav-item route="companies.deliveries" :params="[$company->id]" icon="truck">{{ __('dashboard.wholesale.deliveries') }}</x-nav-item>
                        @endif
                        @if ($company->roleOf($player) !== 'employee')
                            <x-nav-item route="companies.orders" :params="[$company->id]" :active="['companies.orders', 'companies.order-create']" icon="cart">{{ __('dashboard.wholesale.purchases') }}</x-nav-item>
                        @endif
                        <x-nav-item route="companies.salaries" :params="[$company->id]" icon="wallet">{{ __('dashboard.salary.title') }}</x-nav-item>
                        @if ($company->roleOf($player) !== 'employee')
                            <x-nav-item route="companies.settings" :params="[$company->id]" icon="cog">{{ __('dashboard.salary.settings') }}</x-nav-item>
                        @endif
                    @endif
                </x-nav-group>
            @endif
            @if ($adminGroups)
                <div class="mt-auto border-t border-zinc-200 py-3 dark:border-zinc-800">
                    <x-nav-item route="admin.index" active="admin.*" icon="shield">{{ __('dashboard.admin') }}</x-nav-item>
                </div>
            @endif
        @else
            <x-nav-item route="link.create" icon="link">{{ __('dashboard.link.title') }}</x-nav-item>
        @endif
    </nav>

    <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative border-t border-zinc-200 pt-3 dark:border-zinc-800">
        <div x-show="open" x-cloak x-transition class="absolute bottom-full left-0 mb-2 w-56 divide-y divide-zinc-200 overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xl dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-900">
            <a href="{{ route('profile.edit') }}" class="{{ $row }} hover:bg-zinc-100 dark:hover:bg-zinc-800">
                <x-icon name="user" />
                {{ __('dashboard.profile.title') }}
            </a>
            <button type="button" role="switch" @click="dark = ! dark" :aria-checked="dark" class="{{ $row }} cursor-pointer hover:bg-zinc-100 dark:hover:bg-zinc-800">
                <x-icon name="moon" />
                {{ __('dashboard.dark_mode') }}
                <span class="ml-auto flex h-5 w-9 items-center rounded-full bg-zinc-300 dark:bg-green-600">
                    <span class="size-4 translate-x-0.5 rounded-full bg-white shadow transition-transform dark:translate-x-4.5"></span>
                </span>
            </button>
            <div class="{{ $row }}">
                <x-icon name="language" />
                {{ __('dashboard.language') }}
                <x-locale-switcher class="ml-auto" />
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="flex w-full cursor-pointer items-center gap-2 px-3 py-2 text-sm text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/30">
                    <x-icon name="logout" />
                    {{ __('dashboard.auth.logout') }}
                </button>
            </form>
        </div>

        <button type="button" @click="open = ! open" :aria-expanded="open" title="{{ $user->name }}" class="flex w-full cursor-pointer items-center gap-3 rounded-xl px-2 py-2 text-left hover:bg-zinc-100 dark:hover:bg-zinc-800">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-green-600 text-sm font-semibold text-white" aria-hidden="true">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
            <span class="min-w-0 flex-1" :class="collapsed && 'lg:hidden'">
                <span class="block truncate text-sm font-medium text-zinc-800 dark:text-zinc-100">{{ $user->name }}</span>
                <span class="block truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $user->email }}</span>
            </span>
            <x-icon name="chevron-up" class="size-4! text-zinc-500" ::class="collapsed && 'lg:hidden'" />
        </button>
    </div>
</aside>
