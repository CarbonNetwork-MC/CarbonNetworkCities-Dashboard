{{-- Shows how full the stock is. Without a preferred stock it is full or empty. --}}
@props(['product'])
@php
    $percentage = $product->preferred_stock > 0
        ? min(100, (int) ($product->stock * 100 / $product->preferred_stock))
        : ($product->stock > 0 ? 100 : 0);
    $level = $product->stockLevel();
@endphp
<div {{ $attributes->class('h-2 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700') }} aria-hidden="true">
    <div
        @class(['h-2 rounded-full', 'bg-green-600' => $level === 'ok', 'bg-amber-500' => $level === 'low', 'bg-red-600' => $level === 'critical'])
        style="width: {{ $percentage }}%"
    ></div>
</div>
