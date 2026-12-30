<div class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.accounts.title')">
        @if ($canOpen)
            <x-slot:actions>
                <a href="{{ route('admin.accounts.create') }}" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800">{{ __('dashboard.bank.open') }}</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <x-card>
        <div class="mb-5 grid items-end gap-4 sm:grid-cols-2">
            <x-input name="search" type="search" wire:model.live.debounce.400ms="search" :label="__('dashboard.bank.search')" maxlength="50" />
            <x-select name="kind" wire:model.live="kind" :label="__('dashboard.bank.kind')">
                @foreach (['personal', 'company'] as $option)
                    <option value="{{ $option }}">{{ __('dashboard.bank.kinds.'.$option) }}</option>
                @endforeach
            </x-select>
        </div>

        @if ($accounts->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.bank.none') }}</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($accounts as $account)
                    <li wire:key="{{ $kind }}-{{ $account->id }}">
                        <a href="{{ route('admin.accounts.show', [$isCompany ? 'company' : 'personal', $account->id]) }}" class="flex items-center justify-between gap-4 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <span class="min-w-0">
                                <span class="block truncate font-medium">{{ $isCompany ? $account->company->name : $account->player->username }}</span>
                                <span class="block truncate text-gray-600 dark:text-gray-400">#{{ $account->id }} · {{ $account->displayName() }}</span>
                            </span>
                            <x-money :amount="$account->balance" class="font-medium" />
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $accounts->links() }}</div>
        @endif
    </x-card>
</div>
