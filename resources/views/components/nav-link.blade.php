@props(['active' => false, 'icon'])

<a {{ $attributes->class('nav-item') }} @if ($active) aria-current="page" @endif wire:navigate>
    <x-icon :name="$icon" />
    {{ $slot }}
</a>
