{{-- Shows bank accounts as cards, or below each other with `list`. Pass a closure as href for another page than the player's own. --}}
@props(['accounts', 'list' => false, 'href' => fn ($account) => route('accounts.show', $account->id)])

@if ($accounts->isEmpty())
    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.accounts.none') }}</p>
@else
    <ul @class(['divide-y divide-gray-200 dark:divide-gray-700' => $list, 'grid grid-cols-1 gap-4 sm:grid-cols-2' => ! $list])>
        @foreach ($accounts as $account)
            <li wire:key="account-{{ $account->id }}">
                <a href="{{ $href($account) }}" @class([
                    'flex items-center gap-x-4 gap-y-3',
                    'px-6 py-4 hover:bg-gray-50 dark:hover:bg-gray-700/40' => $list,
                    'flex-wrap rounded-xl bg-gray-50 p-4 ring-1 ring-gray-200 transition hover:ring-2 hover:ring-green-600 dark:bg-gray-700/40 dark:ring-gray-700 dark:hover:ring-green-500' => ! $list,
                ])>
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-green-500/15 text-green-700 dark:text-green-400">
                        <x-icon name="bank" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-medium">{{ $account->displayName() }}</span>
                        <span class="block truncate text-sm text-gray-600 dark:text-gray-400">#{{ $account->id }}{{ $account->name && $account->type ? ' · '.__('dashboard.accounts.types.'.$account->type->value) : '' }}</span>
                    </span>
                    <x-money :amount="$account->balance" :class="$list ? 'text-lg font-semibold' : 'basis-full text-2xl font-semibold'" />
                    @if ($list)
                        <x-icon name="chevron-left" class="size-4! rotate-180 text-gray-400 max-sm:hidden" />
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
@endif
