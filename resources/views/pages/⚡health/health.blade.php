<x-card title="Health Status" class="mx-auto max-w-4xl">
    <dl class="space-y-1 font-mono font-bold">
        @foreach ($checks as $label => $healthy)
            <div class="flex items-end gap-2">
                <dt>{{ $label }}</dt>
                <span class="mb-1.5 flex-1 border-b-2 border-dotted border-gray-400" aria-hidden="true"></span>
                <dd @class(['text-green-700 dark:text-green-500' => $healthy, 'text-red-700 dark:text-red-400' => ! $healthy])>{{ $healthy ? 'OK' : 'NOT OK' }}</dd>
            </div>
        @endforeach
    </dl>
</x-card>
