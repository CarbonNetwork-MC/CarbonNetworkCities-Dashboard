{{-- Rows with details. Pass a plot as area to add its world and corners. --}}
@props(['area' => null, 'rows' => []])

<dl class="grid gap-4 text-sm sm:grid-cols-2">
    @foreach ([
        ...$rows,
        ...($area ? [
            __('dashboard.world.world') => $area->world,
            __('dashboard.world.corners') => "{$area->min_x}, {$area->min_y}, {$area->min_z} – {$area->max_x}, {$area->max_y}, {$area->max_z}",
        ] : []),
    ] as $label => $value)
        <div>
            <dt class="text-gray-600 dark:text-gray-400">{{ $label }}</dt>
            <dd class="mt-1 font-medium [overflow-wrap:anywhere]">{{ $value }}</dd>
        </div>
    @endforeach
</dl>
