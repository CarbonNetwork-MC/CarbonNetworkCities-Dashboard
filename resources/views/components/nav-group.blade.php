{{-- Menu items below a heading that opens and closes. The group of the current page starts open. --}}
@props(['label', 'icon', 'active' => false])

<div x-data="{ open: @js($active) }">
    {{-- The narrow sidebar only has icons, so it shows every page without the heading. --}}
    <button
        type="button"
        @click="open = ! open"
        :aria-expanded="open"
        class="flex w-full cursor-pointer items-center gap-3 rounded-xl px-2 py-2 text-left text-sm font-medium text-zinc-800 hover:bg-zinc-100 dark:text-zinc-100 dark:hover:bg-zinc-800"
        :class="collapsed && 'lg:hidden'"
    >
        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-xl bg-zinc-100 dark:bg-zinc-800">
            <x-icon :name="$icon" />
        </span>
        <span class="min-w-0 flex-1 truncate">{{ $label }}</span>
        <x-icon name="chevron-up" class="size-4! text-zinc-500 transition-transform" ::class="open || 'rotate-180'" />
    </button>
    <div
        class="flex-col gap-1"
        :class="[open ? 'flex' : 'hidden', collapsed ? 'lg:flex' : 'lg:ml-6 lg:border-l lg:pl-2', 'max-lg:ml-6 max-lg:border-l max-lg:pl-2 mt-1 border-zinc-200 dark:border-zinc-800']"
    >
        {{ $slot }}
    </div>
</div>
