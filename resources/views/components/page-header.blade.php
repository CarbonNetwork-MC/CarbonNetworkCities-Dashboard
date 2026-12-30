{{-- The box at the top of a page. Pass the pages above it like in x-breadcrumbs, text below the title as help and buttons in the slot "actions". --}}
@props(['title', 'pages' => [], 'help' => null, 'actions' => null])

<header {{ $attributes->class('rounded-lg bg-white px-6 py-4 shadow-sm dark:bg-gray-800') }}>
    @if ($pages)
        <x-breadcrumbs :pages="$pages" :current="$title" class="mb-2" />
    @endif
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
        <div class="min-w-0">
            <h1 class="text-xl font-semibold [overflow-wrap:anywhere]">{{ $title }}</h1>
            @if ($help)
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $help }}</p>
            @endif
        </div>
        {{ $actions }}
    </div>
</header>
