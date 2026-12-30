{{-- The transactions of a bank account, from App\Support\Transactions. The page needs a property "direction" for the filter. --}}
@props(['transactions', 'direction'])
@php($active = in_array($direction, App\Support\Transactions::DIRECTIONS, true) ? $direction : 'all')

<div>
    <div role="group" aria-label="{{ __('dashboard.accounts.filter') }}" class="mb-5 flex flex-wrap gap-2 text-sm">
        @foreach (App\Support\Transactions::DIRECTIONS as $option)
            <button
                type="button"
                wire:click="$set('direction', '{{ $option }}')"
                aria-pressed="{{ $option === $active ? 'true' : 'false' }}"
                @class([
                    'cursor-pointer rounded-lg px-4 py-2 font-medium',
                    'bg-green-700 text-white' => $option === $active,
                    'bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600' => $option !== $active,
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
                        @php($about = collect([$transaction->description, $transaction instanceof App\Models\CompanyBankTransaction ? $transaction->player?->username : null])->filter()->implode(' · '))
                        {{-- Small screens show the date and the description below the type. --}}
                        <tr wire:key="transaction-{{ $transaction->id }}">
                            <td class="py-3 pr-4 whitespace-nowrap max-sm:hidden">{{ $transaction->created_at?->format('d-m-Y H:i') }}</td>
                            <td class="py-3 pr-4">
                                {{ __('dashboard.accounts.transaction_types.'.$transaction->type->value) }}
                                <span class="block text-gray-600 sm:hidden dark:text-gray-400">{{ $about }}</span>
                                <span class="block text-gray-600 sm:hidden dark:text-gray-400">{{ $transaction->created_at?->format('d-m-Y H:i') }}</span>
                            </td>
                            <td class="py-3 pr-4 max-sm:hidden">{{ $about }}</td>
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
</div>
