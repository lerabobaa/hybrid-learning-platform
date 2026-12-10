@props(['label', 'name', 'type' => 'text', 'livewire' => true])

<div>
    <label for="{{ $name }}" class="text-sm font-semibold">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($livewire) wire:model="{{ $name }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->class('field mt-1.5') }}
    >
    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 text-sm text-error">{{ $message }}</p>
    @enderror
</div>
