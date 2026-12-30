{{-- A number with buttons to change it by 1, 32 or 64. Pass wire:model for the number. --}}
@props(['label', 'max', 'disabled' => false])

<div
    x-data="{
        step(amount) {
            const input = this.$refs.input;
            input.value = Math.min(Number(input.max), Math.max(0, (Number.parseInt(input.value) || 0) + amount));
            input.dispatchEvent(new Event('input', { bubbles: true }));
        },
    }"
    class="flex w-full items-stretch gap-1 sm:w-auto"
>
    @foreach ([-64, -32, -1, null, 1, 32, 64] as $step)
        @if ($step === null)
            <input
                x-ref="input"
                type="number"
                min="0"
                max="{{ $max }}"
                placeholder="0"
                aria-label="{{ $label }}"
                @disabled($disabled)
                {{ $attributes->class('w-14 min-w-0 sm:w-18 rounded-lg border border-gray-300 bg-gray-100 p-2 text-center text-sm text-gray-900 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600 disabled:opacity-50') }}
            >
        @else
            <button
                type="button"
                @click="step({{ $step }})"
                aria-label="{{ $label }}: {{ $step > 0 ? '+' : '−' }}{{ abs($step) }}"
                @disabled($disabled)
                class="min-w-0 flex-1 sm:min-w-9 cursor-pointer rounded-lg bg-gray-200 px-1 py-2 text-xs font-medium tabular-nums text-gray-700 hover:bg-gray-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-600 disabled:cursor-default disabled:opacity-50 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600"
            >{{ $step > 0 ? '+' : '−' }}{{ abs($step) }}</button>
        @endif
    @endforeach
</div>
