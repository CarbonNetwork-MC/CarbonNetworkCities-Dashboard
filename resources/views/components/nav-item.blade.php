@props(['route', 'icon', 'active' => $route, 'params' => []])

<a
    href="{{ route($route, $params) }}"
    title="{{ $slot }}"
    @if (request()->routeIs($active)) aria-current="page" @endif
    @class([
        'flex items-center gap-3 rounded-xl px-2 py-2 text-sm font-medium text-zinc-800 dark:text-zinc-100',
        'bg-green-500/20' => request()->routeIs($active),
        'hover:bg-zinc-100 dark:hover:bg-zinc-800' => ! request()->routeIs($active),
    ])
>
    <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-xl bg-zinc-100 dark:bg-zinc-800">
        <x-icon :name="$icon" />
    </span>
    <span class="truncate" :class="collapsed && 'lg:hidden'">{{ $slot }}</span>
</a>
