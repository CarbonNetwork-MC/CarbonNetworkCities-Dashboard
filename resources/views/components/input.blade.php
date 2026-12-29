@props(['name', 'label', 'type' => 'text', 'error' => null])

<div>
    <label for="{{ $name }}" class="mb-2 block text-sm">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($error) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
        {{ $attributes->class([
            'block w-full rounded-lg border bg-gray-100 p-2.5 font-sans text-sm font-normal text-gray-900 focus:outline-none focus:ring-2',
            'border-red-500 focus:ring-red-500' => $error,
            'border-gray-300 focus:border-green-600 focus:ring-green-600' => ! $error,
        ]) }}
    >
    @if ($error)
        <p id="{{ $name }}-error" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $error }}</p>
    @endif
</div>
