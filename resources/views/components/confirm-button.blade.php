{{-- A red button that shows what happens before it does something. Pass wire:click for the action. --}}
@props(['label', 'help', 'confirm'])

<div x-data="{ confirming: false }">
    <x-button type="button" danger x-show="! confirming" @click="confirming = true">{{ $label }}</x-button>
    <div x-show="confirming" x-cloak class="space-y-3">
        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $help }}</p>
        <div class="flex flex-wrap items-center gap-4">
            <x-button type="button" danger {{ $attributes }}>{{ $confirm }}</x-button>
            <button type="button" @click="confirming = false" class="cursor-pointer text-sm hover:underline">{{ __('dashboard.cancel') }}</button>
        </div>
    </div>
</div>
