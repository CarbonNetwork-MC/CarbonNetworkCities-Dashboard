@props(['title' => null, 'href' => null])

<section {{ $attributes->class('rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800') }}>
    @if ($title)
        <h2 class="mb-4 text-xl font-semibold text-gray-900 dark:text-white">
            @if ($href)
                <a href="{{ $href }}" class="hover:text-green-700 hover:underline dark:hover:text-green-400">{{ $title }}</a>
            @else
                {{ $title }}
            @endif
        </h2>
    @endif

    {{ $slot }}
</section>
