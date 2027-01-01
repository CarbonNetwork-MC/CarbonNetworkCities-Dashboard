{{-- A field that suggests the materials of Minecraft, or only the blocks. Use it once per page. --}}
@props(['name', 'label', 'error' => null, 'blocks' => false])

<div>
    <x-input :$name :$label :$error list="materials" maxlength="100" autocomplete="off" spellcheck="false" {{ $attributes }} />
    <datalist id="materials" wire:ignore>
        @foreach ($blocks ? App\Support\Materials::blocks() : App\Support\Materials::all() as $material)
            <option value="{{ $material }}"></option>
        @endforeach
    </datalist>
</div>
