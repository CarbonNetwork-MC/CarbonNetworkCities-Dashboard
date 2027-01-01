<div wire:poll.10s class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="['dashboard' => __('dashboard.title')]" :title="__('dashboard.companies.title')">
        <x-slot:actions>
            <a href="{{ route('companies.apply') }}" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800">{{ __($hasApplication ? 'dashboard.applications.view' : 'dashboard.applications.apply') }}</a>
        </x-slot:actions>
    </x-page-header>
    <x-card>
        @if ($companies->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.companies.own_none') }}</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($companies as $company)
                    <li wire:key="company-{{ $company->id }}">
                        <a href="{{ route('companies.show', $company->id) }}" class="flex items-center justify-between gap-4 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <span class="min-w-0">
                                <span class="block truncate font-medium">{{ $company->name }}</span>
                                <span class="block text-gray-600 dark:text-gray-400">{{ __('dashboard.companies.coc_number') }} {{ $company->coc_number }}</span>
                            </span>
                            <x-badge class="shrink-0">{{ __('dashboard.companies.roles.'.$company->roleOf($player)) }}</x-badge>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</div>
