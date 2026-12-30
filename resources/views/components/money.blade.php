{{-- Shows a decimal string in euros. It is never turned into a float, so large amounts stay exact. --}}
@props(['amount'])
@php
    [$euros, $cents] = explode('.', $amount);
    $euros = strrev(implode(__('dashboard.money.thousands'), str_split(strrev($euros), 3)));
@endphp
<span {{ $attributes->class('whitespace-nowrap tabular-nums') }}>€{{ $euros.__('dashboard.money.decimal').$cents }}</span>
