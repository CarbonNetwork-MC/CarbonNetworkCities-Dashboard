<div class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="[
        'dashboard' => __('dashboard.title'),
        'companies.index' => __('dashboard.companies.title'),
        route('companies.show', $company->id) => $company->name,
        route('companies.orders', $company->id) => __('dashboard.wholesale.purchases'),
    ]" :title="__('dashboard.wholesale.new_order')" :help="__('dashboard.wholesale.new_order_help')" />

    @if (! $hasOffers)
        <x-card>
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.wholesale.no_offers') }}</p>
        </x-card>
    @else
        <form wire:submit="save('{{ $total }}')" class="grid items-start gap-4 xl:grid-cols-3">
            <x-card class="min-w-0 xl:col-span-2">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-input name="search" type="search" wire:model.live.debounce.300ms="search" :label="__('dashboard.shop.search')" maxlength="50" />
                    @if ($countries->count() > 1)
                        <x-select name="country" wire:model.live="country" :label="__('dashboard.world.country')">
                            <option value="">{{ __('dashboard.world.all') }}</option>
                            @foreach ($countries as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                            @endforeach
                        </x-select>
                    @endif
                </div>
                <ul class="mt-5 divide-y divide-gray-200 border-t border-gray-200 text-sm dark:divide-gray-700 dark:border-gray-700">
                    @forelse ($offers as $itemId => $itemOffers)
                        <li wire:key="item-{{ $itemId }}" class="py-4">
                            <p class="font-medium">{{ $own[$itemId]->item->plainName() }}</p>
                            <p class="text-gray-600 dark:text-gray-400">
                                {{ __('dashboard.wholesale.own_stock', ['quantity' => $own[$itemId]->stock]) }}
                                @if ($own[$itemId]->stock < $own[$itemId]->preferred_stock)
                                    · {{ __('dashboard.shop.to_order', ['quantity' => $own[$itemId]->preferred_stock - $own[$itemId]->stock]) }}
                                @endif
                            </p>
                            <ul class="mt-3 space-y-3">
                                @foreach ($itemOffers as $offer)
                                    @php($most = min($offer->stock, $offer->max_per_order ?? $offer->stock))
                                    <li wire:key="offer-{{ $offer->id }}">
                                        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                                            <span class="min-w-0">
                                                <span class="block [overflow-wrap:anywhere]">{{ $offer->company->name }}@if ($offer->company->country) <span class="text-gray-600 dark:text-gray-400">({{ $offer->company->country->name }})</span>@endif</span>
                                                <span class="block text-gray-600 dark:text-gray-400"><x-money :amount="$offer->price" /> · {{ __('dashboard.shop.in_stock', ['quantity' => $offer->stock]) }}{{ $offer->max_per_order === null ? '' : ' · '.__('dashboard.wholesale.max', ['quantity' => $offer->max_per_order]) }}</span>
                                            </span>
                                            <x-quantity
                                                wire:model.live.debounce.300ms="quantities.{{ $offer->id }}"
                                                :max="$most"
                                                :disabled="$most === 0"
                                                :label="__('dashboard.shop.quantity').': '.$own[$itemId]->item->plainName().', '.$offer->company->name"
                                            />
                                        </div>
                                        @error('quantities.'.$offer->id)
                                            <p class="mt-1.5 text-red-600 dark:text-red-400">{{ $message }}</p>
                                        @enderror
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @empty
                        <li class="py-3 text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.no_products_found') }}</li>
                    @endforelse
                </ul>
            </x-card>

            <x-card :title="__('dashboard.wholesale.summary')" class="xl:sticky xl:top-4">
                @if ($orders->isEmpty())
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.wholesale.nothing_yet') }}</p>
                @else
                    <ul class="space-y-4 text-sm">
                        @foreach ($orders as $wholesalerId => $order)
                            <li wire:key="order-{{ $wholesalerId }}" class="space-y-2">
                                <p class="flex justify-between gap-4"><span class="min-w-0 [overflow-wrap:anywhere]">{{ $order['name'] }}</span><x-money :amount="App\Support\Money::fromCents($order['items'])" /></p>
                                @if ($order['country'] && $possibleReceivers->isEmpty())
                                    <p class="text-gray-600 dark:text-gray-400">{{ __('dashboard.trade.collect_in', ['country' => $order['country']]) }} {{ __('dashboard.trade.no_receivers') }}</p>
                                @elseif ($order['country'])
                                    <x-select name="receivers.{{ $wholesalerId }}" wire:model.live="receivers.{{ $wholesalerId }}" :label="__('dashboard.trade.delivery')" :error="$errors->first('receivers.'.$wholesalerId)">
                                        <option value="">{{ __('dashboard.trade.collect_in', ['country' => $order['country']]) }}</option>
                                        @foreach ($possibleReceivers as $receiver)
                                            <option value="{{ $receiver->id }}">{{ trans_choice('dashboard.trade.deliver_to', $days, ['company' => $receiver->name]) }}</option>
                                        @endforeach
                                    </x-select>
                                    @if ($order['fee'] > 0)
                                        <p class="flex justify-between gap-4 text-gray-600 dark:text-gray-400"><span>{{ __('dashboard.trade.fee') }}</span><x-money :amount="App\Support\Money::fromCents($order['fee'])" /></p>
                                    @endif
                                @endif
                                {{-- A plot that is not possible anymore keeps the field, so someone can choose again. --}}
                                @if ($order['plots']->isNotEmpty() || ! empty($plots[$wholesalerId]))
                                    <x-select name="plots.{{ $wholesalerId }}" wire:model.live="plots.{{ $wholesalerId }}" :label="__('dashboard.delivery.title')" :error="$errors->first('plots.'.$wholesalerId)">
                                        <option value="">{{ __('dashboard.delivery.collect_at', ['company' => $order['giver']]) }}</option>
                                        @foreach ($order['plots'] as $plot)
                                            <option value="{{ $plot->id }}">{{ __('dashboard.delivery.bring_to', ['plot' => $plot->code, 'region' => $plot->region->display_name]) }}</option>
                                        @endforeach
                                    </x-select>
                                    @if ($order['shopFee'] > 0)
                                        <p class="flex justify-between gap-4 text-gray-600 dark:text-gray-400"><span>{{ __('dashboard.delivery.fee') }}</span><x-money :amount="App\Support\Money::fromCents($order['shopFee'])" /></p>
                                    @endif
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
                <p aria-live="polite" class="mt-4 flex items-baseline justify-between gap-4 border-t border-gray-200 pt-4 dark:border-gray-700">
                    <span>{{ __('dashboard.shop.total') }}</span><x-money :amount="$total" class="text-2xl font-semibold" />
                </p>
                <p class="mt-1 flex justify-between gap-4 text-sm text-gray-600 dark:text-gray-400"><span>{{ __('dashboard.wholesale.balance') }}</span><x-money :amount="$balance" /></p>
                @foreach (['quantities', 'company'] as $field)
                    @error($field)
                        <p role="alert" class="mt-3 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                @endforeach
                <p class="my-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.wholesale.pay_help') }}</p>
                <x-button wire:loading.attr="disabled" class="w-full">{{ __('dashboard.wholesale.place') }}</x-button>
            </x-card>
        </form>
    @endif
</div>
