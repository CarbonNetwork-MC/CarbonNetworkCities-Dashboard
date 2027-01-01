@props(['name', 'label', 'error' => null])

<div>
    <label for="{{ $name }}" class="mb-2 block text-sm">{{ $label }}</label>
    <textarea
        id="{{ $name }}"
        name="{{ $name }}"
        @if ($error) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
        {{ $attributes->merge(['rows' => 3])->class([
            'block w-full rounded-lg border bg-gray-100 p-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2',
            'border-red-500 focus:ring-red-500' => $error,
            'border-gray-300 focus:border-green-600 focus:ring-green-600' => ! $error,
        ]) }}
    ></textarea>
    @if ($error)
        <p id="{{ $name }}-error" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $error }}</p>
    @endif
</div>
