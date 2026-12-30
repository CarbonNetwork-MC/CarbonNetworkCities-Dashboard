<div wire:poll.10s class="mx-auto max-w-5xl space-y-4">
    <a href="{{ route('accounts.index') }}" class="inline-flex items-center gap-1 text-sm text-green-700 hover:underline dark:text-green-400">
        <x-icon name="chevron-left" class="size-4!" />
        {{ __('dashboard.accounts.title') }}
    </a>

    <x-card>
        <h1 class="text-xl font-semibold break-words">{{ $account->displayName() }} <span class="font-normal text-gray-600 dark:text-gray-400">#{{ $account->id }}</span></h1>
        @if ($account->name)
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.accounts.types.'.$account->type->value) }}</p>
        @endif
        <x-money :amount="$account->balance" class="mt-2 block text-3xl font-semibold" />
    </x-card>

    <x-card :title="__('dashboard.accounts.transactions')">
        <div role="group" aria-label="{{ __('dashboard.accounts.filter') }}" class="mb-5 flex flex-wrap gap-2 text-sm">
            @foreach ($directions as $option)
                <button
                    type="button"
                    wire:click="$set('direction', '{{ $option }}')"
                    aria-pressed="{{ $option === $direction ? 'true' : 'false' }}"
                    @class([
                        'cursor-pointer rounded-lg px-4 py-2 font-medium',
                        'bg-green-700 text-white' => $option === $direction,
                        'bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600' => $option !== $direction,
                    ])
                >{{ __('dashboard.accounts.directions.'.$option) }}</button>
            @endforeach
        </div>

        @if ($transactions->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.accounts.no_transactions') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-400">
                        <tr>
                            <th class="py-2 pr-4 font-medium max-sm:hidden">{{ __('dashboard.accounts.date') }}</th>
                            <th class="py-2 pr-4 font-medium">{{ __('dashboard.accounts.type') }}</th>
                            <th class="py-2 pr-4 font-medium max-sm:hidden">{{ __('dashboard.accounts.description') }}</th>
                            <th class="py-2 text-right font-medium sm:pr-4">{{ __('dashboard.accounts.amount') }}</th>
                            <th class="py-2 text-right font-medium max-sm:hidden">{{ __('dashboard.accounts.balance_after') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($transactions as $transaction)
                            @php($outgoing = $transaction->type->isOutgoing())
                            {{-- Small screens show the date and the description below the type. --}}
                            <tr wire:key="transaction-{{ $transaction->id }}">
                                <td class="py-3 pr-4 whitespace-nowrap max-sm:hidden">{{ $transaction->created_at?->format('d-m-Y H:i') }}</td>
                                <td class="py-3 pr-4">
                                    {{ __('dashboard.accounts.transaction_types.'.$transaction->type->value) }}
                                    <span class="block text-gray-600 sm:hidden dark:text-gray-400">{{ $transaction->description }}</span>
                                    <span class="block text-gray-600 sm:hidden dark:text-gray-400">{{ $transaction->created_at?->format('d-m-Y H:i') }}</span>
                                </td>
                                <td class="py-3 pr-4 max-sm:hidden">{{ $transaction->description }}</td>
                                <td @class(['py-3 text-right font-medium whitespace-nowrap sm:pr-4', 'text-red-600 dark:text-red-400' => $outgoing, 'text-green-700 dark:text-green-400' => ! $outgoing])>
                                    {{ $outgoing ? '-' : '+' }} <x-money :amount="$transaction->amount" />
                                </td>
                                <td class="py-3 text-right max-sm:hidden"><x-money :amount="$transaction->balance_after" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $transactions->links() }}</div>
        @endif
    </x-card>
</div>
