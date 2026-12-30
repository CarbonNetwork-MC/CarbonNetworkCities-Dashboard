{{-- The world and corners in a form of a page with a BoundsForm. --}}
<div class="space-y-5">
    <div class="sm:w-1/2 sm:pr-2.5">
        <x-input name="bounds.world" wire:model="bounds.world" :label="__('dashboard.world.world')" :error="$errors->first('bounds.world')" list="known-worlds" maxlength="100" autocomplete="off" required />
        <datalist id="known-worlds">
            @foreach (App\Models\Region::query()->distinct()->orderBy('world')->pluck('world') as $world)
                <option value="{{ $world }}"></option>
            @endforeach
        </datalist>
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        @foreach ([1, 2] as $corner)
            <fieldset>
                <legend class="mb-2 text-sm font-medium">{{ __('dashboard.world.corner', ['number' => $corner]) }}</legend>
                <div class="grid grid-cols-3 gap-3">
                    @foreach (['x', 'y', 'z'] as $axis)
                        <x-input :name="'bounds.corners.'.$axis.$corner" type="number" step="1" :wire:model="'bounds.corners.'.$axis.$corner" :label="$axis" :error="$errors->first('bounds.corners.'.$axis.$corner)" required />
                    @endforeach
                </div>
            </fieldset>
        @endforeach
    </div>
    @error('bounds')
        <p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>
