<div @if ($isOpen) wire:poll.5s @endif class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="[
        'dashboard' => __('dashboard.title'),
        'companies.index' => __('dashboard.companies.title'),
        route('companies.show', $company->id) => $company->name,
        route('companies.sales', $company->id) => __('dashboard.shop.sales'),
    ]" :title="__('dashboard.shop.sale').' #'.$sale->id" />

    @foreach (['sale', 'company'] as $field)
        @error($field)
            <x-card><p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p></x-card>
        @enderror
    @endforeach

    <x-card>
        <x-area :rows="[
            __('dashboard.shop.status') => __('dashboard.shop.statuses.'.$sale->status()),
            __('dashboard.shop.seller') => $sale->seller->username ?? '–',
            __('dashboard.shop.customer') => $sale->customer->username ?? '–',
            __('dashboard.shop.created_on') => $sale->created_at?->format('d-m-Y H:i') ?? '–',
            ...($sale->paid_at ? [__('dashboard.shop.paid_on') => $sale->paid_at->format('d-m-Y H:i')] : []),
        ]" />
        <table class="mt-6 w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-400">
                <tr>
                    <th class="py-2 pr-4 font-medium">{{ __('dashboard.shop.item') }}</th>
                    <th class="py-2 pr-4 text-right font-medium">{{ __('dashboard.shop.quantity') }}</th>
                    <th class="py-2 text-right font-medium">{{ __('dashboard.shop.unit_price') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($sale->items as $line)
                    <tr wire:key="line-{{ $line->id }}">
                        <td class="py-3 pr-4">{{ $line->item->plainName() }}</td>
                        <td class="py-3 pr-4 text-right tabular-nums">{{ $line->quantity }}</td>
                        <td class="py-3 text-right"><x-money :amount="$line->price" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="mt-4 border-t border-gray-200 pt-4 text-right dark:border-gray-700">{{ __('dashboard.shop.total') }} <x-money :amount="$sale->total" class="text-2xl font-semibold" /></p>
        @if ($sale->payment && $sale->payment->amount !== $sale->total)
            <p class="mt-1 text-right text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.paid') }} <x-money :amount="$sale->payment->amount" /> · {{ __('dashboard.salary.tip') }} <x-money :amount="App\Support\Money::fromCents(App\Support\Money::toCents($sale->payment->amount) - App\Support\Money::toCents($sale->total))" /></p>
        @endif
    </x-card>

    @if ($isOpen)
        <x-card :title="__('dashboard.shop.payment')">
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.payment_help') }}</p>
            @if ($sale->customer)
                <div
                    x-data="{
                        copied: false,
                        async copy() {
                            try {
                                await navigator.clipboard.writeText(this.$refs.command.innerText);
                                this.copied = true;
                                setTimeout(() => this.copied = false, 2000);
                            } catch {
                                getSelection().selectAllChildren(this.$refs.command);
                            }
                        },
                    }"
                    class="mt-4 flex items-center justify-between gap-4 rounded-lg bg-gray-100 px-4 py-3 dark:bg-gray-900"
                >
                    <code x-ref="command" class="min-w-0 text-sm select-all [overflow-wrap:anywhere]">/pin set {{ $sale->customer->username }} {{ $sale->total }}</code>
                    {{-- Browsers only allow copying on a safe connection, and the user can refuse it. Then the text is selected. --}}
                    <button type="button" @click="copy()" x-text="copied ? @js(__('dashboard.shop.copied')) : @js(__('dashboard.shop.copy'))" class="shrink-0 cursor-pointer text-sm font-medium text-green-700 hover:underline dark:text-green-400">{{ __('dashboard.shop.copy') }}</button>
                </div>
            @endif
            @if ($payments->isEmpty())
                <p class="mt-4 text-sm font-medium">{{ __('dashboard.shop.waiting') }}</p>
            @else
                <ul class="mt-2 divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    @foreach ($payments as $payment)
                        <li wire:key="payment-{{ $payment['id'] }}" class="flex items-center justify-between gap-4 py-3">
                            <span class="min-w-0">
                                <x-money :amount="$payment['amount']" class="font-medium" />
                                @if ($payment['tip'])
                                    · {{ __('dashboard.salary.tip') }} <x-money :amount="$payment['tip']" />
                                @endif
                                <span class="block text-gray-600 dark:text-gray-400">{{ $payment['details'] }}</span>
                                @if ($payment['otherPayer'])
                                    <span class="block font-medium text-red-600 dark:text-red-400">{{ __('dashboard.shop.other_payer', ['player' => $payment['otherPayer']]) }}</span>
                                @endif
                            </span>
                            <button type="button" wire:click="pay({{ $payment['id'] }})" class="shrink-0 cursor-pointer font-medium text-green-700 hover:underline dark:text-green-400">{{ __('dashboard.shop.link_payment') }}</button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card :title="__('dashboard.shop.cancel_sale')">
            <x-confirm-button
                wire:click="cancel"
                :label="__('dashboard.shop.cancel_sale')"
                :help="__('dashboard.shop.cancel_sale_help')"
                :confirm="__('dashboard.shop.cancel_sale_confirm')"
            />
        </x-card>
    @endif
</div>
