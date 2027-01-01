<div class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.companies.title')">
        @if ($canManage)
            <x-slot:actions>
                <a href="{{ route('admin.companies.create') }}" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800">{{ __('dashboard.companies.create') }}</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <x-card>
        <div class="mb-5 grid items-end gap-4 sm:grid-cols-3">
            <x-input name="search" type="search" wire:model.live.debounce.400ms="search" :label="__('dashboard.companies.search')" maxlength="50" />
            <x-select name="type" wire:model.live="type" :label="__('dashboard.types.type')">
                <option value="">{{ __('dashboard.world.all') }}</option>
                <option value="none">{{ __('dashboard.types.no_type') }}</option>
                @foreach ($types as $option)
                    <option value="{{ $option->id }}">{{ $option->name }}</option>
                @endforeach
            </x-select>
            <x-select name="status" wire:model.live="status" :label="__('dashboard.companies.status')">
                @foreach (['open', 'closed', 'all'] as $option)
                    <option value="{{ $option }}">{{ __('dashboard.companies.statuses.'.$option) }}</option>
                @endforeach
            </x-select>
        </div>

        @if ($companies->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.companies.none') }}</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($companies as $company)
                    <li wire:key="{{ $company->id }}">
                        <a href="{{ route('admin.companies.show', $company->id) }}" class="grid gap-x-4 gap-y-1 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 sm:grid-cols-3 sm:items-center dark:hover:bg-gray-700/50">
                            <span class="min-w-0">
                                <span class="block truncate font-medium">{{ $company->name }}</span>
                                <span class="block text-gray-600 dark:text-gray-400">{{ $company->coc_number }} · {{ $company->type->name ?? __('dashboard.types.no_type') }}{{ $company->country ? ' · '.$company->country->name : '' }}</span>
                            </span>
                            <span class="text-gray-600 dark:text-gray-400">{{ $company->owner->username ?? '–' }}</span>
                            <span class="text-gray-600 sm:text-right dark:text-gray-400">
                                @if ($company->closed_at)
                                    {{ __('dashboard.companies.statuses.closed') }}
                                @else
                                    {{ trans_choice('dashboard.companies.employee_count', $company->employees_count) }} · {{ trans_choice('dashboard.world.plot_count', $company->plots_count) }}
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $companies->links() }}</div>
        @endif
    </x-card>
</div>
