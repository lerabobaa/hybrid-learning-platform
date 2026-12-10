@props(['target' => null, 'variant' => 'primary'])

<button {{ $attributes->merge(['type' => 'submit'])->class(['action', 'action-primary' => $variant === 'primary', 'action-secondary' => $variant === 'secondary']) }}
    @if ($target) wire:loading.attr="disabled" wire:target="{{ $target }}" @endif
>
    {{ $slot }}
</button>
