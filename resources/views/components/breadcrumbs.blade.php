{{-- Shows where a page is. Pass the pages above it as route name or address => text, starting with the highest one. --}}
@props(['pages', 'current'])

<nav aria-label="{{ __('dashboard.breadcrumbs') }}" {{ $attributes->class('text-sm text-gray-600 dark:text-gray-400') }}>
    <ol class="flex flex-wrap items-center gap-x-2 gap-y-1">
        @foreach ($pages as $route => $label)
            <li class="flex items-center gap-2">
                <a href="{{ str_starts_with($route, 'http') ? $route : route($route) }}" class="hover:text-green-700 hover:underline dark:hover:text-green-400">{{ $label }}</a>
                <x-icon name="chevron-left" class="size-3! rotate-180" />
            </li>
        @endforeach
        <li aria-current="page" class="min-w-0 font-medium [overflow-wrap:anywhere] text-gray-900 dark:text-gray-100">{{ $current }}</li>
    </ol>
</nav>
