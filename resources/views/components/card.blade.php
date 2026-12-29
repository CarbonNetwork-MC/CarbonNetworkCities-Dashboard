@props(['title' => null])

<section {{ $attributes->class('rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800') }}>
    @if ($title)
        <h2 class="mb-4 text-xl font-semibold text-gray-900 dark:text-white">{{ $title }}</h2>
    @endif

    {{ $slot }}
</section>
