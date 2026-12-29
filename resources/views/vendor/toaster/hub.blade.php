<div role="status" id="toaster" x-data="toasterHub(@js($toasts), @js($config))" @class([
    'fixed z-50 p-4 w-full flex flex-col pointer-events-none sm:p-6',
    'bottom-0' => $alignment->is('bottom'),
    'top-1/2 -translate-y-1/2' => $alignment->is('middle'),
    'top-0' => $alignment->is('top'),
    'items-start rtl:items-end' => $position->is('left'),
    'items-center' => $position->is('center'),
    'items-end rtl:items-start' => $position->is('right'),
 ])>
    <template x-for="toast in toasts" :key="toast.id">
        <div x-show="toast.isVisible"
             x-init="$nextTick(() => toast.show($el))"
             @if($alignment->is('bottom'))
             x-transition:enter-start="translate-y-12 opacity-0"
             x-transition:enter-end="translate-y-0 opacity-100"
             @elseif($alignment->is('top'))
             x-transition:enter-start="-translate-y-12 opacity-0"
             x-transition:enter-end="translate-y-0 opacity-100"
             @else
             x-transition:enter-start="opacity-0 scale-90"
             x-transition:enter-end="opacity-100 scale-100"
             @endif
             x-transition:leave-end="opacity-0 scale-90"
             @class(['relative duration-300 transform transition ease-in-out max-w-xs w-full pointer-events-auto', 'text-center' => $position->is('center')])
        >
            <div class="{{ $alignment->is('bottom') ? 'mt-3' : 'mb-3' }} flex w-full items-center gap-3 rounded-xl border border-zinc-200 bg-white px-4 py-3 text-sm text-zinc-600 shadow-lg dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300">
                @foreach ([
                    'success' => ['check-circle', 'text-green-600 dark:text-green-500'],
                    'error' => ['x-circle', 'text-red-600 dark:text-red-400'],
                    'warning' => ['warning', 'text-orange-500 dark:text-orange-400'],
                    'info' => ['info', 'text-blue-600 dark:text-blue-400'],
                ] as $type => [$icon, $color])
                    <x-icon :name="$icon" :class="$color" x-show="toast.type === '{{ $type }}'" />
                @endforeach

                {{-- Text between ** is bold. x-text keeps HTML in a message harmless. --}}
                <p class="min-w-0 flex-1 border-l border-zinc-200 pl-3 wrap-break-word dark:border-zinc-700">
                    <template x-for="(part, index) in toast.message.split('**')" :key="index">
                        <span x-text="part" :class="index % 2 && 'font-semibold text-zinc-900 dark:text-white'"></span>
                    </template>
                </p>

                @includeWhen($closeable, 'toaster::close-button')
            </div>
        </div>
    </template>
</div>
