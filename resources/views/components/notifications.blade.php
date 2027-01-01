{{-- The notifications of a company, for its owner and managers. The page needs a method "read" with the ID, or without for all of them. --}}
@props(['company', 'notifications'])

<x-card {{ $attributes }} :title="__('dashboard.notifications.title')">
    @if ($notifications->isEmpty())
        <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.notifications.none') }}</p>
    @else
        <ul class="max-h-96 divide-y divide-gray-200 overflow-y-auto text-sm dark:divide-gray-700">
            @foreach ($notifications as $notification)
                @php($order = $notification->order)
                <li wire:key="notification-{{ $notification->id }}" class="flex items-start justify-between gap-4 py-3">
                    <span class="min-w-0">
                        <span @class(['block [overflow-wrap:anywhere]', 'font-medium' => ! $notification->read_at, 'text-gray-600 dark:text-gray-400' => $notification->read_at])>
                            @if ($notification->kind === App\Enums\CompanyNotificationKind::Message)
                                {{ __('dashboard.notifications.from_staff') }}
                                <span class="block font-normal whitespace-pre-line">{{ $notification->message }}</span>
                            @elseif ($order)
                                <a href="{{ route('companies.order', [$company->id, $order->id]) }}" class="hover:underline">{{ __('dashboard.notifications.kinds.'.$notification->kind->value, [
                                    'order' => $order->id,
                                    'company' => match (true) {
                                        $order->buyer_company_id !== $company->id => $order->buyer->name,
                                        $notification->kind === App\Enums\CompanyNotificationKind::OrderDelivered => ($order->receiver ?? $order->wholesaler)->name,
                                        default => $order->wholesaler->name,
                                    },
                                    'receiver' => $order->receiver?->name,
                                    'plot' => $order->plot->code ?? '–',
                                    'driver' => $order->driver->username ?? '–',
                                    'time' => $order->arrives_at?->format('d-m-Y H:i'),
                                ]) }}</a>
                            @else
                                {{ __('dashboard.notifications.kinds.'.$notification->kind->value, ['item' => $notification->item?->plainName()]) }}
                            @endif
                        </span>
                        <span class="block text-gray-600 dark:text-gray-400">{{ $notification->created_at?->format('d-m-Y H:i') }}{{ $notification->read_at ? ' · '.__('dashboard.notifications.read_by', ['player' => $notification->readBy->username ?? '–']) : '' }}</span>
                    </span>
                    @if (! $notification->read_at)
                        <button type="button" wire:click="read({{ $notification->id }})" class="shrink-0 cursor-pointer font-medium text-green-700 hover:underline dark:text-green-400">{{ __('dashboard.notifications.read') }}</button>
                    @endif
                </li>
            @endforeach
        </ul>
        @if ($notifications->whereNull('read_at')->count() > 1)
            <button type="button" wire:click="read" class="mt-4 cursor-pointer text-sm font-medium text-green-700 hover:underline dark:text-green-400">{{ __('dashboard.notifications.read_all') }}</button>
        @endif
    @endif
</x-card>
