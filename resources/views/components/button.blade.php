@props(['danger' => false])

<button {{ $attributes->merge(['type' => 'submit'])->class([
    'cursor-pointer rounded-lg px-5 py-2.5 text-sm font-semibold text-white focus:outline-none focus-visible:ring-4',
    'bg-red-600 hover:bg-red-700 focus-visible:ring-red-300' => $danger,
    'bg-green-700 hover:bg-green-800 focus-visible:ring-green-300' => ! $danger,
]) }}>
    {{ $slot }}
</button>
