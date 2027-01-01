@php($check = 'flex items-center gap-2 text-sm')
@php($muted = 'text-sm text-gray-600 dark:text-gray-400')

<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header
        :pages="['admin.index' => __('dashboard.admin'), 'admin.types.index' => __('dashboard.types.title')]"
        :title="$title"
        :help="$type ? $type->code.' · '.__('dashboard.types.functions.'.$type->function->value) : null"
    />

    <x-card>
        <form wire:submit="save" class="space-y-6">
            <div class="grid gap-5 sm:grid-cols-2">
                @if (! $type)
                    <x-input name="code" wire:model="code" :label="__('dashboard.types.code')" :error="$errors->first('code')" maxlength="16" autocomplete="off" spellcheck="false" required />
                @endif
                <x-input name="name" wire:model="name" :label="__('dashboard.lists.name')" :error="$errors->first('name')" maxlength="50" autocomplete="off" required />
                @if ($canBeRequested)
                    <x-input name="fee" wire:model="fee" inputmode="decimal" :label="__('dashboard.types.fee')" :error="$errors->first('fee')" maxlength="11" autocomplete="off" required />
                @endif
            </div>
            @if ($canBeRequested)
                <label class="{{ $check }}">
                    <input type="checkbox" wire:model="isRequestable" class="size-4 accent-green-700">
                    {{ __('dashboard.types.requestable') }}
                </label>
            @else
                <p class="{{ $muted }}">{{ __('dashboard.types.staff_only_help') }}</p>
            @endif

            <fieldset>
                <legend class="mb-3 text-sm font-medium">{{ __('dashboard.types.plot_types') }}</legend>
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach ($allPlotTypes as $option)
                        <label class="{{ $check }}">
                            <input type="checkbox" wire:model="plotTypes" value="{{ $option->value }}" class="size-4 accent-green-700">
                            {{ __('dashboard.world.plots.types.'.$option->value) }}
                        </label>
                    @endforeach
                </div>
                @error('plotTypes')
                    <p role="alert" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </fieldset>

            @unless ($sellsNothing)
                <fieldset x-data>
                    <legend class="mb-3 text-sm font-medium">{{ __('dashboard.types.categories') }}</legend>
                    <label class="mb-3 {{ $check }}">
                        <input type="checkbox" wire:model="sellsEverything" class="size-4 accent-green-700">
                        {{ __('dashboard.types.sells_everything') }}
                    </label>
                    <div x-show="! $wire.sellsEverything" class="grid gap-3 sm:grid-cols-3">
                        @foreach ($allCategories as $option)
                            <label class="{{ $check }}">
                                <input type="checkbox" wire:model="categories" value="{{ $option->id }}" class="size-4 accent-green-700">
                                {{ $option->display_name }}
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-3 {{ $muted }}">{{ __('dashboard.types.categories_help') }}</p>
                </fieldset>
            @endunless
            <x-button>{{ __('dashboard.lists.save') }}</x-button>
        </form>
    </x-card>
</div>
